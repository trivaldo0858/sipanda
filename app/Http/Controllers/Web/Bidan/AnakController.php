<?php

namespace App\Http\Controllers\Web\Bidan;

use App\Http\Controllers\Controller;
use App\Models\Anak;
use App\Models\Pemeriksaan;
use Illuminate\Http\Request;

class AnakController extends Controller
{
    public function index(Request $request)
    {
        $pengguna = $request->user();

        abort_unless($pengguna && $pengguna->isBidan(), 403);

        $bidan = $pengguna->bidan;

        abort_unless(
            $bidan,
            403,
            'Profil Bidan belum terhubung dengan akun.'
        );

        // Ambil seluruh Posyandu binaan Bidan.
        $posyandu = $bidan->posyandu()
            ->orderBy('nama_posyandu')
            ->get();

        $idPosyandu = $posyandu->pluck('id_posyandu');

        // Ambil seluruh anak dari Posyandu binaan.
        $query = Anak::with('posyandu')
            ->whereIn('id_posyandu', $idPosyandu);

        // Filter berdasarkan Posyandu.
        if ($request->filled('id_posyandu')) {
            $query->where('id_posyandu', $request->id_posyandu);
        }

        // Pencarian berdasarkan nama atau NIK anak.
        if ($request->filled('q')) {
            $keyword = $request->q;

            $query->where(function ($q) use ($keyword) {
                $q->where('nama_anak', 'like', "%{$keyword}%")
                    ->orWhere('nik_anak', 'like', "%{$keyword}%");
            });
        }

        $anak = $query->orderBy('nama_anak', 'asc')
            ->paginate(10)
            ->withQueryString();

        return view('bidan.anak.index', compact(
            'bidan',
            'anak',
            'posyandu'
        ));
    }

    public function show(Request $request, string $nik)
    {
        $pengguna = $request->user();

        abort_unless($pengguna && $pengguna->isBidan(), 403);

        $bidan = $pengguna->bidan;

        abort_unless(
            $bidan,
            403,
            'Profil Bidan belum terhubung dengan akun.'
        );

        // Ambil ID seluruh Posyandu binaan Bidan.
        $idPosyandu = $bidan->posyandu()
            ->pluck('id_posyandu');

        // Bidan hanya dapat membuka detail anak dari Posyandu binaannya.
        $anak = Anak::with('posyandu')
            ->whereIn('id_posyandu', $idPosyandu)
            ->findOrFail($nik);

        // Ambil riwayat pemeriksaan sesuai Posyandu anak.
        $riwayat = Pemeriksaan::where('nik_anak', $anak->nik_anak)
            ->where('id_posyandu', $anak->id_posyandu)
            ->orderBy('tgl_periksa', 'desc')
            ->paginate(10);

        // Ambil riwayat imunisasi anak.
        $riwayatImunisasi = $anak->imunisasi()
            ->with(['jenisVaksin', 'bidan'])
            ->get();

        return view('bidan.anak.detail', compact(
            'bidan',
            'anak',
            'riwayat',
            'riwayatImunisasi'
        ));
    }
}
