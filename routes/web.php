<?php

use Illuminate\Support\Facades\Route;

// ================== CONTROLLERS ==================
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AdminController;

// Admin
use App\Http\Controllers\Admin\DashboardController as AdminDashboard;

// Petugas
use App\Http\Controllers\Petugas\DashboardController as PetugasDashboard;
use App\Http\Controllers\Petugas\PenerimaController;
use App\Http\Controllers\Petugas\JenisBantuanController;
use App\Http\Controllers\Petugas\ProfilePasswordController;

// Atasan
use App\Http\Controllers\Atasan\DashboardController as AtasanDashboard;
use App\Http\Controllers\Atasan\PenerimaController as AtasanPenerima;
use App\Http\Controllers\Atasan\PetugasController as AtasanPetugas;
use App\Http\Controllers\Atasan\ProfilePasswordController as AtasanProfilePasswordController;

// Landing (Publik)
use App\Http\Controllers\LandingController;

// Middleware
use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\PreventBackHistory;   // ← TAMBAHAN

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// ========================= LANDING (Publik) =========================
Route::get('/', [LandingController::class, 'index'])->name('landing');
Route::match(['GET', 'POST'], '/cek-nik', [LandingController::class, 'cekNik'])->name('landing.cek_nik');
Route::match(['GET','POST'], '/search', fn() => redirect()->route('landing.cek_nik')->with('error','Gunakan /cek-nik'))->name('landing.search');

// =============================== AUTH ===============================
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.process');

// PENTING: /logout boleh diakses GET & POST (untuk tombol Back / history)
Route::any('/logout', [AuthController::class, 'logout'])->name('logout');

// Tombol "Masuk"
Route::redirect('/masuk', '/login')->name('masuk');
Route::redirect('/masuk-sistem', '/login');

// ========================= ADMIN SISTEM =========================
Route::prefix('admin')->as('admin.')
    ->middleware([RoleMiddleware::class . ':admin_sistem', PreventBackHistory::class])
    ->group(function () {
        Route::get('/dashboard', [AdminDashboard::class, 'index'])->name('dashboard');
        Route::get('/data-admin', [AdminController::class, 'index'])->name('data-admin.index');
        Route::get('/data-admin/tambah', [AdminController::class, 'create'])->name('data-admin.create');
        Route::post('/data-admin/tambah', [AdminController::class, 'store'])->name('data-admin.store');
        Route::post('/data-admin/reset/{username}', [AdminController::class, 'reset'])->name('data-admin.reset');
        Route::post('/data-admin/hapus/{username}', [AdminController::class, 'destroy'])->name('data-admin.destroy');
        Route::any('/jenis-bantuan/{any?}', function () { abort(404); })->where('any', '.*');
    });

// ========================= ATASAN =========================
Route::prefix('atasan')->as('atasan.')
    ->middleware([RoleMiddleware::class . ':atasan', PreventBackHistory::class])
    ->group(function () {
        Route::get('/dashboard', [AtasanDashboard::class, 'index'])->name('dashboard');

        // Profile & Password (ATASAN)
        Route::get('/profile/password', [AtasanProfilePasswordController::class, 'edit'])->name('profile.password.edit');
        Route::put('/profile/password', [AtasanProfilePasswordController::class, 'update'])->name('profile.password.update');

        // Penerima
        Route::get('/penerima', [AtasanPenerima::class, 'index'])->name('penerima.index');
        Route::get('/penerima-cetak', [AtasanPenerima::class, 'cetak'])->name('penerima.cetak');
        Route::get('/penerima/{nik}', [AtasanPenerima::class, 'show'])
            ->whereNumber('nik')->where(['nik' => '[0-9]{8,32}'])
            ->name('penerima.show');

        // Kelola Akun Petugas oleh Atasan
        Route::get('/petugas', [AtasanPetugas::class, 'index'])->name('petugas.index');
        Route::post('/petugas', [AtasanPetugas::class, 'store'])->name('petugas.store');
        Route::post('/petugas/{username}/reset', [AtasanPetugas::class, 'reset'])
            ->where(['username' => '[A-Za-z0-9._\-]+' ])->name('petugas.reset');
        Route::post('/petugas/{username}/toggle', [AtasanPetugas::class, 'toggle'])
            ->where(['username' => '[A-Za-z0-9._\-]+' ])->name('petugas.toggle');
        Route::delete('/petugas/{username}', [AtasanPetugas::class, 'destroy'])
            ->where(['username' => '[A-Za-z0-9._\-]+' ])->name('petugas.destroy');
    });

// ========================= PETUGAS =========================
Route::prefix('petugas')->as('petugas.')
    ->middleware([RoleMiddleware::class . ':petugas', PreventBackHistory::class])
    ->group(function () {
        Route::get('/dashboard', [PetugasDashboard::class, 'index'])->name('dashboard');
        Route::get('/profile/password', [ProfilePasswordController::class, 'edit'])->name('profile.password.edit');
        Route::put('/profile/password', [ProfilePasswordController::class, 'update'])->name('profile.password.update');
        if (app()->environment('local') || config('app.debug')) {
            Route::get('/diag', [PetugasDashboard::class, 'diag'])->name('dashboard.diag');
        }
        Route::get('/penerima-stats', [PenerimaController::class, 'stats'])->name('penerima.stats');
        Route::get('/penerima', [PenerimaController::class, 'index'])->name('penerima.index');
        Route::get('/penerima/create', [PenerimaController::class, 'create'])->name('penerima.create');
        Route::post('/penerima', [PenerimaController::class, 'store'])->name('penerima.store');

        // === Tambahan: Import CSV data penerima ===
        Route::post('/penerima/import', [PenerimaController::class, 'import'])->name('penerima.import');

        Route::get('/penerima/{nik}/edit', [PenerimaController::class, 'edit'])->where(['nik' => '[0-9]{8,32}'])->name('penerima.edit');
        Route::put('/penerima/{nik}', [PenerimaController::class, 'update'])->where(['nik' => '[0-9]{8,32}'])->name('penerima.update');
        Route::delete('/penerima/{nik}', [PenerimaController::class, 'destroy'])->where(['nik' => '[0-9]{8,32}'])->name('penerima.destroy');
        Route::get('/penerima/{nik}', [PenerimaController::class, 'show'])->where(['nik' => '[0-9]{8,32}'])->name('penerima.show');
        Route::get('/penerima-cetak', [PenerimaController::class, 'cetak'])->name('penerima.cetak');
        Route::get('/jenis-bantuan', [JenisBantuanController::class, 'index'])->name('jenis.index');
        Route::get('/jenis-bantuan/create', [JenisBantuanController::class, 'create'])->name('jenis.create');
        Route::post('/jenis-bantuan', [JenisBantuanController::class, 'store'])->name('jenis.store');
        Route::get('/jenis-bantuan/{id}/edit', [JenisBantuanController::class, 'edit'])->where(['id' => '[A-Za-z0-9\-\_\.]+'])->name('jenis.edit');
        Route::put('/jenis-bantuan/{id}', [JenisBantuanController::class, 'update'])->where(['id' => '[A-Za-z0-9\-\_\.]+'])->name('jenis.update');
        Route::delete('/jenis-bantuan/{id}', [JenisBantuanController::class, 'destroy'])->where(['id' => '[A-Za-z0-9\-\_\.]+'])->name('jenis.destroy');
    });

// ============================== DEBUG ===============================
if (app()->environment('local') || config('app.debug')) {
    Route::get('/cek-session', function () {
        return session()->all();
    })->name('cek-session');
}

// ============================== FALLBACK ===============================
Route::fallback([LandingController::class, 'index']);
