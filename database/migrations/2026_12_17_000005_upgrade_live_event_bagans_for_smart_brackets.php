<?php

use App\Models\LiveEvent;
use App\Services\TournamentBracketGenerator;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();
        if ($driver === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = OFF;');
        }

        Schema::table('live_events', function (Blueprint $table) {
            if (!Schema::hasColumn('live_events', 'bagan_format')) {
                $table->string('bagan_format', 40)->nullable()->after('is_voting_aktif');
            }
            if (!Schema::hasColumn('live_events', 'bagan_config')) {
                $table->text('bagan_config')->nullable()->after('bagan_format');
            }
        });

        Schema::table('live_event_bagans', function (Blueprint $table) {
            if (!Schema::hasColumn('live_event_bagans', 'bracket_group')) {
                $table->string('bracket_group', 40)->default('main')->after('tipe_bagan');
            }
            if (!Schema::hasColumn('live_event_bagans', 'round_number')) {
                $table->integer('round_number')->default(1)->after('bracket_group');
            }
            if (!Schema::hasColumn('live_event_bagans', 'match_number')) {
                $table->integer('match_number')->default(1)->after('round_number');
            }
            if (!Schema::hasColumn('live_event_bagans', 'slot_order')) {
                $table->integer('slot_order')->default(1)->after('match_number');
            }
            if (!Schema::hasColumn('live_event_bagans', 'next_match_id')) {
                $table->foreignId('next_match_id')->nullable()->after('urutan')->constrained('live_event_bagans')->nullOnDelete();
            }
            if (!Schema::hasColumn('live_event_bagans', 'next_slot')) {
                $table->tinyInteger('next_slot')->nullable()->after('next_match_id');
            }
            if (!Schema::hasColumn('live_event_bagans', 'loser_next_match_id')) {
                $table->foreignId('loser_next_match_id')->nullable()->after('next_slot')->constrained('live_event_bagans')->nullOnDelete();
            }
            if (!Schema::hasColumn('live_event_bagans', 'loser_next_slot')) {
                $table->tinyInteger('loser_next_slot')->nullable()->after('loser_next_match_id');
            }
            if (!Schema::hasColumn('live_event_bagans', 'winner_side')) {
                $table->tinyInteger('winner_side')->nullable()->after('pemenang_atau_status');
            }
            if (!Schema::hasColumn('live_event_bagans', 'match_status')) {
                $table->string('match_status', 20)->default('pending')->after('winner_side');
            }
            if (!Schema::hasColumn('live_event_bagans', 'is_bye')) {
                $table->boolean('is_bye')->default(false)->after('match_status');
            }
            if (!Schema::hasColumn('live_event_bagans', 'meta_json')) {
                $table->text('meta_json')->nullable()->after('jadwal_bagan');
            }
        });

        // Bagan hanya khusus perlombaan: bersihkan item bagan pada event non-perlombaan (Pemilu, Expo, dsb.)
        $nonLombaIds = DB::table('live_events')
            ->whereNotIn('jenis', ['lomba_turnamen', 'lomba'])
            ->pluck('id');

        if ($nonLombaIds->isNotEmpty()) {
            DB::table('live_event_bagans')->whereIn('live_event_id', $nonLombaIds)->update([
                'next_match_id'       => null,
                'loser_next_match_id' => null,
            ]);
            DB::table('live_event_bagans')->whereIn('live_event_id', $nonLombaIds)->delete();
            DB::table('live_events')->whereIn('id', $nonLombaIds)->update([
                'bagan_format' => null,
                'bagan_config' => null,
            ]);
        }

        // Bangun ulang contoh bagan resmi 8 tim yang saling terhubung pada Wikrama Creativity & Sport Fest 2026
        $sportFest = LiveEvent::whereIn('jenis', ['lomba_turnamen', 'lomba'])->first();
        if ($sportFest) {
            $gen = app(TournamentBracketGenerator::class);
            $teams = [
                'PPLG XI-1',
                'TJKT XI-2',
                'DKV XI-1',
                'MPLB XI-1',
                'PMN X-1',
                'KLN XI-1',
                'HTL XI-1',
                'PPLG X-3',
            ];
            $gen->generate($sportFest, 'single_elimination', $teams, [
                'third_place' => true,
                'shuffle'     => false,
            ]);

            $matches = $sportFest->bagans()->orderBy('match_number')->get()->keyBy('match_number');
            // Match 1..4 (Perempat Final) selesai -> otomatis mendorong tim ke Semifinal (#5 & #6)
            if (isset($matches[1])) {
                $gen->recordMatchResult($matches[1], '4', '1', 1, 'selesai', 'Kemarin, 08:30 WIB');
            }
            if (isset($matches[2])) {
                $gen->recordMatchResult($matches[2], '2', '3', 2, 'selesai', 'Kemarin, 09:30 WIB');
            }
            if (isset($matches[3])) {
                $gen->recordMatchResult($matches[3], '3', '1', 1, 'selesai', 'Kemarin, 10:30 WIB');
            }
            if (isset($matches[4])) {
                $gen->recordMatchResult($matches[4], '2', '0', 1, 'selesai', 'Kemarin, 11:30 WIB');
            }
            // Semifinal 1 (#5) selesai -> PPLG XI-1 ke Final (#7), yang kalah ke Juara 3 (#8)
            if (isset($matches[5])) {
                $gen->recordMatchResult($matches[5], '2', '1', 1, 'selesai', 'Hari Ini, 08:00 WIB');
            }
            // Semifinal 2 (#6) sedang berlangsung
            if (isset($matches[6])) {
                $gen->recordMatchResult($matches[6], '1', '1', null, 'berlangsung', 'Hari Ini, 09:15 WIB');
            }
            if (isset($matches[7])) {
                $matches[7]->update(['jadwal_bagan' => 'Hari Ini, 13:00 WIB']);
            }
            if (isset($matches[8])) {
                $matches[8]->update(['jadwal_bagan' => 'Hari Ini, 11:45 WIB']);
            }
        }

        if ($driver === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = ON;');
            $fkViolations = DB::select('PRAGMA foreign_key_check;');
            if (!empty($fkViolations)) {
                throw new \RuntimeException('SQLite foreign_key_check failed: ' . json_encode($fkViolations));
            }
        }
    }

    public function down(): void
    {
        Schema::table('live_event_bagans', function (Blueprint $table) {
            if (Schema::hasColumn('live_event_bagans', 'next_match_id')) {
                $table->dropConstrainedForeignId('next_match_id');
            }
            if (Schema::hasColumn('live_event_bagans', 'loser_next_match_id')) {
                $table->dropConstrainedForeignId('loser_next_match_id');
            }
            foreach ([
                'bracket_group', 'round_number', 'match_number', 'slot_order',
                'next_slot', 'loser_next_slot', 'winner_side', 'match_status', 'is_bye', 'meta_json',
            ] as $col) {
                if (Schema::hasColumn('live_event_bagans', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('live_events', function (Blueprint $table) {
            foreach (['bagan_format', 'bagan_config'] as $col) {
                if (Schema::hasColumn('live_events', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
