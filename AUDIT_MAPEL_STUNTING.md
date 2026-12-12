# AUDIT LAPORAN: FITUR PETA RISIKO STUNTING SUPER ADMIN

## Tanggal Audit
Fri Dec 11 2026

## 1. ARSITEKTUR PETA SAAT INI

### 1.1 Route Dashboard Super Admin
- `Route::get('/dashboard', [DashboardController::class, 'index'])` -> named `superadmin.dashboard`
- `Route::get('/peta/data', [DashboardController::class, 'mapData'])` -> named `superadmin.peta.data`

### 1.2 DashboardController (`app/Http/Controllers/Web/SuperAdmin/DashboardController.php`)
- `index()`: Menampilkan stats (total_anak, total_posyandu, total_bidan) dan memanggil `getPosyanduMapData()`
- `mapData()`: Return JSON response dari `getPosyanduMapData()`
- `getPosyanduMapData()`: 
  - Mengambil data Posyandu dengan eager loading `bidan` dan `anak_count`/`pemeriksaan_count`
  - Men-select fields: id_posyandu, nama_posyandu, desa_kelurahan, kecamatan, alamat, latitude, longitude
  - Mengatur `risk_level` berdasarkan pemeriksaan_count:
    - `perlu_klasifikasi` jika pemeriksaan_count > 0
    - `belum_ada_data` jika pemeriksaan_count = 0

