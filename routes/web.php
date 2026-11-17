<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;

// Shared Auth
use App\Http\Controllers\Web\AuthController as SharedAuthController;

// Super Admin
use App\Http\Controllers\Web\SuperAdmin\AuthController;
use App\Http\Controllers\Web\SuperAdmin\DashboardController;
use App\Http\Controllers\Web\SuperAdmin\PenggunaController;
use App\Http\Controllers\Web\SuperAdmin\PosyanduController;

// Posyandu
use App\Http\Controllers\Web\Posyandu\AuthController as PosyanduAuthController;
use App\Http\Controllers\Web\Posyandu\DashboardController as PosyanduDashboardController;
use App\Http\Controllers\Web\Posyandu\AnakController as PosyanduAnakController;
use App\Http\Controllers\Web\Posyandu\PemeriksaanController as PosyanduPemeriksaanController;
use App\Http\Controllers\Web\Posyandu\JadwalController as PosyanduJadwalController;

// Bidan
use App\Http\Controllers\Web\Bidan\DashboardController as BidanDashboardController;
use App\Http\Controllers\Web\Bidan\AnakController as BidanAnakController;
use App\Http\Controllers\Web\Bidan\ImunisasiController as BidanImunisasiController;

// Orang Tua
use App\Http\Controllers\Web\OrangTua\DashboardController as OrangTuaDashboardController;


// =====================================================
// HALAMAN UTAMA DAN LOGIN BERSAMA
// =====================================================

Route::get('/', [SharedAuthController::class, 'showLogin'])
    ->name('home');

Route::get('/login', [SharedAuthController::class, 'showLogin'])
    ->name('login');

Route::post('/login/bidan', [SharedAuthController::class, 'loginBidan'])
    ->name('login.bidan');

Route::post('/login/orang-tua', [SharedAuthController::class, 'loginOrangTua'])
    ->name('login.orang-tua');


// =====================================================
// WEB BIDAN
// =====================================================

Route::prefix('bidan')
    ->name('bidan.')
    ->middleware('auth')
    ->group(function () {

        // Logout Bidan
        Route::post('/logout', function (Request $request) {

            abort_unless(
                $request->user() && $request->user()->isBidan(),
                403,
                'Akses hanya untuk Bidan.'
            );

            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->with('success', 'Kamu berhasil logout.');

        })->name('logout');


        // Semua halaman Bidan wajib melewati middleware Bidan
        Route::middleware('bidan')->group(function () {

            // Dashboard
            Route::get('/dashboard', [
                BidanDashboardController::class,
                'index',
            ])->name('dashboard');


            // Data Balita
            Route::get('/anak', [
                BidanAnakController::class,
                'index',
            ])->name('anak.index');

            Route::get('/anak/{nik}', [
                BidanAnakController::class,
                'show',
            ])->name('anak.show');


            // Imunisasi - CRUD Lengkap
            Route::resource('/imunisasi', BidanImunisasiController::class)
                ->parameters([
                    'imunisasi' => 'id',
                ]);
        });
    });


// =====================================================
// LOGOUT ORANG TUA
// =====================================================

Route::post('/orang-tua/logout', [
    SharedAuthController::class,
    'logoutOrangTua',
])->name('orang-tua.logout');


// =====================================================
// WEB SUPER ADMIN
// =====================================================

Route::prefix('superadmin')
    ->name('superadmin.')
    ->group(function () {

        // Login
        Route::get('/', [AuthController::class, 'showLogin'])
            ->name('login');

        Route::post('/', [AuthController::class, 'login'])
            ->name('login.post');


        // Halaman yang hanya dapat diakses Super Admin
        Route::middleware('superadmin')->group(function () {

            Route::post('/logout', [AuthController::class, 'logout'])
                ->name('logout');

            Route::get('/dashboard', [DashboardController::class, 'index'])
                ->name('dashboard');

            Route::get('/peta/data', [DashboardController::class, 'mapData'])
                ->name('peta.data');

            Route::resource('/posyandu', PosyanduController::class);

            Route::resource('/pengguna', PenggunaController::class);
        });
    });


// =====================================================
// WEB POSYANDU / KADER
// =====================================================

Route::prefix('posyandu')
    ->name('posyandu.')
    ->group(function () {

        // Login
        Route::get('/login', [PosyanduAuthController::class, 'showLogin'])
            ->name('login');

        Route::post('/login', [PosyanduAuthController::class, 'login'])
            ->name('login.post');


        // Halaman Posyandu
        Route::middleware('posyandu')->group(function () {

            Route::get('/dashboard', [
                PosyanduDashboardController::class,
                'index',
            ])->name('dashboard');

            Route::post('/logout', [
                PosyanduAuthController::class,
                'logout',
            ])->name('logout');


            // Data Balita
            Route::get('/anak', [
                PosyanduAnakController::class,
                'index',
            ])->name('anak.index');

            Route::get('/anak/create', [
                PosyanduAnakController::class,
                'create',
            ])->name('anak.create');

            Route::post('/anak', [
                PosyanduAnakController::class,
                'store',
            ])->name('anak.store');


            // Laporan
            Route::view('/laporan', 'posyandu.laporan.index')
                ->name('laporan.index');


            // Pemeriksaan
            Route::get('/pemeriksaan', [
                PosyanduPemeriksaanController::class,
                'index',
            ])->name('pemeriksaan.index');

            Route::post('/pemeriksaan', [
                PosyanduPemeriksaanController::class,
                'store',
            ])->name('pemeriksaan.store');


            // Jadwal
            Route::get('/jadwal', [
                PosyanduJadwalController::class,
                'index',
            ])->name('jadwal.index');

            Route::post('/jadwal', [
                PosyanduJadwalController::class,
                'store',
            ])->name('jadwal.store');

            Route::post('/jadwal/hubungkan-akun', [
                PosyanduJadwalController::class,
                'linkCurrentUser',
            ])->name('jadwal.link-current-user');
        });
    });


// =====================================================
// DASHBOARD ORANG TUA
// =====================================================

Route::get('/orang-tua/dashboard', [
    OrangTuaDashboardController::class,
    'index',
])->name('orang-tua.dashboard');