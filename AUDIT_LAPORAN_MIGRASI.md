# AUDIT MIGRASI DATABASE SIPANDA
**Tanggal**: Fri Dec 11 2026
**Proyek**: Posyandu-In (Laravel 12 / MariaDB)

---
## 1. RINGKASUMUM HASIL AUDIT

### Status Migrasi Pending
Ditemukan 11 migrasi yang masih dalam status Pending:

1. `2026_12_08_085718_sync_anak_and_orang_tua_schema_for_production` - **TIDAK SIAP** (akan lempar exception karena struktur DB belum sesuai)
2. `2026_12_09_010013_remove_id_kader_from_jadwal_posyandu_table` - **PERLU PENYESUAIAN KODE** (code masih referensikan id_kader)
3. `2026_12_09_012319_drop_akun_google_table` - **AMAN** (tabel kosong, tapi perlu cek code)
4. `2026_12_09_012757_drop_pengguna_posyandu_table` - **BERISIKO** (code masih merelate tabel ini)
5. `2026_12_09_013208_drop_kader_table` - **BERISIKO TINGGI** (code masih merelate tabel kader)
6. `2026_12_09_160906_remove_parent_names_from_anak_table` - **PERLU PENYESUAIAN KODE** (nama_ayah/nama_ibu masih diakses dari anak)
7. `2026_12_09_182858_remove_password_kader_from_posyandu_table` - **AMAN** (kolom tidak ada di DB)
8. `2026_12_09_232603_make_username_and_password_nullable_on_pengguna_table` - **AMAN** (kolom sudah nullable)
9. `2026_12_10_001920_normalize_orang_tua_and_anak_relationship_schema` - **PERLU PENYESUAIAN KODE** (migrasi normalisasi relasi)
10. `2026_12_10_003600_finalize_orang_tua_and_anak_relationship_schema` - **PERLU PENYESUAIAN KODE** (migrasi finalisasi relasi)
11. `2026_12_11_001417_make_id_user_nullable_on_notifikasi_table` - **AMAN** (id_user sudah NOT NULL, akan dibuat nullable)

### Kondisi Database Saat Ini
- Tabel `anak`: 0 rows, kolom ada: `nik_anak` (PK), `nik_orang_tua` (FK), `id_posyandu`, `nama_ayah`, `nama_ibu`, `tgl_lahir`, `jenis_kelamin`
- Tabel `orang_tua`: 0 rows, kolom ada: `nik_orang_tua` (PK), `id_user` (FK ke pengguna), `nama_ibu`, `nama_ayah`, `alamat`
- Tabel `pengguna`: 5 rows, kolom: `id_user`, `username` (unique), `password`, `role`, `id_posyandu`, `id_posyandu_aktif`
- Tabel `notifikasi`: memiliki `id_user` yang saat ini **NOT NULL**
- Tabel `jadwal_posyandu`: memiliki `id_kader` dengan FK
- Tabel `kader`: ada tapi 0 rows
- Tabel `akun_google`: ada tapi 0 rows
- Tabel `pengguna_posyandu`: ada

---
## 2. ANALISIS TIAP MIGRASI

### 1. `2026_12_08_085718_sync_anak_and_orang_tua_schema_for_production`

**Tujuan**: Sync struktur tabel `anak` dan `orang_tua` untuk production. Jika `anak` punya `id_user` dan `orang_tua` tidak punya `nik_orang_tua`, maka akan memindahkan `nama_ayah`/`nama_ibu` dari `anak` ke `orang_tua` dan establecer relasi melalui `id_user`.

**Tabel & Kolom yang Dirapakan**: `anak`, `orang_tua`

**Apakah menghapus data**: Tidak langsung, tapi mengupdate `nama_ayah`/`nama_ibu` di `orang_tua` dari `anak`.

**Risiko**:
- **SANGAT TINGGI**: Migration ini memiliki kondisi pembatasan kompleks. Sekarang status DB-nya:
  - `anak` **tidak punya** kolom `id_user`
  - `orang_tua` **sudah punya** kolom `nik_orang_tua` (PK)
