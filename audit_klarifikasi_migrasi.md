# AUDIT KLARIFIKASI MIGRASI DATABASE POSYANDU-IN

**Tanggal Audit:** Sun Dec 13 2026  
**Lokasi:** `C:\xampp\htdocs\sipanda`

---

## 1. Koreksi desain autentikasi Anak

### Keputusan desain final:
- Model `Anak` tetap menggunakan `Authenticatable`.
- Primary key adalah `nik_anak`.
- Login menggunakan NIK dan tanggal lahir.
- **Tidak ada kolom `anak.id_user`** dalam desain akhir.
- **Tidak ada foreign key Anak ke `pengguna`**.
- **Tidak ada tabel atau relasi `orang_tua`**.

### Temuan krusial:

#### A. Flow login Orang Tua tidak menggunakan Auth::login()
**File:** `app/Http/Controllers/Web/AuthController.php`, method `loginOrangTua()` (lines 109-166)

**Kode evidens:**
```php
// Lines 154-162: After finding anak model,
// does NOT call Auth::login($anak)
// Hanya menyimpan NIK ke session
Auth::logout();
$request->session()->forget('orang_tua_nik_anak');
$request->session()->regenerate();
$request->session()->put(
    'orang_tua_nik_anak',
    $anak->nik_anak
);
return redirect()->route('orang-tua.dashboard')->with('success', 'Login berhasil.');
```

**Konsekuensi:** `Auth::check()` returns `FALSE` setelah "login" orang tua. Sistem autentikasi orang tua bersifat **session-based**, bukan guard-based. Identitas anak ditemukan melalui session variable `orang_tua_nik_anak`, bukan melalui Auth guard.

#### B. Model `Anak` tidak memiliki `id_user` di fillable
**File:** `app/Models/Anak.php` (lines 20-29)

**Kode evidens:**
```php
protected $fillable = [
    'nik_anak',
    'id_posyandu',
    'nama_anak',
    'tgl_lahir',
    'jenis_kelamin',
    'nama_ayah',
    'nama_ibu',
    'alamat',
];
```

**Masalah:** Kolom `id_user` ada di migration `2026_04_08_063957_create_anak_table.php` tetapi **TIDAK ADA di `$fillable`** model Anak. Ini menunjukkan adanya kolom yang tidak dimanage dengan benar oleh model.

#### C. AnakController menggunakan `id_user` untuk filtering (BERTENTANGAN DENGAN DESAIN)
**File:** `app/Http/Controllers/API/AnakController.php`, baris 31, 148, 290

**Kode evidens:**
```php
// Line 31: Saat user OrangTua, filter anak by id_user
$query->where('id_user', $user->id_user);

// Line 148: Di show(), cek akses OrangTua
abort_unless(
    (int) $anak->id_user === (int) $user->id_user,
    403, 'Akses ditolak.'
);

// Line 290: Di perkembangan(), cek akses OrangTua
abort_unless(
    (int) $anak->id_user === (int) $user->id_user,
    403, 'Akses ditolak.'
);
```

**Masalah krusial:** Code ini mengandalkan `anak.id_user` untuk mengidentifikasi possessor anak, tetapi desain akhir mendefinisikan:
- "Tidak ada foreign key Anak ke `pengguna`"
- "Setiap anak memiliki akun mandiri. Anak-anak dengan orang tua yang sama tidak saling terhubung melalui ID akun orang tua."
- "Login menggunakan NIK dan tanggal lahir."

Penggunaan `id_user` di controller ini **sepenuhnya bertentangan** dengan desain akhir. Filtering harus berganti ke NIK atau session `orang_tua_nik_anak`.

#### D. RoleMiddleware mengenali Anak sebagai OrangTua (Tidajak tercapai)
**File:** `app/Http/Middleware/RoleMiddleware.php` (lines 27-28)

**Kode evidens:**
```php
// Anak dikenali sebagai OrangTua.
if ($user instanceof Anak) {
    $userRole = 'OrangTua';
}
```

**Analisis:** Code ini ada tetapi **akan pernah tercapai** dalam alur normal karena:
- Login Orang Tua tidak pernah menjalankan `Auth::login($anak)`
- Oleh karena itu, `$user` dari `$request->user()` akan pernah instance `Pengguna`, bukan `Anak`
- Jadi, kondisi `if ($user instanceof Anak)` akan selalu FALSE

