<?php

namespace App\Services;

use App\Models\Anak;
use App\Models\Pemeriksaan;
use App\Models\Posyandu;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use JsonException;

/**
 * Service aggregasi risiko stunting per desa untuk peta Super Admin.
 *
 * Menggabungkan data anak, pemeriksaan, dan prediksi dengan
 * batas wilayah desa dari GeoJSON lokal.
 *
 * @see https://laravel.com/docs/cache
 */
class VillageRiskMapService
{
    /**
     * Konfigurasi cache.
     *
     * Gunakan key biasa (bukan Cache Tags) untuk kompatibilitas
     * dengan driver cache yang tersedia di lingkungan produksi.
     * Masa berlaku: 24 jam.
     *
     * @var string
     */
    protected const CACHE_KEY_PREFIX = 'prediction_anak_';
    protected const CACHE_TTL_SECONDS = 86400; // 24 hours
    protected const UNAVAILABLE_CACHE_TTL_SECONDS = 300; // 5 minutes

    /**
     * Menandai apakah log anggaran habis sudah ditulis pada request ini.
     */
    protected bool $budgetExceededLogged = false;

    /**
     * Daftar warna berdasarkan kategori risiko.
     *
     * @var array<string, string>
     */
    protected const WARNA_KATEGORI = [
        'rendah' => '#16A34A',
        'sedang' => '#EAB308',
        'tinggi' => '#DC2626',
        'tidak_ada_data' => '#9CA3AF',
    ];

    /**
     * Prioritas warna ketika count kategori sama.
     * Urutan: tinggi > sedang > rendah.
     *
     * @var array<string, int>
     */
    protected const PRIORITAS_KATEGORI = [
        'tinggi' => 3,
        'sedang' => 2,
        'rendah' => 1,
        'tidak_ada_data' => 0,
    ];

    /**
     * Mapping identitas anak - menggunakan primary key nik_anak
     * Model Anak menggunakan string PK: nik_anak
     *
     * @var string
     */
    protected const ID_ANAK = 'nik_anak';

