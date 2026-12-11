<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Bidan;
use App\Models\Imunisasi;
use App\Models\Laporan;
use App\Models\Pemeriksaan;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\LaporanExport;

class LaporanController extends Controller
{
    /**
     * List laporan — filter by posyandu aktif
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $idPosyandu = $user?->getPosyanduAktifId()
            ?? $user?->id_posyandu
            ?? $request->input('id_posyandu');

        $query = Laporan::with(['posyandu', 'bidan'])
            ->whereHas('bidan', fn ($bidanQuery) =>
                $bidanQuery->where('id_posyandu', $idPosyandu)
            );

        if ($request->filled('jenis_laporan')) {
            $query->where(
                'jenis_laporan',
                $this->mapJenisLaporan($request->jenis_laporan)
            );
        }

        return response()->json([
            'success' => true,
            'data' => $query->orderBy('tgl_cetak', 'desc')->paginate(15),
        ]);
    }

    /**
     * KF-010: Generate laporan baru
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'jenis_laporan' => 'required|in:Bulanan,Tahunan,Pemeriksaan,Imunisasi,Gabungan',
            'periode_awal' => 'required|date',
            'periode_akhir' => 'required|date|after_or_equal:periode_awal',
            'id_posyandu' => 'sometimes|required|integer|exists:posyandu,id_posyandu',
        ]);

        $user = $request->user();
        $idPosyandu = $user?->getPosyanduAktifId()
            ?? $user?->id_posyandu
            ?? $request->input('id_posyandu');

        if (! $idPosyandu) {
            return response()->json([
                'success' => false,
                'message' => 'ID Posyandu tidak ditemukan pada akun atau permintaan.',
            ], 422);
        }
        $bidanQuery = Bidan::where('id_posyandu', $idPosyandu);

        if ($user->isBidan()) {
            $bidanQuery->where('id_user', $user->id_user);
        }

        $nipBidan = $bidanQuery->value('nip');

        if (! $nipBidan) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ada Bidan terdaftar pada Posyandu ini.',
            ], 422);
        }

        $laporan = Laporan::create([
            'nip_bidan' => $nipBidan,
            'jenis_laporan' => $this->mapJenisLaporan($validated['jenis_laporan']),
            'periode_awal' => $validated['periode_awal'],
            'periode_akhir' => $validated['periode_akhir'],
            'tgl_cetak' => today(),
        ]);

        $ringkasan = $this->getRingkasan(
            $validated['jenis_laporan'],
            $validated['periode_awal'],
            $validated['periode_akhir'],
            $idPosyandu
        );

        return response()->json([
            'success' => true,
            'message' => 'Laporan berhasil dibuat.',
            'data' => array_merge(
                $laporan->load(['posyandu', 'bidan'])->toArray(),
                ['ringkasan' => $ringkasan]
            ),
        ], 201);
    }

    /**
     * Detail laporan + ringkasan data
     */
    public function show(Request $request, $id)
    {
        $laporan = Laporan::with(['posyandu', 'bidan'])->findOrFail($id);
        $ringkasan = $this->getRingkasan(
            $laporan->jenis_laporan,
            $laporan->periode_awal,
            $laporan->periode_akhir,
            $laporan->id_posyandu
        );

        return response()->json([
            'success' => true,
            'data' => array_merge(
                $laporan->toArray(),
                ['ringkasan' => $ringkasan]
            ),
        ]);
    }

    /**
     * Hapus laporan
     */
    public function destroy($id)
    {
        Laporan::findOrFail($id)->delete();

        return response()->json([
            'success' => true,
            'message' => 'Laporan berhasil dihapus.',
        ]);
    }

    /**
     * Export PDF
     */
    public function exportPdf(Request $request, $id)
    {
        $laporan = Laporan::with(['posyandu', 'bidan'])->findOrFail($id);
        $ringkasan = $this->getRingkasan(
            $laporan->jenis_laporan,
            $laporan->periode_awal,
            $laporan->periode_akhir,
            $laporan->id_posyandu
        );
        $detail = $this->getDetail(
            $laporan->jenis_laporan,
            $laporan->periode_awal,
            $laporan->periode_akhir,
            $laporan->id_posyandu
        );

        $pdf = Pdf::loadView('laporan.pdf', compact('laporan', 'ringkasan', 'detail'))
            ->setPaper('a4', 'portrait');

        $namaFile = "Laporan_{$laporan->jenis_laporan}_{$laporan->periode_awal->format('Y-m')}.pdf";

        return $pdf->download($namaFile);
    }

    /**
     * Export Excel
     */
    public function exportExcel($id)
    {
        $laporan = Laporan::with(['posyandu', 'bidan'])->findOrFail($id);
        $namaFile = "Laporan_{$laporan->jenis_laporan}_{$laporan->periode_awal->format('Y-m')}.xlsx";

        return Excel::download(new LaporanExport($laporan), $namaFile);
    }