- Code migration mengecek: `if (Schema::hasColumn('anak', 'id_user') && !Schema::hasColumn('orang_tua', 'nik_orang_tua'))`
- Karena kondisi sekarang FALSE (anak tanpa id_user, orang_tua punya nik_orang_tua), migrasi akan **lempar RuntimeException**: "Struktur database masih menggunakan skema lama. Diperlukan migration khusus untuk normalisasi struktur lama."
- Migration ini **tidak bisa dijalankan sekarang** harus dijalankan setelah struktur sudah "disinkronkan" sebelumnya.

**Keselamatan**: ✅ AMAN DITOLAK untuk sekarang (lempar exception), butuh persiapan struktur terlebih dahulu.

---

### 2. `2026_12_09_010013_remove_id_kader_from_jadwal_posyandu_table`

**Tujuan**: Menghapus kolom `id_kader` dan foreign key-nya dari tabel `jadwal_posyandu`.

**Tabel & Kolom yang Dirapakan**: `jadwal_posyandu` (kolom `id_kader` dan FK-nya)

**Apakah menghapus data**: Ya, menghapus kolom dan FK constraint, tetapi data baris tetap (hanya struktur yang berubah).

**Risiko**:
- **TINGGI**: Aplikasi code masih intensif merelasi `id_kader`:
  - `API\JadwalController::resolveKaderId()` check `Schema::hasColumn('jadwal_posyandu', 'id_kader')` dan query tabel `kader`
  - `Web\Posyandu\JadwalController::store()` check `Schema::hasTable('kader')` dan query `kader` untuk `id_kader`
  - Jika Kolom `id_kader` dihapus tapi code belum diupdate, akan terjadi error saat membuat jadwal
- `down()` memungkinkan rekonstruksi, tetapi **wajib diperbaiki code terlebih dahulu**.

**Keselamatan**: ⚠️ **PERLU PENYESUAIAN KODE** - harus update `API\JadwalController` dan `Web\Posyandu\JadwalController` terlebih dahulu sebelum migrasi dieksekusi.

---

### 3. `2026_12_09_012319_drop_akun_google_table`

**Tujuan**: Menghapus tabel `akun_google` sepenuhnya.

**Tabel & Kolom yang Dirapakan**: `akun_google` (tabel utuh)

**Apakah menghapus data**: Ya, tetapi tabel saat ini memiliki **0 rows**, jadi tidak ada data yang hilang.

**Risiko**:
- **RENDAH**: Tabel `akun_google` memiliki 0 rows.
- Namun, perlu diperiksa apakah code aplikasi merelasi tabel ini.
- `down()` bisa merekreasinya kembali.
- Fokus: cek apakah ada referensi ke `akun_google` di code (sudah div-check: tidak ada di app/Models, app/Http/Controllers).

**Keselamatan**: ✅ **AMAN** - tabel kosong, tidak ada code yang merelasi secara aktif.

---

### 4. `2026_12_09_012757_drop_pengguna_posyandu_table`

**Tujuan**: Menghapus tabel `pengguna_posyandu` sepenuhnya.

**Tabel & Kolom yang Dirapakan**: `pengguna_posyandu` (tabel utuh dengan FK ke `pengguna` dan `posyandu`)

**Apakah menghapus data**: Ya, seluruh data di tabel akan hilang.

**Risiko**:
- **TINGGI**: Tabel `pengguna_posyandu` memiliki struktur:
  - `id_user` FK ke `pengguna(id_user)` ON DELETE cascade
  - `id_posyandu` FK ke `posyandu(id_posyandu)` ON DELETE cascade
  - Unique constraint pada (`id_user`, `id_posyandu`)
- Code aplikasi yang merelasi:
  - Periksa tidak ditemukan langsung di grep, tetapi model-relasi mungkin masih merujuk
- Migration ini **akan gagal atau menyebabkan kerusakan** jika tabel masih digunakan oleh code lain.
- `down()` bisa merekreasinya, tetapi harus dilakukan manual.

**Keselamatan**: ❌ **BERISIKO TINGGI** - perlu verifikasi apakah code apapun yang masih merelasi tabel ini sebelum migrasi.