    /**
     * Membuat agregasi risiko per desa berdasarkan prediksi anak.
     *
     * @return array<Array{id, nama_desa, kecamatan, total_anak_valid, count_rendah, count_sedang, count_tinggi, warna_majoritas, risk_level, posyandu_count}>>
     *
     * @throws \RuntimeException jika file GeoJSON tidak ditemukan.
     */
    public function aggregasiRiskDesa(): array
    {
        $this->budgetExceededLogged = false;

        $budgetSeconds = (float) config('ml.risk_map_budget_seconds', 15);
        $deadline = $budgetSeconds > 0 ? microtime(true) + $budgetSeconds : null;

        // 1. Baca GeoJSON lokal
        $geojson = $this->bacaGeoJSON();

        if ($geojson === null) {
            throw new \RuntimeException(
                'File GeoJSON tidak ditemukan: ' . base_path('public/geojson/batas-desa-indramayu.geojson')
            );
        }

        // 2. Ambil semua anak dengan eager loading relasi
        // Ambil hanya anak yang punya posyandu dan urutan query efisien
        $anakQuery = Anak::with([
            'posyandu' => function ($q) {
                $q->select('id_posyandu', 'nama_posyandu', 'desa_kelurahan', 'kecamatan');
            },
            'pemeriksaan' => function ($q) {
                $q->orderBy('tgl_periksa', 'desc')
                    ->orderBy('id_periksa', 'desc');
            },
        ])
            ->whereHas('posyandu', function ($q) {
                $q->whereNotNull('desa_kelurahan')
                    ->whereNotNull('kecamatan');
            })
            ->get();

        // 3. Siapkan cache lookup dan hasil aggregasi
        // Index: geo_json_id -> array accumulasi prediksi
        $agregasi = [];

        // Inisialisasi semua 317 fitur GeoJSON dengan nilai default
        foreach ($geojson['features'] as $feature) {
            $idFitur = $feature['id'];
            $props = $feature['properties'];

            $agregasi[$idFitur] = [
                'id' => $idFitur,
                'nama_desa' => $props['NAMOBJ'] ?? 'Unknown',
                'kecamatan' => $this->ambildeskKecamatanDariProps($props),
                'total_anak' => 0,
                'total_anak_valid' => 0,
                'count_rendah' => 0,
                'count_sedang' => 0,
                'count_tinggi' => 0,
                'warna_majoritas' => self::WARNA_KATEGORI['tidak_ada_data'],
                'risk_level' => 'tidak_ada_data',
                'posyandu_count' => 0,
            ];
        }
        // Hitung seluruh Posyandu berdasarkan desa dan kecamatan.
// Penghitungan tidak bergantung pada keberadaan anak terdaftar.
        $posyanduTerdaftar = Posyandu::query()
            ->whereNotNull('desa_kelurahan')
            ->whereNotNull('kecamatan')
            ->get([
                'id_posyandu',
                'desa_kelurahan',
                'kecamatan',
            ]);

        foreach ($posyanduTerdaftar as $posyandu) {
            $idFiturCocok = $this->cocokkanFiturGeoJSON(
                $geojson,
                $posyandu->desa_kelurahan,
                $posyandu->kecamatan
            );

            if ($idFiturCocok === null) {
                continue;
            }

            $agregasi[$idFiturCocok]['posyandu_count']++;
        }
        // 4. Proses setiap anak untuk menentukan wilayah desa
        foreach ($anakQuery as $anak) {
            // Lewati jika anak tidak punya posyandu yang terhubung
            if ($anak->posyandu === null) {
                continue;
            }

            $posyandu = $anak->posyandu;
            $desaDb = $posyandu->desa_kelurahan;
            $kecamatanDb = $posyandu->kecamatan;

            // 5. Cocokkan dengan GeoJSON menggunakan kombinasi desa + kecamatan
            // Ini menghindari masalah nama desa duplikat di GeoJSON
            $idFiturCocok = $this->cocokkanFiturGeoJSON(
                $geojson,
                $desaDb,
                $kecamatanDb
            );

            if ($idFiturCocok === null) {
                // Tidak ditemukan cocokan, lewati
                // (bisa terjadi jika nama tidak sesuai sama sekali)
                continue;
            }

            // Hitung semua anak terdaftar pada desa yang cocok.
            $agregasi[$idFiturCocok]['total_anak']++;

            // 6. Ambil prediksi anak (gunakan cache jika ada)
            $prediksi = $this->ambildPrediksiDenganCache($anak, $deadline);

            // 7. Hanya hitung kategori: rendah, sedang, tinggi
            // Abaikan unavailable, error, atau kategori tidak dikenal
            if ($prediksi === null) {
                continue;
            }

            $kategori = $this->ambildKategoriPrediksi($prediksi);

            if (!isset($kategori)) {
                continue;
            }

            // Update count berdasarkan kategori
            switch ($kategori) {
                case 'rendah':
                    $agregasi[$idFiturCocok]['count_rendah'] += 1;
                    break;
                case 'sedang':
                    $agregasi[$idFiturCocok]['count_sedang'] += 1;
                    break;
                case 'tinggi':
                    $agregasi[$idFiturCocok]['count_tinggi'] += 1;
                    break;
            }

            $agregasi[$idFiturCocok]['total_anak_valid'] += 1;
        }

        // 9. Hitung warna mayoritas untuk setiap fitur GeoJSON
        foreach ($agregasi as $idFitur => $data) {
            $countRendah = $data['count_rendah'];
            $countSedang = $data['count_sedang'];
            $countTinggi = $data['count_tinggi'];
            $totalValid = $data['total_anak_valid'];

            // Determin warna mayoritas - ALGORITMA YANG TELAH DIPERBAIKI:
            // 1. Temukan count maksimum di antara ketiga kategori
            // 2. Jika satu kategori memiliki count yang lebih besar dari yang lainnya, pilih kategori tersebut
            // 3. Jika ada tie (count sama), pilih kategori dengan risiko lebih tinggi (tinggi > sedang > rendah)
            // 4. Jika total_valid = 0, gunakan abu-abu

            if ($totalValid === 0) {
                $agregasi[$idFitur]['warna_majoritas'] = self::WARNA_KATEGORI['tidak_ada_data'];
                $agregasi[$idFitur]['risk_level'] = 'tidak_ada_data';
            } else {
                // Temukan count maksimum
                $maxCount = max($countRendah, $countSedang, $countTinggi);

                // Temukan kategori-kategori yang mencapai count maksimum
                $kandidat = [];
                if ($countRendah === $maxCount) {
                    $kandidat[] = ['kategori' => 'rendah', 'prioritas' => self::PRIORITAS_KATEGORI['rendah']];
                }
                if ($countSedang === $maxCount) {
                    $kandidat[] = ['kategori' => 'sedang', 'prioritas' => self::PRIORITAS_KATEGORI['sedang']];
                }
                if ($countTinggi === $maxCount) {
                    $kandidat[] = ['kategori' => 'tinggi', 'prioritas' => self::PRIORITAS_KATEGORI['tinggi']];
                }

                // Sortir kandidat: pertama berdasarkan count (sudah sama maxCount),
                // lalu berdasarkan prioritas descending (tinggi angka = prioritas lebih tinggi)
                usort($kandidat, function ($a, $b) {
                    // Prioritas: nilai prioritas lebih besar = lebih tinggi risiko
                    // Kita ingin prioritaskan 'tinggi' (3) > 'sedang' (2) > 'rendah' (1)
                    if ($b['prioritas'] === $a['prioritas']) {
                        return 0;
                    }
                    return $b['prioritas'] <=> $a['prioritas'];
                });

                // Pilih kandidat pertama (yang punya prioritas tertinggi)
                $pemenang = $kandidat[0];
                $agregasi[$idFitur]['warna_majoritas'] = self::WARNA_KATEGORI[$pemenang['kategori']];
                $agregasi[$idFitur]['risk_level'] = $pemenang['kategori'];
            }
        }

        return $agregasi;
    }

