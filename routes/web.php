<?php

use App\Http\Controllers\AbsensiGdsController;
use App\Http\Controllers\AspirasiController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\KegiatanController;
use App\Http\Controllers\KeuanganController;
use App\Http\Controllers\LiveEventController;
use App\Http\Controllers\MonitoringController;
use App\Http\Controllers\OrganisasiController;
use App\Http\Controllers\PelanggaranGdsController;
use App\Http\Controllers\PiketController;
use App\Http\Controllers\PreviewUiController;
use Illuminate\Support\Facades\Route;

// Public routes

Route::get('/', function () {
    return view('welcome');
});

// Inisialisasi & Seeding Database (Aman: hanya berjalan jika users masih kosong)
Route::get('/init-db', function () {
    if (\App\Models\User::count() > 0) {
        return redirect('/login')->with('success', 'Database sudah berisi data pengurus! Silakan langsung login.');
    }
    \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
    \Illuminate\Support\Facades\Artisan::call('db:seed', ['--force' => true]);
    return redirect('/login')->with('success', 'Database berhasil di-seed (28 akun pengurus siap)! Silakan login.');
});

// Auth
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register']);

// Organisasi (public)
Route::get('/organisasi', [OrganisasiController::class, 'index'])->name('organisasi');
Route::get('/organisasi/sekbid/{nomor}', [OrganisasiController::class, 'sekbid'])->name('sekbid.show');

// Aspirasi (list public)
Route::get('/aspirasi', [AspirasiController::class, 'index'])->name('aspirasi.index');

// Live Events (create route placed BEFORE {id} wildcard)
Route::middleware(['auth', 'role:pembina,dewan_penasihat,dewan_harian,koordinator_bidang'])->group(function () {
    Route::get('/live-events/create', [LiveEventController::class, 'create'])->name('live-events.create');
    Route::post('/live-events', [LiveEventController::class, 'store'])->name('live-events.store');
});

Route::get('/live-events', [LiveEventController::class, 'index'])->name('live-events.index');
Route::get('/live-events/{id}', [LiveEventController::class, 'show'])->name('live-events.show');

// Temporary Figma preview routes
Route::get('/preview-ui', [PreviewUiController::class, 'index'])->name('preview.index');
Route::get('/preview-ui/dashboard', [PreviewUiController::class, 'dashboard'])->name('preview.dashboard');
Route::get('/preview-ui/monitoring', [PreviewUiController::class, 'monitoring'])->name('preview.monitoring');
Route::get('/preview-ui/pelanggaran', [PreviewUiController::class, 'pelanggaran'])->name('preview.pelanggaran');
Route::get('/preview-ui/absensi', [PreviewUiController::class, 'absensi'])->name('preview.absensi');
Route::get('/preview-ui/piket', [PreviewUiController::class, 'piket'])->name('preview.piket');
Route::get('/preview-ui/keuangan', [PreviewUiController::class, 'keuangan'])->name('preview.keuangan');

// Authenticated routes

Route::middleware('auth')->group(function () {

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/change-password', [AuthController::class, 'showChangePassword'])->name('change-password');
    Route::post('/change-password', [AuthController::class, 'updatePassword']);

    // Aspirasi (semua user login termasuk warga bisa mengirim)
    Route::post('/aspirasi', [AspirasiController::class, 'store'])->name('aspirasi.store');

    // Live Events voting (semua user login bisa memilih)
    Route::post('/live-events/{id}/vote', [LiveEventController::class, 'vote'])->name('live-events.vote');

    // Jadwal Piket Saya (semua user login)
    Route::get('/piket/my-schedule', [PiketController::class, 'mySchedule'])->name('piket.mine');

    // Pengurus organization routes (all non-warga roles)
    Route::middleware('role:pembina,dewan_penasihat,mpr,dewan_harian,koordinator_bidang')->group(function () {
        // Dashboard / Kegiatan OSIS
        Route::get('/dashboard', [KegiatanController::class, 'index'])->name('dashboard');
        Route::post('/dashboard', [KegiatanController::class, 'store']);
        Route::get('/dashboard/{id}/edit', [KegiatanController::class, 'edit'])->name('kegiatan.edit');
        Route::put('/dashboard/{id}', [KegiatanController::class, 'update'])->name('kegiatan.update');
        Route::patch('/dashboard/{id}/kanban', [KegiatanController::class, 'updateKanban'])->name('kegiatan.kanban');
        Route::patch('/dashboard/{id}/toggle', [KegiatanController::class, 'toggleStatus'])->name('kegiatan.toggle');
        Route::delete('/dashboard/{id}', [KegiatanController::class, 'destroy'])->name('kegiatan.destroy');

        // Piket & GDS
        Route::get('/piket', [PiketController::class, 'index'])->name('piket.index');
        Route::post('/piket', [PiketController::class, 'store'])->name('piket.store');
        Route::put('/piket/{id}', [PiketController::class, 'update'])->name('piket.update');
        Route::delete('/piket/{id}', [PiketController::class, 'destroy'])->name('piket.destroy');
        Route::post('/piket/upload', [PiketController::class, 'upload'])->name('piket.upload');
        Route::get('/piket/absensi', [AbsensiGdsController::class, 'index'])->name('absensi.index');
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
    });

    // MPR and leadership routes for aspiration responses
    Route::middleware('role:pembina,dewan_penasihat,mpr,dewan_harian')->group(function () {
        Route::patch('/aspirasi/{id}', [AspirasiController::class, 'update'])->name('aspirasi.update');
        Route::delete('/aspirasi/{id}', [AspirasiController::class, 'destroy'])->name('aspirasi.destroy');
    });

    // Leadership routes (Pembina, Dewan Penasihat, Dewan Harian)
    Route::middleware('role:pembina,dewan_penasihat,dewan_harian')->group(function () {
        Route::patch('/live-events/{id}/status', [LiveEventController::class, 'updateStatus'])->name('live-events.status');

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

    // Pembina and Dewan Penasihat only: permanent member deletion
    Route::middleware('role:pembina,dewan_penasihat')->group(function () {
        Route::delete('/monitoring/{id}', [MonitoringController::class, 'destroy'])->name('monitoring.destroy');
    });
});