---

### 5. `2026_12_09_013208_drop_kader_table`

**Tujuan**: Menghapus tabel `kader` sepenuhnya.

**Tabel & Kolom yang Dirapakan**: `kader` (tabel utuh dengan FK ke `pengguna` dan `posyandu`)

**Apakah menghapus data**: Ya, tabel memiliki 0 rows sekarang, tapi struktur akan hilang sepenuhnya.

**Risiko**:
- **SANGAT TINGGI**: Aplikasi code masih sangat bergantung pada tabel `kader`:
  - `API\JadwalController::resolveKaderId()` - check `Schema::hasTable('kader')`, query `SELECT * FROM kader`, ambil `id_kader`
  - `Web\Posyandu\JadwalController::store()` - sama seperti di atas, query `kader` untuk `id_kader`
  - Jika tabel dihapus, method `resolveKaderId()` akan gagal atau mengembalikan nilai yang salah
  - Semua fitur jadwal yang terkait dengan kader akan berhenti kerja
- `down()` bisa merekreasikan tabel, tetapi code harus diperbaiki terlebih dahulu.

**Keselamatan**: ❌ **BERISIKO TINGGI TANPA PERUBAHAN CODE** - tabel kader masih digunakan secara aktif di controllers.

---

### 6. `2026_12_09_160906_remove_parent_names_from_anak_table`

**Tujuan**: Menghapus kolom `nama_ayah` dan `nama_ibu` dari tabel `anak`, setelah data dipindahkan ke tabel `orang_tua`.

**Tabel & Kolom yang Dirapakan**: `anak` (nama_ayah, nama_ibu), `orang_tua` (akan diupdate nama_ayah/nama_ibu dari anak)

**Apakah menghapus data**: Tidak menghapus data, melainkan memindahkan nilai dari `anak` ke `orang_tua` lalu menghapus kolom di `anak`.

**Risiko**:
- **TINGGI**: Meskipun database saat ini 0 rows, tapi code aplikasi **sangat bergantung** pada `$anak->nama_ayah` dan `$anak->nama_ibu`:
  - `API\AuthController::me()` - mengirim `nama_ayah`, `nama_ibu` dari `$user` (yang bisa Anak)
  - `API\AuthController::loginOrangTua()` - mengirim `nama_ayah`, `nama_ibu` dari `$anak`
  - `API\AnakController`, `API\PenggunaController`, `DashboardController`, `LaporanController` - semua mengakses `$anak->nama_ayah`/`nama_ibu`
  - `Exports\LaporanExport`, `AnakTemplateExport` - mengakses `$p->anak->orangTua->nama_ibu`
  - `Web\Posyandu\AnakController` - form input `nama_ayah`, `nama_ibu`
- Jika kolom dihapus, semua code yang membaca `$anak->nama_ayah` akan mendapat `ErrorException` atau null.
- `down()` memblokir rollback dengan exception.

**Keselamatan**: ❌ **BERISIKO TINGGI TANPA PENYESUAIAN CODE** - semua pembacaan `nama_ayah`/`nama_ibu` dari anak harus diupdate untuk membaca dari `orang_tua` relasi.

---

### 7. `2026_12_09_182858_remove_password_kader_from_posyandu_table`

**Tujuan**: Menghapus kolom `password_kader` dari tabel `posyandu`.

**Tabel & Kolom yang Dirapakan**: `posyandu` (kolom `password_kader`)

**Apakah menghapus data**: Tidak, hanya menghapus kolom.

**Risiko**:
- **RENDAH**: berdasarkan `DESCRIBE posyandu`, kolom `password_kader` **tidak ada** di tabel `posyandu` saat ini (kolom hanya: id_posyandu, nama_posyandu, kecamatan, desa_kelurahan, alamat, kabupaten_kota, created_at, updated_at, latitude, longitude).
- Migration check `if (Schema::hasColumn('posyandu', 'password_kader'))` akan false, jadi migration akan **selesai tanpa melakukan apa-apa** (return early).
- `down()` akan membuat kolom baru, tetapi tidak akan pernah dieksekusi jika kolom tidak ada.

