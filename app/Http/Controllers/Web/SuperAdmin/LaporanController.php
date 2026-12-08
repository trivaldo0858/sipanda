<?php

namespace App\Http\Controllers\Web\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Exports\GlobalLaporanExport;
use App\Models\Imunisasi;
use App\Models\Pemeriksaan;
use App\Models\Posyandu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;

class LaporanController extends Controller
{
    public function index(Request $request)
    {
        $filters = $this->validatedFilters($request);
        $posyanduList = Posyandu::query()
            ->withCount('anak')
            ->orderBy('nama_posyandu')
            ->get([
                'id_posyandu',
                'nama_posyandu',
                'kecamatan',
                'desa_kelurahan',
                'alamat',
                'kabupaten_kota',
            ]);

        $posyanduUntukRekap = $posyanduList->when(
            $filters['id_posyandu'],
            fn ($list) => $list->where('id_posyandu', $filters['id_posyandu'])
        );
        $pemeriksaanCounts = $this->pemeriksaanCounts($filters);
        $imunisasiCounts = $this->imunisasiCounts($filters);

        $rekapitulasi = $posyanduUntukRekap->map(function (Posyandu $posyandu) use ($pemeriksaanCounts, $imunisasiCounts) {
            $jumlahPemeriksaan = (int) ($pemeriksaanCounts[$posyandu->id_posyandu] ?? 0);

            return [
                'id_posyandu' => $posyandu->id_posyandu,
                'nama_posyandu' => $posyandu->nama_posyandu,
                'wilayah' => collect([
                    $posyandu->desa_kelurahan,
                    $posyandu->kecamatan,
                    $posyandu->kabupaten_kota,
                ])->filter()->implode(', '),
                'alamat' => $posyandu->alamat,
                'jumlah_anak' => (int) $posyandu->anak_count,
                'jumlah_pemeriksaan' => $jumlahPemeriksaan,
                'status_gizi_belum_tercatat' => $jumlahPemeriksaan,
                'jumlah_imunisasi' => (int) ($imunisasiCounts[$posyandu->id_posyandu] ?? 0),
            ];
        });

        $tahunPemeriksaan = Pemeriksaan::query()
            ->selectRaw('SUBSTR(tgl_periksa, 1, 4) as tahun')
            ->distinct()
            ->pluck('tahun');
        $tahunImunisasi = Imunisasi::query()
            ->selectRaw('SUBSTR(tgl_pemberian, 1, 4) as tahun')
            ->distinct()
            ->pluck('tahun');
        $tahunTersedia = $tahunPemeriksaan
            ->merge($tahunImunisasi)
            ->filter()
            ->map(fn ($year) => (int) $year)
            ->unique()
            ->sortDesc()
            ->values();

        $pemeriksaan = Pemeriksaan::query()
            ->with(['posyandu', 'anak'])
            ->when($filters['id_posyandu'], fn ($query) => $query->where('id_posyandu', $filters['id_posyandu']))
            ->when($filters['bulan'], fn ($query) => $query->whereMonth('tgl_periksa', $filters['bulan']))
            ->when($filters['tahun'], fn ($query) => $query->whereYear('tgl_periksa', $filters['tahun']))
            ->orderByDesc('tgl_periksa')
            ->orderByDesc('id_periksa')
            ->paginate(15)
            ->withQueryString();

        $ringkasan = [
            'posyandu' => $rekapitulasi->count(),
            'anak' => $rekapitulasi->sum('jumlah_anak'),
            'pemeriksaan' => $rekapitulasi->sum('jumlah_pemeriksaan'),
            'imunisasi' => $rekapitulasi->sum('jumlah_imunisasi'),
        ];

        $totalStatusGiziBelumTercatat = $rekapitulasi->sum('status_gizi_belum_tercatat');

        return view('superadmin.laporan.global', compact(
            'filters',
            'posyanduList',
            'tahunTersedia',
            'rekapitulasi',
            'pemeriksaan',
            'ringkasan',
            'totalStatusGiziBelumTercatat'
        ));
    }

    public function exportExcel(Request $request)
    {
        $filters = $this->validatedFilters($request);
        $posyanduList = Posyandu::query()
            ->when($filters['id_posyandu'], fn ($query) => $query->where('id_posyandu', $filters['id_posyandu']))
            ->withCount('anak')
            ->orderBy('nama_posyandu')
            ->get([
                'id_posyandu',
                'nama_posyandu',
                'kecamatan',
                'desa_kelurahan',
                'alamat',
                'kabupaten_kota',
            ]);

        $pemeriksaanCounts = $this->pemeriksaanCounts($filters);
        $imunisasiCounts = $this->imunisasiCounts($filters);
        $rekapitulasi = $posyanduList->map(function (Posyandu $posyandu) use ($pemeriksaanCounts, $imunisasiCounts) {
            $jumlahPemeriksaan = (int) ($pemeriksaanCounts[$posyandu->id_posyandu] ?? 0);

            return [
                'nama_posyandu' => $posyandu->nama_posyandu,
                'wilayah' => collect([
                    $posyandu->desa_kelurahan,
                    $posyandu->kecamatan,
                    $posyandu->kabupaten_kota,
                ])->filter()->implode(', '),
                'alamat' => $posyandu->alamat,
                'jumlah_anak' => (int) $posyandu->anak_count,
                'jumlah_pemeriksaan' => $jumlahPemeriksaan,
                'status_gizi_belum_tercatat' => $jumlahPemeriksaan,
                'jumlah_imunisasi' => (int) ($imunisasiCounts[$posyandu->id_posyandu] ?? 0),
            ];
        });

        return Excel::download(
            new GlobalLaporanExport($rekapitulasi, $filters),
            'laporan-global-posyandu.xlsx'
        );
    }

    private function validatedFilters(Request $request): array
    {
        return Validator::make($request->query(), [
            'id_posyandu' => ['nullable', 'integer', 'exists:posyandu,id_posyandu'],
            'bulan' => ['nullable', 'regex:/^(0[1-9]|1[0-2])$/'],
            'tahun' => ['nullable', 'integer', 'digits:4'],
        ])->validate() + [
            'id_posyandu' => null,
            'bulan' => null,
            'tahun' => null,
        ];
    }

    private function pemeriksaanCounts(array $filters)
    {
        return Pemeriksaan::query()
            ->select('id_posyandu')
            ->selectRaw('COUNT(*) as jumlah')
            ->when($filters['id_posyandu'], fn ($query) => $query->where('id_posyandu', $filters['id_posyandu']))
            ->when($filters['bulan'], fn ($query) => $query->whereMonth('tgl_periksa', $filters['bulan']))
            ->when($filters['tahun'], fn ($query) => $query->whereYear('tgl_periksa', $filters['tahun']))
            ->groupBy('id_posyandu')
            ->pluck('jumlah', 'id_posyandu');
    }

    private function imunisasiCounts(array $filters)
    {
        return DB::table('imunisasi')
            ->join('anak', 'imunisasi.nik_anak', '=', 'anak.nik_anak')
            ->select('anak.id_posyandu')
            ->selectRaw('COUNT(*) as jumlah')
            ->when($filters['id_posyandu'], fn ($query) => $query->where('anak.id_posyandu', $filters['id_posyandu']))
            ->when($filters['bulan'], fn ($query) => $query->whereMonth('imunisasi.tgl_pemberian', $filters['bulan']))
            ->when($filters['tahun'], fn ($query) => $query->whereYear('imunisasi.tgl_pemberian', $filters['tahun']))
            ->groupBy('anak.id_posyandu')
            ->pluck('jumlah', 'anak.id_posyandu');
    }
}