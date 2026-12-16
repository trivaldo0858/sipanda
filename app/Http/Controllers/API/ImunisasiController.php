<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Imunisasi;
use App\Models\JenisVaksin;
use App\Models\Notifikasi;
use Illuminate\Http\Request;
use App\Models\Anak;

class ImunisasiController extends Controller
{
    /**
     * List imunisasi — filter by posyandu aktif
     */


    public function index(Request $request)
    {
        $user = $request->user();

        $query = Imunisasi::with(['anak.posyandu', 'bidan', 'jenisVaksin']);

        if ($user instanceof Anak) {
            // Akun Anak hanya dapat melihat imunisasinya sendiri.
            $query->where('nik_anak', $user->nik_anak);
        } else {
            if ($user->isBidan()) {
                $idPosyanduBinaan = $user->bidan
                    ? $user->bidan->posyandu()->pluck('id_posyandu')
                    : collect();

                $idPosyandu = $request->filled('id_posyandu')
                    && $idPosyanduBinaan->contains((int) $request->id_posyandu)
                    ? (int) $request->id_posyandu
                    : null;

                $query->whereHas('anak', function ($q) use (
                    $idPosyanduBinaan,
                    $idPosyandu
                ) {
                    if ($idPosyandu) {
                        $q->where('id_posyandu', $idPosyandu);
                    } else {
                        $q->whereIn('id_posyandu', $idPosyanduBinaan);
                    }
                });
            } else {
                // Akun Posyandu menggunakan Posyandu aktif.
                $idPosyandu = $user->getPosyanduAktifId()
                    ?? $user->id_posyandu;

                if ($idPosyandu) {
                    $query->whereHas(
                        'anak',
                        fn($q) => $q->where('id_posyandu', $idPosyandu)
                    );
                }
            }

            if ($request->filled('nik_anak')) {
                $query->where('nik_anak', $request->nik_anak);
            }

            if ($request->filled('search')) {
                $search = $request->search;
                $query->whereHas('anak', function ($q) use ($search) {
                    $q->where('nama_anak', 'like', "%{$search}%")
                        ->orWhere('nik_anak', 'like', "%{$search}%");
                });
            }
        }

        if ($request->filled('id_vaksin')) {
            $query->where('id_vaksin', $request->id_vaksin);
        }

        return response()->json([
            'success' => true,
            'data' => $query
                ->orderBy('tgl_pemberian', 'desc')
                ->paginate(15),
        ]);
    }



    /**
     * KF-006: Catat imunisasi baru (Bidan only)
     */
    public function store(Request $request)
    {
        $request->validate([
            'nik_anak' => 'required|exists:anak,nik_anak',
            'id_vaksin' => 'required|exists:jenis_vaksin,id_vaksin',
            'urutan_dosis' => 'nullable|integer|min:1|max:255',
            'tgl_pemberian' => 'required|date|before_or_equal:today',
            'catatan' => 'nullable|string',
        ]);

        $user = $request->user();
        $bidan = $user->bidan;

        // Pastikan anak berada pada Posyandu binaan Bidan.
        if ($bidan) {
            $idPosyanduBinaan = $bidan->posyandu()->pluck('id_posyandu');
            $anakValid = Anak::where('nik_anak', $request->nik_anak)
                ->whereIn('id_posyandu', $idPosyanduBinaan)
                ->exists();

            abort_unless(
                $anakValid,
                403,
                'Anak tidak terdaftar pada Posyandu wilayah tugas Anda.'
            );
        }

        $imunisasi = Imunisasi::create([
            'nik_anak' => $request->nik_anak,
            'nip_bidan' => $bidan?->nip,
            'id_vaksin' => $request->id_vaksin,
            'urutan_dosis' => $request->urutan_dosis,
            'tgl_pemberian' => $request->tgl_pemberian,
        ]);

        // Notifikasi ke OrangTua
        $anak = $imunisasi->anak;
        $vaksin = $imunisasi->jenisVaksin;

        Notifikasi::create([
            'nik_anak' => $anak->nik_anak,
            'pesan' => "Imunisasi {$vaksin->nama_vaksin} telah diberikan kepada {$anak->nama_anak}.",
            'tgl_kirim' => now(),
            'status' => 'Belum Dibaca',
            'jenis_notif' => 'Imunisasi',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Imunisasi berhasil dicatat.',
            'data' => $imunisasi->load(['anak', 'bidan', 'jenisVaksin']),
        ], 201);
    }

    /**
     * Detail imunisasi
     */
    public function show($id)
    {
        $imunisasi = Imunisasi::with([
            'anak.posyandu',
            'bidan',
            'jenisVaksin',
        ])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $imunisasi,
        ]);
    }

    /**
     * Update imunisasi
     */
    public function update(Request $request, $id)
    {
        $imunisasi = Imunisasi::findOrFail($id);

        $request->validate([
            'id_vaksin' => 'sometimes|exists:jenis_vaksin,id_vaksin',
            'urutan_dosis' => 'nullable|integer|min:1|max:255',
            'tgl_pemberian' => 'sometimes|date|before_or_equal:today',
        ]);

        $imunisasi->update($request->only([
            'id_vaksin',
            'urutan_dosis',
            'tgl_pemberian',
        ]));

        return response()->json([
            'success' => true,
            'message' => 'Imunisasi berhasil diperbarui.',
            'data' => $imunisasi->fresh(['anak', 'bidan', 'jenisVaksin']),
        ]);
    }

    /**
     * Hapus imunisasi
     */
    public function destroy($id)
    {
        Imunisasi::findOrFail($id)->delete();

        return response()->json([
            'success' => true,
            'message' => 'Data imunisasi berhasil dihapus.',
        ]);
    }

    /**
     * List semua jenis vaksin (untuk dropdown)
     */
    public function jenisVaksin()
    {
        return response()->json([
            'success' => true,
            'data' => JenisVaksin::all(),
        ]);
    }

    /**
     * Riwayat imunisasi anak (timeline)
     */

    public function riwayat(Request $request, $nik)
    {
        $user = $request->user();

        if ($user instanceof Anak && $user->nik_anak !== $nik) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki akses ke riwayat imunisasi anak ini.',
            ], 403);
        }

        $imunisasi = Imunisasi::where('nik_anak', $nik)
            ->with(['jenisVaksin', 'bidan'])
            ->orderBy('tgl_pemberian', 'asc')
            ->get()
            ->map(fn($i) => [
                'id_imunisasi' => $i->id_imunisasi,
                'nik_anak' => $i->nik_anak,
                'nama_vaksin' => $i->jenisVaksin?->nama_vaksin,
                'urutan_dosis' => $i->urutan_dosis,
                'tgl_pemberian' => $i->tgl_pemberian->format('Y-m-d'),
                'nama_bidan' => $i->bidan?->nama_bidan,
            ]);

        return response()->json([
            'success' => true,
            'data' => $imunisasi,
        ]);
    }

}