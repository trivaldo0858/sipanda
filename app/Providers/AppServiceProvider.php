<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Models\KonsultasiBidan;
use App\Models\PesanPercakapan;
use Illuminate\Support\Facades\View;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('layouts.bidan', function ($view) {
            $user = auth()->user();
            $bidan = $user?->bidan;

            $jumlahNotifikasiKonsultasi = 0;

            if ($bidan) {
                $konsultasiMenunggu = KonsultasiBidan::query()
                    ->where('nip_bidan', $bidan->nip)
                    ->where('status', 'menunggu')
                    ->count();

                $percakapanAktif = KonsultasiBidan::query()
                    ->select('percakapan_id')
                    ->where('nip_bidan', $bidan->nip)
                    ->where('status', 'sedang_dilayani');

                $pesanBelumDibaca = PesanPercakapan::query()
                    ->whereIn('percakapan_id', $percakapanAktif)
                    ->where('pengirim', 'orang_tua')
                    ->whereNull('dibaca_bidan_at')
                    ->count();

                $jumlahNotifikasiKonsultasi = $konsultasiMenunggu + $pesanBelumDibaca;
            }

            $view->with('jumlahNotifikasiKonsultasi', $jumlahNotifikasiKonsultasi);
        });
    }
}