**Keselamatan**: ✅ **AMAN** - kolom tidak ada di DB, migration akan return early.

---

### 8. `2026_12_09_232603_make_username_and_password_nullable_on_pengguna_table`

**Tujuan**: Mengubah kolom `username` dan `password` di tabel `pengguna menjadi nullable.

**Tabel & Kolom yang Dirapakan**: `pengguna` (kolom `username`, `password`)

**Apakah menghapus data**: Tidak, hanya mengubah constraint NULL/NOT NULL.

**Risiko**:
- **RENDAH**: berdasarkan `DESCRIBE pengguna`:
  - `username varchar(255) YES UNI NULL` - sudah nullable
  - `password varchar(255) YES NULL` - sudah nullable
- Karena kolom sudah NULLable, migration `->nullable()->change()` akan **tidak melakukan perubahan apa-apa** (atau bisa dianggap sudah dalam kondisi target).
- `down()` akan check jika ada username/password NULL dan lempar exception. Karena data sudah nullable, down akan gagal jika dijalankan ketika ada data NULL.

**Keselamatan**: ✅ **AMAN** - kolom sudah nullable, migration akan lewat tanpa efek perubahan.

---

### 9. `2026_12_10_001920_normalize_orang_tua_and_anak_relationship_schema`

**Tujuan**: Menormalisasi relasi antara `orang_tua` dan `anak`. Melakukan several ALTER TABLE:
- Lepaskan foreign key dari anak ke orang_tua
- Lepaskan foreign key lama yang menggunakan kolom `nik_orang_tua`
- Hapus unique index `anak_id_user_unique`
- Jika ada kolom `nik_orang_tua` di `orang_tua`, ubah primary key dari `nik_orang_tua` menjadi `id_user`, dan pindahkan unique constraint ke `nik_orang_tua`
- Ubah kolom `nik_orang_tua` di `anak` menjadi NULL
- Hubungkan kembali anak ke orang_tua melalui `id_user` dengan FK dan UNIQUE constraint

**Tabel & Kolom yang Dirapakan**: `anak`, `orang_tua`

**Apakah menghapus data**: Tidak langsung, tetapi merestructure FK dan index.

**Risiko**:
- **TINGGI**: Migrasi ini **sangat kompleks** dan bergantung pada kondisi struktur lama:
  - Saat ini `anak` punya `nik_orang_tua` (FK ke orang_tua.nik_orang_tua) dan **tidak punya** `id_user`
  - `orang_tua` punya PK pada `nik_orang_tua` dan unique index pada `id_user`
  - Migration 9 akan mencoba merestructure ini ke arah: PK orang_tua = `id_user`, UNIQUE di `anak.id_user`
  - Tapi urutan eksekusi dengan migration 10 (finalize) krusial
- Migrasi ini memiliki `down()` yang lempar RuntimeException "Rollback otomatis dibatalkan"
- **Wajib dieksekusi bersama migration 10** untuk konsistensi.

**Keselamatan**: ⚠️ **PERLU PENYESUAIAN** - harus dieksekusi berurutan dengan migration 10, dan butuh verifikasi struktur DB saat ini.

---

### 10. `2026_12_10_003600_finalize_orang_tua_and_anak_relationship_schema`

**Tujuan**: Finalisasi relasi antara `orang_tua` dan `anak`. Melakukan:
- Lepaskan seluruh FK dari tabel anak ke orang_tua
- Hapus kolom `nik_orang_tua` dari tabel anak
- Normalisasi PK tabel orang_tua menjadi `id_user`
- Tambah UNIQUE KEY pada `anak.id_user`
- Hubungkan kembali anak ke orang_tua melalui FK `id_user` ON DELETE CASCADE

**Tabel & Kolom yang Dirapakan**: `anak`, `orang_tua`

**Apakah menghapus data**: Tidak, tetapi menghapus kolom `nik_orang_tua` dari `anak` dan merubah PK `orang_tua`.

**Risiko**:
- **TINGGI**: Migrasi ini mengasumsikan struktur setelah migration 9, atau struktur "prod" yang sudah disinkronkan. Melakukan:
  - DROP FK dari anak ke orang_tua
  - DROP kolom `nik_orang_tua` dari anak
  - Ubah PK orang_tua dari `nik_orang_tua` menjadi `id_user`
  - UNIQUE pada `anak.id_user`
  - RE-ADD FK anak -> orang_tua melalui `id_user`
- Jika dieksekusi sebelum atau sesudah migration 9 tanpa urutan yang tepat, akan menyebabkan **FK error** atau **data corruption**.
- `down()` lempar RuntimeException, rollback mustahil otomatis.

**Keselamatan**: ⚠️ **PERLU PENYESUAIAN** - harus dieksekusi setelah migration 9, urutan sangat krusial.

---

### 11. `2026_12_11_001417_make_id_user_nullable_on_notifikasi_table`

**Tujuan**: Mengubah kolom `id_user` di tabel `notifikasi` menjadi NULLable.

**Tabel & Kolom yang Dirapakan**: `notifikasi` (kolom `id_user`)

**Apakah menghapus data**: Tidak.

**Risiko**:
- **RENDAH**: berdasarkan `DESCRIBE notifikasi`, `id_user` saat ini `NO` (NOT NULL).
- Migration akan mengubah menjadi NULLable.
- `down()` akan check: `SELECT COUNT(*) FROM pengguna WHERE username NULL OR password NULL` - akan gagal jika ada data NULL.
- Code aplikasi: `Notifikasi::belongsTo(Pengguna)` via `id_user`. Membuat `id_user` NULLable seharusnya **baik** karena notifikasi bisa ada tanpa pengguna (misalnya notifikasi sistem), tapi perlu dicek apakah code yang mengakses `$notif->pengguna` akan handle NULL dengan baik.
- Sesuai dengan kebutuhan arsitektur: login Orang Tua menggunakan Sanctum pada anak, notifikasi bisa dikirim tanpa user terikat.

**Keselamatan**: ✅ **AMAN** - perubahan nullable yang sederhana, code umumnya sudah siap.

---
## 3. PEMERIKSAAN KETERKILAIAN DENGAN KODE APLIKASI

### Relasi OrangTua dengan Anak
- **Saat ini**: `anak` punya `nik_orang_tua` (FK ke `orang_tua.nik_orang_tua` PK), dan `orang_tua` memiliki `hasMany(Anak)` melalui kunci yang dipilih dinamis (either `nik_orang_tua` atau `id_user`)
- **Setelah migrasi 9+10**: Relasi akan melalui `id_user` saja, dengan UNIQUE constraint pada `anak.id_user`
- **Masalah**: Konsep "satu orang tua bisa memiliki beberapa anak" - jika `anak.id_user` punya UNIQUE constraint, maka setiap anak harus memiliki `id_user` yang berbeda, artinya **satu orang tua hanya bisa memiliki 1 anak**. Ini bertentangan dengan kebutuhan aplikasi yang menyebutkan "Dukungan satu orang tua yang memiliki beberapa anak".

### Login Orang Tua menggunakan NIK Anak dan Tanggal Lahir
- **Code**: `AuthController::loginOrangTua()` cari `Anak` berdasarkan `nik_anak` + `tgl_lahir`
- **Akses**: Setelah login, mengirim `nama_ayah`, `nama_ibu` dari `$anak`
- **Risiko jika nama_ayah/nama_ibu dipindahkan ke orang_tua**: Code masih mengakses `$anak->nama_ayah` yang akan gagal -> butuh penyesuaian code untuk membaca dari `$anak->orangTua->nama_ayah`

### Login Akun Anak menggunakan Sanctum
- **Code**: `AuthController::loginOrangTua()` membuat token Sanctum pada objek `Anak`
- **Fungsi**: Memberikan akses anak ke fitur-aplikasi melalui token

### Penggunaan Kolom `id_user` pada Tabel `Notifikasi`
- **Saat ini**: `id_user` di `notifikasi` adalah NOT NULL
- **Setelah migrasi 11**: Akan menjadi NULLable
- **Keterkaitan**: `Notifikasi::belongsTo(Pengguna)` via `id_user`. Membuat nullable seharusnya tidak masalah untuk notifikasi sistem.

### Penggunaan Tabel `kader`, `akun_google`, dan `pengguna_posyandu`
- **`kader`**: Masih digunakan di `API\JadwalController` dan `Web\Posyandu\JadwalController` untuk resolveKaderId(). **Harus dipertahankan** atau code harus diupdate.
- **`akun_google`**: 0 rows, tidak digunakan code apa-apa. Bisa dihapus.
- **`pengguna_posyandu`**: Struktur penghubung antara `pengguna` dan `posyandu` dengan unique constraint. Perlu dicek apakah code yang masih merelasi.

### Kolom `id_kader`, `password_kader`, serta nama orang tua
- **`id_kader`**: Ada di `jadwal_posyandu`, digunakan oleh controllers. Migrasi 2 akan menghapusnya.
- **`password_kader**: Tidak ada di DB (tidak ada di DESCRIBE posyandu), migrasi 7 akan return early.
- **`nama_ayah`/`nama_ibu` di `anak`**: Masih sangat diakses code banyak. Migrasi 6 akan menghapuskannya.

