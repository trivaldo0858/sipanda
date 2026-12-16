<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Posyandu;
use Illuminate\Http\Request;

class PosyanduController extends Controller
{
    public function list()
    {
        $posyandu = Posyandu::select(
            'id_posyandu',
            'nama_posyandu',
            'desa_kelurahan',
            'kecamatan',
            'kabupaten_kota'
        )->orderBy('nama_posyandu')->get();

        return response()->json([
            'success' => true,
            'data' => $posyandu,
        ]);
    }

    /**
     * Daftar Posyandu binaan Bidan yang sedang login.
     */
    public function bidanPosyandu(Request $request)
    {
        $bidan = $request->user()?->bidan;

        abort_unless($bidan, 403, 'Profil Bidan belum terhubung dengan akun.');

        $posyandu = $bidan->posyandu()
            ->select(
                'id_posyandu',
                'nama_posyandu',
                'desa_kelurahan',
                'kecamatan',
                'kabupaten_kota',
                'alamat'
            )
            ->orderBy('nama_posyandu')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $posyandu,
        ]);
    }

    public function profil(Request $request)
    {
        $user = $request->user();
        $idPosyandu = $user?->getPosyanduAktifId()
            ?? $user?->id_posyandu
            ?? $request->input('id_posyandu');

        // Fallback untuk Bidan: gunakan Posyandu binaan bila posyandu aktif kosong.
        if (!$idPosyandu && $user && method_exists($user, 'isBidan') && $user->isBidan()) {
            $idPosyandu = $user->bidan?->posyandu()->value('id_posyandu');
        }

        abort_if(!$idPosyandu, 403, 'Posyandu tidak ditemukan untuk akun ini.');

        $posyandu = Posyandu::withCount(['anak', 'bidan'])
            ->findOrFail($idPosyandu);

        return response()->json([
            'success' => true,
            'data' => [
                'id_posyandu' => $posyandu->id_posyandu,
                'nama_posyandu' => $posyandu->nama_posyandu,
                'kecamatan' => $posyandu->kecamatan,
                'desa_kelurahan' => $posyandu->desa_kelurahan,
                'alamat' => $posyandu->alamat,
                'kabupaten_kota' => $posyandu->kabupaten_kota,
                'total_anak' => $posyandu->anak_count,
                'total_bidan' => $posyandu->bidan_count
            ],
        ]);
    }

    public function updateProfil(Request $request)
    {
        $request->validate([
            'alamat' => 'nullable|string',
            'desa_kelurahan' => 'nullable|string|max:100',
            'kecamatan' => 'nullable|string|max:100',
        ]);

        $user = $request->user();
        $idPosyandu = $user?->getPosyanduAktifId()
            ?? $user?->id_posyandu
            ?? $request->input('id_posyandu');
        $posyandu = Posyandu::findOrFail($idPosyandu);

        $posyandu->update($request->only([
            'alamat',
            'desa_kelurahan',
            'kecamatan',
        ]));

        return response()->json([
            'success' => true,
            'message' => 'Profil posyandu berhasil diperbarui.',
            'data' => $posyandu,
        ]);
    }

    /**
     * Detail posyandu by ID (public)
     */
    public function show($id)
    {
        $posyandu = Posyandu::select(
            'id_posyandu',
            'nama_posyandu',
            'desa_kelurahan',
            'kecamatan',
            'kabupaten_kota',
            'alamat'
        )->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $posyandu,
        ]);
    }
}