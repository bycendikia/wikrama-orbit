<?php

namespace Database\Seeders;

use App\Models\Angkatan;
use App\Models\Jabatan;
use App\Models\Jurusan;
use App\Models\PembimbingSiswa;
use App\Models\Rayon;
use App\Models\Rombel;
use App\Models\SeksiBidang;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class WikramaRevisionSeeder extends Seeder
{
    public function run(): void
    {
        SeksiBidang::ensureDefaults();
        GdsSeeder::ensureDefaults();

        $pw = Hash::make('password123');
        $sbMap = SeksiBidang::pluck('id', 'nomor')->toArray();

        $jabatans = [
            'pembina'            => Jabatan::firstOrCreate(['kode' => 'pembina'], ['nama' => 'Pembina OSIS', 'kelompok' => 'pembina']),
            'dewan_penasihat'    => Jabatan::firstOrCreate(['kode' => 'dewan_penasihat'], ['nama' => 'Dewan Penasihat', 'kelompok' => 'dewan_penasihat']),
            'ketua_umum'         => Jabatan::firstOrCreate(['kode' => 'ketua_umum'], ['nama' => 'Ketua Umum', 'kelompok' => 'dewan_harian']),
            'ketua_1'            => Jabatan::firstOrCreate(['kode' => 'ketua_1'], ['nama' => 'Ketua 1', 'kelompok' => 'dewan_harian']),
            'ketua_2'            => Jabatan::firstOrCreate(['kode' => 'ketua_2'], ['nama' => 'Ketua 2', 'kelompok' => 'dewan_harian']),
            'bendahara_umum'     => Jabatan::firstOrCreate(['kode' => 'bendahara_umum'], ['nama' => 'Bendahara Umum', 'kelompok' => 'dewan_harian']),
            'bendahara_1'        => Jabatan::firstOrCreate(['kode' => 'bendahara_1'], ['nama' => 'Bendahara 1', 'kelompok' => 'dewan_harian']),
            'bendahara_2'        => Jabatan::firstOrCreate(['kode' => 'bendahara_2'], ['nama' => 'Bendahara 2', 'kelompok' => 'dewan_harian']),
            'sekretaris_umum'    => Jabatan::firstOrCreate(['kode' => 'sekretaris_umum'], ['nama' => 'Sekretaris Umum', 'kelompok' => 'dewan_harian']),
            'sekretaris_1'       => Jabatan::firstOrCreate(['kode' => 'sekretaris_1'], ['nama' => 'Sekretaris 1', 'kelompok' => 'dewan_harian']),
            'sekretaris_2'       => Jabatan::firstOrCreate(['kode' => 'sekretaris_2'], ['nama' => 'Sekretaris 2', 'kelompok' => 'dewan_harian']),
            'ketua_mpr'          => Jabatan::firstOrCreate(['kode' => 'ketua_mpr'], ['nama' => 'Ketua MPR', 'kelompok' => 'mpr']),
            'anggota_mpr'        => Jabatan::firstOrCreate(['kode' => 'anggota_mpr'], ['nama' => 'Anggota MPR', 'kelompok' => 'mpr']),
            'koordinator_bidang' => Jabatan::firstOrCreate(['kode' => 'koordinator_bidang'], ['nama' => 'Koordinator Bidang', 'kelompok' => 'koordinator_bidang']),
            'anggota_sekbid'     => Jabatan::firstOrCreate(['kode' => 'anggota_sekbid'], ['nama' => 'Anggota Seksi Bidang', 'kelompok' => 'anggota_sekbid']),
            'warga'              => Jabatan::firstOrCreate(['kode' => 'warga'], ['nama' => 'Warga Wikrama', 'kelompok' => 'warga']),
        ];

        $ang31 = Angkatan::firstOrCreate(['nomor' => 31], ['is_aktif' => true]);

        $jurusans = [
            'PPLG' => Jurusan::firstOrCreate(['kode' => 'PPLG'], ['nama' => 'Pengembangan Perangkat Lunak dan Gim']),
            'TJKT' => Jurusan::firstOrCreate(['kode' => 'TJKT'], ['nama' => 'Teknik Jaringan Komputer dan Telekomunikasi']),
            'DKV'  => Jurusan::firstOrCreate(['kode' => 'DKV'], ['nama' => 'Desain Komunikasi Visual']),
            'PMN'  => Jurusan::firstOrCreate(['kode' => 'PMN'], ['nama' => 'Pemasaran']),
            'MPLB' => Jurusan::firstOrCreate(['kode' => 'MPLB'], ['nama' => 'Manajemen Perkantoran dan Layanan Bisnis']),
            'HTL'  => Jurusan::firstOrCreate(['kode' => 'HTL'], ['nama' => 'Perhotelan']),
        ];

        $accounts = [
            ['username' => 'rizal',      'name' => 'Pak Rizal',              'jk' => 'L', 'jabatan' => 'pembina',            'bidang' => 0, 'nis' => null,     'rombel' => null,           'jur' => null,   'tingkat' => null,  'rayon' => null],
            ['username' => 'penasihat1', 'name' => 'Dewan Penasihat 1',      'jk' => 'L', 'jabatan' => 'dewan_penasihat',    'bidang' => 0, 'nis' => '122001', 'rombel' => 'PPLG XII-1',   'jur' => 'PPLG', 'tingkat' => 'XII', 'rayon' => 'Cibedug 1'],
            ['username' => 'mpr1',       'name' => 'Ketua MPR Wikrama',      'jk' => 'L', 'jabatan' => 'ketua_mpr',          'bidang' => 0, 'nis' => '123010', 'rombel' => 'TJKT XII-2',   'jur' => 'TJKT', 'tingkat' => 'XII', 'rayon' => 'Cicurug 1'],
            ['username' => 'ketum',      'name' => 'Cendikia Ketua Umum',    'jk' => 'L', 'jabatan' => 'ketua_umum',         'bidang' => 0, 'nis' => '124082', 'rombel' => 'PPLG XI-3',    'jur' => 'PPLG', 'tingkat' => 'XI',  'rayon' => 'Wikrama 1'],
            ['username' => 'ketua1',     'name' => 'Ketua 1 OSIS',           'jk' => 'L', 'jabatan' => 'ketua_1',            'bidang' => 0, 'nis' => '124083', 'rombel' => 'DKV XI-1',     'jur' => 'DKV',  'tingkat' => 'XI',  'rayon' => 'Tajur 1'],
            ['username' => 'ketua2',     'name' => 'Ketua 2 OSIS',           'jk' => 'L', 'jabatan' => 'ketua_2',            'bidang' => 0, 'nis' => '124084', 'rombel' => 'PPLG XI-2',    'jur' => 'PPLG', 'tingkat' => 'XI',  'rayon' => 'Cisarua 1'],
            ['username' => 'bendum',     'name' => 'Bendahara Umum OSIS',    'jk' => 'P', 'jabatan' => 'bendahara_umum',     'bidang' => 0, 'nis' => '124085', 'rombel' => 'PMN XI-1',     'jur' => 'PMN',  'tingkat' => 'XI',  'rayon' => 'Ciawi 1'],
            ['username' => 'sekum',      'name' => 'Sekretaris Umum OSIS',   'jk' => 'P', 'jabatan' => 'sekretaris_umum',    'bidang' => 0, 'nis' => '124086', 'rombel' => 'MPLB XI-1',    'jur' => 'MPLB', 'tingkat' => 'XI',  'rayon' => 'Sukasari 1'],
            ['username' => 'sek1',       'name' => 'Sekretaris 1 OSIS',      'jk' => 'P', 'jabatan' => 'sekretaris_1',       'bidang' => 0, 'nis' => '124087', 'rombel' => 'MPLB XI-2',    'jur' => 'MPLB', 'tingkat' => 'XI',  'rayon' => 'Sukasari 2'],
            ['username' => 'sekbid2',    'name' => 'Koordinator Sekbid 2',   'jk' => 'L', 'jabatan' => 'koordinator_bidang', 'bidang' => 2, 'nis' => '124092', 'rombel' => 'PPLG XI-4',    'jur' => 'PPLG', 'tingkat' => 'XI',  'rayon' => 'Cicurug 2'],
            ['username' => 'sekbid5',    'name' => 'Koordinator Sekbid 5',   'jk' => 'L', 'jabatan' => 'koordinator_bidang', 'bidang' => 5, 'nis' => '124095', 'rombel' => 'HTL XI-1',     'jur' => 'HTL',  'tingkat' => 'XI',  'rayon' => 'Cibedug 2'],
            ['username' => 'anggota1',   'name' => 'Anggota Sekbid 1',       'jk' => 'L', 'jabatan' => 'anggota_sekbid',     'bidang' => 1, 'nis' => '125001', 'rombel' => 'PPLG X-1',     'jur' => 'PPLG', 'tingkat' => 'X',   'rayon' => 'Wikrama 2'],
            ['username' => 'warga1',     'name' => 'Siswa Warga Wikrama',    'jk' => 'L', 'jabatan' => 'warga',              'bidang' => 0, 'nis' => '125100', 'rombel' => 'PPLG X-2',     'jur' => 'PPLG', 'tingkat' => 'X',   'rayon' => 'Tajur 2'],
        ];

        foreach ($accounts as $acc) {
            $rombelId = null;
            if ($acc['rombel'] && $acc['jur']) {
                $rombelId = Rombel::firstOrCreate(
                    ['nama' => $acc['rombel']],
                    ['tingkat' => $acc['tingkat'] ?? 'XI', 'jurusan_id' => $jurusans[$acc['jur']]->id]
                )->id;
            }

            $rayonId = null;
            if ($acc['rayon']) {
                $ps = PembimbingSiswa::firstOrCreate(['nama' => 'PS ' . $acc['rayon']], ['no_wa' => '6281200000000']);
                $rayonId = Rayon::firstOrCreate(['nama' => $acc['rayon']], ['pembimbing_siswa_id' => $ps->id])->id;
            }

            User::updateOrCreate(
                ['username' => $acc['username']],
                [
                    'name'            => $acc['name'],
                    'email'           => $acc['username'] . '@smkwikrama.sch.id',
                    'password'        => $pw,
                    'jenis_kelamin'   => $acc['jk'],
                    'jabatan_id'      => $jabatans[$acc['jabatan']]->id,
                    'seksi_bidang_id' => $acc['bidang'] > 0 ? ($sbMap[$acc['bidang']] ?? null) : null,
                    'angkatan_id'     => in_array($acc['jabatan'], ['pembina', 'warga'], true) ? null : $ang31->id,
                    'rombel_id'       => $rombelId,
                    'rayon_id'        => $rayonId,
                    'nis'             => $acc['nis'],
                    'is_aktif'        => 1,
                ]
            );
        }
    }
}