### 2. Periksa penggunaan tabel users

### Temuan:

#### A. `config/auth.php` menggunakan `Pengguna`, bukan tabel `users`
**File:** `config/auth.php` (lines 64-68)

**Kode evidens:**
```php
'providers' => [
    'users' => [
        'driver' => 'eloquent',
        'model' => App\Models\Pengguna::class,
    ],
    // 'users' => [
    //     'driver' => 'database',
    //     'table' => 'users',
    // ],
],
```

**Kesimpulan:** Aplikasi **tidak pernah menggunakan tabel `users`** (Laravel default) untuk autentikasi. Semua role (SuperAdmin, Posyandu, Bidan) autentikasi melalui model `App\Models\Pengguna` (tabel `pengguna`).

#### B. Model `App\Models\User` adalah legacy
**File:** `app/Models/User.php` - hanyalah Laravel default, tidak digunakan dalam kode aplikasi.

**Bukti:** Tidak ada route, controller, atau middleware yang merujuk pada `App\Models\User` atau tabel `users`. Hanya ada di `config/auth.php` sebagai catatan/default.

#### C. Personal Access Tokens menggunakan `pengguna`, bukan `users`
**File:** `2026_04_08_153101_create_personal_access_tokens_table.php`

Tokens dibuat untuk model `Pengguna` (termasuk Anak via `$table->morphs('tokenable')`), bukan tabel `users`.

### 3. Audit jadwal_posyandu

### Temuan:

#### A. Struktur akhir yang benar
- **Tidak ada `id_kader`** ( sudah dihapus oleh `2026_12_09_010013_remove_id_kader_from_jadwal_posyandu_table.php`)
- **Ada `id_posyandu`** (ditambahkan oleh `2026_05_21_224832_add_id_posyandu_to_jadwal_posyandu_table.php`)
- **Foreign key** menuju `posyandu.id_posyandu`

#### B. Struktur migration
| Migrasi | Aksi |
|---|---|
| `2026_04_08_063925_create_jadwal_posyandu_table.php` | Buat tabel dengan `id_kader` FK → `kader.id_kader` |
| `2026_05_21_224832_add_id_posyandu_to_jadwal_posyandu_table.php` | Tambah kolom `id_posyandu` di `jadwal_posyandu` |
| `2026_12_09_010013_remove_id_kader_from_jadwal_posyandu_table.php` | **Hapus** kolom `id_kader` dan FK-nya |

#### C. Struktur final `jadwal_posyandu`
| Kolom | Tipe | FK | Nullable |
|---|---|---|---|
| `id_jadwal` | BIGINT UNSIGNED PK | - | NO |
| `id_posyandu` | BIGINT UNSIGNED | → `posyandu.id_posyandu` | YES (bisa null) |
| `tgl_kegiatan` | DATE | - | NO |
| `lokasi` | VARCHAR | - | YES |
| `agenda` | TEXT | - | YES |
| `waktu` | TIME | - | YES (ditambahkan `2026_10_28_102015`) |

#### D. Pertanyaan: `id_posyandu` wajib atau nullable?
Berdasarkan middleware `PosyanduMiddleware` dan code di `JadwalController`, `id_posyandu` dibutuhkan untuk menentukan wilayah tugas. Namun, di level database, diberikan `nullable()` untuk fleksibilitas selama transisi.

### 4. Audit pengguna_posyandu

### Temuan:

#### A. Tabel pivot dibuat dua kali (DUPLIKAT)
| Migrasi | Aksi |
|---|---|
| `2026_04_18_010440_add_posyandu_to_existing_tables.php` | Buat tabel `pengguna_posyandu` + tambah `id_posyandu_aktif` ke `pengguna` |
| `2026_04_27_225859_create_pengguna_posyandu_table.php` | Buat tabel `pengguna_posyandu` (sekadar pivot) |

**Struktur keduanya identik:**
- `id` (auto-increment)
- `id_user` → `pengguna.id_user` (FK, cascade)
- `id_posyandu` → `posyandu.id_posyandu` (FK, cascade)
- unique(`id_user`, `id_posyandu`)

#### B. Pengguna model punya relasi `posyandu()` (belongsTo), BUKAN many-to-many
**File:** `app/Models/Pengguna.php` (lines 39-42)

