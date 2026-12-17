<?php

namespace Database\Seeders;

use App\Models\AbsensiGds;
use App\Models\Aspirasi;
use App\Models\Jurusan;
use App\Models\KegiatanOsis;
use App\Models\Keuangan;
use App\Models\LiveEvent;
use App\Models\LiveEventBagan;
use App\Models\LiveEventOption;
use App\Models\LiveEventRundown;
use App\Models\Murid;
use App\Models\PelanggaranGds;
use App\Models\PiketGds;
use App\Models\Rayon;
use App\Models\Rombel;
use App\Models\SeksiBidang;
use App\Models\User;
use App\Services\TournamentBracketGenerator;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database with complete, normalized 3NF Wikrama data.
     */
    public function run(): void
    {
        if (User::count() > 0) {
            return;
        }

        $now = Carbon::now();

        $this->call([
            GdsSeeder::class,
            OmMembersSeeder::class,
            WikramaRevisionSeeder::class,
        ]);

        $sbMap = SeksiBidang::pluck('id', 'nomor')->toArray();
        $pembina = User::where('username', 'rizal')->first() ?? User::first();
        $ketum   = User::where('username', 'ketum')->first() ?? $pembina;
        $ketua2  = User::whereHas('jabatan', fn ($q) => $q->where('kode', 'ketua_2'))->first() ?? $ketum;
        $warga   = User::where('username', 'warga1')->first() ?? $pembina;
        $mprUser = User::whereHas('jabatan', fn ($q) => $q->where('kelompok', 'mpr'))->first() ?? $pembina;
        $bendahara = User::whereHas('jabatan', fn ($q) => $q->where('kode', 'bendahara_umum'))->first() ?? $ketum;
        $sekbid2 = User::whereHas('seksiBidang', fn ($q) => $q->where('nomor', 2))->first() ?? $ketum;
        $sekbid5 = User::whereHas('seksiBidang', fn ($q) => $q->where('nomor', 5))->first() ?? $ketum;

        $k1 = KegiatanOsis::create([
            'title'                   => 'Pemeriksaan Atribut Gerakan Disiplin Siswa (GDS) Pagi',
            'penanggung_jawab'        => 'Seksi Ketertiban & Rayon',
            'kategori'                => 'Regulasi GDS',
            'target_selesai'          => $now->copy()->addDay()->setTime(5, 50, 0),
            'status'                  => 0,
            'done_time'               => null,
            'catatan_evaluasi'        => 'Pemeriksaan sepatu pantofel pendek dan botol minum tumbler dipercepat di gerbang masuk agar gang sekolah bebas macet.',
            'kanban_status'           => 'inprogress',
            'prioritas'               => 'tinggi',
            'seksi_bidang_id'         => $sbMap[2] ?? null,
            'persentase_selesai'      => 65,
            'ketua_pelaksana_user_id' => $sekbid2?->id,
            'created_by'              => $pembina?->id,
        ]);

        KegiatanOsis::create([
            'title'                   => 'Sosialisasi Delegasi Kompetisi Internasional',
            'penanggung_jawab'        => 'Sekbid 4 (Prestasi Siswa)',
            'kategori'                => 'Bimbingan Prestasi',
            'target_selesai'          => $now->copy()->addWeek()->setTime(8, 0, 0),
            'status'                  => 0,
            'done_time'               => null,
            'catatan_evaluasi'        => 'Informasi lomba disebar secara masif melalui Channel WhatsApp resmi Ketua OSIS 2 ke seluruh perwakilan rayon.',
            'kanban_status'           => 'todo',
            'prioritas'               => 'tinggi',
            'seksi_bidang_id'         => $sbMap[4] ?? null,
            'persentase_selesai'      => 20,
            'ketua_pelaksana_user_id' => $ketua2?->id,
            'created_by'              => $ketum?->id,
        ]);

        $k3 = KegiatanOsis::create([
            'title'                   => 'Sidang Pleno Aspirasi Rayon MPR Triwulan',
            'penanggung_jawab'        => 'Pengurus MPR Wikrama',
            'kategori'                => 'Aspirasi MPR',
            'target_selesai'          => $now->copy()->subDays(2),
            'status'                  => 1,
            'done_time'               => $now->copy()->subDay(),
            'catatan_evaluasi'        => 'Notulensi terpusat di WIKRAMA-ORBIT terbukti mencegah miskomunikasi dan tidak ada lagi evaluasi yang hilang di grup WhatsApp.',
            'kanban_status'           => 'done',
            'prioritas'               => 'normal',
            'seksi_bidang_id'         => null,
            'persentase_selesai'      => 100,
            'ketua_pelaksana_user_id' => $mprUser?->id,
            'created_by'              => $mprUser?->id,
        ]);

        KegiatanOsis::create([
            'title'                   => 'Penegakan Larangan Sampah Kemasan Plastik Sekali Pakai',
            'penanggung_jawab'        => 'Sekbid Lingkungan Hidup',
            'kategori'                => 'Program Kerja',
            'target_selesai'          => $now->copy()->subDay()->setTime(7, 0, 0),
            'status'                  => 0,
            'done_time'               => null,
            'catatan_evaluasi'        => 'Sosialisasi membawa tempat makan misting dan tumbler perlu dikoordinasikan ulang dengan pihak pengelola kantin sekolah.',
            'kanban_status'           => 'blocked',
            'prioritas'               => 'kritis',
            'seksi_bidang_id'         => $sbMap[5] ?? null,
            'persentase_selesai'      => 45,
            'ketua_pelaksana_user_id' => $sekbid5?->id,
            'created_by'              => $pembina?->id,
        ]);

        $todayStr = $now->toDateString();
        $tomorrowStr = $now->copy()->addDay()->toDateString();
        $pastGdsDate = $now->copy()->subDays(3)->toDateString();

        PiketGds::create([
            'tanggal'    => $todayStr,
            'hari'       => $now->isoFormat('dddd'),
            'user_id'    => $mprUser?->id,
            'shift'      => 'Pagi',
            'jobdesk'    => 'Piket GDS SIM',
            'penempatan' => 'Parkiran',
        ]);

        PiketGds::create([
            'tanggal'    => $tomorrowStr,
            'hari'       => $now->copy()->addDay()->isoFormat('dddd'),
            'user_id'    => $ketum?->id,
            'shift'      => 'Pagi',
            'jobdesk'    => 'Piket GDS Tas',
            'penempatan' => 'Gerbang Depan',
        ]);

        $eventFest = LiveEvent::create([
            'judul'           => 'Wikrama Creativity & Sport Fest 2026 (Classmeeting Antar Jurusan)',
            'tagline'         => 'Cek jadwal rundown acara & bagan pertandingan futsal / e-sport kelasmu sekarang!',
            'deskripsi'       => 'Ajang tahunan pasca-ASAS yang mempertemukan seluruh kompetensi keahlian di SMKS Wikrama Bogor.',
            'jenis'           => 'lomba_turnamen',
            'seksi_bidang_id' => $sbMap[4] ?? null,
            'lokasi'          => 'Lapangan Utama & Indoor Sport Hall SMKS Wikrama Bogor',
            'status'          => 'berlangsung',
            'is_voting_aktif' => false,
            'mulai_at'        => $now->copy()->setTime(7, 0, 0),
            'selesai_at'      => $now->copy()->addDays(2)->setTime(15, 30, 0),
            'user_id'         => $ketum?->id,
        ]);

        LiveEventRundown::create([
            'live_event_id' => $eventFest->id,
            'urutan'        => 1,
            'waktu_mulai'   => '07:00',
            'waktu_selesai' => '07:45',
            'judul_sesi'    => 'Apel Pembukaan & Pawai Defile 7 Jurusan',
            'lokasi_sesi'   => 'Lapangan Utama',
            'pengisi_acara' => 'Pembina OSIS, Ketua Umum & Sekbid 3',
        ]);

        LiveEventRundown::create([
            'live_event_id' => $eventFest->id,
            'urutan'        => 2,
            'waktu_mulai'   => '08:00',
            'waktu_selesai' => '11:30',
            'judul_sesi'    => 'Babak Penyisihan & Semifinal Futsal Antar Jurusan',
            'lokasi_sesi'   => 'Indoor Sport Hall',
            'pengisi_acara' => 'Panitia Sekbid 4 & Sekbid 7',
        ]);

        $bracketGen = app(TournamentBracketGenerator::class);
        $bracketGen->generate(
            $eventFest,
            'single_elimination',
            ['PPLG XI-1', 'TJKT XI-2', 'DKV XI-1', 'MPLB XI-1', 'PMN X-1', 'KLN XI-1', 'HTL XI-1', 'PPLG X-3'],
            ['third_place' => true]
        );
        $seededMatches = $eventFest->bagans()->orderBy('match_number')->get()->keyBy('match_number');
        if (isset($seededMatches[1])) {
            $bracketGen->recordMatchResult($seededMatches[1], '4', '1', 1, 'selesai', '08:00 WIB @ Lap. 1');
        }
        if (isset($seededMatches[2])) {
            $bracketGen->recordMatchResult($seededMatches[2], '2', '3', 2, 'selesai', '08:45 WIB @ Lap. 1');
        }

        if ($sekbid2 && $sekbid2->id) {
            $eventFest->admins()->syncWithoutDetaching([$sekbid2->id]);
        }

        $event1 = LiveEvent::create([
            'judul'           => 'Pemilihan Raya Ketua Umum OSIS Masa Bakti 2026/2027',
            'tagline'         => 'Pesta demokrasi siswa SMKS Wikrama Bogor & penyampaian visi-misi paslon.',
            'deskripsi'       => 'Gunakan hak suaramu untuk menentukan suksesi kepemimpinan OSIS SMKS Wikrama Bogor.',
            'jenis'           => 'pemilu',
            'seksi_bidang_id' => $sbMap[5] ?? null,
            'lokasi'          => 'Aula Gedung B & Portal Digital ORBIT',
            'status'          => 'berlangsung',
            'is_voting_aktif' => true,
            'mulai_at'        => $now->copy()->subHours(4),
            'selesai_at'      => $now->copy()->addHours(20),
            'user_id'         => $ketum?->id,
        ]);

        LiveEventOption::create([
            'live_event_id' => $event1->id,
            'nama_kandidat' => 'Paslon 01: Arya Wirasena & Citra Kirana',
            'deskripsi'     => 'Visi: Wikrama Adaptif, Kolaboratif, dan Berkarakter Global.',
            'jumlah_suara'  => 164,
        ]);

        LiveEventOption::create([
            'live_event_id' => $event1->id,
            'nama_kandidat' => 'Paslon 02: Dafa Al-Faris & Evelyn Putri',
            'deskripsi'     => 'Visi: Digitalisasi Total Proker Siswa & Pengawalan Prestasi Kejuruan.',
            'jumlah_suara'  => 192,
        ]);

        Aspirasi::create([
            'judul'                   => 'Penambahan stopkontak dan colokan charger di area selasar gedung B',
            'isi'                     => 'Banyak siswa yang kesulitan mengisi daya laptop saat mengerjakan tugas kejuruan.',
            'user_id'                 => $warga?->id,
            'status'                  => 'selesai',
            'tanggapan'               => 'MPR telah menyampaikan aspirasi ini ke bagian Sarana Prasarana Sekolah.',
            'ditanggapi_oleh_user_id' => $mprUser?->id,
            'is_publik'               => 1,
        ]);

        Keuangan::create([
            'kegiatan_id'    => null,
            'judul_kegiatan' => 'Sponsorship Mitra Industri untuk Dies Natalis',
            'jenis'          => 'pemasukan',
            'kategori'       => 'Sponsorship',
            'jumlah'         => 5000000,
            'keterangan'     => 'Dana kemitraan dan sponsorship kegiatan dari PT Solusi Digital.',
            'user_id'        => $bendahara?->id,
        ]);

        Keuangan::create([
            'kegiatan_id'    => $k1->id,
            'judul_kegiatan' => 'Pengadaan Rompi & Name Tag Petugas Piket GDS',
            'jenis'          => 'pengeluaran',
            'kategori'       => 'Perlengkapan',
            'jumlah'         => 850000,
            'keterangan'     => 'Pembelian 10 set rompi reflektif untuk tim ketertiban gerbang.',
            'user_id'        => $bendahara?->id,
        ]);

        AbsensiGds::create([
            'tanggal'              => $pastGdsDate,
            'hari'                 => $now->copy()->subDays(3)->isoFormat('dddd'),
            'user_id'              => $mprUser?->id,
            'jobdesk'              => 'Piket GDS SIM',
            'penempatan'           => 'Parkiran',
            'waktu_masuk'          => '06:02',
            'menit_terlambat'      => 0,
            'status_kehadiran'     => 'hadir',
            'poin_pelanggaran'     => 0,
            'dicatat_oleh_user_id' => $sekbid2?->id,
        ]);

        $jurusan = Jurusan::firstOrCreate(['kode' => 'PPLG'], ['nama' => 'Pengembangan Perangkat Lunak dan Gim']);
        $rombel = Rombel::firstOrCreate(['nama' => 'PPLG X - 1'], ['tingkat' => 'X', 'jurusan_id' => $jurusan->id]);
        $rayon = Rayon::first();
        $murid = Murid::firstOrCreate(
            ['nis' => '12400001'],
            ['nama' => 'Ahmad Fauzi', 'jk' => 'L', 'rombel_id' => $rombel->id, 'rayon_id' => $rayon?->id]
        );

        PelanggaranGds::create([
            'murid_id'             => $murid->id,
            'tanggal'              => $pastGdsDate,
            'jam'                  => '06:22:00',
            'kategori'             => 'Kedisiplinan Waktu',
            'jenis_pelanggaran'    => 'Terlambat Masuk',
            'menit_keterlambatan'  => 15,
            'keterangan_tambahan'  => 'Terlambat 15 menit.',
            'tingkat_keparahan'    => 'ringan',
            'status'               => 'Menunggu',
            'dicatat_oleh_user_id' => $sekbid2?->id,
        ]);
    }
}
