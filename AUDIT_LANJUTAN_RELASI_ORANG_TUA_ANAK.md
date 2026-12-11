# AUDIT LANJUTAN: DESAIN RELASI ORANG TUA DAN ANAK SIPANDA
**Tanggal**: Fri Dec 11 2026
**Proyek**: Posyandu-In (Laravel 12 / MariaDB)

---
## 1. PERIKSA FILE MIGRASI

### 1.1 Migrasi 1: `2026_12_08_085718_sync_anak_and_orang_tua_schema_for_production`

**Method `up()` Analysis:**

```php
public function up(): void
{
    // Check 1: Add nama_ayah column if not exists
    if (!Schema::hasColumn('orang_tua', 'nama_ayah')) {
        Schema::table('orang_tua', function (Blueprint $table) {
            $table->string('nama_ayah')->nullable();
        });
    }

    // Check 2: Critical condition - determines migration flow
    if (
        Schema::hasColumn('anak', 'id_user') &&      // anak punya id_user
        !Schema::hasColumn('orang_tua', 'nik_orang_tua')  // orang_tua TIDAK punya nik_orang_tua
    ) {
        // Check for orphans - anak without orang_tua data
        $dataTidakLengkap = DB::table('anak as a')
            ->leftJoin('orang_tua as ot', 'ot.id_user', '=', 'a.id_user')
            ->whereNull('ot.id_user')
            ->count();

        if ($dataTidakLengkap > 0) {
            throw new RuntimeException(
                'Migration dibatalkan: ditemukan anak tanpa data orang tua.'
            );
        }

        // Move nama_ayah/nama_ibu from anak to orang_tua
        DB::statement("
            UPDATE orang_tua AS ot
            INNER JOIN anak AS a ON a.id_user = ot.id_user
            SET ot.nama_ibu = a.nama_ibu,
                ot.nama_ayah = COALESCE(a.nama_ayah, ot.nama_ayah)
        ");
        return;  // Selesai, struktur sudah disinkronkan
    }

    // Fallthrough: struktur lama, lempar exception
    throw new RuntimeException(
        'Struktur database masih menggunakan skema lama. '
        . 'Diperlukan migration khusus untuk normalisasi struktur lama.'
    );
}
```

**Method `down()`:** Lempar RuntimeException, rollback mustahil otomatis.

**Key Assumptions:**
- Asumsi: Struktur "produksi" sudah memiliki `anak.id_user` dan `orang_tua` TIDAK punya `nik_orang_tua`
- Prosedur: Pindahkan nama orang tua dari `anak` ke `orang_tua`, etablish relasi melalui `id_user`

---

### 1.2 Migrasi 9: `2026_12_10_001920_normalize_orang_tua_and_anak_relationship_schema`

**Method `up()` Analysis:**

```php
public function up(): void
{
    // 1. Lepaskan FK anak_id_user_foreign dari tabel anak
    DB::statement('ALTER TABLE anak DROP FOREIGN KEY anak_id_user_foreign');

    // 2. Jika ada kolom nik_orang_tua di anak, lepaskan FK lama
    if (Schema::hasColumn('anak', 'nik_orang_tua')) {
        DB::statement('ALTER TABLE anak DROP FOREIGN KEY anak_nik_orang_tua_foreign');
    }

    // 3. HAPUS unique index: "batasan satu orang tua hanya boleh memiliki satu anak"
    DB::statement('ALTER TABLE anak DROP INDEX anak_id_user_unique');

    // 4. Jika struktur lama (orang_tua punya nik_orang_tua), normalisasikannya:
    if (Schema::hasColumn('orang_tua', 'nik_orang_tua')) {
        // Ubah PK orang_tua dari nik_orang_tua menjadi id_user
        DB::statement("
            ALTER TABLE orang_tua
            DROP PRIMARY KEY,
            DROP INDEX orang_tua_id_user_unique,
            MODIFY nik_orang_tua VARCHAR(255) NULL,
            ADD PRIMARY KEY (id_user),
            ADD UNIQUE KEY orang_tua_nik_orang_tua_unique (nik_orang_tua)
        ");

        // Ubah kolom nik_orang_tua di anak menjadi NULL
        DB::statement('ALTER TABLE anak MODIFY nik_orang_tua VARCHAR(255) NULL');
    }

    // 5. Hubungkan kembali anak dengan orang_tua melalui id_user
    //   - Hapus index lama jika ada
    //  - Tambah FK baru: anak.id_user -> orang_tua.id_user ON DELETE CASCADE
    DB::statement("
        ALTER TABLE anak
        ADD CONSTRAINT anak_id_user_foreign
        FOREIGN KEY (id_user)
        REFERENCES orang_tua (id_user)
        ON DELETE CASCADE
    ");
}
```