```php
public function posyandu()
{
    return $this->belongsTo(Posyandu::class, 'id_posyandu', 'id_posyandu');
}
```

**Analisis:** Relasi ini adalah **one-to-many** (satu pengguna satu posyandu), BUKAN many-to-many. Tabel `pengguna_posyandu` sepertinya **tidak diperlukan** jika relasi hanyalah belongsTo.

Namun, ada kolom `id_posyandu_aktif` di `pengguna` table yang juga merujuk pada posyandu. Jika `id_posyandu_aktif` sudah mencukupi untuk menentukan posyandu aktif seorang pengguna, maka tabel pivot `pengguna_posyandu` bisa dihapus.

#### C. Penggunaan di code
- `PosyanduMiddleware` mengecek `$pengguna->id_posyandu && $pengguna->posyandu()->exists()` - menggunakan relasi belongsTo, bukan pivot table
- Tidak ada query langsung ke `pengguna_posyandu` table yang terlihat di code yang diperiksa

**Rekomendasi:** Jika relasi adalah satu pengguna satu posyandu aktif, tabel `pengguna_posyandu` bisa digabungkan atau dihapus, dengan hanya menggunakan `id_posyandu_aktif` di `pengguna` table.

### 5. Audit akun_google

### Temuan:

#### A. Tabel `akun_google` masih ada dan digunakan
**Migrasi:** `2026_04_08_063900_create_akun_google_table.php`

**Struktur:**
- `google_id` PK
- `id_user` → `pengguna.id_user` (FK, cascade)
- `email_google`
- `timestamps`

**Penggunaan di code:**
1. `app/Models/AkunGoogle` - model untuk tabel (ditemukan via grep)
2. Referensi di `routes/api.php` - ada route `login/orak-tua` tetapi fokus pada NIK login, bukan Google
3. `App\Http\Controllers\API\AuthController` - ada referensi `id_user` namun bukan login Google aktif

**Masalah rollback:**
Migration `2026_12_09_012319_drop_akun_google_table.php` akan **menghapus tabel ini** permanen. Jika ada data OAuth yang bergantung, rollback migrasi akan gagal.

**Rekomendasi:** Jika fitur login Google tidak aktif digunakan, migrasi penghapusan sudah siap. Jika masih dibutuhkan, tabel harus dihapus dengan perlahan setelah data diexport atau diasumsikan kosong.

### 6. Audit bidan.id_posyandu

### Temuan:

#### A. Kolom `id_posyandu` di `bidan` table: TIDAK ADA
**File:** `app/Models/Bidan.php` (lines 13, 17)

```php
protected $fillable = ['nip', 'id_user', 'nama_bidan', 'no_telp'];
// Relationship
return $this->belongsTo(Pengguna::class, 'id_user', 'id_user');
```

**Tidak ada `id_posyandu`** di model Bidan.

#### B. Namun, `Pengguna` memiliki `id_posyandu` dan relasi
**File:** `app/Models/Pengguna.php` (lines 22-46)

```php
protected $fillable = [
    'username',
    'password',
    'role',
    'id_posyandu',
    'id_posyandu_aktif',
];

public function posyandu()
{
    return $this->belongsTo(Posyandu::class, 'id_posyandu', 'id_posyandu');
}

public function posyanduAktif()
{
    return $this->belongsTo(Posyandu::class, 'id_posyandu_aktif', 'id_posyandu');
}
```

**C. Migrasi `2026_10_13_101514_add_id_posyandu_to_bidan_table.php`: HANYA KOMENTAR**
- Fungsi `up()`: Baris komentar saja, **tidak ada perintah SQL apapun**
- Fungsi `down()`: Baris komentar saja, **tidak ada perintah SQL apapun**
- Artinya: Kolom `id_posyandu` **belum pernah ditambahkan** ke tabel `bidan` secara otomatis melalui migration

**D. Validasi di BidanMiddleware mengecek `$pengguna->id_posyandu`**
- `app/Http/Middleware/BidanMiddleware.php` (line 40)
- `abort_unless($pengguna->id_posyandu && $pengguna->posyandu()->exists(), 403, ...)`
- Ini mengecek di **Pengguna model**, bukan tabel `bidan`