### 1.3 View (`resources/views/superadmin/dashboard/index.blade.php`)
- Leaflet map centered at [-6.3276, 108.3247] with Zoom 11
- Tile layer: OpenStreetMap
- Posyandu markers: Selalu biru (marker-circle dengan #155DFC)
- Setiap marker memiliki tooltip dengan nama posyandu dan popup dengan detail lengkap
- Legend menunjukkan 4 kategori risiko:
  - Merah (Tinggi)
  - Kuning (Sedang)
  - Hijau (Rendah)
  - Abu-abu (Belum Ada Data)
- `refreshMap()`: Fetches `/superadmin/peta/data` setiap 30 detik via AJAX
- Marker dihapus dan dibuat ulang saat refresh

### 1.4 Data yang Dikirim ke Frontend
Sekarang hanya mengirim posyandu data dengan `risk_level` sederhana (perlu_klasifikasi / belum_ada_data), tanpa warna berdasarkan kategori prediksi stunting per desa.

---

## 2. CARA REFRESH MARKER POSYANDU WORKS

### 2.1 Mekanisme
1. Tombol "Segarkan Peta" memicu fungsi `refreshMap()` di view
2. Fungsi melakukan fetch AJAX ke route `superadmin.peta.data`
3. Response JSON berisi data posyandu yang diproses oleh `mapData()`
4. Script menghapus marker lama: `posyanduMarkers.forEach(marker => map.removeLayer(marker))`
5. Marker baru dibuat untuk setiap posyandu di data terbaru
6. Setiap marker di-bind tooltip dan popup dengan detail posyandu

### 2.2 Waktu Refresh
- `setInterval(refreshMap, 30000)` -> Setiap 30 detik otomatis refresh
- `updateMapTime()` dijalankan setiap 10 detik untuk update waktu tampilan

### 2.3 Icon Marker
- Selalu menggunakan `posyanduIcon` dengan warna biru (#155DFC)
- Desain: marker-circle dengan SVG lingkaran dan path
- Tidak pernah berubah berdasarkan risk level stunting

---

## 3. CARA PREDICTIONService MENGHASILKAN PREDIKSI

### 3.1 Alur Prediksi (`predictForAnak()`)
1. Ambil 2 pemeriksaan terakhir per anak (orderByDesc tgl_periksa dan id_periksa, limit 2)
2. Jika tidak ada pemeriksaan -> return status 'unavailable' dengan reason 'no_exam'
3. Jalankan AnthropometricService::analyzeAll() untuk pemeriksaan terakhir
4. Jika analisis tidak tersedia -> return status 'unavailable' dengan reason 'anthropometry_unavailable'
5. Jika hanya 1 pemeriksaan -> return status 'unavailable' dengan reason 'insufficient_exams'
6. Jalankan AnthropometricService::analyzeAll() untuk pemeriksaan sebelumnya
7. Bangun fitur menggunakan `buildFeatures()` dengan 12 fitur dari 2 pemeriksaan
8. Jalankan `predict($fitur)` -> mengeksekusi script Python `ml/src/predict_simulation_v2.py`
9. Validasi hasil dari Python: status harus 'success', prediction harus 'rendah', 'sedang', atau 'tinggi'
10. Validasi probabilitas melalui `validasiProbabilitas()`
11. Return result dengan status, prediction, probabilities, mode, dll

### 3.2 Kategori Prediksi
- `rendah`: warna hijau
- `sedang`: warna kuning  
- `tinggi`: warna merah
- `unavailable`: tidak dihitung dalam kategori

### 3.3 Validasi Rentang
- `validasiRentangSimulasi()`: Memastikan 12 fitur berada di rentang dataset simulasi V2
- `validasiProbabilitas()`: Memastikan 3 kelas probability (rendah, sedang, tinggi) dan total = 1.0

### 3.4 Fitur yang Digunakan (12 features)
- umur_hari_awal
- jenis_kelamin
- berat_badan_awal_kg
- tinggi_badan_awal_cm
- haz_awal, waz_awal, whz_awal, baz_awal (4 Z-score)
- jarak_pemeriksaan_sebelumnya_hari
- perubahan_berat_badan_kg
- perubahan_tinggi_badan_cm
- perubahan_haz

---

## 4. KESUAIAN NAMA DESA ANTARA DATABASE DAN GEOJSON

### 4.1 Struktur Nama Desa/Kelurahan

| Sumber | Field | Unieke Values | Contoh |
|--------|-------|---------------|--------|
| **Database** | `posyandu.desa_kelurahan` | 2 unique | 'Lohbener', 'Sindang' |
| **Database** | `posyandu.kecamatan` | 2 unique | 'Lohbener', 'Sindang' |
| **GeoJSON** | `WADMKC` (Kecamatan) | 31 unique | 'Jatibarang', 'Lohbener', 'Arahan', ... |
| **GeoJSON** | `NAMOBJ` (Desa/Kelurahan) | 311 unique | 'Sukalila', 'Pilangsari', 'Jatibarang Baru', ... |
| **GeoJSON** | `WADMKD` | 311 unique | Serupa dengan NAMOBJ |
| **GeoJSON** | `WADMKK` (Kabupaten) | 1 unique | 'Indramayu' |
| **GeoJSON** | `WADMPR` (Provinsi) | 1 unique | 'Jawa Barat' |

### 4.2 Pemetaan yang Dibutuhkan
Untuk menentukan warna per wilayah desa, diperlukan mapping:

1. **Desa/Kelurahan**: `posyandu.desa_kelurahan` <- matching dengan `GeoJSON.NAMOBJ` atau `GeoJSON.WADMKD`
   - Contoh: Posyandu di 'Lohbener' kecocokan dengan NAMOBJ/Lohbener di GeoJSON

2. **Kecamatan**: `posyandu.kecamatan` <- matching dengan `GeoJSON.WADMKC`
   - Contoh: Posyandu di 'Lohbener' kecocokan dengan WADMKC='Lohbener' di GeoJSON

### 4.3 Tantangan Mapping
- Database hanya memiliki 2 posyandu dengan desa 'Lohbener' dan 'Sindang'
- GeoJSON memiliki 31 kecamatan dan 311 desa/kelurahan
- Perlu algoritma pemetaan: Untuk setiap fitur GeoJSON, cari posyandu yang ada di desa/kecamatan yang sama, lalu hitung prediksi

### 4.4 Strategi Mapping
1. Grup posyandu berdasarkan `desa_kelurahan` dan `kecamatan`
2. Untuk setiap fitur GeoJSON, periksa apakah nama desa (NAMOBJ/WADMKD) kecocokan dengan posyandu desa_kelurahan
3. Untuk kecamatan, periksa WADMKC kecocokan dengan posyandu kecamatan
4. Jika posyandu ada di dalam batas desa, prediksi anak posyandu tersebut berkontribusi pada desa tersebut

---

## 5. POTENSI MASALAH PERFORMA

### 5.1 Prediksi Python (Costly)
- Setiap pemanggilan `predictForAnak()` menjalankan proses Python
- Script membaca model dari `ml/.venv` dan menjalankan `ml/src/predict_simulation_v2.py`
- Set timeout 30 detik per prediksi
- Untung database 0 anak dan 0 pemeriksaan sekarang, namun akan mengejutkan saat data bertambah

### 5.2 Volume Data
- 317 fitur desa di GeoJSON
- Setiap desa bisa memiliki banyak posyandu
- Setiap posyandu bisa memiliki banyak anak
- Setiap anak bisa memiliki banyak pemeriksaan
- Kompleksitas: O(317 × posyandu_per_desa × anak_per_posyandu × prediksi_per_anak)

### 5.2.1 Estimasi Perhitungan
Jika:
- 317 desa
- Rata-rata 2 posyandu per desa = ~634 posyandu
- Rata-rata 5 anak per posyandu = ~3,170 anak
- Setiap anak butuh 2 pemeriksaan untuk prediksi
- Total prediksi = ~6,340 eksekusi Python

### 5.3 Cache & Invalidasi
- Prediksi harus di-cache per anak
- Invalidasi cache ketika pemeriksaan baru ditambah
- Tidak ada mekanisme cache saat ini di DashboardController

### 5.4 Latensi Mapping
- Setiap kali refresh peta, perlu mapping antara posyandu dan wilayah desa
- Membutuhkan query database besar untuk menghubungkan semua relasi

---

## 6. RANCANGAN PERUBAHAN FILE

### 6.1 Baru: `app/Http/Controllers/Web/SuperAdmin/DashboardController.php`

Modifikasi `getPosyanduMapData()` untuk:
1. Menambah perhitungan prediksi risiko per wilayah desa
2. Mengelompokkan prediksi berdasarkan desa_kelurahan dan kecamatan
3. Menentukan warna mayoritas per desa (sebelah lebih tinggi jika sama)

### 6.2 Baru: Service perhitungan risiko desa
- Buat service baru atau ekstensi service yang ada untuk menghitung prediksi per desa
- Fungsi: `calculateDesaRiskStats()` yang mengembalikan:
  - total_anak_valid (dengan prediksi tidak unavailable)
  - count_rendah, count_sedang, count_tinggi
  - warna_majoritas (jika count sama, ambil yang tingkat lebih tinggi)

### 6.3 Baru: Endpoint API atau method tambahan
- Tambah route atau method yang mengembalikan data prediksi per desa, bukan hanya posyandu
- Atau modifikasi `mapData()` untuk menambahkan perhitungan yang lebih berat (perhatikan performa)

### 6.4 View Updates (`resources/views/superadmin/dashboard/index.blade.php`)
1. Tambah logika Leaflet untuk warna wilayah berdasarkan data dari API
2. Tambah popup informasi ketika diklik desa/kelurahan
3. Tambah legenda yang sesuai dengan 4 kategori + total valid

### 6.5 Prediksi per Anak
- Setiap anak perlu diprediksi menggunakan `PredictionService::predictForAnak()`
- Hasil disimpan/cache untuk tidak perhitung ulang terus-menerus
- Anon `unavailable` tidak dihitung dalam kategori

---

## 7. REKOMENDASI CACHE DAN INVALIDASI CACHE

### 7.1 Strategi Cache
1. **Cache per prediksi anak**: Simpan hasil prediksi di cache (contoh: `prediction_anak_{nik_anak}`)
   - Duration: 24 jam atau sampai pemeriksaan baru ditambah
   - Key: `prediction_{nik_anak}`

2. **Cache statistik desa**: Simpan statistik per desa
   - Key: `desa_risk_stats_{desa_id}` atau `desa_risk_stats_{nama_desa}`
   - Duration: 24 jam

3. **Cache data peta**: Data yang dikirim ke frontend
   - Key: `superadmin_map_data`
   - Invalidasi ketika ada pemeriksaan baru

### 7.2 Mekanisme Invalidasi
1. Saat `Pemeriksaan::create()` atau `update()` sukses
2. Hapus cache terkait:
   - `PredictionService` menghapus cache prediksi anak yang terg affected
   - `Cache::forget('prediction_anak_{nik_anak}')`
   - `Cache::forget('desa_risk_stats_{desa_id}')`
   - `Cache::forget('superadmin_map_data')`

3. atau menggunakan tag cache:
   ```php
   Cache::tags(['prediction', 'desa', 'map'])->flush();
   ```

### 7.3 Contoh Implementasi
```php
// Saat menyimpan pemeriksaan baru
public function store(PemeriksaanRequest $request)
{
    $pemeriksaan = Pemeriksaan::create($request->validated());
    
    // Invalidasi cache prediksi anak yang terkait
    $anak = Anak::find($pemeriksaan->nik_anak);
    Cache::forget("prediction_anak_{$anak->nik_anak}");
    
    // Invalidasi cache statistik desa
    Cache::forget("desa_risk_stats_{$anak->posyantu->id_posyandu}");
    
    // Invalidasi cache data peta
    Cache::forget('superadmin_map_data');
    
    return redirect()->back()->with('success', 'Pemeriksaan berhasil disimpan.');
}
```

---

## 8. RISIKO TEKNIS DAN CARA MENGEJEKNYA

### 8.1 Risiko Prediksi Python Gagal
- **Gejala**: Python environment tidak tersedia, script error, timeout 30 detik
- **Cek**: Pastikan `ml/.venv` terinstall dan `ml/src/predict_simulation_v2.py` ada
- **Test**: Jalankan `php artisan tinker` lalu `app(PredictionService::class)->predictDemo()` untuk test manual

### 8.2 Risiko Mapping Nama Desa Salah
- **Gejala**: Nama desa di database tidak cocok dengan GeoJSON (spasi, kapitalisasi, singkatan)
- **Cek**: Bandingkan nilai NAMOBJ dari GeoJSON dengan `posyandu.desa_kelurahan` dari database
- **Test**: Eksekusi query untuk melihat overlap nama antara keduanya

### 8.3 Risiko Performan Prediksi Berat
- **Gejala**: Waktu respons API melebihati 30 detik karena terlalu banyak prediksi Python
- **Cek**: Monitor waktu response `superadmin.peta.data` setelah implementasi
- **Test**: Gunakan `php artisan debugbar` atau log waktu eksekusi

### 8.4 Risiko Data Tidak Konsisten
- **Gejala**: Data prediksi tidak konsisten antara refresh peta karena race condition
- **Cek**: Pastikan cache invalidasi bekerja dengan benar saat data berubah
- **Test**: Buat pemeriksaan baru, refresh peta, periksa apakah data prediksi berubah

### 8.5 Cara Uji Coba (Testing)
1. **Unit test**: Test `PredictionService::predictForAnak()` dengan data yang sudah ada
2. **Integration test**: Test endpoint `superadmin.peta.data` setelah menambah fitur prediksi
3. **Manual test**:
   - Tambah data anak dan pemeriksaan via database atau API
   - Refresh halaman peta (Ctrl+R atau tombol Segarkan)
   - Periksa warna wilayah desa sesuai kategori prediksi
   - Klik wilayah desa, periksa popup menampilkan info yang benar

### 8.6 Risiko Cache Stale
- Jika cache terlalu lama, data prediksi tidak mencerminkan kondisi terbaru
- **Solusi**: Setting duration cache yang optimal (saran: 1 jam selama proses development, 24 jam untuk produksi setelah stabil)

### 8.7 Risiko Error Ketika Tidak Ada Data
- Saat database 0 anak, 0 pemeriksaan, 1 posyandu
- Aplikasi harus graceful handling (menampilkan "belum ada data" atau "tidak ada prediksi")
- **Test**: Pastikan aplikasi tidak crash saat data kosong

---

## KESIMPULAN

Fitur peta risiko stunting memerlukan perubahan signifikan di berikut:

1. **Backend**: Modifikasi DashboardController untuk menghitung prediksi per desa
2. **Service**: Ekstensi atau service baru untuk perhitungan risk level per wilayah
3. **API**: Modifikasi response `mapData` untuk menyertakan statistik per desa
4. **Frontend**: Leaflet warna wilayah dan popup interaktif
5. **Cache**: Mekanisme cache dan invalidasi untuk performa
6. **Testing**: Pastikan prediksi Python, mapping nama desa, dan refresh marker bekerja dengan baik

**Catatan Penting**: Saat ini database memiliki 1 Posyandu, 0 anak, dan 0 pemeriksaan. Implementasi fitur prediksi harus diuji dengan data yang sebenarnya setelah seeding data pemeriksaan anak.