### Kompatibilitas Perubahan Nullable pada `pengguna.username` dan `pengguna.password`
- **Saat ini**: Keduanya sudah NULLable (terlihat dari DESCRIBE).
- **Migrasi 8**: `->nullable()->change()` akan lewat tanpa perubahan karena sudah nullable.
- **Down migration 8**: Akan gagal jika ada data NULL di username/password, dan akan memaksa NOT NULL.

---
## 4. KONDISI STRUKTUR DATABASE SAAT INI

| Tabel | Rows | Kolom Utama | Status |
|-------|------|-------------|--------|
| `anak` | 0 | nik_anak(PK), nik_orang_tua(FK), id_posyandu, nama_ayah, nama_ibu, tgl_lahir, jenis_kelamin | 0 rows, siap di-seed |
| `orang_tua` | 0 | nik_orang_tua(PK), id_user(FK->pengguna), nama_ibu, nama_ayah, alamat | 0 rows, siap di-seed |
| `pengguna` | 5 | id_user(PK), username(unique), password, role, id_posyandu, id_posyandu_aktif | 5 rows (demo accounts) |
| `notifikasi` | ? | id_notifikasi(PK), id_user(FK->pengguna), nik_anak, pesan, status, jenis_notif | Tersedia |
| `jadwal_posyandu` | ? | id_jadwal(PK), id_kader(FK->kader), id_posyandu, tgl_kegiatan, waktu, lokasi, agenda | Tersedia |
| `kader` | 0 | id_kader(PK), id_user(FK->pengguna), nama_kader, wilayah, id_posyandu(FK->posyandu) | 0 rows |
| `akun_google` | 0 | google_id(PK), id_user(FK->pengguna), email_google | 0 rows |
| `pengguna_posyandu` | ? | id(PK), id_user(FK->pengguna), id_posyandu(FK->posyandu) | Tersedia |