    /**
     * Membaca file GeoJSON lokal.
     *
     * @return array|null
     */
    protected function bacaGeoJSON(): ?array
    {
        $path = base_path('public/geojson/batas-desa-indramayu.geojson');

        if (!file_exists($path)) {
            return null;
        }

        try {
            $content = file_get_contents($path);
            $geojson = json_decode($content, true, 512, JSON_THROW_ON_ERROR);

            if (json_last_error() !== JSON_ERROR_NONE) {
                Log::error('Gagal membaca GeoJSON', [
                    'error' => json_last_error_msg(),
                    'path' => $path,
                ]);

                return null;
            }

            return $geojson;
        } catch (\Exception $e) {
            Log::error('Eksekusi exception saat baca GeoJSON', [
                'message' => $e->getMessage(),
                'path' => $path,
            ]);

            return null;
        }
    }

    /**
     * Menentukan nama kecamatan dari properti GeoJSON.
     *
     * Prioritas:
     * 1. WADMKC (nama kecamatan administratif)
     * 2. Jika WADMKC kosong/ tidak relevan, ambil dari NAMOBJ jika bisa
     *
     * @param array $properties
     * @return string
     */
    protected function ambildeskKecamatanDariProps(array $properties): string
    {
        // Prioritas WADMKC sebagai nama kecamatan
        if (!empty($properties['WADMKC'] ?? null)) {
            return $properties['WADMKC'];
        }

        // Fallback: jika WADMKC tidak ada, gunakan NAMOBJ sebagai deskripsi
        // tapi label-kan bahwa ini bukan kecamatan formal
        if (!empty($properties['NAMOBJ'] ?? null)) {
            return $properties['NAMOBJ'];
        }

        return 'Unknown';
    }

    /**
     * Normalisasi string: trim, lowercase, hapus spasi berlebih.
     * Digunakan untuk perbandingan exact match yang konsisten.
     *
     * @param string $str
     * @return string
     */
    protected function normalisasiString(string $str): string
    {
        return trim(preg_replace('/\s+/', ' ', strtolower($str)));
    }

    /**
     * Mencocokkan fitur GeoJSON berdasarkan nama desa dan kecamatan dari database.
     *
     * Strategi: Kombinasi NAMOBJ (desa) + WADMKC (kecamatan).
     * Lakukan perbandingan exact match setelah normalisasi.
     * Nama desa yang hanya merupakan bagian dari nama lain tidak akan cocok.
     *
     * @param array $geojson
     * @param string $desaDb
     * @param string $kecamatanDb
     * @return int|null ID fitur GeoJSON atau null jika tidak cocok.
     */
    protected function cocokkanFiturGeoJSON(array $geojson, string $desaDb, string $kecamatanDb): ?int
    {
        foreach ($geojson['features'] as $feature) {
            $props = $feature['properties'];

            // Ambil nama desa dan kecamatan dari properti GeoJSON
            $namaDesaGeo = $props['NAMOBJ'] ?? '';
            $kecamatanGeo = $props['WADMKC'] ?? '';

            // Normalisasi keduanya dan lakukan exact match
            $desaNormalisasi = $this->normalisasiString($namaDesaGeo);
            $desaDbNormalisasi = $this->normalisasiString($desaDb);
            $kecamatanNormalisasi = $this->normalisasiString($kecamatanGeo);
            $kecamatanDbNormalisasi = $this->normalisasiString($kecamatanDb);

            // Hanya cocok jika nama lengkap persis sama (bukan substring)
            // dan kecamatan persis sama
            $desaCocok = ($desaNormalisasi === $desaDbNormalisasi);
            $kecamatanCocok = ($kecamatanNormalisasi === $kecamatanDbNormalisasi);

            // Harus cocok BOTH desa AND kecamatan exact match
            if ($desaCocok && $kecamatanCocok) {
                return $feature['id'];
            }
        }

        return null;
    }

