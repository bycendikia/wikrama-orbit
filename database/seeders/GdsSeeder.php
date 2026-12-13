<?php

namespace Database\Seeders;

use App\Models\GdsRayon;
use App\Models\GdsSetting;
use App\Models\GdsStudent;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class GdsSeeder extends Seeder
{
    public static function ensureDefaults(): void
    {
        if (GdsSetting::count() === 0) {
            GdsSetting::setValue('pin_kesiswaan', Hash::make('1234'));
            GdsSetting::setValue('jam_masuk', '07:00');
            GdsSetting::setValue('nama_sekolah', 'SMKS Wikrama Bogor');
        }

        if (GdsRayon::count() === 0) {
            $rayons = [
                ['nama' => 'Sukasari 1', 'pembimbing_siswa' => 'Ibu Siti Rahmawati, S.Pd', 'no_wa_pembimbing' => '6281211112222'],
                ['nama' => 'Sukasari 2', 'pembimbing_siswa' => 'Pak Hendra Wijaya, S.Kom', 'no_wa_pembimbing' => '6281222223333'],
                ['nama' => 'Tajur 1', 'pembimbing_siswa' => 'Ibu Nurul Aini, S.Pd', 'no_wa_pembimbing' => '6281233334444'],
                ['nama' => 'Tajur 2', 'pembimbing_siswa' => 'Pak Rahmat Hidayat, M.Pd', 'no_wa_pembimbing' => '6281244445555'],
                ['nama' => 'Tajur 3', 'pembimbing_siswa' => 'Ibu Dewi Sartika, S.Kom', 'no_wa_pembimbing' => '6281255556666'],
                ['nama' => 'Tajur 4', 'pembimbing_siswa' => 'Pak Fajar Nugraha, S.T', 'no_wa_pembimbing' => '6281266667788'],
                ['nama' => 'Cisarua 1', 'pembimbing_siswa' => 'Pak Bambang Supriadi, S.Pd', 'no_wa_pembimbing' => '6281266667777'],
                ['nama' => 'Cisarua 2', 'pembimbing_siswa' => 'Ibu Fitri Handayani, S.Pd', 'no_wa_pembimbing' => '6281277778888'],
                ['nama' => 'Cicurug 1', 'pembimbing_siswa' => 'Pak Dedi Mulyadi, M.Kom', 'no_wa_pembimbing' => '6281288889999'],
                ['nama' => 'Cicurug 2', 'pembimbing_siswa' => 'Ibu Lina Marlina, S.Pd', 'no_wa_pembimbing' => '6281299990000'],
                ['nama' => 'Cibedug 1', 'pembimbing_siswa' => 'Pak Asep Saepudin, S.Pd', 'no_wa_pembimbing' => '6281311112222'],
                ['nama' => 'Cibedug 2', 'pembimbing_siswa' => 'Ibu Ratna Komala, S.Pd', 'no_wa_pembimbing' => '6281322223333'],
                ['nama' => 'Wangun 1', 'pembimbing_siswa' => 'Pak Iwan Setiawan, S.Pd', 'no_wa_pembimbing' => '6281333334444'],
            ];

            foreach ($rayons as $rayon) {
                GdsRayon::firstOrCreate(['nama' => $rayon['nama']], $rayon);
            }
        }
    }

    public function run(): void
    {
        self::ensureDefaults();

        $batches = [
            'OM 29' => [
                'Naufal Abdul Razzaq',
                'Nadifa Aulia Putri',
                'Winda Nur Syifa',
                'Rinjani Putri Jeffri',
                'Alifia Azra Dunian',
                'Nadine Marshya S.',
                'Nawab Ahmad Rabbani',
                'Abdul Haris Ardiansyah',
                'Faiq Fadhlul Aziz',
                'Muhammad Trisna Wijaya',
                'Nazwa Afifa Sahira',
                'Andini Syifa',
                'Siti Namira',
                'Nayla Ahadina Rahman',
                'M.Galaxy Yamilkha febre',
                'Faisal rahmat',
                'Neng Siti Yuniasari',
                'Nico Alvaro Dikara',
                'Syafrina Rosya',
                'Sherly Swastika',
                'Nindi Nurcahaya Nabila',
                'Esthalinanoviandini',
                'Ghaniya Falseva Putri Budiarto',
                'Muhammad Ilham Maulana',
                'Muhamad Habil Putrawan',
                'Sabrina Dini Nur Karomah',
                'Dewi Purwaningsih',
                'Syakira Leunovi Rizkyani',
                'Mutia Nurulhikmah',
                'Lunetta Latisha Adzrallya Nugaraha',
                'Anisa Putri Aldzakirah',
                'Muhamad Rafael Febriano',
                'Tiara aprilia',
                'Hengkara Laurenchia Darmawan',
                'Kanya Luckya Khairi',
                'Alisa Putri',
                'Berlian Nurul Hikhmah',
                'Inge Fahzariana',
                'Sabriya Oktafitrianti Putri',
                'Luzain Fitria Ramadhanti',
                'Alisha Futri Nur Oktaviani',
                'Muhammad Radhidya Ranu',
                'Humaimah Shabirah',
                'Jessica Lauren',
                'Muhammad Ghifari',
                'Darryl Shaquiele Herniwan',
                'Marsha Eka Maulidya',
                'Muhammad Rafsza Kusuma W',
                'Keyla Kherya Putri',
                'Fidya alifah irsan',
                'Mia Mayrlinda Nurhayati',
            ],
            'OM 30' => [
                'Muhamad Fahri Yansyah',
                'Cahaya Aghniya Sukmana',
                'Cendikia Prananta Ardian',
                'M. Fedliansyah Ilham',
                'Almira Shaffia',
                'Linda Februani',
                'Kiran Nanda Malika Putri',
                'Muhamad Rafi Aenal Yakin',
                'Ikhsan Baihaqi',
                'Muhammad Denis',
                'Redina Zaura Nur Hilal',
                'Sena Yasifa Pratiwi',
                'Hilman Nazhir Fikriyana',
                'Muhamad Ezri Fattur Rizki',
                'Muhamad Ezra Fatturrohman',
                'Samuel Sayogo',
                'Annisa Lestari',
                'Princess Felice Chandra',
                'Arya Bima',
                'Purnomo Yoga',
                'Khalista Naraya Suci',
                'Halwatussani Khoerunissa',
                'Balqish Adara',
                'Chinesya Anggia',
                'Ridwan Faiz',
                'Khairi Nizar Setiawan',
                'Faiz Alin Nuha',
                'Carvidya Nerlita',
                'Aurelia Kirana Larasati',
                'Naufal Abdilah',
                'Syifa Dwi Anggraini',
                'Inara Ayudyaputri Aqilla',
                'Shafa Azzahra Nurprayogo',
                'Lenka Soulnya Putri',
                'Risma Oktaviana Dewi',
                'Muhammad Gerrard Habibie',
                'Muhamad Virgiawan',
                'Qirania Alika Cherysta Putri',
                'Zerlina Pavla De Raynov',
                'Glenn Felix Dharmawan',
                'Widi Rizki Pratama Kahar',
                'Adinda Khairunnisa Aprilliya',
                'Dyandra Kinanti Hapsari',
                'Cantika Shifa Dwi Murti',
                'Faradilla Chairanty R',
                'Sassy Kirana Sarjono',
                'Shofia Kamilah Wahyudi',
                'Nazwa Ramadanisa',
                'Adinda Felovya',
                'Oriza Aurelia Orlin',
                'Muhammad Safa Naufal Fashih',
                'Siti Ajeng Marufah',
                'Nada Zalfa Hersya Zahirah',
                'Najla Riana Azka',
                'Maulidha Louise Almira',
                'Anisa Dea Alfiani',
                'Rafka Athaya Khiry',
                'Ariel Ford Hastipardji',
                'Keysha Aprilia Mulya',
                'Alisha Az-Zahra Suardi',
            ],
            'OM 31' => [
                'Alya Adriana Yusup',
                'Muhammad Dzakwan Nur Aqli',
                'Meriska Nindya Ardiyanti',
                'R.Mohammad Alzhapran Nurul Fahri',
                'Aura Anastasia Noer Rahman',
                'Raiyya Azzalea Reva',
                'Finy Dara',
                'Fahran Rustiawan',
                'Alvin Zidna Faqih',
                'Muhamad Sukma Dirja Wijaya',
                'Nadifah Fakhira Putri Wijaya',
                'Joavent Anthonio Kween Sandjojo',
                'Muhamad Farhan Hermawan',
                'Utari tirta soeyatna',
                'Muhammad dzulfadhli',
                'Fabian Altaf Adam',
                'Zahra rahayu',
                'Siti Erfina Nurmawati',
                'khadavi jamaludin tsaqib',
                'Muhammad basit',
                "Zivana Qurratu'ain",
                'Azkayra Nadia Muly',
                'Muhammad Dido Pratama',
                'Rafa Azka Nugraha',
                'Muhammad Fatih',
                'Rusya Jabr Lahiq',
                'Diamantina Anjani',
                'Hafiza Zayaan Khaulatunnisa',
                'Humaira Aleta Bali Gartika',
                'Ahmad Altaf Alhafis',
                'Keona Khanza Kinara',
                'Angelia Putri Pratiwi Wijaya',
                'Siti Hazhira Putri',
                'Wafidah Apriliansasi',
                'Sofia Anjani',
                'Alisya Zahwa Nurlatifah',
                'Fauzan Nurhakim',
                'Najma Sabia Raharja',
                'Nadila Asypa Nurzihan',
                'Aprilia Elfaria Putri',
                'Paulus Putra Andika',
                'Naufal Putra Hidayat',
                'Muhamad Alfi RAmadhan',
                'Fauzi Aldo Saputra',
                'Aulia Achjani Zulfa Ferdayanti',
                'Indhira naya safeeqa',
                'Muhamad zhibran ramadhan',
                'Nur Assyfa Tuzzahra',
                'Muhamad Dzikri Hilmawan',
                'Muhammad Adil Akbar',
                'Muhammad Azka Nazhir Ramadhan',
                'Siti Janeeta Qurrotta A’Yun',
                'Feliza Mahira Putri',
                'Naja Soraya Nando',
                'Nabilah Anis Farhana',
                'Zhafirah Farras Maida',
                'Naira Putri Syaripa',
                'Muhammad Yusuf Abdurrohman Syaeful',
                'Asahi Matthew Lie',
                'Muhammad Naufal Hafeezur Rahmaan',
            ],
        ];

        foreach ($batches as $batch => $names) {
            $prefix = str_replace(' ', '', $batch);
            foreach ($names as $i => $nama) {
                $nis = sprintf('%s-%02d', $prefix, $i + 1);
                GdsStudent::updateOrCreate(
                    ['nis' => $nis],
                    [
                        'nama' => trim($nama),
                        'jk' => '-',
                        'rombel' => $batch,
                        'rayon_id' => null,
                        'rayon_nama' => '-',
                    ]
                );
            }
        }
    }
}
