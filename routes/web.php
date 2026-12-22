<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PromotionController;
use App\Http\Controllers\PublicStudentController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\StudentDocumentController;
use App\Http\Controllers\StudentImportExportController;
use App\Http\Controllers\StudentMarkController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Halaman utama publik untuk pengisian data siswa mandiri
Route::get('/', [PublicStudentController::class, 'create'])->name('home');
Route::post('/pendaftaran', [PublicStudentController::class, 'store'])->middleware('throttle:10,1')->name('public.students.store');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:8,1')->name('login.attempt');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/akun', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/akun/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // Siswa (administrator & petugas)
    Route::middleware('role:admin')->group(function () {
        Route::get('/siswa/export', [StudentImportExportController::class, 'export'])->name('students.export');
        Route::get('/siswa/import', [StudentImportExportController::class, 'showImport'])->name('students.import.form');
        Route::get('/siswa/import/template', [StudentImportExportController::class, 'template'])->name('students.import.template');
        Route::post('/siswa/import', [StudentImportExportController::class, 'import'])->name('students.import');
    });

    Route::get('/siswa/{student}/cetak', [StudentController::class, 'print'])->name('students.print');
    Route::get('/siswa/{student}/pdf', [StudentController::class, 'pdf'])->name('students.pdf');
    Route::post('/siswa/{student}/tandai', [StudentMarkController::class, 'toggle'])->name('students.mark');
    Route::post('/siswa/{student}/dokumen', [StudentDocumentController::class, 'store'])->name('students.documents.store');
    Route::get('/dokumen/{document}/lihat', [StudentDocumentController::class, 'view'])->name('documents.view');
    Route::get('/dokumen/{document}/unduh', [StudentDocumentController::class, 'download'])->name('documents.download');

    Route::resource('siswa', StudentController::class)
        ->parameters(['siswa' => 'student'])
        ->names('students')
        ->except(['destroy']);

    // Laporan
    Route::prefix('laporan')->name('reports.')->group(function () {
        Route::get('/', [ReportController::class, 'index'])->name('index');
        Route::get('/cetak', [ReportController::class, 'print'])->name('print');
        Route::get('/pdf', [ReportController::class, 'pdf'])->name('pdf');
        Route::get('/excel', [ReportController::class, 'excel'])->name('excel');
    });

    // Khusus administrator
    Route::middleware('role:admin')->group(function () {
        Route::delete('/siswa/{student}', [StudentController::class, 'destroy'])->name('students.destroy');
        Route::delete('/dokumen/{document}', [StudentDocumentController::class, 'destroy'])->name('documents.destroy');

        Route::get('/kenaikan-kelas', [PromotionController::class, 'index'])->name('promotions.index');
        Route::post('/kenaikan-kelas', [PromotionController::class, 'store'])->name('promotions.store');

        Route::resource('pengguna', UserController::class)
            ->parameters(['pengguna' => 'user'])
            ->names('users')
            ->except(['show']);
        Route::put('/pengguna/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset-password');
        Route::patch('/pengguna/{user}/aktif', [UserController::class, 'toggleActive'])->name('users.toggle');
    });
});