**Penting:** Migrasi 9 MELEPAS unique index `anak_id_user_unique` yang sebelumnya membatasi satu orang tua satu anak.

---

### 1.3 Migrasi 10: `2026_12_10_003600_finalize_orang_tua_and_anak_relationship_schema`

**Method `up()` Analysis:**

```php
public function up(): void
{
    // 1. Lepaskan seluruh FK dari anak ke orang_tua
    $foreignKeys = DB::select(...)
    foreach: DROP FK-nya

    // 2. Jika ada kolom nik_orang_tua di anak, hapus index dan kolomnya
    if (Schema::hasColumn('anak', 'nik_orang_tua')) {
        DROP INDEX anak_nik_orang_tua_foreign;
        ALTER TABLE anak DROP COLUMN nik_orang_tua;
    }

    // 3. Jika ada kolom nik_orang_tua di orang_tua, normalisasi PK-nya
    if (Schema::hasColumn('orang_tua', 'nik_orang_tua')) {
        ALTER TABLE orang_tua
        DROP PRIMARY KEY,
        DROP INDEX orang_tua_id_user_unique,
        DROP COLUMN nik_orang_tua,
        ADD PRIMARY KEY (id_user);  // ← PK sekarang id_user
    }

    // 4. Pastikan anak.id_user memiliki UNIQUE constraint
    if ($this->indexExists('anak', 'anak_id_user_foreign')) {
        DROP INDEX anak_id_user_foreign;  // Hapus FK index dulu
    }
    if (!$this->uniqueIndexExists('anak', 'id_user')) {
        ALTER TABLE anak ADD UNIQUE KEY anak_id_user_unique (id_user);  // ← UNIQUE CONSTRAINT!
    }

    // 5. Hubungkan kembali anak dengan orang_tua (SEKARANG dengan UNIQUE)
    DB::statement("
        ALTER TABLE anak
        ADD CONSTRAINT anak_id_user_foreign
        FOREIGN KEY (id_user)
        REFERENCES orang_tua (id_user)
        ON DELETE CASCADE
    ");
}
```

**Kuncipenting:** Baris 71-76 menambahkan `UNIQUE KEY anak_id_user_unique (id_user)` pada tabel `anak`. Ini adalah **constraint unik** yang akan MEMBATASI setiap `id_user` hanya bisa muncul sekali di tabel `anak`.

---

## 2. ANALISIS SALING BERENTENAN ANTAR MIGRASI

### Konflik Utama: Unique Constraint vs "Satu Orang Tua Banyak Anak"

| Aspek | Migrasi 9 | Migrasi 10 | Implikasi Aplikasi |
|-------|-----------|------------|-------------------|
| Unique pada `anak.id_user` | DROP index `anak_id_user_unique` | TAMBAH UNIQUE KEY `anak_id_user_unique` | **Konflik**: Migrasi 9 melepas batasan, tapi migrasi 10 menambahkannya kembali |
| Kolom `nik_orang_tua` di `anak` | Dihapus (jika ada) | Dihapus (jika ada) | Removale kolom kunci alternatif |
| PK `orang_tua` | Darik dari `nik_orang_tua` → `id_user` | Darik dari `nik_orang_tua` → `id_user` | Perubahan sentral |
| Relasi anak→ortua | Melalui `id_user` dengan FK CASCADE | Melalui `id_user` dengan FK CASCADE | Tapi dengan UNIQUE constraint |

### Gambaran Alirannya:

**Saat ini (DB nyata):**
- `orang_tua`: PK = `nik_orang_tua`, ada `id_user` FK ke `pengguna`
- `anak`: PK = `nik_anak`, ada `nik_orang_tua` FK ke `orang_tua.nik_orang_tua`
- **Satu orang tua (nik_orang_tua) bisa memiliki banyak anak** (multiple row di `anak` dengan `nik_orang_tua` yang sama)

