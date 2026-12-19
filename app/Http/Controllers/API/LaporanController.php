<?php

namespace App\Http\Controllers\API;

use App\Exports\LaporanExport;
use App\Http\Controllers\Controller;
use App\Models\Imunisasi;
use App\Models\Laporan;
use App\Models\Pemeriksaan;
use App\Models\Posyandu;
use App\Models\Pengguna;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class LaporanController extends Controller
{
    /**
     * Mengambil daftar ID Posyandu yang boleh diakses pengguna.
     */
    private function getAuthorizedPosyanduIds(Pengguna $user): array
    {
        if ($user->isSuperAdmin()) {
            return Posyandu::query()
                ->pluck('id_posyandu')
                ->map(fn($id) => (int) $id)
                ->all();
        }

        if ($user->isPosyandu()) {
            $id = $user->getPosyanduAktifId();

            return $id ? [(int) $id] : [];
        }

        if ($user->isBidan()) {
            return $user->bidan?->posyandu()
                ->pluck('id_posyandu')
                ->map(fn($id) => (int) $id)
                ->all() ?? [];
        }

        return [];
    }

    /**
     * Menentukan Posyandu untuk laporan baru.
     */
    private function resolvePosyanduId(
        Request $request,
        Pengguna $user,
        array $authorizedIds
    ): ?int {
        if ($request->filled('id_posyandu')) {
            $id = (int) $request->input('id_posyandu');

            abort_unless(
                in_array($id, $authorizedIds, true),
                403,
                'Anda tidak memiliki akses ke Posyandu tersebut.'
            );

            return $id;
        }

        if ($user->isPosyandu()) {
            return $authorizedIds[0] ?? abort(
                422,
                'Akun belum memiliki Posyandu.'
            );
        }

        return null;
    }

    /**
     * Mengambil laporan berdasarkan hak akses pengguna.
     */
    private function getAuthorizedLaporan(
        Request $request,
        int|string $id
    ): Laporan {
        $user = $request->user();

        abort_unless($user instanceof Pengguna, 401);

        $authorizedIds = $this->getAuthorizedPosyanduIds($user);

        $query = Laporan::with([
            'posyandu',
            'bidan',
            'pengguna',
        ])->where('id_laporan', $id);

        if (!$user->isSuperAdmin()) {
            $query->where(function ($q) use ($authorizedIds, $user) {
                if (!empty($authorizedIds)) {
                    $q->whereIn('id_posyandu', $authorizedIds);
                }

                $q->orWhere(function ($nullQuery) use ($user) {
                    $nullQuery->whereNull('id_posyandu')
                        ->where('id_user', $user->id_user);
                });
            });
        }

        return $query->firstOrFail();
    }

    /**
     * Mengambil cakupan Posyandu dari sebuah laporan.
     */
    private function getLaporanPosyanduIds(
        Laporan $laporan,
        Pengguna $user
    ): array {
        $authorizedIds = $this->getAuthorizedPosyanduIds($user);

        if ($laporan->id_posyandu !== null) {
            abort_unless(
                in_array(
                    (int) $laporan->id_posyandu,
                    $authorizedIds,
                    true
                ) || $user->isSuperAdmin(),
                403,
                'Anda tidak memiliki akses ke laporan ini.'
            );

            return [(int) $laporan->id_posyandu];
        }

        return $authorizedIds;
    }

    /**
     * Daftar laporan.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        abort_unless($user instanceof Pengguna, 401);

        $authorizedIds = $this->getAuthorizedPosyanduIds($user);

        $query = Laporan::with([
            'posyandu',
            'bidan',
            'pengguna',
        ]);

        if (!$user->isSuperAdmin()) {
            $query->where(function ($q) use ($authorizedIds, $user) {
                if (!empty($authorizedIds)) {
                    $q->whereIn('id_posyandu', $authorizedIds);
                }

                $q->orWhere(function ($nullQuery) use ($user) {
                    $nullQuery->whereNull('id_posyandu')
                        ->where('id_user', $user->id_user);
                });
            });
        }

        if ($request->filled('jenis_laporan')) {
            $query->where(
                'jenis_laporan',
                $this->mapJenisLaporan(
                    $request->input('jenis_laporan')
                )
            );
        }

        return response()->json([
            'success' => true,
            'data' => $query
                ->orderByDesc('tgl_cetak')
                ->paginate(15),
        ]);
    }

    /**
     * Membuat laporan baru.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'jenis_laporan' => 'required|in:Bulanan,Tahunan,Pemeriksaan,Imunisasi,Gabungan',
            'periode_awal' => 'required|date',
            'periode_akhir' => 'required|date|after_or_equal:periode_awal',
            'id_posyandu' => 'sometimes|nullable|integer|exists:posyandu,id_posyandu',
        ]);

        $user = $request->user();

        abort_unless($user instanceof Pengguna, 401);

        $authorizedIds = $this->getAuthorizedPosyanduIds($user);

        if (!$user->isSuperAdmin() && empty($authorizedIds)) {
            return response()->json([
                'success' => false,
                'message' => 'Akun belum memiliki wilayah Posyandu yang dapat diakses.',
            ], 422);
        }

        $idPosyandu = $this->resolvePosyanduId(
            $request,
            $user,
            $authorizedIds
        );

        $laporan = Laporan::create([
            'id_user' => $user->id_user,
            'id_posyandu' => $idPosyandu,
            'jenis_laporan' => $this->mapJenisLaporan(
                $validated['jenis_laporan']
            ),
            'periode_awal' => $validated['periode_awal'],
            'periode_akhir' => $validated['periode_akhir'],
            'tgl_cetak' => today(),
        ]);

        $posyanduIds = $idPosyandu !== null
            ? [$idPosyandu]
            : $authorizedIds;

        $ringkasan = $this->getRingkasan(
            $validated['jenis_laporan'],
            $validated['periode_awal'],
            $validated['periode_akhir'],
            $posyanduIds
        );

        return response()->json([
            'success' => true,
            'message' => 'Laporan berhasil dibuat.',
            'data' => array_merge(
                $laporan->load([
                    'posyandu',
                    'bidan',
                    'pengguna',
                ])->toArray(),
                ['ringkasan' => $ringkasan]
            ),
        ], 201);
    }

    /**
     * Detail laporan.
     */
    public function show(Request $request, $id)
    {
        $laporan = $this->getAuthorizedLaporan($request, $id);

        $posyanduIds = $this->getLaporanPosyanduIds(
            $laporan,
            $request->user()
        );

        $ringkasan = $this->getRingkasan(
            $laporan->jenis_laporan,
            $laporan->periode_awal,
            $laporan->periode_akhir,
            $posyanduIds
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
     * Menghapus laporan.
     */
    public function destroy(Request $request, $id)
    {
        $laporan = $this->getAuthorizedLaporan($request, $id);

        $laporan->delete();

        return response()->json([
            'success' => true,
            'message' => 'Laporan berhasil dihapus.',
        ]);
    }

    /**
     * Export laporan ke PDF.
     */
    public function exportPdf(Request $request, $id)
    {
        $laporan = $this->getAuthorizedLaporan($request, $id);

        $posyanduIds = $this->getLaporanPosyanduIds(
            $laporan,
            $request->user()
        );

        $ringkasan = $this->getRingkasan(
            $laporan->jenis_laporan,
            $laporan->periode_awal,
            $laporan->periode_akhir,
            $posyanduIds
        );

        $detail = $this->getDetail(
            $laporan->jenis_laporan,
            $laporan->periode_awal,
            $laporan->periode_akhir,
            $posyanduIds
        );

        $pdf = Pdf::loadView(
            'laporan.pdf',
            compact('laporan', 'ringkasan', 'detail')
        )->setPaper('a4', 'portrait');

        $namaFile = "Laporan_{$laporan->jenis_laporan}_{$laporan->periode_awal->format('Y-m')}.pdf";

        return $pdf->download($namaFile);
    }

    /**
     * Export laporan ke Excel.
     */
    public function exportExcel(Request $request, $id)
    {
        $laporan = $this->getAuthorizedLaporan($request, $id);

        $posyanduIds = $this->getLaporanPosyanduIds(
            $laporan,
            $request->user()
        );

        $namaFile = "Laporan_{$laporan->jenis_laporan}_{$laporan->periode_awal->format('Y-m')}.xlsx";

        return Excel::download(
            new LaporanExport($laporan, $posyanduIds),
            $namaFile
        );
    }

    /**
     * Menghitung ringkasan pemeriksaan dan imunisasi.
     */
    private function getRingkasan(
        string $jenis,
        $periodeAwal,
        $periodeAkhir,
        array $posyanduIds
    ): array {
        $ringkasan = [];

        if (
            in_array($jenis, [
                'Pemeriksaan',
                'Gabungan',
                'Bulanan',
                'Tahunan',
            ])
        ) {
            $pemeriksaan = Pemeriksaan::whereBetween(
                'tgl_periksa',
                [$periodeAwal, $periodeAkhir]
            )
                ->whereIn('id_posyandu', $posyanduIds)
                ->get();

            $ringkasan['pemeriksaan'] = [
                'total' => $pemeriksaan->count(),
                'total_anak' => $pemeriksaan
                    ->pluck('nik_anak')
                    ->unique()
                    ->count(),
                'rata_berat_badan' => round(
                    $pemeriksaan
                        ->whereNotNull('berat_badan')
                        ->avg('berat_badan'),
                    2
                ),
                'rata_tinggi_badan' => round(
                    $pemeriksaan
                        ->whereNotNull('tinggi_badan')
                        ->avg('tinggi_badan'),
                    2
                ),
            ];
        }

        if (
            in_array($jenis, [
                'Imunisasi',
                'Gabungan',
                'Bulanan',
                'Tahunan',
            ])
        ) {
            $imunisasi = Imunisasi::whereBetween(
                'tgl_pemberian',
                [$periodeAwal, $periodeAkhir]
            )
                ->whereHas('anak', function ($query) use ($posyanduIds) {
                    $query->whereIn('id_posyandu', $posyanduIds);
                })
                ->with('jenisVaksin')
                ->get();

            $ringkasan['imunisasi'] = [
                'total' => $imunisasi->count(),
                'total_anak' => $imunisasi
                    ->pluck('nik_anak')
                    ->unique()
                    ->count(),
                'per_vaksin' => $imunisasi
                    ->groupBy('jenisVaksin.nama_vaksin')
                    ->map->count(),
            ];
        }

        return $ringkasan;
    }

    /**
     * Mengambil detail data laporan.
     */
    private function getDetail(
        string $jenis,
        $periodeAwal,
        $periodeAkhir,
        array $posyanduIds
    ): array {
        $detail = [];

        if (
            in_array($jenis, [
                'Pemeriksaan',
                'Gabungan',
                'Bulanan',
                'Tahunan',
            ])
        ) {
            $detail['pemeriksaan'] = Pemeriksaan::whereBetween(
                'tgl_periksa',
                [$periodeAwal, $periodeAkhir]
            )
                ->whereIn('id_posyandu', $posyanduIds)
                ->with('anak')
                ->orderBy('tgl_periksa')
                ->get()
                ->map(fn($p) => [
                    'nama_anak' => $p->anak?->nama_anak ?? '-',
                    'nama_ibu' => $p->anak?->nama_ibu ?? '-',
                    'tgl_periksa' => $p->tgl_periksa?->format('d/m/Y') ?? '-',
                    'berat_badan' => $p->berat_badan !== null
                        ? $p->berat_badan . ' kg'
                        : '-',
                    'tinggi_badan' => $p->tinggi_badan !== null
                        ? $p->tinggi_badan . ' cm'
                        : '-',
                    'lingkar_kepala' => $p->lingkar_kepala !== null
                        ? $p->lingkar_kepala . ' cm'
                        : '-',
                    'keluhan' => $p->keluhan ?? '-',
                    'nama_bidan' => '-',
                ]);
        }

        if (
            in_array($jenis, [
                'Imunisasi',
                'Gabungan',
                'Bulanan',
                'Tahunan',
            ])
        ) {
            $detail['imunisasi'] = Imunisasi::whereBetween(
                'tgl_pemberian',
                [$periodeAwal, $periodeAkhir]
            )
                ->whereHas('anak', function ($query) use ($posyanduIds) {
                    $query->whereIn('id_posyandu', $posyanduIds);
                })
                ->with([
                    'anak',
                    'jenisVaksin',
                    'bidan',
                ])
                ->orderBy('tgl_pemberian')
                ->get()
                ->map(fn($i) => [
                    'nama_anak' => $i->anak?->nama_anak ?? '-',
                    'nama_ibu' => $i->anak?->nama_ibu ?? '-',
                    'nama_vaksin' => $i->jenisVaksin?->nama_vaksin ?? '-',
                    'tgl_pemberian' => $i->tgl_pemberian?->format('d/m/Y') ?? '-',
                    'nama_bidan' => $i->bidan?->nama_bidan ?? '-',
                    'catatan' => $i->catatan ?? '-',
                ]);
        }

        return $detail;
    }

    /**
     * Menyamakan jenis laporan dengan enum database.
     */
    private function mapJenisLaporan(string $jenis): string
    {
        return match ($jenis) {
            'Pemeriksaan',
            'Imunisasi',
            'Gabungan' => 'Bulanan',

            default => $jenis,
        };
    }
}
