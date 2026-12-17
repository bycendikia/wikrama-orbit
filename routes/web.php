<?php

use App\Http\Controllers\AbsensiGdsController;
use App\Http\Controllers\AspirasiController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\KegiatanController;
use App\Http\Controllers\KeuanganController;
use App\Http\Controllers\LiveEventController;
use App\Http\Controllers\MasterDataController;
use App\Http\Controllers\MonitoringController;
use App\Http\Controllers\OrganisasiController;
use App\Http\Controllers\PelanggaranGdsController;
use App\Http\Controllers\PiketController;
use App\Http\Controllers\PreviewUiController;
use Illuminate\Support\Facades\Route;

// Public routes

Route::get('/', function () {
    \App\Models\SeksiBidang::ensureDefaults();
    $sekbids = \App\Models\SeksiBidang::orderBy('nomor')->get();
    $liveEvents = \App\Models\LiveEvent::with('seksiBidang')
        ->withCount(['rundowns', 'bagans'])
        ->orderByRaw("CASE status WHEN 'berlangsung' THEN 1 WHEN 'akan_datang' THEN 2 ELSE 3 END")
        ->orderBy('mulai_at', 'asc')
        ->orderBy('created_at', 'desc')
        ->get();

    return view('welcome', compact('sekbids', 'liveEvents'));
});

if (app()->environment('local')) {
    // Inisialisasi & Seeding Database (Aman: hanya berjalan jika users masih kosong)
    Route::get('/init-db', function () {
        if (\App\Models\User::count() > 0) {
            return redirect('/login')->with('success', 'Database sudah berisi data pengurus! Silakan langsung login.');
        }
        \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
        \Illuminate\Support\Facades\Artisan::call('db:seed', ['--force' => true]);
        return redirect('/login')->with('success', 'Database berhasil di-seed (28 akun pengurus siap)! Silakan login.');
    });
}

// Auth
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register']);

// Organisasi (public)
Route::get('/organisasi', [OrganisasiController::class, 'index'])->name('organisasi');
Route::get('/organisasi/sekbid/{nomor}', [OrganisasiController::class, 'sekbid'])->name('sekbid.show');
Route::patch('/organisasi/sekbid/{nomor}', [OrganisasiController::class, 'updateSekbid'])->middleware('auth')->name('sekbid.update');

// Aspirasi (list public)
Route::get('/aspirasi', [AspirasiController::class, 'index'])->name('aspirasi.index');

// Live Events (create, delete, & kelola daftar admin: Pembina + Ketua Umum, Ketua 1, Ketua 2)
Route::middleware(['auth', 'role:pembina,dewan_harian'])->group(function () {
    Route::get('/live-events/create', [LiveEventController::class, 'create'])->name('live-events.create');
    Route::post('/live-events', [LiveEventController::class, 'store'])->name('live-events.store');
    Route::patch('/live-events/{id}/admins', [LiveEventController::class, 'syncAdmins'])->name('live-events.admins.sync');
    Route::delete('/live-events/{id}', [LiveEventController::class, 'destroy'])->name('live-events.destroy');
});

// Live Events (kelola rundown, bagan, & detail per-event: Pembina/Ketua ATAU Admin Panitia Event yang ditunjuk)
Route::middleware(['auth', 'role:pembina,dewan_harian,mpr,koordinator_bidang,anggota_sekbid,sekbid'])->group(function () {
    Route::patch('/live-events/{id}', [LiveEventController::class, 'update'])->name('live-events.update');
    Route::post('/live-events/{id}/rundown', [LiveEventController::class, 'storeRundown'])->name('live-events.rundown.store');
    Route::delete('/live-events/{id}/rundown/{rundownId}', [LiveEventController::class, 'destroyRundown'])->name('live-events.rundown.destroy');
    Route::post('/live-events/{id}/bagan', [LiveEventController::class, 'storeBagan'])->name('live-events.bagan.store');
    Route::post('/live-events/{id}/bagan/generate', [LiveEventController::class, 'generateBagan'])->name('live-events.bagan.generate');
    Route::post('/live-events/{id}/bagan/sync-groups', [LiveEventController::class, 'syncBaganGroups'])->name('live-events.bagan.sync-groups');
    Route::post('/live-events/{id}/bagan/next-swiss', [LiveEventController::class, 'nextSwissRound'])->name('live-events.bagan.next-swiss');
    Route::delete('/live-events/{id}/bagan/reset', [LiveEventController::class, 'resetBagan'])->name('live-events.bagan.reset');
    Route::patch('/live-events/{id}/bagan/{baganId}', [LiveEventController::class, 'updateBagan'])->name('live-events.bagan.update');
    Route::delete('/live-events/{id}/bagan/{baganId}', [LiveEventController::class, 'destroyBagan'])->name('live-events.bagan.destroy');
});