    /**
     * Mendapatkan prediksi anak dengan memakai cache.
     *
     * @param Anak $anak
     * @return array|null Prediksi result atau null jika gagal/tidak tersedia.
     */

    protected function ambildPrediksiDenganCache(Anak $anak, ?float $deadline = null): ?array
    {
        try {
            // Ambil dua pemeriksaan terbaru sesuai urutan PredictionService.
            $duaPemeriksaan = Pemeriksaan::query()
                ->where('nik_anak', $anak->nik_anak)
                ->orderByDesc('tgl_periksa')
                ->orderByDesc('id_periksa')
                ->limit(2)
                ->get([
                    'id_periksa',
                    'tgl_periksa',
                    'updated_at',
                ]);

            // Buat identitas data yang memengaruhi hasil prediksi.
            $signature = [
                'nik_anak' => $anak->nik_anak,
                'tgl_lahir' => $anak->tgl_lahir?->format('Y-m-d'),
                'jenis_kelamin' => $anak->jenis_kelamin,
                'simulation_mode' => config('ml.simulation_mode'),
                'pemeriksaan' => $duaPemeriksaan->map(fn($pemeriksaan) => [
                    'id' => $pemeriksaan->id_periksa,
                    'tanggal' => $pemeriksaan->tgl_periksa,
                    'updated_at' => $pemeriksaan->updated_at?->format('Y-m-d H:i:s.u'),
                ])->all(),
            ];

            // Cache key berubah jika data sumber prediksi berubah.
            $cacheKey = self::CACHE_KEY_PREFIX . hash(
                'sha256',
                serialize($signature)
            );

            if (Cache::has($cacheKey)) {
                $cached = Cache::get($cacheKey);

                if (is_array($cached) && isset($cached['status'])) {
                    return $cached;
                }

                Log::warning("Cache corrupt untuk anak {$anak->nik_anak}, generate ulang", [
                    'cache_key' => $cacheKey,
                ]);

                Cache::forget($cacheKey);
            }

            // Jika anggaran waktu request habis, jangan jalankan proses Python baru.
            if ($deadline !== null && microtime(true) >= $deadline) {
                if (! $this->budgetExceededLogged) {
                    $this->budgetExceededLogged = true;
                    Log::warning('Anggaran waktu agregasi peta risiko habis; sebagian prediksi dilewati.', [
                        'nik_anak' => $anak->nik_anak,
                    ]);
                }

                return null;
            }

            // Generate prediksi baru.
            $service = app(\App\Services\PredictionService::class);
            $prediksi = $service->predictForAnak($anak);

            $status = $prediksi['status'] ?? null;

            if (is_array($prediksi) && isset($prediksi['status'])) {
                Cache::put(
                    $cacheKey,
                    $prediksi,
                    $status === 'success'
                        ? self::CACHE_TTL_SECONDS
                        : self::UNAVAILABLE_CACHE_TTL_SECONDS
                );
            }

            return $prediksi;

        } catch (\Exception $e) {
            Log::error("Gagal prediksi anak {$anak->nik_anak}", [
                'nik_anak' => $anak->nik_anak,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }


    /**
     * Mengekstrak kategori prediksi dari result PredictionService.
     *
     * Hanya mengembalikan: 'rendah', 'sedang', 'tinggi'
     * Mengembalikan null jika status unavailable, error, atau tidak dikenal.
     *
     * @param array $prediksi
     * @return string|null
     */
    protected function ambildKategoriPrediksi(array $prediksi): ?string
    {
        $status = $prediksi['status'] ?? null;
        $prediksiKelas = $prediksi['prediction'] ?? null;

        // Hanya proses jika status sukses dan ada prediksi
        if ($status !== 'success' || $prediksiKelas === null) {
            return null;
        }

        $kategori = strtolower(trim($prediksiKelas));

        // Hanya terima 3 kategori yang valid
        if (!in_array($kategori, ['rendah', 'sedang', 'tinggi'], true)) {
            return null;
        }

        return $kategori;
    }
}