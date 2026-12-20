<?php

namespace App\Http\Controllers\Web\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Anak;
use App\Models\Posyandu;
use App\Models\Bidan;
use App\Models\Pemeriksaan;
use App\Services\VillageRiskMapService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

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

        $posyanduMap = $this->getPosyanduMapData($riskData);
        $lastMapSync = now();

        // Load GeoJSON features for polygon risk areas
        $geoJsonFeatures = $this->loadGeoJsonFeatures();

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
            'posyanduData' => $this->getPosyanduMapData($riskData),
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
                'total_anak' => $item['total_anak'],
                'total_anak_valid' => $item['total_anak_valid'],
                'count_rendah' => $item['count_rendah'],
                'count_sedang' => $item['count_sedang'],
                'count_tinggi' => $item['count_tinggi'],
                'posyandu_count' => $item['posyandu_count'],
            ];
        }
        return $result;
    }

    private function loadGeoJsonFeatures(): array
    {
        $path = base_path('public/geojson/batas-desa-indramayu.geojson');

        if (!file_exists($path)) {
            return [];
        }

        $geoJson = json_decode(file_get_contents($path), true);

        if (!isset($geoJson['features']) || !is_array($geoJson['features'])) {
            return [];
        }

        return $geoJson['features'];
    }

    private function emptyRiskData(): array
    {
        $features = $this->loadGeoJsonFeatures();

        if (empty($features)) {
            return [];
        }

        $result = [];

        foreach ($features as $feature) {
            $id = $feature['id'] ?? null;
            $props = $feature['properties'] ?? [];

            if ($id === null) {
                continue;
            }

            $result[$id] = [
                'id' => $id,
                'nama_desa' => $props['NAMOBJ'] ?? 'Unknown',
                'kecamatan' => $props['WADMKC'] ?? 'Unknown',
                'warna_majoritas' => '#9CA3AF',
                'risk_level' => 'tidak_ada_data',
                'total_anak' => 0,
                'total_anak_valid' => 0,
                'count_rendah' => 0,
                'count_sedang' => 0,
                'count_tinggi' => 0,
                'posyandu_count' => 0,
            ];
        }

        return $result;
    }

    private function getPosyanduMapData(array $riskData)
    {

        $posyanduList = Posyandu::with('bidan')
            ->withCount([
                'anak as anak_count',
                'pemeriksaan as pemeriksaan_count',
            ])
            ->select([
                'id_posyandu',
                'id_bidan',
                'nama_posyandu',
                'desa_kelurahan',
                'kecamatan',
                'alamat',
                'latitude',
                'longitude',
            ])
            ->get();

        return $posyanduList->map(function ($posyandu) use ($riskData) {
            $posyandu->risk_level = 'belum_ada_data';

            foreach ($riskData as $desa) {
                if (
                    $this->normalisasiNama($posyandu->desa_kelurahan) ===
                    $this->normalisasiNama($desa['nama_desa']) &&
                    $this->normalisasiNama($posyandu->kecamatan) ===
                    $this->normalisasiNama($desa['kecamatan'])
                ) {
                    $posyandu->risk_level = $desa['risk_level'];
                    break;
                }
            }

            return $posyandu;
        });
    }
    private function normalisasiNama(?string $nama): string
    {
        return mb_strtolower(
            preg_replace('/\s+/', ' ', trim($nama ?? ''))
        );
    }
}