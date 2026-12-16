<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Anak;
use App\Models\Notifikasi;
use App\Models\Pemeriksaan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PemeriksaanController extends Controller
{
    /**
     * Menampilkan daftar pemeriksaan.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        abort_if(!$user, 401, 'Unauthenticated.');

        $query = Pemeriksaan::with([
            'anak',
            'posyandu',
        ]);

        if ($user instanceof Anak) {
            $query->where('nik_anak', $user->nik_anak);
        } elseif ($user->isBidan()) {
            $idPosyanduBinaan = $user->bidan
                ? $user->bidan->posyandu()->pluck('id_posyandu')
                : collect();

            if ($request->filled('id_posyandu')
                && $idPosyanduBinaan->contains((int) $request->id_posyandu)) {
                $query->where('id_posyandu', (int) $request->id_posyandu);
            } else {
                $query->whereIn('id_posyandu', $idPosyanduBinaan);
            }
        } elseif ($user->isPosyandu()) {
            $idPosyandu = $user->getPosyanduAktifId();

            abort_if(!$idPosyandu, 403, 'Posyandu aktif tidak ditemukan.');

            $query->where('id_posyandu', $idPosyandu);
        } else {
            abort(403, 'Akses data pemeriksaan ditolak.');
        }

        if ($request->filled('nik_anak')) {
            $query->where('nik_anak', $request->nik_anak);
        }

        if ($request->filled('tgl_dari') && $request->filled('tgl_sampai')) {
            $query->whereBetween('tgl_periksa', [
                $request->tgl_dari,
                $request->tgl_sampai,
            ]);
        }

        return response()->json([
            'success' => true,
            'data' => $query
                ->orderBy('tgl_periksa', 'desc')
                ->paginate(15),
        ]);
    }

    /**
     * Mencatat pemeriksaan baru.
     * Hanya akun Posyandu yang diizinkan.
     */
    public function store(Request $request)
    {
        $user = $request->user();

        abort_unless(
            $user && $user->isPosyandu(),
            403,
            'Hanya akun Posyandu yang dapat mencatat pemeriksaan.'
        );

        $idPosyandu = $user->getPosyanduAktifId();

        abort_if(!$idPosyandu, 403, 'Posyandu aktif tidak ditemukan.');

        $validated = $request->validate([
            'nik_anak' => 'required|string|exists:anak,nik_anak',
            'tgl_periksa' => 'required|date',
            'berat_badan' => 'nullable|numeric|min:0|max:200',
            'tinggi_badan' => 'nullable|numeric|min:0|max:300',
            'lingkar_kepala' => 'nullable|numeric|min:0|max:100',
            'keluhan' => 'nullable|string',
        ]);

        $anak = Anak::where('nik_anak', $validated['nik_anak'])
            ->where('id_posyandu', $idPosyandu)
            ->firstOrFail();

        $pemeriksaan = DB::transaction(function () use ($validated, $anak, $idPosyandu) {
            $pemeriksaan = Pemeriksaan::create([
                'nik_anak' => $anak->nik_anak,
                'id_posyandu' => $idPosyandu,
                'tgl_periksa' => $validated['tgl_periksa'],
                'berat_badan' => $validated['berat_badan'] ?? null,
                'tinggi_badan' => $validated['tinggi_badan'] ?? null,
                'lingkar_kepala' => $validated['lingkar_kepala'] ?? null,
                'keluhan' => $validated['keluhan'] ?? null,
            ]);

            Notifikasi::create([
                'nik_anak' => $anak->nik_anak,
                'pesan' => "Pemeriksaan {$anak->nama_anak} pada "
                    . $pemeriksaan->tgl_periksa->format('d/m/Y')
                    . ' telah dicatat.',
                'tgl_kirim' => now(),
                'status' => 'Belum Dibaca',
                'jenis_notif' => 'Posyandu',
            ]);

            return $pemeriksaan;
        });

        return response()->json([
            'success' => true,
            'message' => 'Pemeriksaan berhasil dicatat.',
            'data' => $pemeriksaan->load([
                'anak',
                'posyandu',
            ]),
        ], 201);
    }

    /**
     * Menampilkan detail pemeriksaan.
     */
    public function show(Request $request, $id)
    {
        $user = $request->user();

        abort_if(!$user, 401, 'Unauthenticated.');

        $query = Pemeriksaan::with([
            'anak',
            'posyandu',
        ]);

        if ($user instanceof Anak) {
            $query->where('nik_anak', $user->nik_anak);
        } elseif ($user->isBidan()) {
            $idPosyanduBinaan = $user->bidan
                ? $user->bidan->posyandu()->pluck('id_posyandu')
                : collect();

            $query->whereIn('id_posyandu', $idPosyanduBinaan);
        } elseif ($user->isPosyandu()) {
            $idPosyandu = $user->getPosyanduAktifId();

            abort_if(!$idPosyandu, 403, 'Posyandu aktif tidak ditemukan.');

            $query->where('id_posyandu', $idPosyandu);
        } else {
            abort(403, 'Akses detail pemeriksaan ditolak.');
        }

        $pemeriksaan = $query->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $pemeriksaan,
        ]);
    }

    /**
     * Memperbarui pemeriksaan.
     * Hanya akun Posyandu yang diizinkan.
     */
    public function update(Request $request, $id)
    {
        $user = $request->user();

        abort_unless(
            $user && $user->isPosyandu(),
            403,
            'Hanya akun Posyandu yang dapat memperbarui pemeriksaan.'
        );

        $idPosyandu = $user->getPosyanduAktifId();

        abort_if(!$idPosyandu, 403, 'Posyandu aktif tidak ditemukan.');

        $pemeriksaan = Pemeriksaan::where('id_posyandu', $idPosyandu)
            ->findOrFail($id);

        $validated = $request->validate([
            'tgl_periksa' => 'sometimes|required|date',
            'berat_badan' => 'sometimes|nullable|numeric|min:0|max:200',
            'tinggi_badan' => 'sometimes|nullable|numeric|min:0|max:300',
            'lingkar_kepala' => 'sometimes|nullable|numeric|min:0|max:100',
            'keluhan' => 'sometimes|nullable|string',
        ]);

        $pemeriksaan->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Pemeriksaan berhasil diperbarui.',
            'data' => $pemeriksaan->fresh([
                'anak',
                'posyandu',
            ]),
        ]);
    }

    /**
     * Menghapus pemeriksaan.
     * Hanya akun Posyandu yang diizinkan.
     */
    public function destroy(Request $request, $id)
    {
        $user = $request->user();

        abort_unless(
            $user && $user->isPosyandu(),
            403,
            'Hanya akun Posyandu yang dapat menghapus pemeriksaan.'
        );

        $idPosyandu = $user->getPosyanduAktifId();

        abort_if(!$idPosyandu, 403, 'Posyandu aktif tidak ditemukan.');

        $pemeriksaan = Pemeriksaan::where('id_posyandu', $idPosyandu)
            ->findOrFail($id);

        $pemeriksaan->delete();

        return response()->json([
            'success' => true,
            'message' => 'Pemeriksaan berhasil dihapus.',
        ]);
    }
}
