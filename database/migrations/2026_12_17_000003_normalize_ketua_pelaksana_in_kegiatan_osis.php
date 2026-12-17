<?php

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

        if (!Schema::hasColumn('kegiatan_osis', 'ketua_pelaksana_user_id')) {
            Schema::table('kegiatan_osis', function (Blueprint $table) {
                $table->foreignId('ketua_pelaksana_user_id')
                    ->nullable()
                    ->after('persentase_selesai')
                    ->constrained('users')
                    ->nullOnDelete();
            });
        }

        if (Schema::hasColumn('kegiatan_osis', 'nama_ketua_pelaksana')) {
            $osisMprKelompok = ['dewan_harian', 'mpr', 'koordinator_bidang', 'anggota_sekbid'];

            $users = DB::table('users')
                ->join('jabatans', 'users.jabatan_id', '=', 'jabatans.id')
                ->whereIn('jabatans.kelompok', $osisMprKelompok)
                ->select('users.id', 'users.name', 'users.seksi_bidang_id', 'jabatans.kode as jabatan_kode', 'jabatans.kelompok')
                ->get();

            $byName = $users->keyBy(fn ($u) => mb_strtolower(trim($u->name)));
            $ketua2Id = $users->firstWhere('jabatan_kode', 'ketua_2')?->id;
            $ketuaMprId = $users->firstWhere('jabatan_kode', 'ketua_mpr')?->id;
            $ketumId = $users->firstWhere('jabatan_kode', 'ketua_umum')?->id;

            foreach (DB::table('kegiatan_osis')->get() as $keg) {
                $rawName = mb_strtolower(trim((string) ($keg->nama_ketua_pelaksana ?? '')));
                $matchedId = null;

                if ($rawName !== '' && $byName->has($rawName)) {
                    $matchedId = $byName->get($rawName)->id;
                } elseif (str_contains($rawName, 'ketua osis 2')) {
                    $matchedId = $ketua2Id;
                } elseif (str_contains($rawName, 'mpr')) {
                    $matchedId = $ketuaMprId;
                } elseif ($keg->seksi_bidang_id) {
                    $matchedId = $users
                        ->where('seksi_bidang_id', $keg->seksi_bidang_id)
                        ->sortBy(fn ($u) => $u->kelompok === 'koordinator_bidang' ? 0 : 1)
                        ->first()?->id;
                }

                $matchedId = $matchedId ?? $ketumId;

                if ($matchedId) {
                    DB::table('kegiatan_osis')
                        ->where('id', $keg->id)
                        ->update(['ketua_pelaksana_user_id' => $matchedId]);
                }
            }

            Schema::table('kegiatan_osis', function (Blueprint $table) {
                $table->dropColumn('nama_ketua_pelaksana');
            });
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
        if (!Schema::hasColumn('kegiatan_osis', 'nama_ketua_pelaksana')) {
            Schema::table('kegiatan_osis', function (Blueprint $table) {
                $table->string('nama_ketua_pelaksana')->nullable()->after('persentase_selesai');
            });
        }

        if (Schema::hasColumn('kegiatan_osis', 'ketua_pelaksana_user_id')) {
            $users = DB::table('users')->pluck('name', 'id');
            foreach (DB::table('kegiatan_osis')->get() as $keg) {
                if ($keg->ketua_pelaksana_user_id && isset($users[$keg->ketua_pelaksana_user_id])) {
                    DB::table('kegiatan_osis')->where('id', $keg->id)->update([
                        'nama_ketua_pelaksana' => $users[$keg->ketua_pelaksana_user_id],
                    ]);
                }
            }

            Schema::table('kegiatan_osis', function (Blueprint $table) {
                $table->dropConstrainedForeignId('ketua_pelaksana_user_id');
            });
        }
    }
};
