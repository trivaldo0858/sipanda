<?php

use App\Http\Controllers\Web\AuthController as SharedAuthController;
use App\Http\Controllers\Web\Bidan\AnakController as BidanAnakController;
use App\Http\Controllers\Web\Bidan\DashboardController as BidanDashboardController;
use App\Http\Controllers\Web\Bidan\ImunisasiController as BidanImunisasiController;
use App\Http\Controllers\Web\Bidan\KonsultasiController;
use App\Http\Controllers\Web\Chat\OrangTuaChatController;
use App\Http\Controllers\Web\OrangTua\DashboardController as OrangTuaDashboardController;
use App\Http\Controllers\Web\OrangTua\PerkembanganController as OrangTuaPerkembanganController;
use App\Http\Controllers\Web\OrangTua\ProfilController as OrangTuaProfilController;
use App\Http\Controllers\Web\Posyandu\AnakController as PosyanduAnakController;
use App\Http\Controllers\Web\Posyandu\AuthController as PosyanduAuthController;
use App\Http\Controllers\Web\Posyandu\JadwalController as PosyanduJadwalController;
use App\Http\Controllers\Web\Posyandu\LaporanController as PosyanduLaporanController;
use App\Http\Controllers\Web\Posyandu\PemeriksaanController as PosyanduPemeriksaanController;
use App\Http\Controllers\Web\SuperAdmin\AuthController;
use App\Http\Controllers\Web\SuperAdmin\DashboardController;
use App\Http\Controllers\Web\SuperAdmin\JadwalPelayananBidanController;
use App\Http\Controllers\Web\SuperAdmin\LaporanController as SuperAdminLaporanController;
use App\Http\Controllers\Web\SuperAdmin\PenggunaController;
use App\Http\Controllers\Web\SuperAdmin\PosyanduController;
use App\Http\Controllers\Web\Bidan\LaporanController as BidanLaporanController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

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

Route::post('/orang-tua/logout', [
    SharedAuthController::class,
    'logoutOrangTua',
])->name('orang-tua.logout');

// =====================================================
// WEB BIDAN
// =====================================================

Route::prefix('bidan')
    ->name('bidan.')
    ->middleware(['auth', 'bidan'])
    ->group(function () {

        // Dashboard
        Route::get('/dashboard', [
            BidanDashboardController::class,
            'index',
        ])->name('dashboard');

        // Data Anak
        Route::get('/anak', [
            BidanAnakController::class,
            'index',
        ])->name('anak.index');

        Route::get('/anak/{nik}', [
            BidanAnakController::class,
            'show',
        ])->name('anak.show');

        // Imunisasi
        Route::get('/imunisasi/posyandu/{idPosyandu}/anak', [
            BidanImunisasiController::class,
            'getAnakByPosyandu',
        ])->name('imunisasi.anak');

        Route::resource('/imunisasi', BidanImunisasiController::class)
            ->parameters([
                'imunisasi' => 'id',
            ]);
        // Konsultasi / Live Chat
        Route::get('/konsultasi', [KonsultasiController::class, 'index'])
            ->name('konsultasi.index');

        Route::get('/konsultasi/{id}', [KonsultasiController::class, 'show'])
            ->name('konsultasi.show');

        Route::post('/konsultasi/{id}/accept', [KonsultasiController::class, 'accept'])
            ->name('konsultasi.accept');

        Route::post('/konsultasi/{id}/send', [KonsultasiController::class, 'send'])
            ->name('konsultasi.send');

        Route::post('/konsultasi/{id}/end', [KonsultasiController::class, 'end'])
            ->name('konsultasi.end');

        Route::get('/konsultasi/{id}/messages', [KonsultasiController::class, 'messages'])
            ->name('konsultasi.messages');

        Route::get('/laporan', [BidanLaporanController::class, 'index'])
            ->name('laporan.index');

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
    });

// =====================================================
// WEB SUPER ADMIN
// =====================================================

Route::prefix('superadmin')
    ->name('superadmin.')
    ->group(function () {

        Route::get('/', [AuthController::class, 'showLogin'])
            ->name('login');

        Route::post('/', [AuthController::class, 'login'])
            ->name('login.post');

        Route::middleware('superadmin')->group(function () {

            Route::post('/logout', [AuthController::class, 'logout'])
                ->name('logout');

            Route::get('/dashboard', [DashboardController::class, 'index'])
                ->name('dashboard');

            Route::get('/peta/data', [DashboardController::class, 'mapData'])
                ->name('peta.data');

            Route::resource('/posyandu', PosyanduController::class);

            Route::resource('/pengguna', PenggunaController::class);

            Route::get('/laporan', [SuperAdminLaporanController::class, 'index'])
                ->name('laporan.index');

            Route::get('/laporan/export-excel', [SuperAdminLaporanController::class, 'exportExcel'])
                ->name('laporan.export-excel');

            // Jadwal Pelayanan Bidan
            Route::get('/jadwal-pelayanan', [
                JadwalPelayananBidanController::class,
                'index',
            ])->name('jadwal-pelayanan.index');

            Route::get('/jadwal-pelayanan/{nip}/edit', [
                JadwalPelayananBidanController::class,
                'edit',
            ])->name('jadwal-pelayanan.edit');

            Route::put('/jadwal-pelayanan/{nip}', [
                JadwalPelayananBidanController::class,
                'update',
            ])->name('jadwal-pelayanan.update');
        });
    });

