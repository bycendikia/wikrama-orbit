<?php

namespace Database\Seeders;

use App\Models\GdsSetting;
use App\Models\PembimbingSiswa;
use App\Models\Rayon;
use App\Models\User;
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
            GdsSetting::setValue('jam_masuk_selasa', '06:00');
            GdsSetting::setValue('jam_masuk_reguler', '06:07');
        }

        if (Rayon::count() === 0) {
            foreach (User::wikramaRayons() as $rName) {
                $ps = PembimbingSiswa::firstOrCreate(
                    ['nama' => 'PS ' . $rName],
                    ['no_wa' => '6281200000000']
                );
                Rayon::firstOrCreate(['nama' => $rName], ['pembimbing_siswa_id' => $ps->id]);
            }
        }
    }

    public function run(): void
    {
        self::ensureDefaults();
    }
}
