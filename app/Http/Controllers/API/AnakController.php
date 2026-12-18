<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Anak;
use App\Models\Notifikasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnakController extends Controller
{
    /**
     * Daftar anak berdasarkan hak akses akun.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        abort_if(!$user, 401, 'Unauthenticated.');

        if ($user instanceof Anak) {
            $query = Anak::where('nik_anak', $user->nik_anak)
                ->with('posyandu');
        } elseif ($user->isBidan()) {
            // Bidan melihat seluruh Posyandu binaannya.
            $idPosyandu = $user->bidan
                ? $user->bidan->posyandu()->pluck('id_posyandu')
                : collect();

            $query = Anak::with('posyandu')
                ->whereIn('id_posyandu', $idPosyandu);
        } elseif ($user->isPosyandu()) {
            $idPosyandu = $user->getPosyanduAktifId();

            abort_if(!$idPosyandu, 403, 'Posyandu aktif tidak ditemukan.');

            $query = Anak::with('posyandu')
                ->where('id_posyandu', $idPosyandu);
        } else {
            abort(403, 'Akses data anak ditolak.');
        }

        if ($request->filled('id_posyandu')) {
            $query->where('id_posyandu', $request->id_posyandu);
        }

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('nama_anak', 'like', '%' . $request->search . '%')
                    ->orWhere('nik_anak', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->filled('jenis_kelamin')) {
            $query->where('jenis_kelamin', $request->jenis_kelamin);
        }

        return response()->json([
            'success' => true,
            'data' => $query->paginate(15),
        ]);
    }

    /**
     * Mendaftarkan anak baru.
     * Hanya akun Posyandu yang dapat mengakses.
     */
    public function store(Request $request)
    {
        $user = $request->user();

        abort_unless(
            $user && $user->isPosyandu(),
            403,
            'Hanya akun Posyandu yang dapat mendaftarkan anak.'
        );

        $request->validate([
            'nik_anak' => 'required|string|size:16|unique:anak,nik_anak',
            'nama_anak' => 'required|string|max:100',
            'tgl_lahir' => 'required|date',
            'jenis_kelamin' => 'required|in:L,P',
            'nama_ayah' => 'required|string|max:100',
            'nama_ibu' => 'required|string|max:100',
            'alamat' => 'nullable|string|max:255',
        ]);

        $idPosyandu = $user->getPosyanduAktifId();

        abort_if(
            !$idPosyandu,
            403,
            'Posyandu aktif tidak ditemukan pada akun.'
        );

        $anak = DB::transaction(function () use ($request, $idPosyandu) {
            $anak = Anak::create([
                'nik_anak' => $request->nik_anak,
                'id_posyandu' => $idPosyandu,
                'nama_anak' => $request->nama_anak,
                'tgl_lahir' => $request->tgl_lahir,
                'jenis_kelamin' => $request->jenis_kelamin,
                'nama_ayah' => $request->nama_ayah,
                'nama_ibu' => $request->nama_ibu,
                'alamat' => $request->alamat,
            ]);

            Notifikasi::create([
                'nik_anak' => $anak->nik_anak,
                'pesan' => "Selamat! Data {$anak->nama_anak} telah terdaftar di Posyandu. Anda dapat login menggunakan NIK anak dan tanggal lahir.",
                'tgl_kirim' => now(),
                'status' => 'Belum Dibaca',
                'jenis_notif' => 'Umum',
            ]);

            return $anak;
        });

        return response()->json([
            'success' => true,
            'message' => 'Data anak berhasil didaftarkan.',
            'data' => $anak->load('posyandu'),
        ], 201);
    }

    /**
     * Detail anak dan riwayat pemeriksaan serta imunisasi.
     */
    public function show(Request $request, $nik)
    {
        $user = $request->user();

        abort_if(!$user, 401, 'Unauthenticated.');

        $query = Anak::with([
            'posyandu',
            'pemeriksaan' => fn($q) => $q->orderBy('tgl_periksa', 'desc'),
            'imunisasi.jenisVaksin',
        ]);

        if ($user instanceof Anak) {
            $query->where('nik_anak', $user->nik_anak);
        } elseif ($user->isBidan()) {
            $idPosyandu = $user->bidan
                ? $user->bidan->posyandu()->pluck('id_posyandu')
                : collect();

            $query->whereIn('id_posyandu', $idPosyandu);
        } elseif ($user->isPosyandu()) {
            $idPosyandu = $user->getPosyanduAktifId();

            abort_if(!$idPosyandu, 403, 'Posyandu aktif tidak ditemukan.');

            $query->where('id_posyandu', $idPosyandu);
        } else {
            abort(403, 'Akses data anak ditolak.');
        }

        $anak = $query->findOrFail($nik);

        return response()->json([
            'success' => true,
            'data' => array_merge($anak->toArray(), [
                'umur_bulan' => $anak->umur_bulan,
                'umur_format' => $anak->umur_format,
            ]),
        ]);
    }

    /**
     * Memperbarui data anak.
     * Hanya akun Posyandu yang dapat mengakses.
     */
    public function update(Request $request, $nik)
    {
        $user = $request->user();

        abort_unless(
            $user && $user->isPosyandu(),
            403,
            'Hanya akun Posyandu yang dapat memperbarui data anak.'
        );

        $idPosyandu = $user->getPosyanduAktifId();

        abort_if(!$idPosyandu, 403, 'Posyandu aktif tidak ditemukan.');

        $anak = Anak::where('id_posyandu', $idPosyandu)
            ->findOrFail($nik);

        $data = $request->validate([
            'nama_anak' => 'sometimes|required|string|max:100',
            'tgl_lahir' => 'sometimes|required|date',
            'jenis_kelamin' => 'sometimes|required|in:L,P',
            'nama_ayah' => 'sometimes|required|string|max:100',
            'nama_ibu' => 'sometimes|required|string|max:100',
            'alamat' => 'sometimes|nullable|string|max:255',
        ]);

        $anak->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Data anak berhasil diperbarui.',
            'data' => $anak->fresh('posyandu'),
        ]);
    }

    /**
     * Menghapus data anak.
     * Hanya akun Posyandu yang dapat mengakses.
     */
    public function destroy(Request $request, $nik)
    {
        $user = $request->user();

        abort_unless(
            $user && $user->isPosyandu(),
            403,
            'Hanya akun Posyandu yang dapat menghapus data anak.'
        );

        $idPosyandu = $user->getPosyanduAktifId();

        abort_if(!$idPosyandu, 403, 'Posyandu aktif tidak ditemukan.');

        $anak = Anak::where('id_posyandu', $idPosyandu)
            ->findOrFail($nik);

        $anak->delete();

        return response()->json([
            'success' => true,
            'message' => 'Data anak berhasil dihapus.',
        ]);
    }

    /**
     * Data perkembangan anak untuk grafik KMS.
     */
    public function perkembangan(Request $request, $nik)
    {
        $user = $request->user();

        abort_if(!$user, 401, 'Unauthenticated.');

        if ($user instanceof Anak) {
            $anak = Anak::where('nik_anak', $user->nik_anak)
                ->findOrFail($nik);
        } elseif ($user->isBidan()) {
            $idPosyandu = $user->bidan
                ? $user->bidan->posyandu()->pluck('id_posyandu')
                : collect();

            $anak = Anak::whereIn('id_posyandu', $idPosyandu)
                ->findOrFail($nik);
        } elseif ($user->isPosyandu()) {
            $idPosyandu = $user->getPosyanduAktifId();

            abort_if(!$idPosyandu, 403, 'Posyandu aktif tidak ditemukan.');

            $anak = Anak::where('id_posyandu', $idPosyandu)
                ->findOrFail($nik);
        } else {
            abort(403, 'Akses data perkembangan anak ditolak.');
        }

        $pemeriksaan = $anak->pemeriksaan()
            ->select(
                'tgl_periksa',
                'berat_badan',
                'tinggi_badan',
                'lingkar_kepala'
            )
            ->orderBy('tgl_periksa', 'asc')
            ->get()
            ->map(fn($p) => [
                'tgl_periksa' => $p->tgl_periksa->format('Y-m-d'),
                'umur_bulan' => $anak->tgl_lahir->diffInMonths($p->tgl_periksa),
                'berat_badan' => $p->berat_badan,
                'tinggi_badan' => $p->tinggi_badan,
                'lingkar_kepala' => $p->lingkar_kepala,
            ]);

        return response()->json([
            'success' => true,
            'data' => [
                'anak' => [
                    'nik_anak' => $anak->nik_anak,
                    'nama_anak' => $anak->nama_anak,
                    'tgl_lahir' => $anak->tgl_lahir->format('Y-m-d'),
                    'jenis_kelamin' => $anak->jenis_kelamin,
                    'umur_bulan' => $anak->umur_bulan,
                    'umur_format' => $anak->umur_format,
                ],
                'pemeriksaan' => $pemeriksaan,
                'total_data' => $pemeriksaan->count(),
            ],
        ]);
    }
}
