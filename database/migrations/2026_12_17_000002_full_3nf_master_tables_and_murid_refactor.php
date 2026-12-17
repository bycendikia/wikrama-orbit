<?php

use App\Models\SeksiBidang;
use App\Models\User;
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

        // ---------------------------------------------------------
        // 1. Create Master Reference Tables (7 tables)
        // ---------------------------------------------------------
        if (!Schema::hasTable('pembimbing_siswa')) {
            Schema::create('pembimbing_siswa', function (Blueprint $table) {
                $table->id();
                $table->string('nama');
                $table->string('no_wa', 30);
                $table->string('nip', 30)->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('rayons')) {
            Schema::create('rayons', function (Blueprint $table) {
                $table->id();
                $table->string('nama')->unique();
                $table->foreignId('pembimbing_siswa_id')->nullable()->constrained('pembimbing_siswa')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('jurusans')) {
            Schema::create('jurusans', function (Blueprint $table) {
                $table->id();
                $table->string('kode', 20)->unique();
                $table->string('nama');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('rombels')) {
            Schema::create('rombels', function (Blueprint $table) {
                $table->id();
                $table->string('nama')->unique();
                $table->string('tingkat', 10); // X, XI, XII
                $table->foreignId('jurusan_id')->constrained('jurusans')->restrictOnDelete();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('angkatans')) {
            Schema::create('angkatans', function (Blueprint $table) {
                $table->id();
                $table->integer('nomor')->unique(); // 29, 30, 31, 32, 33, ...
                $table->boolean('is_aktif')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('jabatans')) {
            Schema::create('jabatans', function (Blueprint $table) {
                $table->id();
                $table->string('kode', 50)->unique();
                $table->string('nama');
                $table->string('kelompok', 50); // pembina, dewan_penasihat, dewan_harian, mpr, koordinator_bidang, anggota_sekbid, warga
                $table->timestamps();
            });
        }

        // Ensure seksi_bidangs defaults exist and drop updated_by string so dependency is strictly one-way
        SeksiBidang::ensureDefaults();
        if (Schema::hasColumn('seksi_bidangs', 'updated_by')) {
            Schema::table('seksi_bidangs', function (Blueprint $table) {
                $table->dropColumn('updated_by');
            });
        }
        $sekbidIdByNomor = DB::table('seksi_bidangs')->pluck('id', 'nomor')->all();

        // ---------------------------------------------------------
        // 2. Seed Master Tables & Migrate gds_rayons -> pembimbing_siswa + rayons
        // ---------------------------------------------------------
        $oldRayons = Schema::hasTable('gds_rayons') ? DB::table('gds_rayons')->orderBy('id')->get() : collect();
        foreach ($oldRayons as $or) {
            $ps = DB::table('pembimbing_siswa')
                ->where('nama', $or->pembimbing_siswa)
                ->where('no_wa', $or->no_wa_pembimbing)
                ->first();
            $psId = $ps ? $ps->id : DB::table('pembimbing_siswa')->insertGetId([
                'nama'       => $or->pembimbing_siswa,
                'no_wa'      => $or->no_wa_pembimbing,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if (!DB::table('rayons')->where('nama', $or->nama)->exists()) {
                DB::table('rayons')->insert([
                    'nama'                => $or->nama,
                    'pembimbing_siswa_id' => $psId,
                    'created_at'          => now(),
                    'updated_at'          => now(),
                ]);
            }
        }
        foreach (User::wikramaRayons() as $rName) {
            if (!DB::table('rayons')->where('nama', $rName)->exists()) {
                $psId = DB::table('pembimbing_siswa')->insertGetId([
                    'nama'       => 'PS ' . $rName,
                    'no_wa'      => '6281200000000',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                DB::table('rayons')->insert([
                    'nama'                => $rName,
                    'pembimbing_siswa_id' => $psId,
                    'created_at'          => now(),
                    'updated_at'          => now(),
                ]);
            }
        }
        $rayonIdByName = DB::table('rayons')->pluck('id', 'nama')->all();

        // Seed Jurusans
        $jurusansData = [
            ['kode' => 'PPLG', 'nama' => 'Pengembangan Perangkat Lunak dan Gim'],
            ['kode' => 'TJKT', 'nama' => 'Teknik Jaringan Komputer dan Telekomunikasi'],
            ['kode' => 'DKV',  'nama' => 'Desain Komunikasi Visual'],
            ['kode' => 'PMN',  'nama' => 'Pemasaran'],
            ['kode' => 'MPLB', 'nama' => 'Manajemen Perkantoran dan Layanan Bisnis'],
            ['kode' => 'KLN',  'nama' => 'Kuliner'],
            ['kode' => 'HTL',  'nama' => 'Perhotelan'],
        ];
        foreach ($jurusansData as $j) {
            DB::table('jurusans')->updateOrInsert(['kode' => $j['kode']], array_merge($j, ['created_at' => now(), 'updated_at' => now()]));
        }
        $jurusanIdByKode = DB::table('jurusans')->pluck('id', 'kode')->all();

        // Helper to normalize raw rombel string like "PPLG XI - 3" or "X RPL 1" into canonical ['nama', 'tingkat', 'jurusan_id']
        $resolveRombel = function (?string $raw) use ($jurusanIdByKode): array {
            $clean = strtoupper(trim((string) $raw));
            $clean = preg_replace('/\s*-\s*/', '-', $clean);
            $clean = preg_replace('/\s+/', ' ', $clean);

            // Map legacy/period strings to standard Wikrama rombels
            $map = [
                'OM 29'          => 'PPLG XII-1',
                'OM 30'          => 'PPLG XI-1',
                'OM 31'          => 'PPLG X-1',
                'X RPL 1'        => 'PPLG X-1',
                'X RPL 2'        => 'PPLG X-2',
                'XI TKJ 2'       => 'TJKT XI-2',
                'X DKV 1'        => 'DKV X-1',
                'XII BDP 1'      => 'PMN XII-1',
                'XI AKUNTANSI 1' => 'MPLB XI-1',
            ];
            if (isset($map[$clean])) {
                $clean = $map[$clean];
            }

            if ($clean === '' || $clean === '-') {
                $clean = 'PPLG XI-1';
            }

            // Determine jurusan kode
            $jurKode = 'PPLG';
            foreach (['PPLG', 'TJKT', 'DKV', 'PMN', 'MPLB', 'KLN', 'HTL'] as $jk) {
                if (str_contains($clean, $jk)) {
                    $jurKode = $jk;
                    break;
                }
            }
            if (str_contains($clean, 'RPL')) $jurKode = 'PPLG';
            elseif (str_contains($clean, 'TKJ')) $jurKode = 'TJKT';
            elseif (str_contains($clean, 'BDP')) $jurKode = 'PMN';
            elseif (str_contains($clean, 'OTKP') || str_contains($clean, 'AKL')) $jurKode = 'MPLB';

            // Determine tingkat
            $tingkat = 'XI';
            if (preg_match('/\bXII\b/', $clean)) $tingkat = 'XII';
            elseif (preg_match('/\bXI\b/', $clean)) $tingkat = 'XI';
            elseif (preg_match('/\bX\b/', $clean)) $tingkat = 'X';

            // Normalize spacing e.g. "PPLG XI-3"
            return [
                'nama'       => $clean,
                'tingkat'    => $tingkat,
                'jurusan_id' => $jurusanIdByKode[$jurKode],
            ];
        };

        // Pre-populate standard Wikrama rombels (PPLG, TJKT, DKV, PMN, MPLB, KLN, HTL x X/XI/XII)
        foreach (['PPLG' => 4, 'TJKT' => 3, 'DKV' => 3, 'PMN' => 2, 'MPLB' => 2, 'KLN' => 2, 'HTL' => 2] as $jk => $maxCls) {
            foreach (['X', 'XI', 'XII'] as $t) {
                for ($n = 1; $n <= $maxCls; $n++) {
                    $rNama = "{$jk} {$t}-{$n}";
                    DB::table('rombels')->updateOrInsert(
                        ['nama' => $rNama],
                        ['tingkat' => $t, 'jurusan_id' => $jurusanIdByKode[$jk], 'created_at' => now(), 'updated_at' => now()]
                    );
                }
            }
        }
        $rombelIdByName = DB::table('rombels')->pluck('id', 'nama')->all();

        // Seed Angkatans (29, 30, 31, 32)
        foreach ([29, 30, 31, 32] as $num) {
            DB::table('angkatans')->updateOrInsert(
                ['nomor' => $num],
                ['is_aktif' => true, 'created_at' => now(), 'updated_at' => now()]
            );
        }
        $angkatanIdByNomor = DB::table('angkatans')->pluck('id', 'nomor')->all();

        // Seed Jabatans (16 official roles/positions)
        $jabatansData = [
            ['kode' => 'pembina',            'nama' => 'Pembina OSIS',          'kelompok' => 'pembina'],
            ['kode' => 'dewan_penasihat',    'nama' => 'Dewan Penasihat',       'kelompok' => 'dewan_penasihat'],
            ['kode' => 'ketua_umum',         'nama' => 'Ketua Umum',            'kelompok' => 'dewan_harian'],
            ['kode' => 'ketua_1',            'nama' => 'Ketua 1',               'kelompok' => 'dewan_harian'],
            ['kode' => 'ketua_2',            'nama' => 'Ketua 2',               'kelompok' => 'dewan_harian'],
            ['kode' => 'bendahara_umum',     'nama' => 'Bendahara Umum',        'kelompok' => 'dewan_harian'],
            ['kode' => 'bendahara_1',        'nama' => 'Bendahara 1',           'kelompok' => 'dewan_harian'],
            ['kode' => 'bendahara_2',        'nama' => 'Bendahara 2',           'kelompok' => 'dewan_harian'],
            ['kode' => 'sekretaris_umum',    'nama' => 'Sekretaris Umum',       'kelompok' => 'dewan_harian'],
            ['kode' => 'sekretaris_1',       'nama' => 'Sekretaris 1',          'kelompok' => 'dewan_harian'],
            ['kode' => 'sekretaris_2',       'nama' => 'Sekretaris 2',          'kelompok' => 'dewan_harian'],
            ['kode' => 'ketua_mpr',          'nama' => 'Ketua MPR',             'kelompok' => 'mpr'],
            ['kode' => 'anggota_mpr',        'nama' => 'Anggota MPR',           'kelompok' => 'mpr'],
            ['kode' => 'koordinator_bidang', 'nama' => 'Koordinator Bidang',    'kelompok' => 'koordinator_bidang'],
            ['kode' => 'anggota_sekbid',     'nama' => 'Anggota Seksi Bidang',  'kelompok' => 'anggota_sekbid'],
            ['kode' => 'warga',              'nama' => 'Warga Wikrama',         'kelompok' => 'warga'],
        ];
        foreach ($jabatansData as $jb) {
            DB::table('jabatans')->updateOrInsert(['kode' => $jb['kode']], array_merge($jb, ['created_at' => now(), 'updated_at' => now()]));
        }
        $jabatanIdByKode = DB::table('jabatans')->pluck('id', 'kode')->all();

        // ---------------------------------------------------------
        // 3. Migrate users to pure 3NF FK columns
        // ---------------------------------------------------------
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'jabatan_id')) {
                $table->foreignId('jabatan_id')->nullable()->after('password')->constrained('jabatans')->restrictOnDelete();
            }
            if (!Schema::hasColumn('users', 'seksi_bidang_id')) {
                $table->foreignId('seksi_bidang_id')->nullable()->after('jabatan_id')->constrained('seksi_bidangs')->nullOnDelete();
            }
            if (!Schema::hasColumn('users', 'angkatan_id')) {
                $table->foreignId('angkatan_id')->nullable()->after('seksi_bidang_id')->constrained('angkatans')->nullOnDelete();
            }
            if (!Schema::hasColumn('users', 'rombel_id')) {
                $table->foreignId('rombel_id')->nullable()->after('angkatan_id')->constrained('rombels')->nullOnDelete();
            }
            if (!Schema::hasColumn('users', 'rayon_id')) {
                $table->foreignId('rayon_id')->nullable()->after('rombel_id')->constrained('rayons')->nullOnDelete();
            }
        });

        $resolveJabatanId = function (string $role, ?string $jabatan) use ($jabatanIdByKode): int {
            $j = strtolower(trim((string) $jabatan));
            if ($role === 'pembina') return $jabatanIdByKode['pembina'];
            if ($role === 'dewan_penasihat') return $jabatanIdByKode['dewan_penasihat'];
            if ($role === 'warga') return $jabatanIdByKode['warga'];
            if ($role === 'koordinator_bidang') return $jabatanIdByKode['koordinator_bidang'];
            if (in_array($role, ['anggota_sekbid', 'sekbid'], true)) return $jabatanIdByKode['anggota_sekbid'];
            if ($role === 'mpr') {
                return str_contains($j, 'ketua') ? $jabatanIdByKode['ketua_mpr'] : $jabatanIdByKode['anggota_mpr'];
            }
            if ($role === 'dewan_harian') {
                if (str_contains($j, 'ketua umum')) return $jabatanIdByKode['ketua_umum'];
                if (str_contains($j, 'ketua 1')) return $jabatanIdByKode['ketua_1'];
                if (str_contains($j, 'ketua 2')) return $jabatanIdByKode['ketua_2'];
                if (str_contains($j, 'bendahara umum')) return $jabatanIdByKode['bendahara_umum'];
                if (str_contains($j, 'bendahara 1')) return $jabatanIdByKode['bendahara_1'];
                if (str_contains($j, 'bendahara 2')) return $jabatanIdByKode['bendahara_2'];
                if (str_contains($j, 'sekretaris umum')) return $jabatanIdByKode['sekretaris_umum'];
                if (str_contains($j, 'sekretaris 1')) return $jabatanIdByKode['sekretaris_1'];
                if (str_contains($j, 'sekretaris 2')) return $jabatanIdByKode['sekretaris_2'];
                return $jabatanIdByKode['ketua_1'];
            }
            return $jabatanIdByKode['anggota_sekbid'];
        };

        $existingUsers = DB::table('users')->get();
        foreach ($existingUsers as $u) {
            $jabId = $resolveJabatanId((string) $u->role, $u->jabatan);
            $sbId = ($u->bidang && isset($sekbidIdByNomor[(int) $u->bidang])) ? $sekbidIdByNomor[(int) $u->bidang] : null;

            $angkId = null;
            if ($u->role !== 'pembina' && $u->role !== 'warga') {
                $angkNum = 31;
                if (preg_match('/(\d+)/', (string) $u->periode, $m)) {
                    $angkNum = (int) $m[1];
                } elseif (str_contains((string) $u->angkatan, '12')) {
                    $angkNum = 29;
                } elseif (str_contains((string) $u->angkatan, '11')) {
                    $angkNum = 30;
                } elseif (str_contains((string) $u->angkatan, '10')) {
                    $angkNum = 31;
                }
                if (!isset($angkatanIdByNomor[$angkNum])) {
                    $angkatanIdByNomor[$angkNum] = DB::table('angkatans')->insertGetId([
                        'nomor' => $angkNum, 'is_aktif' => true, 'created_at' => now(), 'updated_at' => now()
                    ]);
                }
                $angkId = $angkatanIdByNomor[$angkNum];
            }

            $rombelId = null;
            if ($u->rombel) {
                $parsed = $resolveRombel($u->rombel);
                if (!isset($rombelIdByName[$parsed['nama']])) {
                    $rombelIdByName[$parsed['nama']] = DB::table('rombels')->insertGetId([
                        'nama' => $parsed['nama'], 'tingkat' => $parsed['tingkat'], 'jurusan_id' => $parsed['jurusan_id'],
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
                $rombelId = $rombelIdByName[$parsed['nama']];
            }

            $rayonId = ($u->rayon && isset($rayonIdByName[$u->rayon])) ? $rayonIdByName[$u->rayon] : null;

            DB::table('users')->where('id', $u->id)->update([
                'jabatan_id'      => $jabId,
                'seksi_bidang_id' => $sbId,
                'angkatan_id'     => $angkId,
                'rombel_id'       => $rombelId,
                'rayon_id'        => $rayonId,
            ]);
        }

        // Drop old redundant columns from users
        Schema::table('users', function (Blueprint $table) {
            $dropCols = array_values(array_filter(
                ['role', 'jabatan', 'bidang', 'angkatan', 'periode', 'rombel', 'rayon'],
                fn ($c) => Schema::hasColumn('users', $c)
            ));
            if (!empty($dropCols)) {
                $table->dropColumn($dropCols);
            }
        });

        // ---------------------------------------------------------
        // 4. Create murid table (replacing gds_students) & link pelanggaran_gds
        // ---------------------------------------------------------
        if (!Schema::hasTable('murid')) {
            Schema::create('murid', function (Blueprint $table) {
                $table->id();
                $table->string('nis', 30)->unique();
                $table->string('nama', 150);
                $table->string('jk', 1)->default('L');
                $table->foreignId('rombel_id')->constrained('rombels')->restrictOnDelete();
                $table->foreignId('rayon_id')->constrained('rayons')->restrictOnDelete();
                $table->timestamps();
            });
        }

        $oldStudents = Schema::hasTable('gds_students') ? DB::table('gds_students')->orderBy('id')->get() : collect();
        $userJkByName = DB::table('users')->pluck('jenis_kelamin', 'name')->all();
        $defaultRayonId = reset($rayonIdByName);

        foreach ($oldStudents as $os) {
            $parsed = $resolveRombel($os->rombel);
            if (!isset($rombelIdByName[$parsed['nama']])) {
                $rombelIdByName[$parsed['nama']] = DB::table('rombels')->insertGetId([
                    'nama' => $parsed['nama'], 'tingkat' => $parsed['tingkat'], 'jurusan_id' => $parsed['jurusan_id'],
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            $rId = $rayonIdByName[$os->rayon_nama] ?? $defaultRayonId;
            $jk = in_array($os->jk, ['L', 'P'], true) ? $os->jk : ($userJkByName[$os->nama] ?? 'L');

            if (!DB::table('murid')->where('id', $os->id)->exists()) {
                DB::table('murid')->insert([
                    'id'         => $os->id,
                    'nis'        => $os->nis,
                    'nama'       => $os->nama,
                    'jk'         => $jk,
                    'rombel_id'  => $rombelIdByName[$parsed['nama']],
                    'rayon_id'   => $rId,
                    'created_at' => $os->created_at ?? now(),
                    'updated_at' => $os->updated_at ?? now(),
                ]);
            }
        }

        // Update pelanggaran_gds to point to murid_id and dicatat_oleh_user_id
        Schema::table('pelanggaran_gds', function (Blueprint $table) {
            if (!Schema::hasColumn('pelanggaran_gds', 'murid_id')) {
                $table->foreignId('murid_id')->nullable()->after('id')->constrained('murid')->nullOnDelete();
            }
            if (!Schema::hasColumn('pelanggaran_gds', 'dicatat_oleh_user_id')) {
                $table->foreignId('dicatat_oleh_user_id')->nullable()->after('murid_id')->constrained('users')->nullOnDelete();
            }
        });

        $userIdByName = DB::table('users')->pluck('id', 'name')->all();
        $pembinaId = DB::table('users')->where('jabatan_id', $jabatanIdByKode['pembina'])->value('id');

        foreach (DB::table('pelanggaran_gds')->get() as $pg) {
            $muridId = ($pg->student_id && DB::table('murid')->where('id', $pg->student_id)->exists())
                ? $pg->student_id
                : DB::table('murid')->where('nama', $pg->nama_siswa)->value('id');

            $recorderName = $pg->dicatat_oleh ?: $pg->petugas_osis;
            $recorderId = $userIdByName[$recorderName] ?? $pembinaId;

            DB::table('pelanggaran_gds')->where('id', $pg->id)->update([
                'murid_id'             => $muridId,
                'dicatat_oleh_user_id' => $recorderId,
            ]);
        }

        // Drop student_id FK and redundant snapshot columns from pelanggaran_gds
        try {
            Schema::table('pelanggaran_gds', fn (Blueprint $t) => $t->dropForeign(['student_id']));
        } catch (\Throwable $e) {}
        Schema::table('pelanggaran_gds', function (Blueprint $table) {
            $dropCols = array_values(array_filter(
                ['student_id', 'nis', 'nama_siswa', 'kelas', 'jurusan', 'rombel', 'rayon', 'petugas_osis', 'dicatat_oleh', 'jabatan_pencatat'],
                fn ($c) => Schema::hasColumn('pelanggaran_gds', $c)
            ));
            if (!empty($dropCols)) {
                $table->dropColumn($dropCols);
            }
        });

        // Drop old redundant GDS tables
        Schema::dropIfExists('gds_students');
        Schema::dropIfExists('gds_rayons');

        // ---------------------------------------------------------
        // 5. Update kegiatan_osis (seksi_bidang_id FK + on_review support)
        // ---------------------------------------------------------
        Schema::table('kegiatan_osis', function (Blueprint $table) {
            if (!Schema::hasColumn('kegiatan_osis', 'seksi_bidang_id')) {
                $table->foreignId('seksi_bidang_id')->nullable()->after('kategori')->constrained('seksi_bidangs')->nullOnDelete();
            }
        });
        foreach (DB::table('kegiatan_osis')->get() as $keg) {
            $sbId = ($keg->bidang_pic && isset($sekbidIdByNomor[(int) $keg->bidang_pic]))
                ? $sekbidIdByNomor[(int) $keg->bidang_pic]
                : null;
            DB::table('kegiatan_osis')->where('id', $keg->id)->update(['seksi_bidang_id' => $sbId]);
        }
        if (Schema::hasColumn('kegiatan_osis', 'bidang_pic')) {
            Schema::table('kegiatan_osis', fn (Blueprint $t) => $t->dropColumn('bidang_pic'));
        }

        // ---------------------------------------------------------
        // 6. Update aspirasi, keuangan, live_events, live_event_votes, piket_gds, absensi_gds to pure user FKs
        // ---------------------------------------------------------
        // 6a. aspirasi
        Schema::table('aspirasi', function (Blueprint $table) {
            if (!Schema::hasColumn('aspirasi', 'user_id')) {
                $table->foreignId('user_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('aspirasi', 'ditanggapi_oleh_user_id')) {
                $table->foreignId('ditanggapi_oleh_user_id')->nullable()->after('tanggapan')->constrained('users')->nullOnDelete();
            }
        });
        $fallbackWargaId = DB::table('users')->where('jabatan_id', $jabatanIdByKode['warga'])->value('id') ?: $pembinaId;
        $mprId = DB::table('users')->where('jabatan_id', $jabatanIdByKode['ketua_mpr'])->value('id') ?: $pembinaId;
        $userIdByEmail = DB::table('users')->pluck('id', 'email')->all();

        foreach (DB::table('aspirasi')->get() as $asp) {
            $uid = ($asp->email_pengirim && isset($userIdByEmail[$asp->email_pengirim]))
                ? $userIdByEmail[$asp->email_pengirim]
                : ($userIdByName[$asp->nama_pengirim] ?? $fallbackWargaId);
            DB::table('aspirasi')->where('id', $asp->id)->update([
                'user_id'                 => $uid,
                'ditanggapi_oleh_user_id' => $asp->tanggapan ? $mprId : null,
            ]);
        }
        Schema::table('aspirasi', function (Blueprint $table) {
            $dropCols = array_values(array_filter(
                ['nama_pengirim', 'email_pengirim', 'role_pengirim'],
                fn ($c) => Schema::hasColumn('aspirasi', $c)
            ));
            if (!empty($dropCols)) {
                $table->dropColumn($dropCols);
            }
        });

        // 6b. keuangan
        Schema::table('keuangan', function (Blueprint $table) {
            if (!Schema::hasColumn('keuangan', 'user_id')) {
                $table->foreignId('user_id')->nullable()->after('kegiatan_id')->constrained('users')->nullOnDelete();
            }
        });
        $bendumId = DB::table('users')->where('jabatan_id', $jabatanIdByKode['bendahara_umum'])->value('id') ?: $pembinaId;
        foreach (DB::table('keuangan')->get() as $keu) {
            $uid = $userIdByName[$keu->dicatat_oleh] ?? $bendumId;
            DB::table('keuangan')->where('id', $keu->id)->update(['user_id' => $uid]);
        }
        if (Schema::hasColumn('keuangan', 'dicatat_oleh')) {
            Schema::table('keuangan', fn (Blueprint $t) => $t->dropColumn('dicatat_oleh'));
        }

        // 6c. live_events
        Schema::table('live_events', function (Blueprint $table) {
            if (!Schema::hasColumn('live_events', 'user_id')) {
                $table->foreignId('user_id')->nullable()->after('selesai_at')->constrained('users')->nullOnDelete();
            }
        });
        foreach (DB::table('live_events')->get() as $le) {
            $uid = $userIdByName[$le->dibuat_oleh] ?? $pembinaId;
            DB::table('live_events')->where('id', $le->id)->update(['user_id' => $uid]);
        }
        if (Schema::hasColumn('live_events', 'dibuat_oleh')) {
            Schema::table('live_events', fn (Blueprint $t) => $t->dropColumn('dibuat_oleh'));
        }

        // 6d. live_event_votes (drop voter_username/voter_name, add unique on (live_event_id, user_id), recreate triggers)
        try {
            Schema::table('live_event_votes', fn (Blueprint $t) => $t->dropUnique('unique_voter_per_event'));
        } catch (\Throwable $e) {}
        Schema::table('live_event_votes', function (Blueprint $table) {
            $dropCols = array_values(array_filter(
                ['voter_username', 'voter_name'],
                fn ($c) => Schema::hasColumn('live_event_votes', $c)
            ));
            if (!empty($dropCols)) {
                $table->dropColumn($dropCols);
            }
        });
        try {
            Schema::table('live_event_votes', function (Blueprint $table) {
                $table->unique(['live_event_id', 'user_id'], 'unique_voter_user_per_event');
            });
        } catch (\Throwable $e) {}

        // Recreate vote tally triggers cleanly in SQLite (or MySQL/MariaDB)
        DB::unprepared('DROP TRIGGER IF EXISTS trg_increment_vote_after_insert');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_decrement_vote_after_delete');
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
                    SET jumlah_suara = IF(jumlah_suara > 0, jumlah_suara - 1, 0)
                    WHERE id = OLD.option_id;
                END
            ');
        }

        // 6e. piket_gds (drop redundant user copy columns)
        Schema::table('piket_gds', function (Blueprint $table) {
            $dropCols = array_values(array_filter(
                ['nama_petugas', 'jabatan_petugas', 'bidang_petugas', 'divisi'],
                fn ($c) => Schema::hasColumn('piket_gds', $c)
            ));
            if (!empty($dropCols)) {
                $table->dropColumn($dropCols);
            }
        });

        // 6f. absensi_gds (add dicatat_oleh_user_id FK, drop redundant snapshot columns)
        Schema::table('absensi_gds', function (Blueprint $table) {
            if (!Schema::hasColumn('absensi_gds', 'dicatat_oleh_user_id')) {
                $table->foreignId('dicatat_oleh_user_id')->nullable()->after('catatan')->constrained('users')->nullOnDelete();
            }
        });
        foreach (DB::table('absensi_gds')->get() as $ag) {
            $uid = ($ag->dicatat_oleh && isset($userIdByName[$ag->dicatat_oleh])) ? $userIdByName[$ag->dicatat_oleh] : $pembinaId;
            DB::table('absensi_gds')->where('id', $ag->id)->update(['dicatat_oleh_user_id' => $uid]);
        }
        Schema::table('absensi_gds', function (Blueprint $table) {
            $dropCols = array_values(array_filter(
                ['nama_anggota', 'divisi', 'dicatat_oleh'],
                fn ($c) => Schema::hasColumn('absensi_gds', $c)
            ));
            if (!empty($dropCols)) {
                $table->dropColumn($dropCols);
            }
        });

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
        // Structural 3NF refactor migration
    }
};
