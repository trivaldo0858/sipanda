<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Anak;
use App\Models\Notifikasi;
use App\Models\OrangTua;
use App\Models\Pengguna;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnakController extends Controller
{
    /**
     * List anak — filter by posyandu aktif
     * Kader: semua anak di posyanduny
     * OrangTua: hanya anaknya sendiri
     */

    public function index(Request $request)
    {
        $user = $request->user();

        // SuperAdmin tidak boleh melihat daftar data anak.
        abort_if($user->isSuperAdmin(), 403, 'Akses data anak ditolak.');

        $query = Anak::with(['orangTua', 'posyandu']);

        if ($user->isOrangTua()) {
            $query->where('id_user', $user->id_user);
        } elseif ($user->isPosyandu() || $user->isBidan()) {
            $idPosyandu = $user->getPosyanduAktifId();

            // Jangan tampilkan seluruh data jika Posyandu tidak ditemukan.
            abort_if(!$idPosyandu, 403, 'Posyandu aktif tidak ditemukan.');

            $query->where('id_posyandu', $idPosyandu);
        } else {
            abort(403, 'Akses data anak ditolak.');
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
     * KF-004: Tambah balita baru
     * Secara otomatis mengaktifkan akses login Orang Tua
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
            'alamat' => 'required|string|max:255',
        ]);

        $idPosyandu = $user->getPosyanduAktifId();

        abort_if(
            !$idPosyandu,
            403,
            'Posyandu aktif tidak ditemukan pada akun.'
        );


        $anak = DB::transaction(function () use ($request, $idPosyandu) {
            $penggunaOrtu = Pengguna::create([
                'username' => null,
                'password' => null,
                'role' => 'OrangTua',
            ]);

            $orangTua = OrangTua::create([
                'id_user' => $penggunaOrtu->id_user,
                'nama_ibu' => $request->nama_ibu,
                'nama_ayah' => $request->nama_ayah,
                'alamat' => $request->alamat,
            ]);

            $anak = Anak::create([
                'nik_anak' => $request->nik_anak,
                'id_user' => $orangTua->id_user,
                'id_posyandu' => $idPosyandu,
                'nama_anak' => $request->nama_anak,
                'tgl_lahir' => $request->tgl_lahir,
                'jenis_kelamin' => $request->jenis_kelamin,
            ]);

            Notifikasi::create([
                'id_user' => $orangTua->id_user,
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
            'message' => 'Data anak berhasil didaftarkan. Akun Orang Tua otomatis aktif.',
            'data' => $anak->load(['orangTua', 'posyandu']),
        ], 201);
    }

    /**
     * Detail anak + riwayat pemeriksaan & imunisasi
     */
    public function show(Request $request, $nik)
    {
        $user = $request->user();

        abort_if(
            !$user || $user->isSuperAdmin(),
            403,
            'Akses data anak ditolak.'
        );

        $anak = Anak::with([
            'orangTua',
            'posyandu',
            'pemeriksaan' => fn($q) => $q->orderBy('tgl_periksa', 'desc'),
            'imunisasi.jenisVaksin',
        ])->findOrFail($nik);

        if ($user->isOrangTua()) {
            abort_unless(
                (int) $anak->id_user === (int) $user->id_user,
                403,
                'Akses ditolak.'
            );
        } elseif ($user->isPosyandu() || $user->isBidan()) {
            $idPosyandu = $user->getPosyanduAktifId();

            abort_if(
                !$idPosyandu,
                403,
                'Posyandu aktif tidak ditemukan.'
            );

            abort_unless(
                (int) $anak->id_posyandu === (int) $idPosyandu,
                403,
                'Anak tidak terdaftar di Posyandu aktif Anda.'
            );
        } else {
            abort(403, 'Akses data anak ditolak.');
        }

        return response()->json([
            'success' => true,
            'data' => array_merge($anak->toArray(), [
                'umur_bulan' => $anak->umur_bulan,
                'umur_format' => $anak->umur_format,
            ]),
        ]);
    }

    /**
     * Update data anak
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

        abort_if(
            !$idPosyandu,
            403,
            'Posyandu aktif tidak ditemukan.'
        );

        $anak = Anak::where('id_posyandu', $idPosyandu)
            ->findOrFail($nik);

        $request->validate([
            'nama_anak' => 'sometimes|string|max:100',
            'tgl_lahir' => 'sometimes|date',
            'jenis_kelamin' => 'sometimes|in:L,P',
            'nama_ayah' => 'sometimes|required|string|max:100',
            'nama_ibu' => 'sometimes|required|string|max:100',
            'alamat' => 'sometimes|required|string|max:255',
        ]);

        DB::transaction(function () use ($request, $anak) {
            $anak->update($request->only([
                'nama_anak',
                'tgl_lahir',
                'jenis_kelamin',
            ]));

            if (
                $anak->orangTua && $request->hasAny([
                    'nama_ibu',
                    'nama_ayah',
                    'alamat',
                ])
            ) {
                $anak->orangTua->update($request->only([
                    'nama_ibu',
                    'nama_ayah',
                    'alamat',
                ]));
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Data anak berhasil diperbarui.',
            'data' => $anak->fresh(['orangTua', 'posyandu']),
        ]);
    }

    /**
     * Hapus data anak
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

        abort_if(
            !$idPosyandu,
            403,
            'Posyandu aktif tidak ditemukan.'
        );

        $anak = Anak::where('id_posyandu', $idPosyandu)
            ->findOrFail($nik);

        $anak->delete();

        return response()->json([
            'success' => true,
            'message' => 'Data anak berhasil dihapus.',
        ]);
    }

    /**
     * KF-007: Data perkembangan untuk grafik KMS
     */
    public function perkembangan(Request $request, $nik)
    {
        $user = $request->user();

        abort_if(
            !$user || $user->isSuperAdmin(),
            403,
            'Akses data perkembangan anak ditolak.'
        );

        $anak = Anak::findOrFail($nik);

        if ($user->isOrangTua()) {
            abort_unless(
                (int) $anak->id_user === (int) $user->id_user,
                403,
                'Akses ditolak.'
            );
        } elseif ($user->isPosyandu() || $user->isBidan()) {
            $idPosyandu = $user->getPosyanduAktifId();

            abort_if(
                !$idPosyandu,
                403,
                'Posyandu aktif tidak ditemukan.'
            );

            abort_unless(
                (int) $anak->id_posyandu === (int) $idPosyandu,
                403,
                'Anak tidak terdaftar di Posyandu aktif Anda.'
            );
        } else {
            abort(403, 'Akses data perkembangan anak ditolak.');
        }

        $pemeriksaan = $anak->pemeriksaan()
            ->select('tgl_periksa', 'berat_badan', 'tinggi_badan', 'lingkar_kepala')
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