**Setelah Migrasi 9+10:**
- `orang_tua`: PK = `id_user` (dari `nik_orang_tua`), unik pada `nik_orang_tua`
- `anak`: Masih punya `id_user` FK ke `orang_tua.id_user`, tapi **dengan UNIQUE constraint**
- **Satu orang tua hanya bisa memiliki SATU anak** (karena `id_user` unik di `anak`)

### Apakah Mereka Bertentangan dengan Kebutuhan Aplikasi?

**YA, SANGAT BERBITISI.** Kebutuhan aplikasi jelas:

> "Satu orang tua memiliki satu akun pengguna." ✅  
> "Satu orang tua dapat memiliki beberapa anak." ✅  
> "Setiap anak hanya terhubung dengan satu orang tua." ✅  

Tapi struktur yang diimposkan oleh migrasi 9+10:

> "Setiap `id_user` di tabel `anak` harus UNIQUE" ❌  
> → Hanya bisa ada 1 anak per `id_user` ❌  
> → Bertentangan dengan kebutuhan "satu orang tua banyak anak" ❌

---

## 3. PERIKSA MODEL DAN AUTENTIKASI

### 3.1 `app/Models/OrangTua.php`

```php
public function anak()
{
    $foreignKey = Schema::hasColumn('anak', 'nik_orang_tua')
        && Schema::hasColumn('orang_tua', 'nik_orang_tua')
            ? 'nik_orang_tua'
            : 'id_user';

    return $this->hasMany(Anak::class, $foreignKey, $foreignKey);
}
```

**Analisis:**
- Relasi **DINAMIS** berdasarkan presencia kolom
- Jika `nik_orang_tua` ada di kedua tabel → gunakan `nik_orang_tua` (support many children)
- Jika tidak → gunakan `id_user` (support only one child due to DB constraint atau aplikasi logic)
- Method ini **fleksibel** tapi bergantung pada struktur DB yang ada

### 3.2 `app/Models/Anak.php`

Tidak ada relasi `belongsTo OrangTua` eksplisit di model Anak. Anak hanya memiliki:
- `posyandu` belongsTo
- `pemeriksaan` hasMany
- `imunisasi` hasMany  
- `notifikasi` hasMany

Nama ayah/ibu disimpan langsung di kolom `anak.nama_ayah` dan `anak.nama_ibu`, bukan melalui relasi.

### 3.3 `app/Models/Pengguna.php`

```php
public function orangTua()
{
    return $this->hasOne(OrangTua::class, 'id_user', 'id_user');
}
```

**Analisis:**
- Satu `Pengguna` boleh memiliki **satu** `OrangTua` (hasOne)
- FK: `pengguna.id_user` → `orang_tua.id_user`
- Ini sesuai dengan kebutuhan: "Satu akun pengguna untuk satu orang tua"

### 3.4 `app/Http/Controllers/API/AuthController.php` - Login Orang Tua

```php
public function loginOrangTua(Request $request)
{
    $anak = Anak::where('nik_anak', $request->nik_anak)
        ->whereDate('tgl_lahir', $request->tgl_lahir)
        ->first();

    // ... validasi ...

    // Buat token Sanctum untuk akun anak
    $token = $anak->createToken('anak-token')->plainTextToken;

    return response()->json([
        'data' => [
            'profil' => [
                'nama_ayah' => $anak->nama_ayah,
                'nama_ibu' => $anak->nama_ibu,
                'alamat' => $anak->alamat,
            ],
            // ...
        ],
    ]);
}
```

**Alur Login:**
1. Cari `Anak` berdasarkan `nik_anak` + `tgl_lahir`
2. Hapus token lama
3. Buat Sanctum token pada model `Anak`
4. Kembalikan profil yang mencakup `nama_ayah`, `nama_ibu`, `alamat` Dari kolom `anak`

**Masalah:** Profil ini berasal dari kolom `anak`, tapi harus sinkron dengan `orang_tua` setelah migrasi.

---

## 3. PASTIKAN KEBUTUHAN RELASI

### Ringkasan Kebutuhan:

