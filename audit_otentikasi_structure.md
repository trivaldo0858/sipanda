# Audit Arsitektur Autentikasi dan Struktur Database Posyandu-In

**Tanggal**: 2026-12-10  
**Tujuan**: Audit sebelum penghapusan tabel `orang_tua` dan penerapan autentikasi berbasis model `Anak` menggunakan Sanctum.

---

## DAFTAR FILE YANG MASIH BERDASARAN STRUKTUR LAMA

### A. Model dan Relationship

| File | Isu Utama |
|------|-----------|
| `app/Models/Anak.php` | Relasi `orangTua()` masih merujuk ke model `OrangTua` via `id_user`. Jika tabel `orang_tua` dihapus, relasi ini akan gagal. |
| `app/Models/OrangTua.php` | Model penuh yang akan dihapus. Berisi relasi `pengguna()` dan `anak()`. |
| `app/Models/Pengguna.php` | Metode `isOrangTua()` (line 68-71) memeriksa `$this->role === 'OrangTua'`. Tidak boleh ada akun role `OrangTua` pada tabel pengguna sesuai desain baru. |

### B. Controller API

| File | Isu Utama |
|------|-----------|
| `app/Http/Controllers/API/AuthController.php` | Method `loginOrangTua()` (line 108-169) memerlukan existensi `Pengguna` row dengan `role = 'OrangTua'` dan `OrangTua` model. Prosedur login ini bertentangan dengan desain "tidak ada akun OrangTua". |
| `app/Http/Controllers/API/ChatbotController.php` | Method `resolveAnak()` (line 22-37) memerlukan `$user->isOrangTua() && $user->orangTua`. Akan gagal jika tidak ada tabel `orang_tua`. |
| `app/Http/Controllers/API/ImunisasiController.php` | Method `index()` (line 27-30) dan `store()` (line 73-84) memeriksa `$user->isOrangTua()` dan mengakses `$anak->orangTua?->penguna`. |
| `app/Http/Controllers/API/PemeriksaanController.php` | Method `index()` (line 28-31) memeriksa `$user->isOrangTua()` dan `$user->orangTua?->anak()`. |
| `app/Http/Controllers/API/DashboardController.php` | Method `dashboardOrangTua()` (line 146-241) menggunakan `$user->orangTua` dan `$user->notifikasi()`. |

### C. Controller Web

| File | Isu Utama |
|------|-----------|
| `app/Http/Controllers/Web/AuthController.php` | Method `loginOrangTua()` (line 88-126) menyimpan `nik_anak` ke session, tetapi secara implisit bergantung pada struktur `OrangTua` + `Pengguna`. |
| `app/Http/Controllers/Web/OrangTua/DashboardController.php` | Mengambil data dari session `orang_tua_nik_anak`, tetapi method `prediksiStunting` (line 271-391) bergantung pada konfigurasi `ml.simulation_mode` dan service `PredictionService`. |
| `app/Http/Controllers/Web/OrangTua/ProfilController.php` | Se entirely bergantung pada session `orang_tua_nik_anak` yang diset melalui login. |

### D. Middleware dan Route

| File | Isu Utama |
|------|-----------|
| `app/Http/Middleware/RoleMiddleware.php` | Menangani `middleware('role:OrangTua')`. Akan selalu menolak jika tidak ada pengguna dengan role `OrangTua`. |
| `routes/api.php` | Route chatbot di line 49-57 memiliki `middleware('role:OrangTua')`. Route imunisasi/jadwal ada di luar grup `auth:sanctum` tetapi masih mengandalkan otentikasi user. |

### E. Migration yang Masih Pending/Dikontravisi

| Migrasi | Status |
|---------|--------|
| `2026_12_10_003600_finalize_orang_tua_and_anak_relationship_schema.php` | Sudah dibuat tetapi belum dieksekusi. Menambahkan FK dari `anak.id_user` ke `orang_tua.id_user` dengan UNIQUE constraint. |
| `2026_12_09_232603_make_username_and_password_nullable_on_pengguna_table.php` | Sudah dieksekusi (username/password nullable). |
| `2026_12_09_012757_drop_pengguna_posyandu_table.php` | Sudah dieksekusi. |
| `2026_12_08_085718_sync_anak_and_orang_tua_schema_for_production.php` | Sudah dieksekusi. |