**Kesimpulan:** Kolom `id_posyandu` ada di `pengguna` table, **tidak ada di `bidan` table**. Migrasi `2026_10_13_101514` yang supposed menambahkannya ke `bidan` gagal/dikomentarkan. Kolom ini seharusnya ada di `pengguna` (sudah ada dari migrasi `2026_04_08_063850` dan ditambah lagi di `2026_04_18_010440`).

### 7. Audit urutan migration

### Temuan kritis tentang ketergantungan:

#### Urutan yang benar berdasarkan FK:

```text
1. 0001_01_01_000000_create_users_table.php      → Tabel users (Laravel default, tapi tidak digunakan)
2. 0001_01_01_000001_create_cache_table.php       → Tabel cache (Laravel default)
3. 0001_01_01_000002_create_jobs_table.php        → Tabel jobs (Laravel default)

4. 2026_04_08_063830_create_pengguna_table.php    → Tabel pengguna (PK id_user)
   → Harus diperbaiki enum role jadi ['SuperAdmin', 'Posyandu', 'Bidan']

5. 2026_04_08_063850_create_posyandu_table.php    → Tabel posyandu (PK id_posyandu)
   → FK dijamin setelah #4

6. 2026_04_08_063900_create_akun_google_table.php  → Tabel akun_google (FK → pengguna)
   → Bisa setelah #4

7. 2026_04_08_063914_create_bidan_table.php       → Tabel bidan (PK nip, FK → pengguna.id_user)
   → Bisa setelah #4

8. 2026_04_08_064426_create_jenis_vaksin_table.php → Tabel jenis_vaksin

9. 2026_04_08_063957_create_anak_table.php         → TABEL KRITIS
   → **HARUS Diedit SEBELUM JALANKAN**
   → Harus DROPPED FK id_user → orang_tua.id_user
   → Kolom wajib: nik_anak (PK), nama_ayah, nama_ibu, alamat, id_posyandu
   → Tanpa FK ke orang_tua

10. 2026_05_01_064518_create_pemeriksaan_table.php → Tabel pemeriksaan
    → FK: nik_anak → anak.nik_anak, id_posyandu → posyandu.id_posyandu, nip_bidan → bidan.nip
    → Bisa setelah #7 dan #9

11. 2026_04_18_010440_add_posyandu_to_existing_tables.php
    → Tambah id_posyandu_aktif ke pengguna, buat pivot pengguna_posyandu
    → Bisa setelah #5

12. 2026_05_21_224832_add_id_posyandu_to_jadwal_posyandu_table.php
    → Tambah id_posyandu ke jadwal_posyandu
    → Bisa setelah #5

13. 2026_10_06_145547_add_latitude_longitude_to_posyandu_table.php
    → Tambah lat/long ke posyandu

14. 2026_10_28_102803_create_puskesmas_table.php   → Tabel puskesmas

15. 2026_10_28_102717_create_jadwal_imunisasi_table.php → Tabel jadwal_imunisasi
    → FK: id_vaksin → jenis_vaksin.id_vaksin

16. 2026_11_15_183938_create_percakapan_table.php → Tabel percakapan
    → FK: nik_anak → anak.nik_anak, id_posyandu → posyandu.id_posyandu

17. 2026_11_15_183939_create_pesan_percakapan_table.php → Tabel pesan_percakapan
    → FK: id_user_bidan → pengguna.id_user

18. 2026_11_15_183941_create_konsultasi_bidan_table.php → Tabel konsultasi_bidan
    → FK: nik_anak → anak.nik_anak, id_posyandu → posyandu.id_posyandu, nip_bidan → bidan.nip

19. 2026_11_15_183942_create_jadwal_pelayanan_bidan_table.php → Tabel jadwal_pelayanan_bidan
    → FK: nip_bidan → bidan.nip, id_posyandu → posyandu.id_posyandu

20. 2026_11_15_183944_create_knowledge_base_dokumen_table.php → Tabel knowledge_base_dokumen

21. 2026_11_15_183945_create_lampiran_pesan_table.php → Tabel lampiran_pesan
    → FK: pesan_id → pesan_percakapan.id

22. 2026_11_15_183947_create_ringkasan_konteks_percakapan_table.php → Tabel ringkasan_konteks_percakapan

23. 2026_11_15_184000_create_knowledge_base_versi_table.php → Tabel knowledge_base_versi

24. 2026_12_09_010013_remove_id_kader_from_jadwal_posyandu_table.php → Hapus id_kader dari jadwal_posyandu

25. 2026_12_12_120000_add_alamat_to_anak_table.php → Tambah alamat ke anak
    → Harus setelah struktur anak stabil (bukan setelah penghapusan nama orang tua)
```