| No | Kebutuhan | Status Saat Ini |
|---|-----------|-----------------|
| 1 | Satu orang tua memiliki satu akun pengguna | ✅ (Pengguna.id_user → OrangTua.id_user) |
| 2 | Satu orang tua dapat memiliki beberapa anak | ❌ (tergantung struktur FK) |
| 3 | Setiap anak hanya terhubung dengan satu orang tua | ✅ (via FK) |
| 4 | Login orang tua menggunakan NIK anak + tgl lahir | ✅ (AuthController) |
| 5 | Setelah login, akses anak-anak yang terhubung | ⚠️ (butuh relasi yang work) |
| 6 | Data nama ayah, nama ibu, alamat di tabel orang_tua | ✅ (struktur ada) |
| 7 | Data anak: NIK, nama, tgl_lahir, jenis_kelamin, Posyandu | ✅ (kolom ada) |

### Evaluasi Struktur yang Dipertanyakan:

> - `pengguna.id_user` sebagai primary key akun. ✅ **SESUAI**
> - `orang_tua.id_user` sebagai primary key sekaligus foreign key ke pengguna. ✅ **SESUAI**
> - `anak.id_user` sebagai foreign key ke orang_tua.id_user. ⚠️ **HARUS TIDAK UNIQUE**
> - `anak.id_user` tidak memiliki UNIQUE constraint. ✅ **DIREKOMENDASIKAN (tidak ada UNIQUE)**
> - Relasi OrangTua hasMany Anak. ✅ **SUDAH ADA**

---

## 4. PERIKSAMPON DATABASE (QUERY READ-ONLY)

### Struktur Tabel Saat Ini:

```sql
-- orang_tua
CREATE TABLE `orang_tua` (
  `nik_orang_tua` varchar(255) NOT NULL,
  `id_user` bigint(20) unsigned NOT NULL,
  `nama_ibu` varchar(255) NOT NULL,
  `alamat` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `nama_ayah` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`nik_orang_tua`),              -- PK: nik_orang_tua
  KEY `orang_tua_id_user_foreign` (`id_user`), -- Index: id_user
  CONSTRAINT `orang_tua_id_user_foreign` FOREIGN KEY (`id_user`) REFERENCES `pengguna` (`id_user`) ON DELETE CASCADE
);

-- pengguna
CREATE TABLE `pengguna` (
  `id_user` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  -- ... other columns
  PRIMARY KEY (`id_user`),                      -- PK: id_user
  UNIQUE KEY `pengguna_username_unique` (`username`)
);

-- anak
CREATE TABLE `anak` (
  `nik_anak` varchar(255) NOT NULL,
  `nik_orang_tua` varchar(255) DEFAULT NULL,   -- FK ke orang_tua.nik_orang_tua
  `id_posyandu` bigint(20) unsigned NOT NULL,
  -- ... other columns
  PRIMARY KEY (`nik_anak`),
  KEY `anak_nik_orang_tua_foreign` (`nik_orang_tua`), -- Index FK
  CONSTRAINT `anak_nik_orang_tua_foreign` FOREIGN KEY (`nik_orang_tua`) REFERENCES `orang_tua` (`nik_orang_tua`) ON DELETE CASCADE
);
```

### Foreign Key Summary:

| Table | Column | References | Action |
|-------|--------|------------|--------|
| `orang_tua.id_user` | `pengguna.id_user` | ON DELETE CASCADE |
| `anak.nik_orang_tua` | `orang_tua.nik_orang_tua` | ON DELETE CASCADE |
| **Tidak ada `anak.id_user` FK** | *(belum ada constraint formal)* | - |

### Jumlah Data Saat Ini:

- `orang_tua`: **0 rows**
- `pengguna`: **5 rows** (demo accounts: superadmin, admin123, posyandu_mawar, bidan_sari, dll)
- `anak`: **0 rows**

---

## 5. EVALUASI MIGRASI KETIGA

### 5.1 Mengapa Migrasi 1 Melempar RuntimeException?

**Alasan:** Kondisi struktur database saat ini TIDAK MEMENUHI asumsi migrasi 1:

| Kondisi yang Dikoreksi Migrasi 1 | Status DB Saat Ini | Hasil |
|----------------------------------|-------------------|-------|
| `Schema::hasColumn('anak', 'id_user')` | **FALSE** (anak punya `nik_orang_tua`, bukan `id_user`) | ✅ FALSE |
| `!Schema::hasColumn('orang_tua', 'nik_orang_tua')` | **FALSE** (orang_tua PUNYA `nik_orang_tua` sebagai PK) | ✅ FALSE |
| KETIGA TERCAPAI (AND) | FALSE | Migrasi melewati condition ke fallthrough |

**Alur yang Terjadi:**
1. Check `hasColumn('orang_tua', 'nama_ayah')` → TRUE (sudah ada), lewati
2. Check `hasColumn('anak', 'id_user') && !hasColumn('orang_tua', 'nik_orang_tua')` → FALSE (keduanya salah)
3. Jatuh ke `throw RuntimeException('Struktur database masih menggunakan skema lama...')`

**Makalah:** Migrasi 1 dirancang untuk skema "produksi" yang spesifik: `anak ada id_user, orang_tua tidak punya nik_orang_tua`. Tapi DB saat ini pakai skema lama dengan `nik_orang_tua`.

### 5.2 Apakah Migrasi 1 Masih Dibutuhkan?

**TIDAK SEPERTINYA untuk kondisi saat ini.** Migrasi 1 adalah migrasi "khusus normalisasi" untuk migrasi dari skema lama ke skema produksi. Karena kita sudah dalam skema lama, migrasi ini:

- **Bisa diabaikan** jika tidak mau beralih ke skema `id_user`-based
- **Bisa dieksekusi** hanya jika sudah mempersiapkan struktur DB terlebih dahulu (menambah `id_user` ke `anak`, menghapus `nik_orang_tua` dari `orang_tua`)

### 5.3 Apakah Cara Baik: Perbaiki, Diganti, atau Dihapus?

**Rekomendasi: HAPUS atau DINONAKTIFKAN dari alur migrate biasa.**

Alasan:
1. Migrasi ini memiliki kondisi "all-or-nothing" yang tidak fleksibel
2. Struktur DB saat ini sudah working dengan `nik_orang_tua`
3. Menjalankannya akan melempar exception dan menghentikan seluruh proses migrate
4. Tujuan utamanya adalah sinkronisasi skema lama ke produksi, tapi kita butuh kompatibilitas mundur

**Saran:** Kommentari atau lewati migrasi 1 dalam urutan eksekusi. Jika diperlukan normalisasi di masa depan, buat migrasi baru dengan kondisi yang fleksibel.

### 5.4 Bagaimana Memastikan Urutan Migrasi Bisa Berjalan Biasa?

Untuk menjalankan `php artisan migrate` tanpa error:

1. **Hapus baris migrasi 1 dari file `database/migrations`** atau rename namanya supaya tidak terdeteksi
2. **Atau:** Persiapkan struktur DB terlebih dahulu sebelum migrate:
   - Tambah kolom `id_user` ke `anak` (jika belum ada)
   - Hapus kolom `nik_orang_tua` dari `orang_tua` dan ubah PK jadi `id_user`
   - Lalu jalankan migrasi 1

**Atau solusi lebih sederhana:** Edit method `up()` migrasi 1 agar kondisinya lebih fleksibel dan tidak lempar exception pada struktur yang ada. Tapi ini melanggar batasan "jangan mengubah file proyek".

---

## 6. REKOMENDASI STRUCTUR FINAL

### 6.1 Tabel `pengguna`