    // ── Helper: ringkasan statistik ───────────────────────────────────
    private function getRingkasan(
        string $jenis,
        $periodeAwal,
        $periodeAkhir,
        ?int $idPosyandu
    ): array {
        $ringkasan = [];

        if (in_array($jenis, ['Pemeriksaan', 'Gabungan', 'Bulanan', 'Tahunan'])) {
            $pemeriksaan = Pemeriksaan::whereBetween('tgl_periksa', [$periodeAwal, $periodeAkhir])
                ->when($idPosyandu, fn($q) => $q->where('id_posyandu', $idPosyandu))
                ->get();

            $ringkasan['pemeriksaan'] = [
                'total' => $pemeriksaan->count(),
                'total_anak' => $pemeriksaan->pluck('nik_anak')->unique()->count(),
                'rata_berat_badan' => round(
                    $pemeriksaan->whereNotNull('berat_badan')->avg('berat_badan'),
                    2
                ),
                'rata_tinggi_badan' => round(
                    $pemeriksaan->whereNotNull('tinggi_badan')->avg('tinggi_badan'),
                    2
                ),
            ];
        }

        if (in_array($jenis, ['Imunisasi', 'Gabungan', 'Bulanan', 'Tahunan'])) {
            $imunisasi = Imunisasi::whereBetween('tgl_pemberian', [$periodeAwal, $periodeAkhir])
                ->when($idPosyandu, fn ($q) => $q->whereHas(
                    'anak',
                    fn ($anakQuery) => $anakQuery->where('id_posyandu', $idPosyandu)
                ))
                ->with('jenisVaksin')
                ->get();

            $ringkasan['imunisasi'] = [
                'total' => $imunisasi->count(),
                'total_anak' => $imunisasi->pluck('nik_anak')->unique()->count(),
                'per_vaksin' => $imunisasi
                    ->groupBy('jenisVaksin.nama_vaksin')
                    ->map->count(),
            ];
        }

        return $ringkasan;
    }

    // ── Helper: detail data untuk tabel laporan ───────────────────────
    private function getDetail(
        string $jenis,
        $periodeAwal,
        $periodeAkhir,
        ?int $idPosyandu
    ): array {
        $detail = [];

        if (in_array($jenis, ['Pemeriksaan', 'Gabungan', 'Bulanan', 'Tahunan'])) {
            $detail['pemeriksaan'] = Pemeriksaan::whereBetween('tgl_periksa', [$periodeAwal, $periodeAkhir])
                ->when($idPosyandu, fn($q) => $q->where('id_posyandu', $idPosyandu))
                ->with(['anak.orangTua', 'bidan'])
                ->orderBy('tgl_periksa')
                ->get()
                ->map(fn($p) => [
                    'nama_anak' => $p->anak->nama_anak ?? '-',
                    'nama_ibu' => $p->anak->orangTua->nama_ibu ?? '-',
                    'tgl_periksa' => $p->tgl_periksa->format('d/m/Y'),
                    'berat_badan' => $p->berat_badan ? $p->berat_badan . ' kg' : '-',
                    'tinggi_badan' => $p->tinggi_badan ? $p->tinggi_badan . ' cm' : '-',
                    'lingkar_kepala' => $p->lingkar_kepala ? $p->lingkar_kepala . ' cm' : '-',
                    'keluhan' => $p->keluhan ?? '-',
                    'nama_bidan' => $p->bidan?->nama_bidan ?? '-',
                ]);
        }

        if (in_array($jenis, ['Imunisasi', 'Gabungan', 'Bulanan', 'Tahunan'])) {
            $detail['imunisasi'] = Imunisasi::whereBetween('tgl_pemberian', [$periodeAwal, $periodeAkhir])
                ->when($idPosyandu, fn ($q) => $q->whereHas(
                    'anak',
                    fn ($anakQuery) => $anakQuery->where('id_posyandu', $idPosyandu)
                ))
                ->with(['anak.orangTua', 'jenisVaksin', 'bidan'])
                ->orderBy('tgl_pemberian')
                ->get()
                ->map(fn($i) => [
                    'nama_anak' => $i->anak->nama_anak ?? '-',
                    'nama_ibu' => $i->anak->orangTua->nama_ibu ?? '-',
                    'nama_vaksin' => $i->jenisVaksin->nama_vaksin ?? '-',
                    'tgl_pemberian' => $i->tgl_pemberian->format('d/m/Y'),
                    'nama_bidan' => $i->bidan?->nama_bidan ?? '-',
                    'catatan' => $i->catatan ?? '-',
                ]);
        }

        return $detail;
    }

    private function mapJenisLaporan(string $jenis): string
    {
        return match ($jenis) {
            'Pemeriksaan', 'Imunisasi', 'Gabungan' => 'Bulanan',
            default => $jenis,
        };
    }
}