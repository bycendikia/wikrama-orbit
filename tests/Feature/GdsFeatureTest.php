<?php

namespace Tests\Feature;

use App\Models\GdsRayon;
use App\Models\GdsSetting;
use App\Models\GdsStudent;
use App\Models\PelanggaranGds;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class GdsFeatureTest extends TestCase
{
    use RefreshDatabase;

    private function createPengurus(): User
    {
        return User::create([
            'name' => 'Petugas OSIS Test',
            'email' => 'osis_' . uniqid() . '@smkwikrama.sch.id',
            'username' => 'osis_' . uniqid(),
            'password' => Hash::make('password123'),
            'role' => 'koordinator_bidang',
            'jabatan' => 'Koordinator GDS',
            'bidang' => 1,
            'is_aktif' => 1,
        ]);
    }

    public function test_piket_osis_autocomplete_quick_add_and_multi_violation_store(): void
    {
        $user = $this->createPengurus();

        $this->actingAs($user)
            ->get('/piket/pelanggaran?mode=piket')
            ->assertStatus(200)
            ->assertSee('Mode Piket OSIS');

        // Quick-add student
        $res = $this->actingAs($user)->postJson('/piket/pelanggaran/students/quick-add', [
            'nis' => '12309999',
            'nama' => 'Budi Santoso',
            'jk' => 'L',
            'rombel' => 'PPLG X-1',
            'rayon_nama' => 'Tajur 1',
        ]);
        $res->assertStatus(201)->assertJsonPath('student.nis', '12309999');

        // Autocomplete search
        $this->actingAs($user)
            ->getJson('/piket/pelanggaran/students/search?q=12309999')
            ->assertStatus(200)
            ->assertJsonFragment(['nama' => 'Budi Santoso']);

        $student = GdsStudent::where('nis', '12309999')->firstOrFail();

        // Store multi-select violation with late minutes
        $this->actingAs($user)->post('/piket/pelanggaran', [
            'student_id' => $student->id,
            'nis' => $student->nis,
            'nama_siswa' => $student->nama,
            'rombel' => $student->rombel,
            'rayon' => $student->rayon_nama,
            'petugas_osis' => 'Zaki OSIS',
            'jenis_pelanggaran' => ['Terlambat Masuk Gerbang', 'Tanpa Name Tag'],
            'menit_keterlambatan' => 15,
            'keterangan_tambahan' => 'Ban bocor',
        ])->assertRedirect('/piket/pelanggaran?mode=piket');

        $this->assertDatabaseHas('pelanggaran_gds', [
            'nis' => '12309999',
            'nama_siswa' => 'Budi Santoso',
            'menit_keterlambatan' => 15,
            'status' => 'Menunggu',
        ]);
    }

    public function test_kesiswaan_pin_gate_follow_up_and_exports(): void
    {
        $user = $this->createPengurus();

        // Wrong PIN
        $this->actingAs($user)
            ->post('/piket/pelanggaran/verify-pin', ['pin' => '9999'])
            ->assertRedirect('/piket/pelanggaran?mode=kesiswaan');
        $this->assertFalse((bool) session('gds_kesiswaan_unlocked'));

        // Correct default PIN 1234
        $this->actingAs($user)
            ->post('/piket/pelanggaran/verify-pin', ['pin' => '1234'])
            ->assertRedirect('/piket/pelanggaran?mode=kesiswaan');

        $violation = PelanggaranGds::create([
            'tanggal' => now()->toDateString(),
            'jam' => '07:10:00',
            'nama_siswa' => 'Siti Aisyah',
            'kelas' => 'DKV X-1',
            'rombel' => 'DKV X-1',
            'rayon' => 'Sukasari 1',
            'kategori' => 'Kelengkapan Atribut Seragam',
            'jenis_pelanggaran' => 'Tanpa Dasi Wikrama',
            'menit_keterlambatan' => 0,
            'tingkat_keparahan' => 'ringan',
            'dicatat_oleh' => 'Petugas OSIS Test',
            'status' => 'Menunggu',
        ]);

        // Update status pembinaan
        $this->actingAs($user)->patch('/piket/pelanggaran/' . $violation->id . '/status', [
            'status' => 'Dalam Pembinaan',
            'catatan_kesiswaan' => 'Sudah dipanggil PS Sukasari 1',
        ])->assertRedirect();

        $this->assertDatabaseHas('pelanggaran_gds', [
            'id' => $violation->id,
            'status' => 'Dalam Pembinaan',
            'catatan_kesiswaan' => 'Sudah dipanggil PS Sukasari 1',
        ]);

        // Excel, PDF, and Print routes
        $this->actingAs($user)->get('/piket/pelanggaran/export-excel?periode=hari_ini')->assertStatus(200);
        $this->actingAs($user)->get('/piket/pelanggaran/export-pdf')->assertStatus(200);
        $this->actingAs($user)->get('/piket/pelanggaran/print')->assertStatus(200)->assertSee('FORM GDS-01');
    }

    public function test_students_csv_import_rayon_update_and_settings(): void
    {
        $user = $this->createPengurus();
        $this->actingAs($user)->get('/piket/pelanggaran')->assertStatus(200);

        // Template CSV
        $this->actingAs($user)
            ->get('/piket/pelanggaran/students/template-csv')
            ->assertStatus(200);

        // Import CSV
        $csvContent = "NIS,Nama,JK,Rombel,Rayon\n12309888,Dewi Lestari,P,PPLG XI-1,Sukasari 1\n";
        $file = UploadedFile::fake()->createWithContent('siswa.csv', $csvContent);

        $this->actingAs($user)
            ->post('/piket/pelanggaran/students/import-csv', ['csv_file' => $file])
            ->assertRedirect('/piket/pelanggaran?mode=kesiswaan&tab=siswa');

        $this->assertDatabaseHas('gds_students', ['nis' => '12309888', 'nama' => 'Dewi Lestari']);

        // Update rayon PS contact
        $rayon = GdsRayon::firstOrFail();
        $this->actingAs($user)->put('/piket/pelanggaran/rayons/' . $rayon->id, [
            'pembimbing_siswa' => 'Ibu Yeni PS',
            'no_wa_pembimbing' => '081234567890',
        ])->assertRedirect('/piket/pelanggaran?mode=kesiswaan&tab=siswa');

        $this->assertDatabaseHas('gds_rayons', [
            'id' => $rayon->id,
            'pembimbing_siswa' => 'Ibu Yeni PS',
            'no_wa_pembimbing' => '6281234567890',
        ]);

        // Update settings (jam_masuk + PIN)
        $this->actingAs($user)->post('/piket/pelanggaran/settings', [
            'jam_masuk' => '06:45',
            'old_pin' => '1234',
            'new_pin' => '5678',
            'new_pin_confirmation' => '5678',
        ])->assertRedirect('/piket/pelanggaran?mode=kesiswaan&tab=pengaturan');

        $this->assertSame('06:45', GdsSetting::getValue('jam_masuk'));
        $this->assertTrue(GdsSetting::verifyPin('5678'));
    }

    public function test_sekbid_5_can_crud_piket_schedule_while_other_sekbid_cannot(): void
    {
        $sekbid5 = User::create([
            'name' => 'Pengurus Sekbid 5',
            'email' => 'sekbid5_' . uniqid() . '@smkwikrama.sch.id',
            'username' => 'sekbid5_' . uniqid(),
            'password' => Hash::make('password123'),
            'role' => 'koordinator_bidang',
            'jabatan' => 'Sekbid 5',
            'bidang' => 5,
            'is_aktif' => 1,
        ]);

        $sekbid1 = User::create([
            'name' => 'Pengurus Sekbid 1',
            'email' => 'sekbid1_' . uniqid() . '@smkwikrama.sch.id',
            'username' => 'sekbid1_' . uniqid(),
            'password' => Hash::make('password123'),
            'role' => 'koordinator_bidang',
            'jabatan' => 'Sekbid 1',
            'bidang' => 1,
            'is_aktif' => 1,
        ]);

        // Sekbid 1 cannot create/update/delete jadwal piket
        $this->actingAs($sekbid1)->post('/piket', [
            'tanggal' => now()->toDateString(),
            'nama_petugas' => 'Test Petugas',
            'shift' => 'Pagi',
        ])->assertStatus(403);

        // Sekbid 5 can create, update, and delete jadwal piket
        $this->actingAs($sekbid5)->get('/piket')->assertStatus(200)->assertSee('Tambah Jadwal');

        $this->actingAs($sekbid5)->post('/piket', [
            'tanggal' => now()->toDateString(),
            'nama_petugas' => 'Siti Hazhira Putri',
            'jabatan_petugas' => 'Sekbid 5',
            'bidang_petugas' => 5,
            'shift' => 'Pagi',
            'jobdesk' => 'Tas',
            'penempatan' => 'Depan',
        ])->assertRedirect();

        $jadwal = \App\Models\PiketGds::where('nama_petugas', 'Siti Hazhira Putri')->firstOrFail();

        $this->actingAs($sekbid5)->put('/piket/' . $jadwal->id, [
            'tanggal' => now()->toDateString(),
            'nama_petugas' => 'Siti Hazhira Putri',
            'jabatan_petugas' => 'Sekbid 5',
            'bidang_petugas' => 5,
            'shift' => 'Pagi',
            'jobdesk' => 'Pengawas Tas',
            'penempatan' => 'Belakang',
        ])->assertRedirect();

        $this->assertDatabaseHas('piket_gds', [
            'id' => $jadwal->id,
            'jobdesk' => 'Pengawas Tas',
            'penempatan' => 'Belakang',
        ]);

        $this->actingAs($sekbid5)->delete('/piket/' . $jadwal->id)->assertRedirect();
        $this->assertDatabaseMissing('piket_gds', ['id' => $jadwal->id]);

        // Sekbid 2 can also manage jadwal piket
        $sekbid2 = User::create([
            'name' => 'Pengurus Sekbid 2',
            'email' => 'sekbid2_' . uniqid() . '@smkwikrama.sch.id',
            'username' => 'sekbid2_' . uniqid(),
            'password' => Hash::make('password123'),
            'role' => 'koordinator_bidang',
            'jabatan' => 'Sekbid 2',
            'bidang' => 2,
            'is_aktif' => 1,
        ]);

        $this->actingAs($sekbid2)->get('/piket')->assertStatus(200)->assertSee('Tambah Jadwal');
        $this->actingAs($sekbid2)->post('/piket', [
            'tanggal' => now()->toDateString(),
            'nama_petugas' => 'Zivana Qurratuain',
            'jabatan_petugas' => 'Sekbid 2',
            'bidang_petugas' => 2,
            'shift' => 'Pagi',
        ])->assertRedirect();
        $this->assertDatabaseHas('piket_gds', ['nama_petugas' => 'Zivana Qurratuain']);
    }
}