// =====================================================
// WEB POSYANDU / KADER
// =====================================================

Route::prefix('posyandu')
    ->name('posyandu.')
    ->group(function () {

        Route::get('/login', [PosyanduAuthController::class, 'showLogin'])
            ->name('login');

        Route::post('/login', [PosyanduAuthController::class, 'login'])
            ->name('login.post');

        Route::middleware('posyandu')->group(function () {

            Route::post('/logout', [
                PosyanduAuthController::class,
                'logout',
            ])->name('logout');

            Route::get('/dashboard', [
                \App\Http\Controllers\Web\Posyandu\DashboardController::class,
                'index',
            ])->name('dashboard');

            // Data Anak
            Route::get('/anak', [
                PosyanduAnakController::class,
                'index',
            ])->name('anak.index');

            Route::get('/anak/create', [
                PosyanduAnakController::class,
                'create',
            ])->name('anak.create');

            Route::get('/anak/template', [
                PosyanduAnakController::class,
                'downloadTemplate',
            ])->name('anak.template');

            Route::post('/anak/import', [
                PosyanduAnakController::class,
                'import',
            ])->name('anak.import');

            Route::get('/anak/{nik}', [
                PosyanduAnakController::class,
                'show',
            ])->name('anak.show');

            Route::get('/anak/{nik}/edit', [
                PosyanduAnakController::class,
                'edit',
            ])->name('anak.edit');

            Route::post('/anak', [
                PosyanduAnakController::class,
                'store',
            ])->name('anak.store');

            Route::put('/anak/{nik}', [
                PosyanduAnakController::class,
                'update',
            ])->name('anak.update');

            Route::delete('/anak/{nik}', [
                PosyanduAnakController::class,
                'destroy',
            ])->name('anak.destroy');

            // Laporan
            Route::get('/laporan/unduh-excel', [
                PosyanduLaporanController::class,
                'exportExcel',
            ])->name('laporan.export-excel');

            Route::get('/laporan', [
                PosyanduLaporanController::class,
                'index',
            ])->name('laporan.index');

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

        });
    });

// =====================================================
// WEB ORANG TUA
// =====================================================

// Dashboard
Route::get('/orang-tua/dashboard', [
    OrangTuaDashboardController::class,
    'index',
])->name('orang-tua.dashboard');

Route::get('/orang-tua/perkembangan-anak', [
    OrangTuaPerkembanganController::class,
    'index',
])->name('orang-tua.perkembangan');

// Profil Anak
Route::get('/orang-tua/profil-anak', [
    OrangTuaProfilController::class,
    'index',
])->name('orang-tua.profil');

// Foto Profil Anak
Route::post('/orang-tua/profil-anak/foto', [
    OrangTuaProfilController::class,
    'storePhoto',
])->name('orang-tua.profil.foto.store');

Route::post('/orang-tua/profil-anak/foto/hapus', [
    OrangTuaProfilController::class,
    'destroyPhoto',
])->name('orang-tua.profil.foto.destroy');

Route::get('/orang-tua/profil-anak/foto/{nik}', [
    OrangTuaProfilController::class,
    'showPhoto',
])->name('orang-tua.profil.foto.show');

// Chatbot dan Live Chat
Route::prefix('orang-tua/chat')
    ->name('chat.')
    ->middleware('throttle:60,1')
    ->group(function () {

        Route::get('/bootstrap', [OrangTuaChatController::class, 'bootstrap'])
            ->name('bootstrap');

        Route::post('/send', [OrangTuaChatController::class, 'send'])
            ->name('send')
            ->middleware('throttle:20,1');

        Route::post('/consultation/request', [OrangTuaChatController::class, 'requestConsultation'])
            ->name('consultation.request');

        Route::post('/consultation/message', [OrangTuaChatController::class, 'sendConsultationMessage'])
            ->name('consultation.message');

        Route::post('/consultation/cancel', [OrangTuaChatController::class, 'cancelConsultation'])
            ->name('consultation.cancel');

        Route::post('/consultation/end', [OrangTuaChatController::class, 'endConsultation'])
            ->name('consultation.end');

        Route::get('/messages', [OrangTuaChatController::class, 'messages'])
            ->name('messages');

        Route::post('/archive', [OrangTuaChatController::class, 'archive'])->name('archive');

        Route::get('/history', [OrangTuaChatController::class, 'history'])->name('history');

        Route::get('/search', [OrangTuaChatController::class, 'search'])
            ->name('search');
    });

Route::get('/chat/attachment/{id}', [
    OrangTuaChatController::class,
    'attachment',
])->name('chat.attachment');
