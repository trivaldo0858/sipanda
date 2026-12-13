<?php

namespace App\Http\Controllers\Web\Bidan;

use App\Http\Controllers\Controller;
use App\Models\Anak;
use App\Models\Imunisasi;
use App\Models\Pemeriksaan;
use Illuminate\Http\Request;

class DashboardController extends Controller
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

        // Ambil seluruh Posyandu yang menjadi wilayah tugas Bidan.
        $posyandu = $bidan->posyandu()->get();

        $idPosyandu = $posyandu->pluck('id_posyandu');

        // Statistik gabungan seluruh Posyandu binaan.
        $stats = [
            'total_posyandu' => $posyandu->count(),

            'total_anak' => Anak::whereIn(
                'id_posyandu',
                $idPosyandu
            )->count(),

            'total_pemeriksaan' => Pemeriksaan::whereIn(
                'id_posyandu',
                $idPosyandu
            )->count(),

            'total_imunisasi' => Imunisasi::whereHas(
                'anak',
                function ($query) use ($idPosyandu) {
                    $query->whereIn('id_posyandu', $idPosyandu);
                }
            )->count(),
        ];

        // Aktivitas pemeriksaan dari seluruh Posyandu.
        $aktivitasPemeriksaan = Pemeriksaan::with([
            'anak',
            'posyandu',
        ])
            ->whereIn('id_posyandu', $idPosyandu)
            ->get()
            ->map(function ($pemeriksaan) {
                return [
                    'jenis' => 'Pemeriksaan',
                    'nama_anak' => $pemeriksaan->anak?->nama_anak ?? '-',
                    'keterangan' => 'Pemeriksaan kesehatan',
                    'lokasi' => $pemeriksaan->posyandu?->nama_posyandu ?? '-',
                    'tanggal' => $pemeriksaan->tgl_periksa,
                ];
            });

        // Aktivitas imunisasi dari seluruh Posyandu.
        $aktivitasImunisasi = Imunisasi::with([
            'anak.posyandu',
            'jenisVaksin',
        ])
            ->whereHas('anak', function ($query) use ($idPosyandu) {
                $query->whereIn('id_posyandu', $idPosyandu);
            })
            ->get()
            ->map(function ($imunisasi) {
                $namaVaksin = $imunisasi->jenisVaksin?->nama_vaksin
                    ?? 'Imunisasi';

                return [
                    'jenis' => 'Imunisasi',
                    'nama_anak' => $imunisasi->anak?->nama_anak ?? '-',
                    'keterangan' => $namaVaksin
                        . ($imunisasi->urutan_dosis
                            ? ' - Dosis ' . $imunisasi->urutan_dosis
                            : ''),
                    'lokasi' => $imunisasi->anak?->posyandu?->nama_posyandu ?? '-',
                    'tanggal' => $imunisasi->tgl_pemberian,
                ];
            });

        // Gabungkan dan ambil lima aktivitas terbaru.
        $aktivitasTerbaru = $aktivitasPemeriksaan
            ->concat($aktivitasImunisasi)
            ->sortByDesc('tanggal')
            ->take(5)
            ->values();

        return view('bidan.dashboard.index', compact(
            'bidan',
            'posyandu',
            'stats',
            'aktivitasTerbaru'
        ));
    }
}
