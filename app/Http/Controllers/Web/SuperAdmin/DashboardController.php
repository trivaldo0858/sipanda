<?php

namespace App\Http\Controllers\Web\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Anak;
use App\Models\Posyandu;
use App\Models\Bidan;
use App\Models\Pemeriksaan;
use App\Services\VillageRiskMapService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    protected $riskMapService;

    public function __construct(VillageRiskMapService $riskMapService)
    {
        $this->riskMapService = $riskMapService;
    }

    public function index(Request $request)
    {
        $stats = [
            'total_anak' => Anak::count(),
            'total_posyandu' => Posyandu::count(),
            'total_bidan' => Bidan::count(),
        ];

        // Ambil data risk desa dari service
        $riskData = [];
        try {
            $riskData = $this->riskMapService->aggregasiRiskDesa();
        } catch (\RuntimeException $e) {
            Log::error('Gagal aggregasi risk desa', ['error' => $e->getMessage()]);
            // Lanjutkan dengan data kosong, fitur tetap muncul abu-abu
        }

        $posyanduMap = $this->getPosyanduMapData();
        $lastMapSync = now();

        // Load GeoJSON features for polygon risk areas
        $geoJson = json_decode(file_get_contents(base_path('public/geojson/batas-desa-indramayu.geojson')), true);
        $geoJsonFeatures = $geoJson['features'];

        return view('superadmin.dashboard.index', compact(
            'stats',
            'posyanduMap',
            'lastMapSync',
            'riskData',
            'geoJsonFeatures'
        ));
    }

    public function mapData()
    {
        try {
            $riskData = $this->riskMapService->aggregasiRiskDesa();
            $formattedRisk = $this->formatRiskDataForJson($riskData);
        } catch (\RuntimeException $e) {
            Log::error('Gagal ambil risk data via API', ['error' => $e->getMessage()]);
            $formattedRisk = $this->emptyRiskData();
        }

        return response()->json([
            'success' => true,
            'posyanduData' => $this->getPosyanduMapData(),
            'riskData' => $formattedRisk,
            'last_updated' => now()->toIso8601String(),
        ]);
    }

    private function formatRiskDataForJson(array $riskData): array
    {
        $result = [];
        foreach ($riskData as $item) {
            $result[$item['id']] = [
                'id' => $item['id'],
                'nama_desa' => $item['nama_desa'],
                'kecamatan' => $item['kecamatan'],
                'warna_majoritas' => $item['warna_majoritas'],
                'risk_level' => $item['risk_level'],
                'total_anak_valid' => $item['total_anak_valid'],
                'count_rendah' => $item['count_rendah'],
                'count_sedang' => $item['count_sedang'],
                'count_tinggi' => $item['count_tinggi'],
                'posyandu_count' => $item['posyandu_count'],
            ];
        }
        return $result;
    }

    private function emptyRiskData(): array
    {
        $result = [];
        // Pastikan semua 317 fitur tetap muncul dengan status abu-abu
        // Ini akan ditambahkan oleh service, tapi kita inisialisasi minimal
        for ($i = 1; $i <= 317; $i++) {
            $result[$i] = [
                'id' => $i,
                'nama_desa' => '',
                'kecamatan' => '',
                'warna_majoritas' => '#9CA3AF',
                'risk_level' => 'abbu',
                'total_anak_valid' => 0,
                'count_rendah' => 0,
                'count_sedang' => 0,
                'count_tinggi' => 0,
                'posyandu_count' => 0,
            ];
        }
        return $result;
    }

    private function getPosyanduMapData()
    {
        $posyanduList = Posyandu::with('bidan')
            ->withCount([
                'anak as anak_count',
                'pemeriksaan as pemeriksaan_count',
            ])
            ->select([
                'id_posyandu',
                'nama_posyandu',
                'desa_kelurahan',
                'kecamatan',
                'alamat',
                'latitude',
                'longitude',
            ])
            ->get();

        return $posyanduList->map(function ($posyandu) {
            $posyandu->risk_level =
                $posyandu->pemeriksaan_count > 0
                ? 'perlu_klasifikasi'
                : 'belum_ada_data';

            return $posyandu;
        });
    }
}