<?php

namespace Tests\Feature;

use App\Models\KegiatanOsis;
use App\Models\Keuangan;
use App\Models\LiveEvent;
use App\Models\LiveEventOption;
use App\Models\LiveEventVote;
use App\Models\PelanggaranGds;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PsasRubricTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role, bool $aktif = true, string $username = ''): User
    {
        $uname = $username ?: ($role . '_' . uniqid());

        return User::create([
            'name'     => ucfirst($role) . ' Test',
            'email'    => $uname . '@smkwikrama.sch.id',
            'username' => $uname,
            'password' => Hash::make('password123'),
            'role'     => $role,
            'jabatan'  => ucfirst($role),
            'bidang'   => $role === 'koordinator_bidang' ? 1 : 0,
            'is_aktif' => $aktif ? 1 : 0,
        ]);
    }

    public function test_role_middleware_enforces_multi_role_access(): void
    {
        $warga   = $this->createUser('warga');
        $korbid  = $this->createUser('koordinator_bidang');
        $dh      = $this->createUser('dewan_harian');
        $inaktif = $this->createUser('dewan_harian', false);

        // Warga cannot access pengurus-only routes
        $this->actingAs($warga)->get('/dashboard')->assertStatus(403);
        $this->actingAs($warga)->get('/keuangan')->assertStatus(403);
        $this->actingAs($warga)->get('/monitoring')->assertStatus(403);
        $this->actingAs($warga)->get('/piket/pelanggaran')->assertStatus(403);

        // Koordinator Bidang can access dashboard & pelanggaran, but NOT keuangan
        $this->actingAs($korbid)->get('/dashboard')->assertStatus(200);
        $this->actingAs($korbid)->get('/piket/pelanggaran')->assertStatus(200);
        $this->actingAs($korbid)->get('/keuangan')->assertStatus(403);

        // Dewan Harian can access keuangan, but NOT permanent delete member (pembina/DP only)
        $this->actingAs($dh)->get('/keuangan')->assertStatus(200);
        $this->actingAs($dh)->delete('/monitoring/' . $korbid->id)->assertStatus(403);

        // Inactive user is logged out and redirected to login
        $this->actingAs($inaktif)->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_eloquent_relations_and_foreign_keys_work_properly(): void
    {
        $kegiatan = KegiatanOsis::create([
            'title'            => 'Classmeeting Semester Ganjil',
            'penanggung_jawab' => 'Sekbid 4',
            'kategori'         => 'Program Kerja',
            'target_selesai'   => now()->addDays(5),
            'status'           => 0,
            'catatan_evaluasi' => 'Persiapan lomba antar kelas sudah mencapai tahap akhir.',
        ]);

        $keuangan = Keuangan::create([
            'kegiatan_id'    => $kegiatan->id,
            'judul_kegiatan' => 'Hadiah Classmeeting',
            'jenis'          => 'pengeluaran',
            'kategori'       => 'Perlengkapan',
            'jumlah'         => 250000,
            'keterangan'     => 'Pembelian piala dan sertifikat',
            'dicatat_oleh'   => 'Bendahara Umum',
        ]);

        // Test eager loading with column restriction
        $loadedKeuangan = Keuangan::with('kegiatan:id,title')->findOrFail($keuangan->id);
        $this->assertNotNull($loadedKeuangan->kegiatan);
        $this->assertSame('Classmeeting Semester Ganjil', $loadedKeuangan->kegiatan->title);

        // Deleting parent activity sets keuangan.kegiatan_id to null (nullOnDelete)
        $kegiatan->delete();
        $this->assertNull($keuangan->fresh()->kegiatan_id);
    }

    public function test_voting_uses_transaction_and_trigger_to_sync_two_tables(): void
    {
        $voter = $this->createUser('warga', true, 'voter1');

        $event = LiveEvent::create([
            'judul'       => 'Pemilihan Ketua OSIS 2026',
            'deskripsi'   => 'Voting resmi',
            'jenis'       => 'pemilu',
            'status'      => 'berlangsung',
            'dibuat_oleh' => 'Pembina',
        ]);

        $option1 = LiveEventOption::create([
            'live_event_id' => $event->id,
            'nama_kandidat' => 'Kandidat A',
            'jumlah_suara'  => 0,
        ]);

        $option2 = LiveEventOption::create([
            'live_event_id' => $event->id,
            'nama_kandidat' => 'Kandidat B',
            'jumlah_suara'  => 0,
        ]);

        // Cast vote -> inserts LiveEventVote, SQL trigger increments option1.jumlah_suara
        $this->actingAs($voter)
            ->post("/live-events/{$event->id}/vote", ['option_id' => $option1->id])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('live_event_votes', [
            'live_event_id'  => $event->id,
            'option_id'      => $option1->id,
            'voter_username' => 'voter1',
        ]);
        $this->assertSame(1, (int) $option1->fresh()->jumlah_suara);
        $this->assertSame(0, (int) $option2->fresh()->jumlah_suara);

        // Second vote by same user is blocked and count stays 1
        $this->actingAs($voter)
            ->post("/live-events/{$event->id}/vote", ['option_id' => $option2->id])
            ->assertSessionHas('error');

        $this->assertSame(1, (int) $option1->fresh()->jumlah_suara);
        $this->assertSame(0, (int) $option2->fresh()->jumlah_suara);

        // Cascade delete removes options and votes
        $event->delete();
        $this->assertDatabaseCount('live_event_options', 0);
        $this->assertDatabaseCount('live_event_votes', 0);
    }

    public function test_export_excel_pdf_and_charts_datatables_render(): void
    {
        $dh = $this->createUser('dewan_harian');

        Keuangan::create([
            'kegiatan_id'    => null,
            'judul_kegiatan' => 'Kas Bulanan',
            'jenis'          => 'pemasukan',
            'kategori'       => 'Iuran Kas',
            'jumlah'         => 100000,
            'keterangan'     => 'Iuran rutin',
            'dicatat_oleh'   => $dh->name,
        ]);

        PelanggaranGds::create([
            'tanggal'           => now()->toDateString(),
            'jam'               => '07:10:00',
            'nama_siswa'        => 'Siswa Uji',
            'kelas'             => 'XI PPLG 1',
            'jurusan'           => 'RPL',
            'jenis_pelanggaran' => 'Terlambat Masuk',
            'tingkat_keparahan' => 'ringan',
            'dicatat_oleh'      => $dh->name,
        ]);

        // Export Excel & PDF (Keuangan)
        $excelRes = $this->actingAs($dh)->get('/keuangan/export-excel');
        $excelRes->assertStatus(200);
        $this->assertStringContainsString('.xlsx', (string) $excelRes->headers->get('content-disposition'));

        $pdfRes = $this->actingAs($dh)->get('/keuangan/export-pdf');
        $pdfRes->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('content-type'));

        // Export Excel & PDF (Pelanggaran)
        $this->actingAs($dh)->get('/piket/pelanggaran/export-excel')->assertStatus(200);
        $this->actingAs($dh)->get('/piket/pelanggaran/export-pdf')->assertStatus(200);

        // Views contain Chart.js and DataTables
        $this->actingAs($dh)->get('/dashboard')->assertStatus(200)->assertSee('prokerKanbanChart');
        $this->actingAs($dh)->get('/keuangan')->assertStatus(200)->assertSee('keuanganFlowChart');
        $this->actingAs($dh)->get('/piket/pelanggaran')->assertStatus(200)->assertSee('pelanggaranTable')->assertSee('pelanggaranSeverityChart');
        $this->actingAs($dh)->get('/monitoring')->assertStatus(200)->assertSee('monitoringTable');
    }
}