Masalah: Migration `2026_12_10_003600_*` menambahkan FK `anak.id_user -> orang_tua.id_user` dengan UNIQUE, tetapi desain baru menyatakan tabel `orang_tua` akan dihapus dan `Anak` menjadi model autentikasi. FK ini akan bertentangan dengan tujuannya.

---

## MASALAH AUTHENTIKASI DAN OTORISASI YANG DITEMUKAN

### 1. Flow Login OrangTua Bergantung pada Tabel Lama
**File**: `app/Http/Controllers/API/AuthController.php`, method `loginOrangTua()` (lines 108-169)

**Masalah**: Prosedur login orang tua memerlukan rantai dependensi:
1. Cari `Anak` via `nik_anak` + `tgl_lahir` ✓
2. Ambil `$anak->orangTua` -> memerlukan baris `OrangTua` exist ✓
3. Cari `Pengguna::where('id_user', $orangTua->id_user)->where('role', 'OrangTua')` -> memerlukan row `Pengguna` dengan role `'OrangTua'`

**Kontradiksi**: Desain menegaskan "Tidak boleh ada akun dengan role OrangTua pada tabel pengguna" dan "Orang tua tidak memiliki akun atau tabel tersendiri". Namun kode memaksa existensi `Pengguna` role `OrangTua` untuk login berhasil.

**Status**: **BERPROBLEMATIS** - Harus disentuh. Flow login harus mengizinkan autentikasi hanya via `nik_anak` + `tgl_lahir` tanpa memerlukan `Pengguna` row role `OrangTua`.

---

### 2. Model Anak Belum Dilengkapi untuk Sanctum Authentication
**File**: `app/Models/Anak.php`

**Masalah**: Model `Anak` tidak memiliki trait `HasApiTokens` dari Sanctum. Desain baru menyatakan "Model Anak nantinya menjadi model autentikasi menggunakan Sanctum", tetapi kode saat ini:
- Tidak memiliki `use HasApiTokens;`
- Tidak memiliki metode `createToken()` seperti yang ada di `Pengguna`
- PK adalah `nik_anak` (string), sedangkan Sanctum umum menggunakan `id` (integer)

**Konsekuensi**: Tidak bisa menghasilkan token Sanctum untuk anak, sehingga fitur autentikasi berbasis token untuk anak tidak bekerja.

**Status**: **BERPROBLEMATIS** - Harus ditambahkan `HasApiTokens` trait dan konfigurasi primary key.

---

### 3. Metode `isOrangTua()` Akan Selalu Salah
**File**: `app/Models/Pengguna.php`, method `isOrangTua()` (lines 68-71)

**Masalah**: Method ini memeriksa `$this->role === 'OrangTua'`. Karena desain dilarang ada akun role `OrangTua` pada tabel pengguna, method ini akan selalu mengembalikan `false`.

**Dampak**:
- Semua route dengan `middleware('role:OrangTua')` akan menolak semua pengguna
- Chatbot, dashboard orang tua, dan filtering data berdasarkan identitas orang tua semua akan mati

**Status**: **Kritis** - Harus diganti dengan logika yang benar, misalnya cek apakah `id_user` anak cocok dengan anak yang login, bukan berdasarkan column `role`.

---

### 4. Relasi `orangTua()` di Anak Bergantung pada Tabel OrangTua
**File**: `app/Models/Anak.php`, method `orangTua()` (lines 39-46)

**Masalah**: Relasi ini:
```php
return $this->belongsTo(OrangTua::class, 'id_user', 'id_user');
```
Mengasumsikan tabel `orang_tua` ada dan memiliki kolom `id_user`. Jika tabel dihapus, relasi ini akan throw error "Class OrangTua does not exist" atau query error.

**Status**: **BERISIKO TINGGI** - Harus diubah menjadi langsung membaca dari data anak atau dihilangkan jika autentikasi dilakukan langsung melalui model Anak.

---

### 5. Route dan Akses Data Anak Belum Diberlakukan dengan Benar
**File**: `routes/api.php`

**Masalah**: Beberapa rute penting tidak memiliki pembatasan identitas anak yang tepat:
- `AnakController@index` (line 20-33): Filter berdasarkan `isOrangTua()` - akan gagal jika tidak ada role OrangTua
- `AnakController@show` (line 127-133): Cek `(int) $anak->id_user === (int) $user->id_user` - bergantung pada relasi id_user
- `ImunisasiController@index` (line 27-30): Filter `$nikList = $user->orangTua?->anak()->pluck('nik_anak')` - akan gagal