```sql
CREATE TABLE `pengguna` (
  `id_user` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(255) DEFAULT NULL UNIQUE,
  `password` varchar(255) DEFAULT NULL,
  `role` enum('SuperAdmin','Bidan','Posyandu','OrangTua') NOT NULL,
  `id_posyandu` bigint(20) unsigned DEFAULT NULL,
  `id_posyandu_aktif` bigint(20) unsigned DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_user`),
  UNIQUE KEY `pengguna_username_unique` (`username`),
  -- FK constraints...
);
```

**Fungsi:** Akun autentikasi untuk semua role (SuperAdmin, Bidan, Posyandu, OrangTua).

---

### 6.2 Tabel `orang_tua`

```sql
CREATE TABLE `orang_tua` (
  `nik_orang_tua` varchar(255) NOT NULL,       -- PK: digunakan untuk relasi dengan anak
  `id_user` bigint(20) unsigned NOT NULL,       -- FK ke pengguna, UNIQUE
  `nama_ibu` varchar(255) NOT NULL,
  `nama_ayah` varchar(255) DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`nik_orang_tua`),               -- PK tetap nik_orang_tua
  UNIQUE KEY `orang_tua_id_user_unique` (`id_user`), -- Wajib UNIQUE: satu pengguna = satu orang tua
  CONSTRAINT `orang_tua_id_user_foreign` FOREIGN KEY (`id_user`) REFERENCES `pengguna` (`id_user`) ON DELETE CASCADE,
  -- Index tambahan jika perlu
);
```

**Rekomendasi kunci:**
- **PK = `nik_orang_tua`**: Memungkinkan satu orang tua memiliki banyak anak (multiple anak punya `nik_orang_tua` yang sama)
- **UNIQUE di `id_user`**: Memastikan satu akun pengguna hanya terhubung dengan satu orang tua (kebutuhan nomor 1)
- **Index `id_user`**: Untuk performa join dengan tabel `pengguna`

---

### 6.3 Tabel `anak`

```sql
CREATE TABLE `anak` (
  `nik_anak` varchar(255) NOT NULL,             -- PK
  `nik_orang_tua` varchar(255) DEFAULT NULL,   -- FK ke orang_tua.nik_orang_tua
  `id_posyandu` bigint(20) unsigned NOT NULL,
  `nama_anak` varchar(255) NOT NULL,
  `tgl_lahir` date NOT NULL,
  `jenis_kelamin` enum('L','P') NOT NULL,
  `nama_ayah` varchar(255) DEFAULT NULL,
  `nama_ibu` varchar(255) DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`nik_anak`),
  KEY `anak_nik_orang_tua_foreign` (`nik_orang_tua`), -- Index FK
  CONSTRAINT `anak_nik_orang_tua_foreign` FOREIGN KEY (`nik_orang_tua`) REFERENCES `orang_tua` (`nik_orang_tua`) ON DELETE CASCADE
  -- **TIDAK ADA UNIQUE di id_user** --
  -- **Tidak ada kolom id_user sebagai FK ke orang_tua** --
);
```

**Rekomendasi kunci:**
- **TIDAK ADA UNIQUE constraint pada `id_user`**: Ini esensial untuk mendukung "satu orang tua banyak anak"
- **Gunakan `nik_orang_tua` sebagai FK**: Memungkinkan multiple anak per orang tua
- **Kolom `nama_ayah`/`nama_ibu`**: Ditinggal di tabel `anak` (dipindahkan ke `orang_tua` untuk normalisasi, atau tetap di `anak` untuk performa baca)

---

### 6.4 Relasi Eloquent yang Sesuai

#### `app/Models/OrangTua.php`

```php
public function pengguna()
{
    return $this->belongsTo(Pengguna::class, 'id_user', 'id_user');
}