#### Migrasi yang MEMILIHI ketergantungan:

| Migrasi | Masalah | Dampak |
|---|---|---|
| `2026_04_08_063957_create_anak_table.php` | FK `id_user` → `orang_tua.id_user` | Membuat dependensi ke tabel yang seharusnya tidak ada. Harus DROPPED FK sebelum/dari proses. |
| `2026_10_08_050417_update_role_pengguna_table.php` | Tambah `OrangTua` ke enum role | Bertentangan dengan desain 3 role saja. Harus diedit. |
| `2026_12_09_160906_remove_parent_names_from_anak_table.php` | Hapus `nama_ayah`/`nama_ibu` dari `anak` | **HARUS DIBATALKAN** - kolom ini wajib ada di desain akhir. |
| `2026_12_10_001920_normalize_orang_tua_and_anak_relationship_schema.php` | Buat FK `anak.id_user` → `orang_tua.id_user` lagi | Bertentangan dengan desain "tidak ada FK ke orang_tua". |
| `2026_12_10_003600_finalize_orang_tua_and_anak_relationship_schema.php` | Finalisasi relasi, hapus `nik_orang_tua`, buat UNIQUE `id_user` | Masih menyangkut `orang_tua` yang seharusnya tidak ada. |

---

## Ringkasan Keputusan yang Masih Memerlukan Persetujuan

1. **Apakah tabel `pengguna_posyandu` (pivot) perlu dihapus?**
   - Relasi `Pengguna.posyandu()` adalah `belongsTo` (satu posyandu per user)
   - Tidak ada code yang menggunakana pivot table secara langsung
   - **Keputusan:** Bisa dihapus jika relasi hanyalah satu user satu posyandu aktif

2. **Apakah fitur login Google (`akun_google`) masih dibutuhkan?**
   - Tabel ada, tapi code login Google tidak terlihat aktif di controllers
   - **Keputusan:** Bisa dihapus jika tidak ada kebutuhan OAuth

3. **Apakah model `OrangTua` tetap diperlukan di code meskipun tabel dibatalkan di desain akhir?**
   - Code masih memeriksa `$user->isOrangTua()` dan menggunakan `id_user` untuk filtering
   - **Keputusan:** Jika desain akhir: "Tidak ada role OrangTua dalam enum database", maka logisan code juga perlu diedit untuk menghapus referensi ini

4. **Apakah `anak.id_user` kolom di database harus dihapus total, atau dikesembalian untuk keperluan internal?**
   - Desain akhir: "Tidak ada foreign key Anak ke Pengguna"
   - Tapi `AnakController` masih menggunakan `$anak->id_user` untuk filtering
   - **Keputusan:** Kolom bisa dihapus jika code filtering diganti menjadi menggunakan NIK atau session `orang_tua_nik_anak`

5. **Apakah `id_posyandu` di `bidan` table perlu ditambahkan?**
   - Migrasi `2026_10_13_101514` hanya berkomentar, belum pernah dieksekusi
   - `id_posyandu` sudah ada di `pengguna` table
   - **Keputusan:** Bisa tetap saja di `pengguna` table saja, atau tambahkan ke `bidan` jika ada kebutuhan query lintas model bidan langsung ke posyandu

6. **Apakah `RoleMiddleware` conditional `if ($user instanceof Anak)` perlu dihapus?**
   - Code ada tapi tidak akan tercapai dalam alur normal (login orang tua tidak pernah membuat `$user` jadi instance `Anak`)
   - **Keputusan:** Bisa dibersihkan/hapus jika ingin kode bersih, tapi tidak menghamper fungsi apapun jika ditinggalkan

7. **Apakah `config/auth.php` provider `users` tetap perlu ada meskipun tidak digunakan?**
   - Hanya merupakan konfigurasi Laravel default yang dinon-aktifkan (dikomentari)
   - **Keputusan:** Bisa dikosongkan atau dihapus jika ingin konfigurasi yang rapi, tapi tidak akan mempengaruhi fungsionalitas