**Status**: **SEMUANYA BERISIKO** - Perlu ditinjau ulang logika filter setelah desain berganti.

---

### 6. Struktur Route: Luar grup auth:sanctum
**File**: `routes/api.php`

**Catatan**: Beberapa rute penting berada di luar grup `auth:sanctum`:
- `imunisasi/jenis-vaksin` (line 120) - public, tapi bergantung data vaksin
- `imunisasi/riwayat/{nik}` (line 122) - tanpa autentikasi, bisa melihat riwayat anak siapa saja
- `jadwal` (line 131-132) - public, jadwal posyandu

**Status**: **PERLHALE DIWASI** - Rute ini seharusnya memiliki filtering yang lebih ketat atau autentikasi minimal, terutama `imunisasi/riwayat/{nik}` yang bisa memaparkan data sensitif.

---

## MASALAH RELASI DATABASE DAN MIGRATION

### 1. FK dari anak.id_user ke orang_tua.id_user
**Migrasi**: `2026_12_10_003600_finalize_orang_tua_and_anak_relationship_schema.php`

**Masalah**: Migrasi menambahkan CONSTRAINT FOREIGN KEY dari `anak.id_user` ke `orang_tua.id_user` dengan `ON DELETE CASCADE`. Ini mengikutsertakan bahwa setiap anak WAJIB memiliki data orang_tua, dan jika orang_tua dihapus, data anak pun ikut terhapus.

**Kontradiksi dengan desain**: "Orang tua tidak memiliki akun atau tabel tersendiri." Jika tabel `orang_tua` dihapus, FK ini akan menyebabkan error.

**Status**: **HARUS DIBATALKAN** - Atau diganti dengan constraint yang lebih fleksibel, atau dihapus sebelum penghapusan tabel.

---

### 2. Kolom `id_user` di tabel Anak wajib UNIQUE
**Migrasi**: `2026_12_10_003600_*` menambahkan `UNIQUE KEY anak_id_user_unique (id_user)`

**Masalah**: Menyetaru bahwa setiap hanya satu orang tua terhubung ke satu anak. Tapi desain baru mengizinkan anak login langsung tanpa lewat orang tua. Jika `id_user` di Anak wajib unique, maka tidak bisa ada banyak anak di bawah satu pengguna (atau pengguna bisa punya hanya anak satu).

**Status**: **PERLU DIVERIFIKASI** - Atau dihapus ketergantungan unik jika Anak menjadi model autentikasi mandiri.

---

### 3. Struktur tabel `orang_tua` akan menghilup
**Tabel**: `orang_tua` memiliki kolom: `id_user` (PK), `nama_ibu`, `nama_ayah`, `alamat`

**Masalah**: Jika tabel dihapus:
- Data `nama_ayah`, `nama_ibu`, `alamat` harus tetap tersedia di tabel `anak` (sesuai deskripsi: "Data nama_ayah, nama_ibu, dan alamat disimpan langsung pada tabel anak")
- Relasi `anak.orangTua()` dan `orangTua.anak()` harus diubah
- Notifikasi yang merujuk ke `id_user` dari orang_tua harus diarahkan ke `anak.id_user`

**Status**: **TABEL AKAN DIBUHAPUS** - Harus dipastikan kolom `nama_ayah`, `nama_ibu`, `alamat` sudah ada di tabel `anak` sebelum penghapusan.

---

## DAFTAR PERUBAHAN YANG DIPERLOKASI

### Wajib Diperbaiki:

1. **`app/Models/Anak.php`**:
   - Tambah trait `HasApiTokens` untuk Sanctum token
   - Hapus/ubah method `orangTua()` agar tidak merujuk ke model `OrangTua`
   - Pastikan `nik_anak` bisa digunakan untuk autentikasi Sanctum
   - Periksa apakah `id_user` tetap perlu atau bisa dihapus

2. **`app/Models/Pengguna.php`**:
   - Ubah `isOrangTua()` agar tidak bergantung pada column `role === 'OrangTua'`
   - Ganti dengan cek hubungan dengan anak melalui `id_user`

