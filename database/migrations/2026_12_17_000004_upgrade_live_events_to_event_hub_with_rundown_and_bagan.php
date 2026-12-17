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

        Schema::table('live_events', function (Blueprint $table) {
            if (!Schema::hasColumn('live_events', 'tagline')) {
                $table->string('tagline')->nullable()->after('judul');
            }
            if (!Schema::hasColumn('live_events', 'lokasi')) {
                $table->string('lokasi')->nullable()->after('deskripsi');
            }
            if (!Schema::hasColumn('live_events', 'link_pendaftaran')) {
                $table->string('link_pendaftaran')->nullable()->after('selesai_at');
            }
            if (!Schema::hasColumn('live_events', 'seksi_bidang_id')) {
                $table->foreignId('seksi_bidang_id')->nullable()->after('jenis')->constrained('seksi_bidangs')->nullOnDelete();
            }
            if (!Schema::hasColumn('live_events', 'is_voting_aktif')) {
                $table->boolean('is_voting_aktif')->default(false)->after('status');
            }
        });

        if (!Schema::hasTable('live_event_rundowns')) {
            Schema::create('live_event_rundowns', function (Blueprint $table) {
                $table->id();
                $table->foreignId('live_event_id')->constrained('live_events')->cascadeOnDelete();
                $table->integer('urutan')->default(1);
                $table->string('waktu_mulai', 20);
                $table->string('waktu_selesai', 20)->nullable();
                $table->string('judul_sesi');
                $table->string('lokasi_sesi')->nullable();
                $table->string('pengisi_acara')->nullable();
                $table->text('keterangan')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('live_event_bagans')) {
            Schema::create('live_event_bagans', function (Blueprint $table) {
                $table->id();
                $table->foreignId('live_event_id')->constrained('live_events')->cascadeOnDelete();
                $table->string('tipe_bagan', 30)->default('match_bracket'); // match_bracket, tahapan_alur, struktur_panitia
                $table->string('babak_atau_kategori', 80);
                $table->integer('urutan')->default(1);
                $table->string('pihak_1', 120);
                $table->string('pihak_2', 120)->nullable();
                $table->string('skor_1', 20)->nullable();
                $table->string('skor_2', 20)->nullable();
                $table->string('pemenang_atau_status', 120)->nullable();
                $table->string('jadwal_bagan', 120)->nullable();
                $table->timestamps();
            });
        }

        // Enrich existing events with full event announcement, rundown, and bagan data
        $sbMap = DB::table('seksi_bidangs')->pluck('id', 'nomor')->all();
        $ketumId = DB::table('users')
            ->join('jabatans', 'users.jabatan_id', '=', 'jabatans.id')
            ->where('jabatans.kode', 'ketua_umum')
            ->value('users.id')
            ?: DB::table('users')->value('id');
        $now = now();

        // Update existing Pemilu & Maskot events
        $pemilu = DB::table('live_events')->where('jenis', 'pemilu')->first();
        if ($pemilu) {
            DB::table('live_events')->where('id', $pemilu->id)->update([
                'tagline'         => 'Pesta demokrasi siswa SMKS Wikrama Bogor! Cek jadwal orasi, tahapan pemilu, dan salurkan hak pilihmu.',
                'lokasi'          => 'Aula Utama Gedung B & Portal WIKRAMA-ORBIT',
                'seksi_bidang_id' => $sbMap[5] ?? null,
                'is_voting_aktif' => true,
            ]);

            if (!DB::table('live_event_rundowns')->where('live_event_id', $pemilu->id)->exists()) {
                DB::table('live_event_rundowns')->insert([
                    ['live_event_id' => $pemilu->id, 'urutan' => 1, 'waktu_mulai' => '07:30', 'waktu_selesai' => '08:15', 'judul_sesi' => 'Pembukaan & Pembacaan Tata Tertib KPU Sekolah', 'lokasi_sesi' => 'Lapangan Utama', 'pengisi_acara' => 'Ketua MPR & Sekbid 5', 'keterangan' => 'Apel pembukaan Pemilu Raya Ketua Umum OSIS.', 'created_at' => $now, 'updated_at' => $now],
                    ['live_event_id' => $pemilu->id, 'urutan' => 2, 'waktu_mulai' => '08:15', 'waktu_selesai' => '09:30', 'judul_sesi' => 'Orasi Visi-Misi & Debat Terbuka Paslon 01 vs 02', 'lokasi_sesi' => 'Aula Gedung B', 'pengisi_acara' => 'Paslon 01 & Paslon 02 + Panelis Guru', 'keterangan' => 'Sesi tanya jawab program kerja unggulan bersama perwakilan rayon.', 'created_at' => $now, 'updated_at' => $now],
                    ['live_event_id' => $pemilu->id, 'urutan' => 3, 'waktu_mulai' => '09:30', 'waktu_selesai' => '14:00', 'judul_sesi' => 'Pemungutan Suara Serentak (Online & TPS Rayon)', 'lokasi_sesi' => 'Ruang Kelas & Portal ORBIT', 'pengisi_acara' => 'Panitia Pemilihan OSIS-MPR', 'keterangan' => 'Satu akun satu suara terverifikasi.', 'created_at' => $now, 'updated_at' => $now],
                    ['live_event_id' => $pemilu->id, 'urutan' => 4, 'waktu_mulai' => '14:15', 'waktu_selesai' => '15:00', 'judul_sesi' => 'Pengumuman Rekapitulasi Suara Resmi', 'lokasi_sesi' => 'Aula Gedung B', 'pengisi_acara' => 'Pembina OSIS & MPR', 'keterangan' => 'Penetapan Ketua Umum terpilih masa bakti baru.', 'created_at' => $now, 'updated_at' => $now],
                ]);
            }

            if (!DB::table('live_event_bagans')->where('live_event_id', $pemilu->id)->exists()) {
                DB::table('live_event_bagans')->insert([
                    ['live_event_id' => $pemilu->id, 'tipe_bagan' => 'tahapan_alur', 'babak_atau_kategori' => 'Tahap 1', 'urutan' => 1, 'pihak_1' => 'Penjaringan & Uji Kelayakan Bakal Calon', 'pihak_2' => 'Tim Verifikasi MPR & Pembina', 'skor_1' => null, 'skor_2' => null, 'pemenang_atau_status' => 'Selesai', 'jadwal_bagan' => 'Minggu lalu', 'created_at' => $now, 'updated_at' => $now],
                    ['live_event_id' => $pemilu->id, 'tipe_bagan' => 'tahapan_alur', 'babak_atau_kategori' => 'Tahap 2', 'urutan' => 2, 'pihak_1' => 'Debat Kandidat & Kampanye Gagasan', 'pihak_2' => 'Sekbid 5 & 9', 'skor_1' => null, 'skor_2' => null, 'pemenang_atau_status' => 'Selesai', 'jadwal_bagan' => '08:15 - 09:30 WIB', 'created_at' => $now, 'updated_at' => $now],
                    ['live_event_id' => $pemilu->id, 'tipe_bagan' => 'tahapan_alur', 'babak_atau_kategori' => 'Tahap 3', 'urutan' => 3, 'pihak_1' => 'Pemungutan Suara Seluruh Warga', 'pihak_2' => 'Sistem Voting ORBIT', 'skor_1' => null, 'skor_2' => null, 'pemenang_atau_status' => 'Berlangsung', 'jadwal_bagan' => 'Hari Ini s.d. 14:00 WIB', 'created_at' => $now, 'updated_at' => $now],
                    ['live_event_id' => $pemilu->id, 'tipe_bagan' => 'tahapan_alur', 'babak_atau_kategori' => 'Tahap 4', 'urutan' => 4, 'pihak_1' => 'Penetapan & Serah Terima Jabatan', 'pihak_2' => 'Pembina OSIS', 'skor_1' => null, 'skor_2' => null, 'pemenang_atau_status' => 'Mendatang', 'jadwal_bagan' => 'Upacara Senin Depan', 'created_at' => $now, 'updated_at' => $now],
                ]);
            }
        }

        $maskot = DB::table('live_events')->where('judul', 'like', '%Maskot%')->first();
        if ($maskot) {
            DB::table('live_events')->where('id', $maskot->id)->update([
                'tagline'         => 'Pameran karya desain maskot resmi Dies Natalis karya siswa DKV SMKS Wikrama Bogor!',
                'lokasi'          => 'Selasar Studio DKV & Galeri Digital ORBIT',
                'seksi_bidang_id' => $sbMap[6] ?? null,
                'is_voting_aktif' => true,
            ]);
        }

        // Showcase non-voting Event 1: Berlangsung (Sports + Creativity Festival with Tournament Bracket)
        $festTitle = 'Wikrama Creativity & Sport Fest 2026 (Classmeeting Antar Jurusan)';
        if (!DB::table('live_events')->where('judul', $festTitle)->exists()) {
            $festId = DB::table('live_events')->insertGetId([
                'judul'           => $festTitle,
                'tagline'         => 'Ada Classmeeting & Turnamen Futsal / E-Sport antar jurusan! Cek jadwal pertandingan & bagan babak gugur tim kelasmu sekarang.',
                'deskripsi'       => 'Ajang tahunan pasca-ASAS yang mempertemukan seluruh jurusan (PPLG, TJKT, DKV, PMN, MPLB, KLN, HTL) dalam turnamen olahraga, lomba konten kreatif, dan bazar karya siswa tanpa sampah plastik sekali pakai.',
                'jenis'           => 'lomba_turnamen',
                'seksi_bidang_id' => $sbMap[4] ?? null,
                'lokasi'          => 'Lapangan Utama & Indoor Sport Hall SMKS Wikrama Bogor',
                'status'          => 'berlangsung',
                'is_voting_aktif' => false,
                'mulai_at'        => $now->copy()->setTime(7, 0, 0),
                'selesai_at'      => $now->copy()->addDays(2)->setTime(15, 30, 0),
                'link_pendaftaran'=> null,
                'user_id'         => $ketumId,
                'created_at'      => $now,
                'updated_at'      => $now,
            ]);

            DB::table('live_event_rundowns')->insert([
                ['live_event_id' => $festId, 'urutan' => 1, 'waktu_mulai' => '07:00', 'waktu_selesai' => '07:45', 'judul_sesi' => 'Apel Pembukaan & Pawai Defile 7 Jurusan', 'lokasi_sesi' => 'Lapangan Utama', 'pengisi_acara' => 'Pembina OSIS, Ketua Umum & Sekbid 3', 'keterangan' => 'Seluruh perwakilan kelas wajib membawa tumbler pribadi.', 'created_at' => $now, 'updated_at' => $now],
                ['live_event_id' => $festId, 'urutan' => 2, 'waktu_mulai' => '08:00', 'waktu_selesai' => '10:30', 'judul_sesi' => 'Babak Semifinal Futsal Putra & Putri Antar Jurusan', 'lokasi_sesi' => 'Lapangan Futsal Indoor', 'pengisi_acara' => 'Panitia Olahraga Sekbid 4 & Sekbid 7', 'keterangan' => 'Sistem gugur 2x15 menit bersih.', 'created_at' => $now, 'updated_at' => $now],
                ['live_event_id' => $festId, 'urutan' => 3, 'waktu_mulai' => '10:30', 'waktu_selesai' => '12:00', 'judul_sesi' => 'Turnamen Mobile Legends & Showcase Coding Mini-Game', 'lokasi_sesi' => 'Aula Lantai 2', 'pengisi_acara' => 'Sekbid 9 (TIK) & Komunitas E-Sport', 'keterangan' => 'Siaran langsung skor babak gugur tampil di layar utama.', 'created_at' => $now, 'updated_at' => $now],
                ['live_event_id' => $festId, 'urutan' => 4, 'waktu_mulai' => '12:00', 'waktu_selesai' => '13:00', 'judul_sesi' => 'ISHOMA & Kunjungan Bazar Zero-Waste OSIS', 'lokasi_sesi' => 'Selasar Kantin Sehat', 'pengisi_acara' => 'Sekbid 5 & Sekbid 6', 'keterangan' => 'Promo produk bazar wirausaha siswa khusus pembeli bawa misting.', 'created_at' => $now, 'updated_at' => $now],
                ['live_event_id' => $festId, 'urutan' => 5, 'waktu_mulai' => '13:00', 'waktu_selesai' => '14:30', 'judul_sesi' => 'Grand Final Futsal & Lomba Akustik Band Rayon', 'lokasi_sesi' => 'Lapangan Utama', 'pengisi_acara' => 'Finalis Turnamen & Sekbid 8 (Seni Budaya)', 'keterangan' => 'Penentuan Juara Umum Bergilir.', 'created_at' => $now, 'updated_at' => $now],
                ['live_event_id' => $festId, 'urutan' => 6, 'waktu_mulai' => '14:30', 'waktu_selesai' => '15:30', 'judul_sesi' => 'Penyerahan Trofi Juara & Dokumentasi Penutup', 'lokasi_sesi' => 'Panggung Utama', 'pengisi_acara' => 'Kepala Sekolah, Pembina OSIS & Dewan Harian', 'keterangan' => 'Foto bersama seluruh tim pemenang.', 'created_at' => $now, 'updated_at' => $now],
            ]);

            DB::table('live_event_bagans')->insert([
                ['live_event_id' => $festId, 'tipe_bagan' => 'match_bracket', 'babak_atau_kategori' => 'Perempat Final', 'urutan' => 1, 'pihak_1' => 'PPLG XI-1', 'pihak_2' => 'HTL XI-1', 'skor_1' => '4', 'skor_2' => '1', 'pemenang_atau_status' => 'PPLG XI-1 Lolos', 'jadwal_bagan' => 'Kemarin, 08:30 WIB', 'created_at' => $now, 'updated_at' => $now],
                ['live_event_id' => $festId, 'tipe_bagan' => 'match_bracket', 'babak_atau_kategori' => 'Perempat Final', 'urutan' => 2, 'pihak_1' => 'TJKT XI-2', 'pihak_2' => 'PMN X-1', 'skor_1' => '3', 'skor_2' => '2', 'pemenang_atau_status' => 'TJKT XI-2 Lolos', 'jadwal_bagan' => 'Kemarin, 09:30 WIB', 'created_at' => $now, 'updated_at' => $now],
                ['live_event_id' => $festId, 'tipe_bagan' => 'match_bracket', 'babak_atau_kategori' => 'Semifinal', 'urutan' => 3, 'pihak_1' => 'PPLG XI-1', 'pihak_2' => 'TJKT XI-2', 'skor_1' => '2', 'skor_2' => '1', 'pemenang_atau_status' => 'PPLG XI-1 ke Final', 'jadwal_bagan' => 'Hari Ini, 08:00 WIB', 'created_at' => $now, 'updated_at' => $now],
                ['live_event_id' => $festId, 'tipe_bagan' => 'match_bracket', 'babak_atau_kategori' => 'Semifinal', 'urutan' => 4, 'pihak_1' => 'DKV XI-1', 'pihak_2' => 'MPLB XI-1', 'skor_1' => '1', 'skor_2' => '1', 'pemenang_atau_status' => 'Berlangsung (Adu Penalti)', 'jadwal_bagan' => 'Hari Ini, 09:15 WIB', 'created_at' => $now, 'updated_at' => $now],
                ['live_event_id' => $festId, 'tipe_bagan' => 'match_bracket', 'babak_atau_kategori' => 'Grand Final', 'urutan' => 5, 'pihak_1' => 'PPLG XI-1', 'pihak_2' => 'Pemenang SF 2', 'skor_1' => null, 'skor_2' => null, 'pemenang_atau_status' => 'Menunggu Semifinal 2', 'jadwal_bagan' => 'Hari Ini, 13:00 WIB', 'created_at' => $now, 'updated_at' => $now],
            ]);
        }

        // Showcase non-voting Event 2: Akan Datang (Dies Natalis & Tech Expo with Committee/Division Structure)
        $expoTitle = 'Dies Natalis ke-30 & Expo Karya Vokasi SMKS Wikrama Bogor';
        if (!DB::table('live_events')->where('judul', $expoTitle)->exists()) {
            $expoId = DB::table('live_events')->insertGetId([
                'judul'           => $expoTitle,
                'tagline'         => 'Simak susunan acara puncak ulang tahun sekolah ke-30, demo proyek industri RPL/TJKT/DKV, dan panggung budaya siswa!',
                'deskripsi'       => 'Perayaan ulang tahun ke-30 SMKS Wikrama Bogor terbuka untuk seluruh siswa, alumni, guru, dan mitra industri. Menampilkan pameran booth 7 kompetensi keahlian, talkshow karir IT, serta pentas seni.',
                'jenis'           => 'event_sekolah',
                'seksi_bidang_id' => $sbMap[6] ?? null,
                'lokasi'          => 'Kampus Utama SMKS Wikrama Bogor (Lapangan & Aula)',
                'status'          => 'akan_datang',
                'is_voting_aktif' => false,
                'mulai_at'        => $now->copy()->addDays(5)->setTime(7, 30, 0),
                'selesai_at'      => $now->copy()->addDays(5)->setTime(16, 0, 0),
                'link_pendaftaran'=> null,
                'user_id'         => $ketumId,
                'created_at'      => $now,
                'updated_at'      => $now,
            ]);

            DB::table('live_event_rundowns')->insert([
                ['live_event_id' => $expoId, 'urutan' => 1, 'waktu_mulai' => '07:30', 'waktu_selesai' => '08:30', 'judul_sesi' => 'Registrasi Tamu Mitra Industri & Doa Bersama', 'lokasi_sesi' => 'Lobi Gedung Utama', 'pengisi_acara' => 'Sekbid 1 & Tim Resepsionis MPLB', 'keterangan' => 'Penyambutan tamu undangan dan guru.', 'created_at' => $now, 'updated_at' => $now],
                ['live_event_id' => $expoId, 'urutan' => 2, 'waktu_mulai' => '08:30', 'waktu_selesai' => '11:30', 'judul_sesi' => 'Open Booth Expo 7 Jurusan & Seminar Tech Career', 'lokasi_sesi' => 'Selasar & Aula Gedung B', 'pengisi_acara' => 'Sekbid 4, Sekbid 9 & Alumni Industri', 'keterangan' => 'Pameran aplikasi web, IoT jaringan, desain grafis, dan kuliner.', 'created_at' => $now, 'updated_at' => $now],
                ['live_event_id' => $expoId, 'urutan' => 3, 'waktu_mulai' => '13:00', 'waktu_selesai' => '15:30', 'judul_sesi' => 'Pentas Seni Budaya & Drama Musikal Rayon', 'lokasi_sesi' => 'Panggung Utama Lapangan', 'pengisi_acara' => 'Sekbid 8 & Sekbid 10 (MC Bilingual)', 'keterangan' => 'Penampilan tari tradisional, musikalisasi puisi, dan band sekolah.', 'created_at' => $now, 'updated_at' => $now],
            ]);

            DB::table('live_event_bagans')->insert([
                ['live_event_id' => $expoId, 'tipe_bagan' => 'struktur_panitia', 'babak_atau_kategori' => 'Penanggung Jawab Inti', 'urutan' => 1, 'pihak_1' => 'Dewan Harian OSIS (Ketua Umum & Ketua 1/2)', 'pihak_2' => 'Koordinasi Mitra, Izin & Anggaran', 'skor_1' => null, 'skor_2' => null, 'pemenang_atau_status' => 'Aktif Persiapan', 'jadwal_bagan' => 'Pos Utama Panggung', 'created_at' => $now, 'updated_at' => $now],
                ['live_event_id' => $expoId, 'tipe_bagan' => 'struktur_panitia', 'babak_atau_kategori' => 'Divisi Acara & MC', 'urutan' => 2, 'pihak_1' => 'Sekbid 8 (Seni) & Sekbid 10 (English)', 'pihak_2' => 'Kendali Rundown & Stage', 'skor_1' => null, 'skor_2' => null, 'pemenang_atau_status' => 'Finalisasi Cue Sheet', 'jadwal_bagan' => 'Backstage Lapangan', 'created_at' => $now, 'updated_at' => $now],
                ['live_event_id' => $expoId, 'tipe_bagan' => 'struktur_panitia', 'babak_atau_kategori' => 'Divisi Booth & Dokumentasi', 'urutan' => 3, 'pihak_1' => 'Sekbid 6 (Kewirausahaan) & Sekbid 9 (TIK)', 'pihak_2' => 'Denah Stand & Live Streaming', 'skor_1' => null, 'skor_2' => null, 'pemenang_atau_status' => 'Siap Pasang H-1', 'jadwal_bagan' => 'Selasar Gedung A-B', 'created_at' => $now, 'updated_at' => $now],
            ]);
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
        Schema::dropIfExists('live_event_bagans');
        Schema::dropIfExists('live_event_rundowns');
        Schema::table('live_events', function (Blueprint $table) {
            if (Schema::hasColumn('live_events', 'seksi_bidang_id')) {
                $table->dropConstrainedForeignId('seksi_bidang_id');
            }
            foreach (['tagline', 'lokasi', 'link_pendaftaran', 'is_voting_aktif'] as $col) {
                if (Schema::hasColumn('live_events', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
