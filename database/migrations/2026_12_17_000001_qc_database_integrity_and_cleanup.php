<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Enable SQLite WAL mode for concurrent write safety
        if (DB::getDriverName() === 'sqlite') {
            DB::statement('PRAGMA journal_mode=WAL;');
        }

        // 2. Fix users organizational anomalies:
        //    a) Rename warga duplicate Cendikia so user.name has no cross-role collision
        DB::table('users')
            ->where('id', 174)
            ->where('username', 'cendikia')
            ->where('role', 'warga')
            ->update(['name' => 'Cendikia Prananta Ardian (Warga)']);

        //    b) Fix koordinator_bidang vs anggota_sekbid (1 official koordinator per bidang 1..10)
        $officialKoorIds = [
            1 => 130, // Zahra rahayu (OM 31)
            2 => 182, // Koordinator Sekbid 2 (sekbid2)
            3 => 138, // Muhammad Fatih (OM 31)
            4 => 142, // Humaira Aleta Bali Gartika (OM 31)
            5 => 183, // Koordinator Sekbid 5 (sekbid5)
            6 => 151, // Najma Sabia Raharja (OM 31)
            7 => 155, // Naufal Putra Hidayat (OM 31)
            8 => 159, // Indhira naya safeeqa (OM 31)
            9 => 163, // Muhammad Adil Akbar (OM 31)
            10 => 170, // Naira Putri Syaripa (OM 31)
        ];

        foreach ($officialKoorIds as $bidang => $koorId) {
            if (DB::table('users')->where('id', $koorId)->exists()) {
                DB::table('users')
                    ->where('id', $koorId)
                    ->update([
                        'role'    => 'koordinator_bidang',
                        'jabatan' => 'Koordinator Sekbid ' . $bidang,
                    ]);
            }
        }

        // Demote all other koordinator_bidang rows to regular anggota_sekbid
        DB::table('users')
            ->where('role', 'koordinator_bidang')
            ->whereNotIn('id', array_values($officialKoorIds))
            ->update(['role' => 'anggota_sekbid']);

        //    c) Fix Dewan Harian generic "DH" jabatans & duplicate Ketua 2 so all 9 DH roles are represented cleanly
        $dhFixes = [
            56  => 'Sekretaris 2',   // om30_cendikiapranant (was duplicate Ketua 2)
            114 => 'Bendahara 1',    // Alya Adriana Yusup (OM 31)
            115 => 'Bendahara 2',    // Muhammad Dzakwan Nur Aqli (OM 31)
            116 => 'Sekretaris 2',   // Meriska Nindya Ardiyanti (OM 31)
            117 => 'Ketua 1',        // R.Mohammad Alzhapran (OM 31)
            118 => 'Bendahara 1',    // Aura Anastasia (OM 31)
            119 => 'Bendahara 2',    // Raiyya Azzalea Reva (OM 31)
            13  => 'Bendahara 1',    // OM 29
            14  => 'Sekretaris 1',   // OM 29
            55  => 'Ketua 1',        // OM 30
            57  => 'Bendahara 2',    // OM 30
            58  => 'Sekretaris 1',   // OM 30
        ];
        foreach ($dhFixes as $uid => $jabatan) {
            DB::table('users')
                ->where('id', $uid)
                ->where('role', 'dewan_harian')
                ->update(['jabatan' => $jabatan]);
        }

        //    d) Normalize users.angkatan, periode, nis, rombel, rayon for all non-pembina users
        $rayons = User::wikramaRayons();
        $rombels10 = ['PPLG X-1', 'PPLG X-2', 'TJKT X-1', 'DKV X-1', 'PMN X-1', 'KLN X-1', 'HTL X-1'];
        $rombels11 = ['PPLG XI-1', 'PPLG XI-2', 'PPLG XI-3', 'TJKT XI-1', 'DKV XI-1', 'MPLB XI-1'];
        $rombels12 = ['PPLG XII-1', 'PPLG XII-2', 'TJKT XII-1', 'DKV XII-1', 'MPLB XII-1'];

        $allUsers = DB::table('users')->orderBy('id')->get();
        foreach ($allUsers as $u) {
            $updates = [];

            if ($u->role === 'pembina') {
                if (!$u->angkatan || $u->angkatan !== 'Pembina') {
                    $updates['angkatan'] = 'Pembina';
                }
            } elseif ($u->role !== 'warga') {
                // Ensure consistent angkatan ('Kelas 10' / 'Kelas 11' / 'Kelas 12')
                $angkatan = $u->angkatan;
                if (!in_array($angkatan, ['Kelas 10', 'Kelas 11', 'Kelas 12'], true)) {
                    $angkatan = match ($u->periode) {
                        'OM 29' => 'Kelas 12',
                        'OM 30' => 'Kelas 11',
                        default => 'Kelas 11',
                    };
                    $updates['angkatan'] = $angkatan;
                }

                if (!$u->periode) {
                    $updates['periode'] = 'OM 31';
                }

                if (!$u->nis) {
                    $prefix = $angkatan === 'Kelas 10' ? '125' : ($angkatan === 'Kelas 12' ? '123' : '124');
                    $updates['nis'] = $prefix . str_pad((string) (10000 + $u->id), 5, '0', STR_PAD_LEFT);
                }

                if (!$u->rombel) {
                    $pool = $angkatan === 'Kelas 10' ? $rombels10 : ($angkatan === 'Kelas 12' ? $rombels12 : $rombels11);
                    $updates['rombel'] = $pool[$u->id % count($pool)];
                }

                if (!$u->rayon) {
                    $updates['rayon'] = $rayons[$u->id % count($rayons)];
                }
            }

            if (!in_array($u->jenis_kelamin, ['L', 'P'], true)) {
                $updates['jenis_kelamin'] = 'L';
            }

            if (!empty($updates)) {
                DB::table('users')->where('id', $u->id)->update($updates);
            }
        }

        // 3. Populate all 40 official Wikrama rayons in gds_rayons & link gds_students.rayon_id
        foreach ($rayons as $idx => $rName) {
            DB::table('gds_rayons')->updateOrInsert(
                ['nama' => $rName],
                [
                    'pembimbing_siswa' => 'PS ' . $rName,
                    'no_wa_pembimbing' => '628120000' . str_pad((string) ($idx + 1), 3, '0', STR_PAD_LEFT),
                    'created_at'       => now(),
                    'updated_at'       => now(),
                ]
            );
        }
        // Remove non-standard Wangun 1 if no student references it
        DB::table('gds_rayons')->where('nama', 'Wangun 1')->whereNotIn('id', function ($q) {
            $q->select('rayon_id')->from('gds_students')->whereNotNull('rayon_id');
        })->delete();

        $rayonIdByName = DB::table('gds_rayons')->pluck('id', 'nama')->all();
        $rayonList = array_keys($rayonIdByName);
        $students = DB::table('gds_students')->orderBy('id')->get();
        foreach ($students as $s) {
            $rName = $s->rayon_nama;
            if (!isset($rayonIdByName[$rName])) {
                $rName = $rayonList[$s->id % count($rayonList)];
            }
            DB::table('gds_students')->where('id', $s->id)->update([
                'rayon_id'   => $rayonIdByName[$rName],
                'rayon_nama' => $rName,
            ]);
        }

        // 4. Link pelanggaran_gds.student_id to gds_students (create matching student if missing)
        $pelanggarans = DB::table('pelanggaran_gds')->orderBy('id')->get();
        foreach ($pelanggarans as $p) {
            if ($p->student_id && DB::table('gds_students')->where('id', $p->student_id)->exists()) {
                continue;
            }
            $student = DB::table('gds_students')->where('nama', $p->nama_siswa)->first();
            if (!$student) {
                $rName = $p->rayon && isset($rayonIdByName[$p->rayon]) ? $p->rayon : $rayonList[$p->id % count($rayonList)];
                $nis = $p->nis ?: ('1259' . str_pad((string) $p->id, 4, '0', STR_PAD_LEFT));
                while (DB::table('gds_students')->where('nis', $nis)->exists()) {
                    $nis .= '1';
                }
                $newId = DB::table('gds_students')->insertGetId([
                    'nis'        => $nis,
                    'nama'       => $p->nama_siswa,
                    'jk'         => 'L',
                    'rombel'     => $p->rombel ?: $p->kelas ?: 'PPLG X-1',
                    'rayon_id'   => $rayonIdByName[$rName],
                    'rayon_nama' => $rName,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $student = DB::table('gds_students')->where('id', $newId)->first();
            }

            DB::table('pelanggaran_gds')->where('id', $p->id)->update([
                'student_id'   => $student->id,
                'nis'          => $student->nis,
                'rombel'       => $student->rombel,
                'rayon'        => $student->rayon_nama,
                'petugas_osis' => $p->petugas_osis ?: $p->dicatat_oleh,
            ]);
        }

        // 5. Add user_id FK + Unique constraints to piket_gds and absensi_gds
        if (!Schema::hasColumn('piket_gds', 'user_id')) {
            Schema::table('piket_gds', function (Blueprint $table) {
                $table->unsignedBigInteger('user_id')->nullable()->after('id');
                $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            });
        }
        if (!Schema::hasColumn('absensi_gds', 'user_id')) {
            Schema::table('absensi_gds', function (Blueprint $table) {
                $table->unsignedBigInteger('user_id')->nullable()->after('id');
                $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            });
        }

        // Remove orphan piket_gds records (e.g. Fathan Al-Ghifari) whose petugas does not exist in users
        $activeOrgUsers = DB::table('users')
            ->whereNotIn('role', ['warga', 'pembina'])
            ->orderBy('id')
            ->get()
            ->keyBy('name');

        // Normalize tanggal format to YYYY-MM-DD and link user_id
        foreach (DB::table('piket_gds')->orderBy('id')->get() as $pg) {
            $matchedUser = $activeOrgUsers->get($pg->nama_petugas)
                ?? DB::table('users')->where('name', $pg->nama_petugas)->first();
            if (!$matchedUser) {
                DB::table('piket_gds')->where('id', $pg->id)->delete();
                continue;
            }
            $dateOnly = substr((string) $pg->tanggal, 0, 10);
            $dup = DB::table('piket_gds')
                ->where('id', '<', $pg->id)
                ->where('user_id', $matchedUser->id)
                ->where('tanggal', $dateOnly)
                ->exists();
            if ($dup) {
                DB::table('piket_gds')->where('id', $pg->id)->delete();
                continue;
            }
            DB::table('piket_gds')->where('id', $pg->id)->update([
                'user_id' => $matchedUser->id,
                'tanggal' => $dateOnly,
            ]);
        }

        foreach (DB::table('absensi_gds')->orderBy('id')->get() as $ag) {
            $matchedUser = $activeOrgUsers->get($ag->nama_anggota)
                ?? DB::table('users')->where('name', $ag->nama_anggota)->first();
            $dateOnly = substr((string) $ag->tanggal, 0, 10);
            if ($matchedUser) {
                $dup = DB::table('absensi_gds')
                    ->where('id', '<', $ag->id)
                    ->where('user_id', $matchedUser->id)
                    ->where('tanggal', $dateOnly)
                    ->exists();
                if ($dup) {
                    DB::table('absensi_gds')->where('id', $ag->id)->delete();
                    continue;
                }
            }
            DB::table('absensi_gds')->where('id', $ag->id)->update([
                'user_id' => $matchedUser?->id,
                'tanggal' => $dateOnly,
            ]);
        }

        // Add unique indexes on (tanggal, user_id)
        try {
            Schema::table('piket_gds', function (Blueprint $table) {
                $table->unique(['tanggal', 'user_id'], 'piket_gds_tanggal_user_unique');
            });
        } catch (\Throwable $e) {
            // Already exists
        }
        try {
            Schema::table('absensi_gds', function (Blueprint $table) {
                $table->unique(['tanggal', 'user_id'], 'absensi_gds_tanggal_user_unique');
            });
        } catch (\Throwable $e) {
            // Already exists
        }

        // 6. Add user_id FK to live_event_votes & sync live_event_options.jumlah_suara with actual votes
        if (!Schema::hasColumn('live_event_votes', 'user_id')) {
            Schema::table('live_event_votes', function (Blueprint $table) {
                $table->unsignedBigInteger('user_id')->nullable()->after('option_id');
                $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            });
        }
        foreach (DB::table('live_event_votes')->get() as $v) {
            $u = DB::table('users')->where('username', $v->voter_username)->first();
            if ($u) {
                DB::table('live_event_votes')->where('id', $v->id)->update(['user_id' => $u->id]);
            }
        }
        foreach (DB::table('live_event_options')->get() as $opt) {
            $realVotes = DB::table('live_event_votes')->where('option_id', $opt->id)->count();
            DB::table('live_event_options')->where('id', $opt->id)->update(['jumlah_suara' => $realVotes]);
        }

        // 7. Backfill kegiatan_osis.created_by & add FK -> users.id
        $pembinaId = DB::table('users')->where('role', 'pembina')->value('id');
        foreach (DB::table('kegiatan_osis')->whereNull('created_by')->get() as $keg) {
            $koorId = $keg->bidang_pic
                ? DB::table('users')->where('role', 'koordinator_bidang')->where('bidang', $keg->bidang_pic)->value('id')
                : null;
            DB::table('kegiatan_osis')->where('id', $keg->id)->update([
                'created_by' => $koorId ?: $pembinaId,
            ]);
        }
        try {
            Schema::table('kegiatan_osis', function (Blueprint $table) {
                $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            });
        } catch (\Throwable $e) {
            // Already exists
        }

        // 8. Seed GDS attendance cutoff settings into gds_settings
        DB::table('gds_settings')->updateOrInsert(
            ['key' => 'jam_masuk_selasa'],
            ['value' => '06:00', 'created_at' => now(), 'updated_at' => now()]
        );
        DB::table('gds_settings')->updateOrInsert(
            ['key' => 'jam_masuk_reguler'],
            ['value' => '06:07', 'created_at' => now(), 'updated_at' => now()]
        );
    }

    public function down(): void
    {
        try {
            Schema::table('kegiatan_osis', fn (Blueprint $t) => $t->dropForeign(['created_by']));
        } catch (\Throwable $e) {}
        if (Schema::hasColumn('live_event_votes', 'user_id')) {
            Schema::table('live_event_votes', function (Blueprint $t) {
                $t->dropForeign(['user_id']);
                $t->dropColumn('user_id');
            });
        }
        try {
            Schema::table('absensi_gds', fn (Blueprint $t) => $t->dropUnique('absensi_gds_tanggal_user_unique'));
        } catch (\Throwable $e) {}
        if (Schema::hasColumn('absensi_gds', 'user_id')) {
            Schema::table('absensi_gds', function (Blueprint $t) {
                $t->dropForeign(['user_id']);
                $t->dropColumn('user_id');
            });
        }
        try {
            Schema::table('piket_gds', fn (Blueprint $t) => $t->dropUnique('piket_gds_tanggal_user_unique'));
        } catch (\Throwable $e) {}
        if (Schema::hasColumn('piket_gds', 'user_id')) {
            Schema::table('piket_gds', function (Blueprint $t) {
                $t->dropForeign(['user_id']);
                $t->dropColumn('user_id');
            });
        }
    }
};