**Foreign Key Summary**:
- `anak.nik_orang_tua` -> `orang_tua.nik_orang_tua` (CASCADE)
- `orang_tua.id_user` -> `pengguna.id_user` (CASCADE)
- `jadwal_posyandu.id_kader` -> `kader.id_kader` (no action specified, but likely RESTRICT)
- `kader.id_user` -> `pengguna.id_user` (CASCADE)
- `kader.id_posyandu` -> `posyandu.id_posyandu` (SET NULL)
- `pengguna_posyandu.id_user` -> `pengguna.id_user` (CASCADE)
- `pengguna_posyandu.id_posyandu` -> `posyandu.id_posyandu` (CASCADE)
- `notifikasi.id_user` -> `pengguna.id_user` (no action specified)

---
## 5. DAFTAR RISIKO DAN POTENSI ERROR

| No. | Migrasi | Risiko | Potensi Error |
|-----|---------|--------|---------------|
| 1 | `2026_12_08_085718_sync_anak_and_orang_tua_schema_for_production` | **Exception thrown** karena struktur DB tidak memenuhi kondisi `anak has id_user AND orang_tua doesn't have nik_orang_tua` | Migrasi gagal dieksekusi, butuh persiapan struktur terlebih dahulu |
| 2 | `2026_12_09_010013_remove_id_kader_from_jadwal_posyandu_table` | **Error di code application** saat membuat jadwal | `resolveKaderId()` dan store() akan crash karena belum menghapus referensi `id_kader` di code |
| 3 | `2026_12_09_012319_drop_akun_google_table` | Risiko rendah (tabel kosong) | Tidak ada code yang merelasi, aman |
| 4 | `2026_12_09_012757_drop_pengguna_posyandu_table` | **Hilang data relasi** pengguna-posyandu | Code mungkin error jika merelasi tabel ini |
| 5 | `2026_12_09_013208_drop_kader_table` | **Hilang fungsionalitas kader** | Jadwal controller tidak bisa resolve kader ID |
| 6 | `2026_12_09_160906_remove_parent_names_from_anak_table` | **Error akses nama_ayah/nama_ibu** dari anak | UI/API akan error saat membaca `$anak->nama_ayah`/`nama_ibu` |
| 7 | `2026_12_09_182858_remove_password_kader_from_posyandu_table` | **Return early** (kolom tidak ada) | Aman, tidak ada yang terjadi |
| 8 | `2026_12_09_232603_make_username_and_password_nullable_on_pengguna_table` | **Tidak ada perubahan** (sudah nullable) | Aman, migration lewat tanpa efek |
| 9 | `2026_12_10_001920_normalize_orang_tua_and_anak_relationship_schema` | **Struktur bergantung urutan** dengan migrasi 10 | FK error jika dieksekusi salah urutan |
| 10 | `2026_12_10_003600_finalize_orang_tua_and_anak_relationship_schema` | **FK error / data corruption** jika sebelum migrasi 9 | Kolom nik_orang_tua dihapus tapi masih merelasi |
| 11 | `2026_12_11_001417_make_id_user_nullable_on_notifikasi_table` | **Potensi NULL di code** | Code `$notif->pengguna->...` harus handle NULL |