Route::get('/live-events', [LiveEventController::class, 'index'])->name('live-events.index');
Route::get('/live-events/{id}', [LiveEventController::class, 'show'])->name('live-events.show');

if (app()->environment('local')) {
    // Temporary Figma preview routes (local only)
    Route::get('/preview-ui', [PreviewUiController::class, 'index'])->name('preview.index');
    Route::get('/preview-ui/dashboard', [PreviewUiController::class, 'dashboard'])->name('preview.dashboard');
    Route::get('/preview-ui/monitoring', [PreviewUiController::class, 'monitoring'])->name('preview.monitoring');
    Route::get('/preview-ui/pelanggaran', [PreviewUiController::class, 'pelanggaran'])->name('preview.pelanggaran');
    Route::get('/preview-ui/absensi', [PreviewUiController::class, 'absensi'])->name('preview.absensi');
    Route::get('/preview-ui/piket', [PreviewUiController::class, 'piket'])->name('preview.piket');
    Route::get('/preview-ui/keuangan', [PreviewUiController::class, 'keuangan'])->name('preview.keuangan');
}

// Authenticated routes

Route::middleware('auth')->group(function () {

    Route::get('/home', [HomeController::class, 'index'])->name('home');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/change-password', [AuthController::class, 'showChangePassword'])->name('change-password');
    Route::post('/change-password', [AuthController::class, 'updatePassword']);

    // Aspirasi (semua user login termasuk warga bisa mengirim)
    Route::post('/aspirasi', [AspirasiController::class, 'store'])->name('aspirasi.store');

    // Live Events voting (semua user login bisa memilih)
    Route::post('/live-events/{id}/vote', [LiveEventController::class, 'vote'])->name('live-events.vote');

    // Pengurus organization routes (all non-warga active roles)
    Route::middleware('role:pembina,dewan_penasihat,mpr,dewan_harian,koordinator_bidang,anggota_sekbid,sekbid')->group(function () {
        // Jadwal Piket Saya (pengurus terjadwal)
        Route::get('/piket/my-schedule', [PiketController::class, 'mySchedule'])->name('piket.mine');
        // Dashboard / Kegiatan OSIS
        Route::get('/dashboard', [KegiatanController::class, 'index'])->name('dashboard');
        Route::post('/dashboard', [KegiatanController::class, 'store']);
        Route::get('/dashboard/{id}/edit', [KegiatanController::class, 'edit'])->name('kegiatan.edit');
        Route::put('/dashboard/{id}', [KegiatanController::class, 'update'])->name('kegiatan.update');
        Route::patch('/dashboard/{id}/kanban', [KegiatanController::class, 'updateKanban'])->name('kegiatan.kanban');
        Route::patch('/dashboard/{id}/toggle', [KegiatanController::class, 'toggleStatus'])->name('kegiatan.toggle');
        Route::patch('/dashboard/{id}/feedback', [KegiatanController::class, 'feedback'])->name('kegiatan.feedback');
        Route::delete('/dashboard/{id}', [KegiatanController::class, 'destroy'])->name('kegiatan.destroy');

        // Piket & GDS
        Route::get('/piket', [PiketController::class, 'index'])->name('piket.index');
        Route::get('/piket/manage', [PiketController::class, 'manage'])->name('piket.manage');
        Route::post('/piket/matrix', [PiketController::class, 'saveMatrix'])->name('piket.matrix');
        Route::delete('/piket/{id}', [PiketController::class, 'destroy'])->name('piket.destroy');
        Route::get('/piket/absensi', [AbsensiGdsController::class, 'index'])->name('absensi.index');
        Route::post('/piket/absensi/quick-check', [AbsensiGdsController::class, 'quickCheck'])->name('absensi.quick-check');
        Route::post('/piket/absensi', [AbsensiGdsController::class, 'store'])->name('absensi.store');
        Route::delete('/piket/absensi/{id}', [AbsensiGdsController::class, 'destroy'])->name('absensi.destroy');

        Route::get('/piket/pelanggaran', [PelanggaranGdsController::class, 'index'])->name('pelanggaran.index');
        Route::post('/piket/pelanggaran', [PelanggaranGdsController::class, 'store'])->name('pelanggaran.store');
        Route::get('/piket/pelanggaran/students/search', [PelanggaranGdsController::class, 'searchStudents'])->name('pelanggaran.students.search');
        Route::post('/piket/pelanggaran/students/quick-add', [PelanggaranGdsController::class, 'quickAddStudent'])->name('pelanggaran.students.quick-add');
        Route::get('/piket/pelanggaran/bukti/{filename}', [PelanggaranGdsController::class, 'showBukti'])->name('pelanggaran.bukti');
        Route::post('/piket/pelanggaran/verify-pin', [PelanggaranGdsController::class, 'verifyPin'])->name('pelanggaran.verify-pin');
        Route::post('/piket/pelanggaran/lock-pin', [PelanggaranGdsController::class, 'lockPin'])->name('pelanggaran.lock-pin');
        Route::patch('/piket/pelanggaran/{id}/status', [PelanggaranGdsController::class, 'updateStatus'])->name('pelanggaran.update-status');
        Route::get('/piket/pelanggaran/export-excel', [PelanggaranGdsController::class, 'exportExcel'])->name('pelanggaran.export-excel');
        Route::get('/piket/pelanggaran/export-pdf', [PelanggaranGdsController::class, 'exportPdf'])->name('pelanggaran.export-pdf');
        Route::get('/piket/pelanggaran/print', [PelanggaranGdsController::class, 'printBeritaAcara'])->name('pelanggaran.print');
        Route::post('/piket/pelanggaran/students', [PelanggaranGdsController::class, 'storeStudent'])->name('pelanggaran.students.store');
        Route::delete('/piket/pelanggaran/students/{id}', [PelanggaranGdsController::class, 'destroyStudent'])->name('pelanggaran.students.destroy');
        Route::get('/piket/pelanggaran/students/template-csv', [PelanggaranGdsController::class, 'downloadStudentTemplateCsv'])->name('pelanggaran.students.template-csv');
        Route::post('/piket/pelanggaran/students/import-csv', [PelanggaranGdsController::class, 'importStudentsCsv'])->name('pelanggaran.students.import-csv');
        Route::get('/piket/pelanggaran/students/export-excel', [PelanggaranGdsController::class, 'exportStudentsExcel'])->name('pelanggaran.students.export-excel');
        Route::put('/piket/pelanggaran/rayons/{id}', [PelanggaranGdsController::class, 'updateRayon'])->name('pelanggaran.rayons.update');
        Route::post('/piket/pelanggaran/settings', [PelanggaranGdsController::class, 'updateSettings'])->name('pelanggaran.settings.update');
        Route::delete('/piket/pelanggaran/{id}', [PelanggaranGdsController::class, 'destroy'])->name('pelanggaran.destroy');

        // Monitoring (view)
        Route::get('/monitoring', [MonitoringController::class, 'index'])->name('monitoring.index');

        // Master Data 3NF (authorization enforced inside MasterDataController per tab)
        Route::get('/master-data', [MasterDataController::class, 'index'])->name('master.index');
        Route::post('/master-data/angkatan', [MasterDataController::class, 'storeAngkatan'])->name('master.angkatan.store');
        Route::patch('/master-data/angkatan/{id}/toggle', [MasterDataController::class, 'toggleAngkatan'])->name('master.angkatan.toggle');
        Route::delete('/master-data/angkatan/{id}', [MasterDataController::class, 'destroyAngkatan'])->name('master.angkatan.destroy');
        Route::post('/master-data/jabatan', [MasterDataController::class, 'storeJabatan'])->name('master.jabatan.store');
        Route::delete('/master-data/jabatan/{id}', [MasterDataController::class, 'destroyJabatan'])->name('master.jabatan.destroy');
        Route::post('/master-data/jurusan', [MasterDataController::class, 'storeJurusan'])->name('master.jurusan.store');
        Route::delete('/master-data/jurusan/{id}', [MasterDataController::class, 'destroyJurusan'])->name('master.jurusan.destroy');
        Route::post('/master-data/rombel', [MasterDataController::class, 'storeRombel'])->name('master.rombel.store');
        Route::delete('/master-data/rombel/{id}', [MasterDataController::class, 'destroyRombel'])->name('master.rombel.destroy');
        Route::post('/master-data/pembimbing-siswa', [MasterDataController::class, 'storePembimbingSiswa'])->name('master.ps.store');
        Route::put('/master-data/pembimbing-siswa/{id}', [MasterDataController::class, 'updatePembimbingSiswa'])->name('master.ps.update');
        Route::delete('/master-data/pembimbing-siswa/{id}', [MasterDataController::class, 'destroyPembimbingSiswa'])->name('master.ps.destroy');
        Route::post('/master-data/rayon', [MasterDataController::class, 'storeRayon'])->name('master.rayon.store');
        Route::put('/master-data/rayon/{id}', [MasterDataController::class, 'updateRayon'])->name('master.rayon.update');
        Route::delete('/master-data/rayon/{id}', [MasterDataController::class, 'destroyRayon'])->name('master.rayon.destroy');
    });

    // MPR and Pembina only: aspiration responses
    Route::middleware('role:pembina,mpr')->group(function () {
        Route::patch('/aspirasi/{id}', [AspirasiController::class, 'update'])->name('aspirasi.update');
        Route::delete('/aspirasi/{id}', [AspirasiController::class, 'destroy'])->name('aspirasi.destroy');
    });

    // Leadership routes (Pembina and Dewan Harian — specific role permissions enforced in controllers)
    Route::middleware('role:pembina,dewan_harian')->group(function () {
        // Manajemen Anggota
        Route::get('/monitoring/tambah', [MonitoringController::class, 'create'])->name('monitoring.create');
        Route::post('/monitoring', [MonitoringController::class, 'store'])->name('monitoring.store');
        Route::get('/monitoring/template-csv', [MonitoringController::class, 'downloadTemplate'])->name('monitoring.template-csv');
        Route::post('/monitoring/import-csv', [MonitoringController::class, 'importCsv'])->name('monitoring.import-csv');
        Route::get('/monitoring/{id}/edit', [MonitoringController::class, 'edit'])->name('monitoring.edit');
        Route::put('/monitoring/{id}', [MonitoringController::class, 'update'])->name('monitoring.update');
        Route::patch('/monitoring/{id}/toggle', [MonitoringController::class, 'toggleAktif'])->name('monitoring.toggle');
        Route::patch('/monitoring/{id}/reset-password', [MonitoringController::class, 'resetPassword'])->name('monitoring.reset-password');

        // Keuangan & Export
        Route::get('/keuangan', [KeuanganController::class, 'index'])->name('keuangan.index');
        Route::post('/keuangan', [KeuanganController::class, 'store'])->name('keuangan.store');
        Route::get('/keuangan/export-excel', [KeuanganController::class, 'exportExcel'])->name('keuangan.export-excel');
        Route::get('/keuangan/export-pdf', [KeuanganController::class, 'exportPdf'])->name('keuangan.export-pdf');
        Route::delete('/keuangan/{id}', [KeuanganController::class, 'destroy'])->name('keuangan.destroy');
    });

    // Pembina and Dewan Harian only: permanent member deletion & Live Event status
    Route::middleware('role:pembina,dewan_harian')->group(function () {
        Route::patch('/live-events/{id}/status', [LiveEventController::class, 'updateStatus'])->name('live-events.status');
        Route::delete('/monitoring/{id}', [MonitoringController::class, 'destroy'])->name('monitoring.destroy');
    });
});
