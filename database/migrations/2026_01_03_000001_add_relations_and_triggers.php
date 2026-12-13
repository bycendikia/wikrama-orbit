<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add foreign key constraints according to ERD and database triggers
     * for atomic multi-table synchronization on live_event_votes -> live_event_options.
     */
    public function up(): void
    {
        // 1. Make keuangan.kegiatan_id nullable so general cash entries are valid with FK
        Schema::table('keuangan', function (Blueprint $table) {
            $table->unsignedBigInteger('kegiatan_id')->nullable()->change();
        });

        // Clean orphan or placeholder (0) references before creating foreign keys
        DB::table('keuangan')
            ->where('kegiatan_id', 0)
            ->orWhereNotIn('kegiatan_id', DB::table('kegiatan_osis')->select('id'))
            ->update(['kegiatan_id' => null]);

        DB::table('live_event_options')
            ->whereNotIn('live_event_id', DB::table('live_events')->select('id'))
            ->delete();

        DB::table('live_event_votes')
            ->whereNotIn('live_event_id', DB::table('live_events')->select('id'))
            ->orWhereNotIn('option_id', DB::table('live_event_options')->select('id'))
            ->delete();

        // 2. Define foreign keys
        Schema::table('keuangan', function (Blueprint $table) {
            $table->foreign('kegiatan_id')
                ->references('id')
                ->on('kegiatan_osis')
                ->nullOnDelete();
        });

        Schema::table('live_event_options', function (Blueprint $table) {
            $table->foreign('live_event_id')
                ->references('id')
                ->on('live_events')
                ->cascadeOnDelete();
        });

        Schema::table('live_event_votes', function (Blueprint $table) {
            $table->foreign('live_event_id')
                ->references('id')
                ->on('live_events')
                ->cascadeOnDelete();

            $table->foreign('option_id')
                ->references('id')
                ->on('live_event_options')
                ->cascadeOnDelete();

            $table->unique(['live_event_id', 'voter_username'], 'unique_voter_per_event');
        });

        // 3. Create database triggers for automatic vote tallying across 2 tables
        $this->createVoteTriggers();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $this->dropVoteTriggers();

        Schema::table('live_event_votes', function (Blueprint $table) {
            $table->dropUnique('unique_voter_per_event');
            $table->dropForeign(['live_event_id']);
            $table->dropForeign(['option_id']);
        });

        Schema::table('live_event_options', function (Blueprint $table) {
            $table->dropForeign(['live_event_id']);
        });

        Schema::table('keuangan', function (Blueprint $table) {
            $table->dropForeign(['kegiatan_id']);
        });
    }

    private function createVoteTriggers(): void
    {
        $driver = DB::getDriverName();

        $this->dropVoteTriggers();

        if ($driver === 'sqlite') {
            DB::unprepared('
                CREATE TRIGGER trg_increment_vote_after_insert
                AFTER INSERT ON live_event_votes
                BEGIN
                    UPDATE live_event_options
                    SET jumlah_suara = jumlah_suara + 1
                    WHERE id = NEW.option_id;
                END;
            ');

            DB::unprepared('
                CREATE TRIGGER trg_decrement_vote_after_delete
                AFTER DELETE ON live_event_votes
                BEGIN
                    UPDATE live_event_options
                    SET jumlah_suara = CASE WHEN jumlah_suara > 0 THEN jumlah_suara - 1 ELSE 0 END
                    WHERE id = OLD.option_id;
                END;
            ');
        } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::unprepared('
                CREATE TRIGGER trg_increment_vote_after_insert
                AFTER INSERT ON live_event_votes
                FOR EACH ROW
                BEGIN
                    UPDATE live_event_options
                    SET jumlah_suara = jumlah_suara + 1
                    WHERE id = NEW.option_id;
                END
            ');

            DB::unprepared('
                CREATE TRIGGER trg_decrement_vote_after_delete
                AFTER DELETE ON live_event_votes
                FOR EACH ROW
                BEGIN
                    UPDATE live_event_options
                    SET jumlah_suara = CASE WHEN jumlah_suara > 0 THEN jumlah_suara - 1 ELSE 0 END
                    WHERE id = OLD.option_id;
                END
            ');
        }
    }

    private function dropVoteTriggers(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS trg_increment_vote_after_insert');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_decrement_vote_after_delete');
    }
};