3. **`app/Http/Controllers/API/AuthController.php`**:
   - Perbaiki `loginOrangTua()` agar hanya membutuhkan `nik_anak` + `tgl_lahir`
   - Buang validasi yang memerlukan `Pengguna` role `OrangTua` dan `OrangTua` model
   - Setelah login sukses, buat token Sanctum langsung untuk model `Anak`

4. **`app/Http/Controllers/API/ChatbotController.php`**:
   - Perbaiki `resolveAnak()` agar bisa diakses tanpa `$user->isOrangTua() && $user->orangTua`
   - Gunakan `nik_anak` dari session atau token untuk menemukan anak

5. **`app/Http/Middleware/RoleMiddleware.php`**:
   - Ubah logika role checking agar fleksibel
   - Atau buat middleware khusus untuk anak berdasarkan `nik_anak`

6. **`routes/api.php`**:
   - Hapus `middleware('role:OrangTua')` dari route chatbot
   - Ganti dengan filter berdasarkan `nik_anak` yang terkait

7. **Migrasi `2026_12_10_003600_*`**:
   - Batalkan penambahan FK dari `anak.id_user` ke `orang_tua.id_user`
   - Atau sesuaikan agar tidak bergantung pada tabel `orang_tua`

8. **`app/Models/OrangTua.php`**:
   - Bisa dihapus jika tidak digunakan lagi, atau dijaga untuk backward compat jika masih ada data lama

### Disarankan Diperbaiki:

9. **`app/Http/Controllers/API/AnakController.php`**:
   - Pastikan filter data anak berdasarkan identitas yang login (jika anak adalah user Sanctum, cek token; jika orang tua, cek session)

10. **`app/Http/Controllers/API/ImunisasiController.php`**:
    - Perbaiki filter data berdasarkan anak yang login, bukan melalui orang_tua

11. **`app/Http/Controllers/API/PemeriksaanController.php`**:
    - Serupa imunisasi controller

12. **`app/Http/Controllers/Web/AuthController.php`**:
    - `loginOrangTua` sudah simpan session `nik_anak`, tapi perlu diverifikasi tidak bergantung pada struktur lama

13. **`routes/web.php`**:
    - Route login orang tua sudah menggunakan session, perlu diuji apakah masih bekerja setelah struktur berubah

---

## URUTAN PENGERJAAN TERAMPIHANN (DENGAN DEPENDENSI)

### Fase 1: Fondasi Database (1 minggu)
1. **Jalankan migration penghapusan FK** - Hapus constraint FK `anak_id_user_foreign` yang merujuk ke `orang_tua`
2. **Pastikan kolom `nama_ayah`, `nama_ibu`, `alamat` ada di tabel `anak`** - Jika belum, migrasi data dari `orang_tua` ke `anak`
3. **Hapus/unusualkan index UNIQUE pada `anak.id_user`** - Jika Anak akan autonomo

### Fase 2: Model dan Authentication (1 minggu)
4. **Tambah `HasApiTokens` ke `Anak.php`** - Enable Sanctum token untuk anak
5. **Ubah method `orangTua()` di `Anak.php`** - Hapus relasi ke `OrangTua`, gantikan dengan akses data langsung
6. **Ubah `isOrangTua()` di `Pengguna.php`** - Ganti logika role checking

### Fase 3: Auth Controller (1 minggu)
7. **Perbaiki `loginOrangTua()` di `AuthController.php` (API)** - Login hanya butuh `nik_anak` + `tgl_lahir`, buat token Anak
8. **Perbaiki `loginOrangTua()` di `AuthController.php` (Web)** - Hanya simpan session `nik_anak`

### Fase 4: Middleware dan Route (3 hari)
9. **Ubah `RoleMiddleware.php`** - Atau buat middleware anak baru
10. **Hapus `role:OrangTua` dari route chatbot** - Ganti filter berdasarkan `nik_anak`

### Fase 5: Controller Lainnya (1 minggu)
11. **Perbaiki `ChatbotController.php`** - `resolveAnak()` tanpa dependensi `isOrangTua()`
12. **Perbaiki `ImunisasiController.php`** - Filter data tanpa `isOrangTua()`
13. **Perbaiki `PemeriksaanController.php`** - Serupa imunisasi
14. **Perbaiki `DashboardController.php`** - Dashboard orang tua tanpa `orangTua` relationship

### Fase 6: Verifikasi (1 minggu)
15. **Jalankan tes unit dan fitur manual** - Test login anak, fitur konsultasi, notifikasi, dashboard
16. **Verifikasi migration pending** - Pastikan struktur DB sudah konsisten

