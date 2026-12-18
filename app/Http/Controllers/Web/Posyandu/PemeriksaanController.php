<?php

namespace App\Http\Controllers\Web\Posyandu;

use App\Http\Controllers\Controller;
use App\Models\Anak;
use App\Models\Pemeriksaan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;

class PemeriksaanController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();

        if (!$user->id_posyandu) {
            abort(403, 'Akun belum terhubung dengan Posyandu.');
        }

        $idPosyandu = $user->id_posyandu;

        $anak = Anak::where('id_posyandu', $idPosyandu)
            ->orderBy('nama_anak')
            ->get();

        // Pertahankan pilihan anak setelah validasi formulir gagal.
        $nikTerpilih = $request->input(
            'nik_anak',
            $request->old('nik_anak')
        );

        $selectedAnak = null;

        if (!empty($nikTerpilih)) {
            $selectedAnak = Anak::where('id_posyandu', $idPosyandu)
                ->where('nik_anak', $nikTerpilih)
                ->first();
        }

        $pemeriksaanHariIni = Pemeriksaan::where(
            'id_posyandu',
            $idPosyandu
        )
            ->whereDate('tgl_periksa', today())
            ->distinct()
            ->count('nik_anak');

        $riwayatTerbaru = Pemeriksaan::with('anak')
            ->where('id_posyandu', $idPosyandu)
            ->orderByDesc('tgl_periksa')
            ->orderByDesc('id_periksa')
            ->limit(8)
            ->get();

        return view('posyandu.pemeriksaan.index', compact(
            'anak',
            'selectedAnak',
            'pemeriksaanHariIni',
            'riwayatTerbaru',
        ));
    }

    public function store(Request $request)
    {
        $user = Auth::user();

        if (!$user->id_posyandu) {
            abort(403, 'Akun belum terhubung dengan Posyandu.');
        }

        $validated = $request->validate([
            'nik_anak' => [
                'required',
                'string',
                Rule::exists('anak', 'nik_anak')
                    ->where('id_posyandu', $user->id_posyandu),
            ],
            'tgl_periksa' => [
                'required',
                'date',
                'before_or_equal:today',
            ],
            'berat_badan' => [
                'required',
                'numeric',
                'min:0',
                'max:200',
            ],
            'tinggi_badan' => [
                'required',
                'numeric',
                'min:0',
                'max:300',
            ],
            'lingkar_kepala' => [
                'nullable',
                'numeric',
                'min:0',
                'max:100',
            ],
            'keluhan' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        Pemeriksaan::create([
            ...$validated,
            'id_posyandu' => $user->id_posyandu,
        ]);

        Cache::forget(
            'prediction_anak_' . $validated['nik_anak']
        );

        return redirect()
            ->route('posyandu.pemeriksaan.index', [
                'nik_anak' => $validated['nik_anak'],
            ])
            ->with('success', 'Data pemeriksaan berhasil disimpan.');
    }
}
