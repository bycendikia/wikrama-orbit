<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SeksiBidang extends Model
{
    protected $table = 'seksi_bidangs';

    protected $fillable = [
        'nomor',
        'nama',
        'deskripsi',
        'tugas_pokok',
        'program_unggulan',
    ];

    public function users()
    {
        return $this->hasMany(User::class, 'seksi_bidang_id');
    }

    public function kegiatan()
    {
        return $this->hasMany(KegiatanOsis::class, 'seksi_bidang_id');
    }

    public static function defaults(): array
    {
        return [
            1 => [
                'nama' => 'Keimanan dan Ketakwaan terhadap Tuhan Yang Maha Esa',
                'deskripsi' => 'Kegiatan ibadah, peringatan hari besar keagamaan, lomba keagamaan, dan toleransi antarumat beragama.',
                'tugas_pokok' => 'Mengkoordinasikan kegiatan kerohanian, Jumat Berkah, dan PHBI di SMKS Wikrama Bogor.',
                'program_unggulan' => 'Peringatan Hari Besar Islam & Lomba Keagamaan Antar-Rayon',
            ],
            2 => [
                'nama' => 'Budi Pekerti Luhur atau Akhlak Mulia',
                'deskripsi' => 'Penegakan tata tertib, gotong royong, pembiasaan sopan santun, dan kebersihan/ketertiban sekolah.',
                'tugas_pokok' => 'Mengelola Gerakan Disiplin Siswa (GDS), penegakan tata tertib, dan budaya 5S.',
                'program_unggulan' => 'Gerakan Disiplin Siswa (GDS) & Aksi Gotong Royong Bersih Sekolah',
            ],
            3 => [
                'nama' => 'Kepribadian Unggul, Wawasan Kebangsaan, dan Bela Negara',
                'deskripsi' => 'Pelaksanaan upacara, peringatan hari nasional, kepramukaan, dan penanaman cinta tanah air.',
                'tugas_pokok' => 'Mengatur petugas upacara bendera, peringatan hari nasional, dan kolaborasi kepramukaan.',
                'program_unggulan' => 'Upacara Bendera Mingguan & Peringatan Hari Pahlawan / Kemerdekaan',
            ],
            4 => [
                'nama' => 'Prestasi Akademik, Seni, dan Olahraga',
                'deskripsi' => 'Lomba mata pelajaran, karya ilmiah, pekan seni, turnamen olahraga, dan koordinasi ekstrakurikuler terkait.',
                'tugas_pokok' => 'Memfasilitasi delegasi lomba, classmeeting, pekan seni, dan koordinasi ekstrakurikuler.',
                'program_unggulan' => 'Wikrama Cup, Classmeeting Akbar & Delegasi Lomba Akademik',
            ],
            5 => [
                'nama' => 'Demokrasi, HAM, Pendidikan Politik, Lingkungan Hidup, Kepekaan, dan Toleransi Sosial',
                'deskripsi' => 'Pemilihan pengurus/demokrasi sekolah, latihan kepemimpinan, penghijauan/kebersihan lingkungan, dan kegiatan sosial.',
                'tugas_pokok' => 'Mengawal Pemilu Raya OSIS, LDKS, penjadwalan GDS & pelanggaran, serta program ramah lingkungan.',
                'program_unggulan' => 'Pemilu Raya OSIS, LDKS Kepemimpinan & Aksi Lingkungan Hidup',
            ],
            6 => [
                'nama' => 'Kreativitas, Keterampilan, dan Kewirausahaan',
                'deskripsi' => 'Pembuatan karya/kerajinan, bazar atau kewirausahaan siswa, koperasi, dan pelatihan keterampilan.',
                'tugas_pokok' => 'Mengembangkan bazar kewirausahaan siswa, unit koperasi OSIS, dan pameran karya kreatif.',
                'program_unggulan' => 'Bazar Karya Vokasi & Expo Kewirausahaan Siswa',
            ],
            7 => [
                'nama' => 'Kualitas Jasmani, Kesehatan, dan Gizi',
                'deskripsi' => 'Perilaku Hidup Bersih dan Sehat (PHBS), dukungan UKS, kampanye anti-narkoba, dan edukasi gizi.',
                'tugas_pokok' => 'Menggerakkan kampanye PHBS, layanan UKS, edukasi gizi seimbang, dan pencegahan NAPZA.',
                'program_unggulan' => 'Kampanye PHBS, Aksi Gizi Seimbang & Sosialisasi Anti-Narkoba',
            ],
            8 => [
                'nama' => 'Sastra dan Budaya',
                'deskripsi' => 'Lomba menulis/baca puisi atau cerita, festival budaya lokal, dan pelestarian tradisi.',
                'tugas_pokok' => 'Menyelenggarakan bulan bahasa, lomba sastra, dan festival seni budaya nusantara.',
                'program_unggulan' => 'Festival Bulan Bahasa & Pentas Seni Budaya Nusantara',
            ],
            9 => [
                'nama' => 'Teknologi Informasi dan Komunikasi (TIK)',
                'deskripsi' => 'Pengelolaan media informasi digital OSIS, konten edukatif, dan pemanfaatan teknologi yang positif.',
                'tugas_pokok' => 'Mengelola media sosial OSIS, dokumentasi digital, desain publikasi, dan literasi teknologi.',
                'program_unggulan' => 'Pengelolaan Portal Media OSIS & Literasi Digital Siswa',
            ],
            10 => [
                'nama' => 'Komunikasi Bahasa Inggris',
                'deskripsi' => 'English day, debat bahasa Inggris, storytelling, atau speech contest.',
                'tugas_pokok' => 'Mengadakan program English Day, debat bahasa Inggris, dan kompetisi storytelling/speech.',
                'program_unggulan' => 'Wikrama English Day & Speech / Storytelling Contest',
            ],
        ];
    }

    public static function ensureDefaults(): void
    {
        if (static::count() === 0) {
            foreach (static::defaults() as $nomor => $data) {
                static::firstOrCreate(['nomor' => $nomor], array_merge($data, ['nomor' => $nomor]));
            }
        }
    }
}