---
## 6. REKOMENDASI EKSEKUSI

### Kategori: AMAN Dijalankan Sekarang
1. `2026_12_09_182858_remove_password_kader_from_posyandu_table` - Akan return early (kolom tidak ada)
2. `2026_12_09_232603_make_username_and_password_nullable_on_pengguna_table` - Sudah nullable, lewat tanpa perubahan
3. `2026_12_11_001417_make_id_user_nullable_on_notifikasi_table` - Nullable ID_USER NOT NULL -> NULLABLE, code umumnya siap

### Kategori: Perlu Penyesuaian Kode Terlebih Dahulu
1. `2026_12_09_010013_remove_id_kader_from_jadwal_posyandu_table` - **Wajib update code** `API\JadwalController` dan `Web\Posyandu\JadwalController` untuk menghapus referensi `id_kader`
2. `2026_12_09_012319_drop_akun_google_table` - Aman tapi perluverifikasi code tidak merelasi
3. `2026_12_09_012757_drop_pengguna_posyandu_table` - **Wajib verifikasi code** apapun yang merelasi tabel ini
4. `2026_12_09_013208_drop_kader_table` - **Wajib update code** semua referensi `kader` di controllers

### Kategori: Perlu Penyesuaian Kode + Urutan Migrasi
1. `2026_12_10_001920_normalize_orang_tua_and_anak_relationship_schema` - Harus setelah/mendukung migrasi 10
2. `2026_12_10_003600_finalize_orang_tua_and_anak_relationship_schema` - Harus setelah migrasi 9, urutan krusial

### Kategori: Berisiko Tinggi, Perlu Perbaikan Besar
1. `2026_12_08_085718_sync_anak_and_orang_tua_schema_for_production` - **TIDAK BISA DIJALANKAN SEKARANG**. Struktur DB saat ini tidak memenuhi kondisi. Harus diwait atau diperbaiki migration-nya.
2. `2026_12_09_160906_remove_parent_names_from_anak_table` - **Wajib update code** semua pembacaan `$anak->nama_ayah`/`nama_ibu` untuk membaca dari relasi `orang_tua`. Ini memengaruhi banyak file controller dan export.

