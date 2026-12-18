<?php

namespace App\Http\Controllers\Web\Posyandu;

use App\Http\Controllers\Controller;
use App\Models\Anak;
use App\Models\JadwalPosyandu;
use App\Models\Pemeriksaan;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        abort_unless(
            $user->id_posyandu,
            403,
            'Akun belum terhubung dengan Posyandu.'
        );

        $idPosyandu = $user->id_posyandu;

        $today = today();
        $monthStart = $today->copy()->startOfMonth();

        // Statistik anak terdaftar.
        $ringkasanAnak = Anak::where('id_posyandu', $idPosyandu)
            ->selectRaw("
                COUNT(*) AS total,
                SUM(CASE WHEN jenis_kelamin = 'L' THEN 1 ELSE 0 END) AS laki_laki,
                SUM(CASE WHEN jenis_kelamin = 'P' THEN 1 ELSE 0 END) AS perempuan
            ")
            ->first();

        $totalAnak = (int) ($ringkasanAnak->total ?? 0);

        // Jumlah anak unik yang sudah diperiksa bulan ini.
        $sudahDiperiksa = Pemeriksaan::where(
            'id_posyandu',
            $idPosyandu
        )
            ->whereBetween('tgl_periksa', [
                $monthStart->toDateString(),
                $today->toDateString(),
            ])
            ->distinct()
            ->count('nik_anak');

        $belumDiperiksa = max(
            0,
            $totalAnak - $sudahDiperiksa
        );

        $cakupanPemeriksaan = $totalAnak > 0
            ? round(($sudahDiperiksa / $totalAnak) * 100)
            : 0;

        $statistik = [
            'total' => $totalAnak,
            'laki_laki' => (int) ($ringkasanAnak->laki_laki ?? 0),
            'perempuan' => (int) ($ringkasanAnak->perempuan ?? 0),
            'sudah_diperiksa' => $sudahDiperiksa,
            'belum_diperiksa' => $belumDiperiksa,
            'cakupan' => $cakupanPemeriksaan,
        ];

        // Grafik pemeriksaan enam bulan terakhir.
        $bulanGrafik = [];
        $awalPeriode = $today->copy()
            ->startOfMonth()
            ->subMonths(5);

        for ($i = 0; $i < 6; $i++) {
            $bulan = $awalPeriode->copy()->addMonths($i);

            $jumlah = Pemeriksaan::where(
                'id_posyandu',
                $idPosyandu
            )
                ->whereBetween('tgl_periksa', [
                    $bulan->copy()->startOfMonth()->toDateString(),
                    $bulan->copy()->endOfMonth()->toDateString(),
                ])
                ->distinct()
                ->count('nik_anak');

            $bulanGrafik[] = [
                'label' => $bulan->locale('id')->translatedFormat('M'),
                'bulan' => $bulan->locale('id')->translatedFormat('F Y'),
                'total' => $jumlah,
            ];
        }

        $nilaiGrafikMaksimum = max(
            1,
            ...array_column($bulanGrafik, 'total')
        );

        // Anak yang belum diperiksa bulan ini.
        $anakBelumDiperiksa = Anak::where(
            'id_posyandu',
            $idPosyandu
        )
            ->whereDoesntHave('pemeriksaan', function ($query) use ($monthStart, $today) {
                $query->whereBetween('tgl_periksa', [
                    $monthStart->toDateString(),
                    $today->toDateString(),
                ]);
            })
            ->orderBy('nama_anak')
            ->limit(5)
            ->get();

        // Jadwal kegiatan berikutnya.
        $jadwalMendatang = JadwalPosyandu::where(
            'id_posyandu',
            $idPosyandu
        )
            ->whereDate('tgl_kegiatan', '>=', $today)
            ->orderBy('tgl_kegiatan')
            ->orderBy('waktu')
            ->limit(3)
            ->get();

        // Riwayat pemeriksaan terbaru.
        $pemeriksaanTerbaru = Pemeriksaan::with('anak')
            ->where('id_posyandu', $idPosyandu)
            ->orderByDesc('tgl_periksa')
            ->orderByDesc('id_periksa')
            ->limit(5)
            ->get();

        return view('posyandu.dashboard', compact(
            'statistik',
            'bulanGrafik',
            'nilaiGrafikMaksimum',
            'anakBelumDiperiksa',
            'jadwalMendatang',
            'pemeriksaanTerbaru'
        ));
    }
}
