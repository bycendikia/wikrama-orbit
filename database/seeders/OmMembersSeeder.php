<?php

namespace Database\Seeders;

use App\Models\Angkatan;
use App\Models\Jabatan;
use App\Models\SeksiBidang;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class OmMembersSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('password123');
        $jabPembina = Jabatan::firstOrCreate(['kode' => 'pembina'], ['nama' => 'Pembina OSIS', 'kelompok' => 'pembina']);
        $jabWarga   = Jabatan::firstOrCreate(['kode' => 'warga'], ['nama' => 'Warga Wikrama', 'kelompok' => 'warga']);
        $jabDh      = Jabatan::firstOrCreate(['kode' => 'ketua_1'], ['nama' => 'Ketua 1', 'kelompok' => 'dewan_harian']);
        $jabKetum   = Jabatan::firstOrCreate(['kode' => 'ketua_umum'], ['nama' => 'Ketua Umum', 'kelompok' => 'dewan_harian']);
        $jabMpr     = Jabatan::firstOrCreate(['kode' => 'anggota_mpr'], ['nama' => 'Anggota MPR', 'kelompok' => 'mpr']);
        $jabKoor    = Jabatan::firstOrCreate(['kode' => 'koordinator_bidang'], ['nama' => 'Koordinator Bidang', 'kelompok' => 'koordinator_bidang']);
        $jabSekbid  = Jabatan::firstOrCreate(['kode' => 'anggota_sekbid'], ['nama' => 'Anggota Seksi Bidang', 'kelompok' => 'anggota_sekbid']);

        // Pembina OSIS
        User::updateOrCreate(
            ['username' => 'rizal'],
            [
                'name'            => 'Pak Rizal',
                'email'           => 'rizal@smkwikrama.sch.id',
                'password'        => $password,
                'jabatan_id'      => $jabPembina->id,
                'seksi_bidang_id' => null,
                'angkatan_id'     => null,
                'is_aktif'        => 1,
            ]
        );

        // Warga Wikrama (testing)
        User::updateOrCreate(
            ['username' => 'warga1'],
            [
                'name'            => 'Siswa Warga Wikrama',
                'email'           => 'warga1@smkwikrama.sch.id',
                'password'        => $password,
                'jabatan_id'      => $jabWarga->id,
                'seksi_bidang_id' => null,
                'angkatan_id'     => null,
                'is_aktif'        => 1,
            ]
        );

        $omData = [
            'OM 29' => [
                'angkatan' => 29,
                'members' => [
                    ['Naufal Abdul Razzaq', 'MPR'],
                    ['Nadifa Aulia Putri', 'MPR'],
                    ['Winda Nur Syifa', 'MPR'],
                    ['Rinjani Putri Jeffri', 'MPR'],
                    ['Alifia Azra Dunian', 'MPR'],
                    ['Nadine Marshya S.', 'MPR'],
                    ['Nawab Ahmad Rabbani', 'MPR'],
                    ['Abdul Haris Ardiansyah', 'MPR'],
                    ['Faiq Fadhlul Aziz', 'DH'],
                    ['Muhammad Trisna Wijaya', 'DH'],
                    ['Nazwa Afifa Sahira', 'DH'],
                    ['Andini Syifa', 'DH'],
                    ['Siti Namira', 'SEKBID 1'],
                    ['Nayla Ahadina Rahman', 'SEKBID 1'],
                    ['M.Galaxy Yamilkha febre', 'SEKBID 1'],
                    ['Faisal rahmat', 'SEKBID 1'],
                    ['Neng Siti Yuniasari', 'SEKBID 2'],
                    ['Nico Alvaro Dikara', 'SEKBID 2'],
                    ['Syafrina Rosya', 'SEKBID 2'],
                    ['Sherly Swastika', 'SEKBID 2'],
                    ['Nindi Nurcahaya Nabila', 'SEKBID 3'],
                    ['Esthalinanoviandini', 'SEKBID 3'],
                    ['Ghaniya Falseva Putri Budiarto', 'SEKBID 3'],
                    ['Muhammad Ilham Maulana', 'SEKBID 3'],
                    ['Muhamad Habil Putrawan', 'SEKBID 4'],
                    ['Sabrina Dini Nur Karomah', 'SEKBID 4'],
                    ['Dewi Purwaningsih', 'SEKBID 4'],
                    ['Syakira Leunovi Rizkyani', 'SEKBID 4'],
                    ['Mutia Nurulhikmah', 'SEKBID 5'],
                    ['Lunetta Latisha Adzrallya Nugaraha', 'SEKBID 5'],
                    ['Anisa Putri Aldzakirah', 'SEKBID 5'],
                    ['Muhamad Rafael Febriano', 'SEKBID 5'],
                    ['Tiara aprilia', 'SEKBID 6'],
                    ['Hengkara Laurenchia Darmawan', 'SEKBID 6'],
                    ['Kanya Luckya Khairi', 'SEKBID 6'],
                    ['Alisa Putri', 'SEKBID 6'],
                    ['Berlian Nurul Hikhmah', 'SEKBID 7'],
                    ['Inge Fahzariana', 'SEKBID 7'],
                    ['Sabriya Oktafitrianti Putri', 'SEKBID 7'],
                    ['Luzain Fitria Ramadhanti', 'SEKBID 8'],
                    ['Alisha Futri Nur Oktaviani', 'SEKBID 8'],
                    ['Muhammad Radhidya Ranu', 'SEKBID 8'],
                    ['Humaimah Shabirah', 'SEKBID 8'],
                    ['Jessica Lauren', 'SEKBID 9'],
                    ['Muhammad Ghifari', 'SEKBID 9'],
                    ['Darryl Shaquiele Herniwan', 'SEKBID 9'],
                    ['Marsha Eka Maulidya', 'SEKBID 9'],
                    ['Muhammad Rafsza Kusuma W', 'SEKBID 10'],
                    ['Keyla Kherya Putri', 'SEKBID 10'],
                    ['Fidya alifah irsan', 'SEKBID 10'],
                    ['Mia Mayrlinda Nurhayati', 'SEKBID 10'],
                ],
            ],
            'OM 30' => [
                'angkatan' => 30,
                'members' => [
                    ['Muhamad Fahri Yansyah', 'DH', 'ketum'],
                    ['Cahaya Aghniya Sukmana', 'DH'],
                    ['Cendikia Prananta Ardian', 'DH'],
                    ['M. Fedliansyah Ilham', 'DH'],
                    ['Almira Shaffia', 'DH'],
                    ['Linda Februani', 'DH'],
                    ['Kiran Nanda Malika Putri', 'MPR'],
                    ['Muhamad Rafi Aenal Yakin', 'MPR'],
                    ['Ikhsan Baihaqi', 'MPR'],
                    ['Muhammad Denis', 'MPR'],
                    ['Redina Zaura Nur Hilal', 'MPR'],
                    ['Sena Yasifa Pratiwi', 'MPR'],
                    ['Hilman Nazhir Fikriyana', 'MPR'],
                    ['Muhamad Ezri Fattur Rizki', 'MPR'],
                    ['Muhamad Ezra Fatturrohman', 'MPR'],
                    ['Samuel Sayogo', 'MPR'],
                    ['Annisa Lestari', 'SEKBID 1'],
                    ['Princess Felice Chandra', 'SEKBID 1'],
                    ['Arya Bima', 'SEKBID 1'],
                    ['Purnomo Yoga', 'SEKBID 1'],
                    ['Khalista Naraya Suci', 'SEKBID 1'],
                    ['Halwatussani Khoerunissa', 'SEKBID 2'],
                    ['Balqish Adara', 'SEKBID 2'],
                    ['Chinesya Anggia', 'SEKBID 2'],
                    ['Ridwan Faiz', 'SEKBID 2'],
                    ['Khairi Nizar Setiawan', 'SEKBID 3'],
                    ['Faiz Alin Nuha', 'SEKBID 3'],
                    ['Carvidya Nerlita', 'SEKBID 3'],
                    ['Aurelia Kirana Larasati', 'SEKBID 3'],
                    ['Naufal Abdilah', 'SEKBID 4'],
                    ['Syifa Dwi Anggraini', 'SEKBID 4'],
                    ['Inara Ayudyaputri Aqilla', 'SEKBID 4'],
                    ['Shafa Azzahra Nurprayogo', 'SEKBID 4'],
                    ['Lenka Soulnya Putri', 'SEKBID 5'],
                    ['Risma Oktaviana Dewi', 'SEKBID 5'],
                    ['Muhammad Gerrard Habibie', 'SEKBID 5'],
                    ['Muhamad Virgiawan', 'SEKBID 5'],
                    ['Qirania Alika Cherysta Putri', 'SEKBID 6'],
                    ['Zerlina Pavla De Raynov', 'SEKBID 6'],
                    ['Glenn Felix Dharmawan', 'SEKBID 6'],
                    ['Widi Rizki Pratama Kahar', 'SEKBID 7'],
                    ['Adinda Khairunnisa Aprilliya', 'SEKBID 7'],
                    ['Dyandra Kinanti Hapsari', 'SEKBID 7'],
                    ['Cantika Shifa Dwi Murti', 'SEKBID 7'],
                    ['Faradilla Chairanty R', 'SEKBID 8'],
                    ['Sassy Kirana Sarjono', 'SEKBID 8'],
                    ['Shofia Kamilah Wahyudi', 'SEKBID 8'],
                    ['Nazwa Ramadanisa', 'SEKBID 8'],
                    ['Adinda Felovya', 'SEKBID 9'],
                    ['Oriza Aurelia Orlin', 'SEKBID 9'],
                    ['Muhammad Safa Naufal Fashih', 'SEKBID 9'],
                    ['Siti Ajeng Marufah', 'SEKBID 9'],
                    ['Nada Zalfa Hersya Zahirah', 'SEKBID 9'],
                    ['Najla Riana Azka', 'SEKBID 9'],
                    ['Maulidha Louise Almira', 'SEKBID 9'],
                    ['Anisa Dea Alfiani', 'SEKBID 9'],
                    ['Rafka Athaya Khiry', 'SEKBID 9'],
                    ['Ariel Ford Hastipardji', 'SEKBID 10'],
                    ['Keysha Aprilia Mulya', 'SEKBID 10'],
                    ['Alisha Az-Zahra Suardi', 'SEKBID 10'],
                ],
            ],
            'OM 31' => [
                'angkatan' => 31,
                'members' => [
                    ['Alya Adriana Yusup', 'DH'],
                    ['Muhammad Dzakwan Nur Aqli', 'DH'],
                    ['Meriska Nindya Ardiyanti', 'DH'],
                    ['R.Mohammad Alzhapran Nurul Fahri', 'DH'],
                    ['Aura Anastasia Noer Rahman', 'DH'],
                    ['Raiyya Azzalea Reva', 'DH'],
                    ['Finy Dara', 'MPR'],
                    ['Fahran Rustiawan', 'MPR'],
                    ['Alvin Zidna Faqih', 'MPR'],
                    ['Muhamad Sukma Dirja Wijaya', 'MPR'],
                    ['Nadifah Fakhira Putri Wijaya', 'MPR'],
                    ['Joavent Anthonio Kween Sandjojo', 'MPR'],
                    ['Muhamad Farhan Hermawan', 'MPR'],
                    ['Utari tirta soeyatna', 'MPR'],
                    ['Muhammad dzulfadhli', 'MPR'],
                    ['Fabian Altaf Adam', 'MPR'],
                    ['Zahra rahayu', 'SEKBID 1'],
                    ['Siti Erfina Nurmawati', 'SEKBID 1'],
                    ['khadavi jamaludin tsaqib', 'SEKBID 1'],
                    ['Muhammad basit', 'SEKBID 1'],
                    ["Zivana Qurratu'ain", 'SEKBID 2'],
                    ['Azkayra Nadia Muly', 'SEKBID 2'],
                    ['Muhammad Dido Pratama', 'SEKBID 2'],
                    ['Rafa Azka Nugraha', 'SEKBID 2'],
                    ['Muhammad Fatih', 'SEKBID 3'],
                    ['Rusya Jabr Lahiq', 'SEKBID 3'],
                    ['Diamantina Anjani', 'SEKBID 3'],
                    ['Hafiza Zayaan Khaulatunnisa', 'SEKBID 3'],
                    ['Humaira Aleta Bali Gartika', 'SEKBID 4'],
                    ['Ahmad Altaf Alhafis', 'SEKBID 4'],
                    ['Keona Khanza Kinara', 'SEKBID 4'],
                    ['Angelia Putri Pratiwi Wijaya', 'SEKBID 4'],
                    ['Siti Hazhira Putri', 'SEKBID 5'],
                    ['Wafidah Apriliansasi', 'SEKBID 5'],
                    ['Sofia Anjani', 'SEKBID 5'],
                    ['Alisya Zahwa Nurlatifah', 'SEKBID 5'],
                    ['Fauzan Nurhakim', 'SEKBID 5'],
                    ['Najma Sabia Raharja', 'SEKBID 6'],
                    ['Nadila Asypa Nurzihan', 'SEKBID 6'],
                    ['Aprilia Elfaria Putri', 'SEKBID 6'],
                    ['Paulus Putra Andika', 'SEKBID 6'],
                    ['Naufal Putra Hidayat', 'SEKBID 7'],
                    ['Muhamad Alfi RAmadhan', 'SEKBID 7'],
                    ['Fauzi Aldo Saputra', 'SEKBID 7'],
                    ['Aulia Achjani Zulfa Ferdayanti', 'SEKBID 7'],
                    ['Indhira naya safeeqa', 'SEKBID 8'],
                    ['Muhamad zhibran ramadhan', 'SEKBID 8'],
                    ['Nur Assyfa Tuzzahra', 'SEKBID 8'],
                    ['Muhamad Dzikri Hilmawan', 'SEKBID 8'],
                    ['Muhammad Adil Akbar', 'SEKBID 9'],
                    ['Muhammad Azka Nazhir Ramadhan', 'SEKBID 9'],
                    ['Siti Janeeta Qurrotta A’Yun', 'SEKBID 9'],
                    ['Feliza Mahira Putri', 'SEKBID 9'],
                    ['Naja Soraya Nando', 'SEKBID 9'],
                    ['Nabilah Anis Farhana', 'SEKBID 9'],
                    ['Zhafirah Farras Maida', 'SEKBID 9'],
                    ['Naira Putri Syaripa', 'SEKBID 10'],
                    ['Muhammad Yusuf Abdurrohman Syaeful', 'SEKBID 10'],
                    ['Asahi Matthew Lie', 'SEKBID 10'],
                    ['Muhammad Naufal Hafeezur Rahmaan', 'SEKBID 10'],
                ],
            ],
        ];

        $usedUsernames = ['rizal', 'warga1'];
        $usedEmails = ['rizal@smkwikrama.sch.id', 'warga1@smkwikrama.sch.id'];

        $sbMap = SeksiBidang::pluck('id', 'nomor')->toArray();

        foreach ($omData as $periode => $group) {
            $prefix = strtolower(str_replace(' ', '', $periode));
            $ang = Angkatan::firstOrCreate(['nomor' => (int) $group['angkatan']], ['is_aktif' => true]);

            foreach ($group['members'] as $idx => $item) {
                $nama = trim($item[0]);
                $sekbidRaw = strtoupper(trim($item[1]));
                $customUsername = $item[2] ?? null;

                $jabatanId = $jabSekbid->id;
                $seksiBidangId = null;
                if ($sekbidRaw === 'DH') {
                    $jabatanId = $customUsername === 'ketum' ? $jabKetum->id : $jabDh->id;
                } elseif ($sekbidRaw === 'MPR') {
                    $jabatanId = $jabMpr->id;
                } else {
                    $bidang = (int) preg_replace('/[^0-9]/', '', $sekbidRaw);
                    $seksiBidangId = $sbMap[$bidang] ?? null;
                    $jabatanId = $jabKoor->id;
                }

                if ($customUsername) {
                    $username = $customUsername;
                } else {
                    $slug = Str::slug(Str::words($nama, 2, ''), '');
                    $base = substr($prefix . '_' . ($slug ?: ('user' . ($idx + 1))), 0, 20);
                    $username = $base;
                    $suffix = 2;
                    while (in_array($username, $usedUsernames, true)) {
                        $username = substr($base, 0, 17) . $suffix;
                        $suffix++;
                    }
                }
                $usedUsernames[] = $username;

                $emailLocal = Str::slug(str_replace(['’', "'", '.'], '', $nama), '') ?: $username;
                $email = $emailLocal . '@smkwikrama.sch.id';
                $emailSuffix = 2;
                while (in_array($email, $usedEmails, true)) {
                    $email = $emailLocal . $emailSuffix . '@smkwikrama.sch.id';
                    $emailSuffix++;
                }
                $usedEmails[] = $email;

                User::updateOrCreate(
                    ['username' => $username],
                    [
                        'name'            => $nama,
                        'email'           => $email,
                        'password'        => $password,
                        'jabatan_id'      => $jabatanId,
                        'seksi_bidang_id' => $seksiBidangId,
                        'angkatan_id'     => $ang->id,
                        'is_aktif'        => 1,
                    ]
                );
            }
        }
    }
}