---

## FILE YANG PERLU DIREPARI MANUAL

| File | Perubahan Utama | Lokasi Kode |
|------|----------------|-------------|
| `app/Models/Anak.php` | Tambah `HasApiTokens`, ubah `orangTua()` relation | Lines 1-16 (import), Lines 39-46 (method) |
| `app/Models/Pengguna.php` | Ubah `isOrangTua()` method | Lines 68-71 |
| `app/Http/Controllers/API/AuthController.php` | Ubah `loginOrangTua()` method | Lines 108-169 |
| `app/Http/Controllers/API/ChatbotController.php` | Ubah `resolveAnak()` method | Lines 22-37 |
| `app/Http/Middleware/RoleMiddleware.php` | Ubah logika role checking | Penuh |
| `routes/api.php` | Hapus `role:OrangTua` dari chatbot group | Lines 49-57 |
| `app/Http/Controllers/API/ImunisasiController.php` | Ubah filter data | Lines 27-30, 73-84 |
| `app/Http/Controllers/API/PemeriksaanController.php` | Ubah filter data | Lines 28-31 |
| `app/Http/Controllers/API/DashboardController.php` | Ubah dashboard orang tua | Lines 146-241 |
| `app/Http/Controllers/Web/AuthController.php` | Verifikasi `loginOrangTua()` | Lines 88-126 |
| `database/migrations/2026_12_10_003600_*` | Batalkan FK ke orang_tua | Penuh |

---

## BUKU TAMPILAN: MASALAH YANG SUDAH TERVERIFIKASI vs BELUM

### ✅ Masalah Sudah Terverifikasi (ada di kode):

1. **Flow login orang tua memerlukan Pengguna role 'OrangTua'** - Terverifikasi di `AuthController.php loginOrangTua()` lines 133-135
2. **Model Anak tidak memiliki HasApiTokens** - Terverifikasi di `Anak.php` tidak ada trait tersebut
3. **`isOrangTua()` akan selalu false** - Terverifikasi di `Pengguna.php` cek role
4. **Relasi `orangTua()` di Anak bergantung pada model OrangTua** - Terverifikasi di `Anak.php` lines 39-46
5. **Route chatbot punya `role:OrangTua` middleware** - Terverifikasi di `routes/api.php` lines 49-57
6. **Migrasi menambahkan FK orang_tua ke anak** - Terverifikasi di `2026_12_10_003600_*`

### ⚠️ Masalah Perlu Diverifikasi (konteks sistem):

1. **Apakah data `nama_ayah`, `nama_ibu`, `alamat` sudah pindah ke tabel `anak`?** - Perlu dicek di database aktual. Migration `2026_12_09_160906_*` dan `2026_12_08_085718_*` sudah memproses ini, tapi perlu diverifikasi status kolom di tabel `anak`.

2. **Apakah data `orang_tua` masih berisi data yang konsisten dengan `anak`?** - Migration `2026_12_08_085718_*` mengecek ini dan akan throw error jika data tidak lengkap.

3. **Apakah pengguna SuperAdmin, Bidan, Posyandu masih menggunakan model `Pengguna` dengan `id_user` lama?** - Perlu diverifikasi apakah ada data cross-contamination.

4. **Apakah fitur prediksi stunting di dashboard web bergantung pada struktur lama?** - Dilihat dari `Web\OrangTua\DashboardController.php` lines 271-391, bergantung pada `config('ml.simulation_mode')` dan `PredictionService`.

5. **Apakah notifikasi masih bekerja tanpa tabel `orang_tua`?** - Notifikasi menggunakan `id_user` yang bisa berasal dari `Pengguna` atau `Anak`.

6. **Apakah relasi `orangTua()` di model `Pengguna` masih diperlukan?** - Model `Pengguna` masih digunakan oleh SuperAdmin, Bidan, Posyandu. Relasi `orangTua()` hanya akan digunakan jika masih ada fitur yang mengandalkan struktur lama.

---

**Catatan Akhir**: Semua perubahan harus diuji secara menyeluruh tanpa merusak fitur yang sudah ada untuk SuperAdmin, Bidan, dan Posyandu. Transisi ini memerlukan perhatian khusus pada data migrasi dan backward compatibility selama periode transisi.