public function anak()
{
    // Gunakan nik_orang_tua untuk support "satu orang tua banyak anak"
    return $this->hasMany(Anak::class, 'nik_orang_tua', 'nik_orang_tua');
}
```

**Alasan:**
- `hasMany` melalui `nik_orang_tua` akan mengembalikan semua anak yang punya `nik_orang_tua` yang sama
- Memenuhi kebutuhan: "satu orang tua memiliki beberapa anak"
- Kolom `id_user` di model bisa tetap ada untuk keperluan lain, tapi jangan jadikan FK constraint UNIQUE

#### `app/Models/Anak.php`

```php
// Tidak perlu menambahkan relasi belongsTo OrangTua di sini,
// karena login menggunakan NIK anak + tgl lahir, bukan melalui relasi Eloquent.
// Jika butuh relasi:
// return $this->belongsTo(OrangTua::class, 'nik_orang_tua', 'nik_orang_tua');
```

**Catatan:** Model Anak saat ini tidak memiliki relasi `orangTua`, dan itu cukup karena login menggunakan NIK anak.

#### `app/Models/Pengguna.php`

```php
public function orangTua()
{
    return $this->hasOne(OrangTua::class, 'id_user', 'id_user');
}
```

**Tetap sesuai:** Satu pengguna punya satu orang tua (hasOne), sesuai kebutuhan nomor 1.

---

### 6.5 Rekomendasi Perubahan Migrasi

#### Migrasi 1: `2026_12_08_085718_sync_anak_and_orang_tua_schema_for_production`

**Saran:** **LEWATI atau DIRENAME**. Struktur saat ini sudah compatible dengan kebutuhan. Jika ingin normalisasi, buat migrasi baru dengan kondisi fleksibel.

#### Migrasi 9: `2026_12_10_001920_normalize_orang_tua_and_anak_relationship_schema`

**Saran:** **MODIFIKASI** - Hapus atau komentar-baris penambahan UNIQUE constraint.

Perubahan krusial:
- Baris 25: `DB::statement('ALTER TABLE anak DROP INDEX anak_id_user_unique');` - TETAP MELEPAS unique index (sudah oke)
- Baris 71-76: **HAPUS** atau **COMMEntaris** penambahan UNIQUE KEY:
  ```php
  // BATASAN INI HARUS DITIDURKAN:
  // if (!$this->uniqueIndexExists('anak', 'id_user')) {
  //     DB::statement("
  //         ALTER TABLE anak ADD UNIQUE KEY anak_id_user_unique (id_user)
  //     ");
  // }
  ```
- Dengan hapus baris ini, `anak.id_user` bebas untuk berulang-ulang (banyak anak per orang tua)

#### Migrasi 10: `2026_12_10_003600_finalize_orang_tua_and_anak_relationship_schema`

**Saran:** **MODIFIKASI** - Hapus atau komentar-baris penambahan UNIQUE constraint.

Perubahan krusial:
- Baris 71-76: **HAPUS** atau **COMMEntaris** penambahan UNIQUE KEY:
  ```php
  // BATASAN INI HARUS DITIDURKAN:
  // if (!$this->uniqueIndexExists('anak', 'id_user')) {
  //     DB::statement("
  //         ALTER TABLE anak ADD UNIQUE KEY anak_id_user_unique (id_user)
  //     ");
  // }
  ```
- Baris 32-41: Jika `anak` masih punya kolom `nik_orang_tua`, patut di-drop dengan benar
- Dengan hapus baris ini, struktur tetap mendukung "satu orang tua banyak anak"

---

## 7. KESIMPULAN AKHIR

### Masalah Utama

Migrasi 9 dan 10 secara **tidangwasi** menambahkan `UNIQUE constraint` pada `anak.id_user`, yang akan MEMBATASI setiap `id_user` hanya bisa memiliki **satu anak**. Ini bertentangan langsung dengan kebutuhan aplikasi: "satu orang tua dapat memiliki beberapa anak".

### Solusi Teknis

1. **Hapus/komentar-baris UNIQUE constraint** di migrasi 9 dan 10
2. **Gunakan `nik_orang_tua` sebagai FK utama** antara `anak` dan `orang_tua` (bukan `id_user`)
3. **Pastikan `orang_tua.id_user` WADA UNIQUE** (satu pengguna = satu orang tua)
4. **Jangan pernah menambahkan UNIQUE di `anak.id_user`** jika butuh banyak anak per orang tua

### Struktur yang Diperlukan:

| Tabel | PK | Unique | FK | Keterangan |
|-------|-----|---------|-----|------------|
| `pengguna` | `id_user` | `username` | - | Akun sistem |
| `orang_tua` | `nik_orang_tua` | `id_user` (harus UNIQUE) | `id_user` → `pengguna` | 1 pengguna = 1 orang tua |
| `anak` | `nik_anak` | **TIDAK ADA UNIQUE** pada `id_user` | `nik_orang_tua` → `orang_tua` | Banyak anak per orang tua |

### Kesiapan Migrasi

- **Migrasi 1:** Lewati (exception karena kondisi DB)
- **Migrasi 2-8:** Sesuai dengan audit sebelumnya
- **Migrasi 9 & 10:** Harus diedit (hapus UNIQUE constraint) sebelum dieksekusi
- **Migrasi 11:** Aman

Dengan rekomenstasi ini, aplikasi dapat:
- ✅ Login orang tua menggunakan NIK anak + tgl lahir
- ✅ Setelah login, mengakses semua anak yang terhubung ke orang tua tersebut
- ✅ Satu akun pengguna terikat dengan satu orang tua
- ✅ Satu orang tua memiliki banyak anak
- ✅ Data nama ayah/ibu terpusat di tabel orang_tua