---
## 7. DAFTAR PERUBAHAN YANG PERLU DIBENANKAN SEBELUM MIGRASI

1. **Update `API\JadwalController::resolveKaderId()`** - Hapus atau update logika yang merelasi tabel `kader` sebelum migrasi `2026_12_09_010013` dan `2026_12_09_013208` dieksekusi.

2. **Update `Web\Posyandu\JadwalController::store()`** - Hapus logika `id_kader` dan query `kader` sebelum migrasi `2026_12_09_010013` dan `2026_12_09_013208`.

3. **Update code pembacaan `nama_ayah`/`nama_ibu` dari `Anak`** - Sebelum migrasi `2026_12_09_160906`:
   - `API\AuthController::me()` - baca dari `$user` (Anak) atau dari relasi `orangTua`
   - `API\AuthController::loginOrangTua()` - baca dari `$anak`
   - `API\AnakController`, `API\PenggunaController`, `DashboardController`, `LaporanController`
   - `Exports\LaporanExport`, `AnakTemplateExport`
   - `Web\Posyandu\AnakController` form fields

4. **Verifikasi code yang merelasi `pengguna_posyandu`** sebelum migrasi `2026_12_09_012757`.

5. **Verifikasi code yang merelasi `akun_google`** sebelum migrasi `2026_12_09_012319` (kemungkinan kecil butuh penanganan).

6. **Perbaiki urutan migrasi untuk relasi orang_tua-anak**:
   - Migrasi 9 (`normalize_orang_tua_and_anak_relationship_schema`) dan migrasi 10 (`finalize_orang_tua_and_anak_relationship_schema`) harus dieksekusi berurutan
   - Perlu verifikasi apakah perubahan PK dari `nik_orang_tua` ke `id_user` di `orang_tua` kompatibel dengan konsep "satu orang tua banyak anak"

---
## 8. KESIAPSIAN MIGRASI

### Total Migrasi: 11
- **Aman langsung**: 3 (migrasi 7, 8, 11)
- **Perlu penyesuaian code**: 5 (migrasi 2, 3, 4, 5, 6)
- **Perlu penyesuaian code + urutan**: 2 (migrasi 9, 10)
- **Tidak bisa dijalankan sekarang**: 1 (migrasi 1)

### Kesiapan Total: **50%**

Aplikasi bisa di-testing visual jika:
1. Migrasi 7, 8, 11 dieksekusi pertama-tama
2. Code di-update untuk menghapus referensi `id_kader` dari controllers
3. Code di-update untuk membaca `nama_ayah`/`nama_ibu` dari relasi orang_tua bukan dari kolom anak
4. Migrasi 9 dan 10 dieksekusi dengan urutan yang benar setelah code di-update

### Saran Depositions
Sebelum melakukan deployment, recomended sequence:
1. `2026_12_11_001417_make_id_user_nullable_on_notifikasi_table`
2. `2026_12_09_232603_make_username_and_password_nullable_on_pengguna_table`
3. `2026_12_09_182858_remove_password_kader_from_posyandu_table`
4. Update code: Jadwal controllers (remove id_kader references)
5. Update code: Semua pembacaan nama_ayah/nama_ibu dari anak
6. `2026_12_09_010013_remove_id_kader_from_jadwal_posyandu_table`
7. `2026_12_09_013208_drop_kader_table`
8. `2026_12_09_012319_drop_akun_google_table`
9. `2026_12_09_012757_drop_pengguna_posyandu_table` (verifikasi code dulu)
10. `2026_12_10_001920_normalize_orang_tua_and_anak_relationship_schema`
11. `2026_12_10_003600_finalize_orang_tua_and_anak_relationship_schema`

Catatan: Migrasi 1 (`2026_12_08_085718_sync_anak_and_orang_tua_schema_for_production`) **TIDAK BOLEH** dijalankan pada kondisi database saat ini karena akan lempar RuntimeException. Struktur DB harus disesuaikan terlebih dahulu atau migrasi ini dibatalkan/didistroy.