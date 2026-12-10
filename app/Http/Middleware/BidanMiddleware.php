<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BidanMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $pengguna = $request->user();

        // Memastikan pengguna memiliki role Bidan.
        abort_unless(
            $pengguna && $pengguna->isBidan(),
            403,
            'Akses hanya untuk Bidan.'
        );

        // Logout harus tetap bisa dilakukan meskipun
        // profil atau wilayah tugas Bidan bermasalah.
        if ($request->routeIs('bidan.logout')) {
            return $next($request);
        }

        // Memastikan akun memiliki profil Bidan.
        $bidan = $pengguna->bidan;

        abort_unless(
            $bidan,
            403,
            'Profil Bidan belum terhubung dengan akun.'
        );

        // Memastikan wilayah tugas Bidan valid.
        // Gunakan relasi padaPengguna model karena id_posyandu dan posyandu() defini di sini.
        abort_unless(
            $pengguna->id_posyandu && $pengguna->posyandu()->exists(),
            403,
            'Wilayah tugas Bidan belum ditentukan atau tidak valid.'
        );

        return $next($request);
    }
}
