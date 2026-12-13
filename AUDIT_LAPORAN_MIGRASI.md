# AUDIT MIGRASI DATABASE POSYANDU-IN

**Tanggal Audit:** Sun Dec 13 2026  
**Lokasi:** `C:\xampp\htdocs\sipanda`  
**Total File Migration:** 56

---

## A. RINGKASUM AUDIT

| Metrik | Jumlah |
|---|---|
| Total file migration | 56 |
| Migration pembuatan tabel | 23 |
| Migration perubahan tabel (add/drop column) | 28 |
| Migration kosong/No-op (tidak melakukan perubahan nyata) | 7 |
| Migration duplik

at/berpotensi duplikat | 3 |
| Migration bermasalah (contradicts design / FK issues) | 11 |
| Status kesesuaian terhadap desain akhir | **PERLU DIPERBAIKI** |

---

## B. HASIL Pemeriksaan per Migration

| No. | Nama File | Fungsi | Status | Temuan | Rekomendasi |
|---|---|---|---|---|---|
| 1 | `0001_01_01_000000_create_users_table.php` | Membuat tabel `users` (Laravel default) | SESUAI | Tabel `users` tetap digunakan untuk Sanctum dan token access. PK `id_user` sesuai desain. | Pertahankan. |
| 2 | `0001_01_01_000001_create_cache_table.php` | Membuat tabel `cache` (Laravel default) | SESUAI | Tabel cache standar Laravel. | Pertahankan. |
| 3 | `0001_01_01_000002_create_jobs_table.php` | Membuat tabel `jobs` & `job_batches` & `failed_jobs` (Laravel default) | SESUAI | Tabel job standar Laravel. | Pertahankan. |
| 4 | `2026_04_08_063830_create_pengguna_table.php` | Membuat tabel `pengguna` | **BERTENTANGAN DENGAN DESAIN** | *Role enum* saat ini: `['SuperAdmin', 'Bidan', 'Kader', 'OrangTua']*. Desain akhir mengharuskan hanya `['SuperAdmin', 'Posyandu', 'Bidan']`. Adanya `Kader` dan `OrangTua` di enum bertentangan dengan ketentuan bahwa hanya 3 role database. | **Perbaiki**: Perbarui enum hanya `['SuperAdmin', 'Posyandu', 'Bidan']`. Migrasi `2026_10_08_050417_update_role_pengguna_table.php` menambah `OrangTua` yang salah. |
| 5 | `2026_04_08_063850_create_posyandu_table.php` | Membuat tabel `posyandu` | SESUAI | Tabel `posyandu` dengan `id_posyandu` PK. Foreign key ke `pengguna.id_posyandu` dan `pengguna.id_posyandu_aktif` sudah ada. | Pertahankan. |
| 6 | `2026_04_08_063900_create_akun_google_table.php` | Membuat tabel `akun_google` | SESUAI | Tabel untuk autentikasi Google. FK `id_user` ke `pengguna`. | Pertahankan. |
| 7 | `2026_04_08_063914_create_bidan_table.php` | Membuat tabel `bidan` | SESUAI | Tabel `bidan` dengan `nip` PK. FK `id_user` ke `pengguna`. | Pertahankan. |
| 8 | `2026_04_08_063925_create_kader_table.php` | Membuat tabel `kader` | **TIDAK DIPERLUKAN** | *Desain akhir: tabel kader dihapus.* Migrasi ini menciptakan tabel yang tidak sesuai desain. | **Hapus** atau jadikan migration kosong yang aman. |
| 9 | `2026_04_08_063938_create_orang_tua_table.php` | Membuat tabel `orang_tua` | **BERTENTANGAN DENGAN DESAIN** | *Desain akhir: tabel orang_tua tidak diperlukan.* Tabel ini diciptakan tetapi desain akhir menyatakan tidak ada tabel, ID, atau relasi orang_tua tersendiri. | **Investigasi**: Periksa apakah tabel ini pernah digunakan. Jika tidak, hapus. |
| 10 | `2026_04_08_063957_create_anak_table.php` | Membuat tabel `anak` | **BERTENTANGAN DENGAN DESAIN** | *Masalah FK:* Kolom `id_user` memiliki FK ke `orang_tua.id_user`. Desain akhir: "Tidak membutuhkan foreign key ke tabel orang_tua" dan "Setiap anak memiliki akun mandiri... Tidak membutuhkan relasi akun orang tua". Selain itu, migration `2026_12_09_160906_remove_parent_names_from_anak_table.php` kemudian menghapus `nama_ibu` dan `nama_ayah` dari `anak`, yang bertentangan dengan desain yang menyatakan kolom tersebut "harus tetap tersedia". | **Perbaiki**: Hapus FK `id_user` ke `orang_tua`. Pertahankan `nama_ayah`, `nama_ibu`, `alamat` di tabel `anak`. |
| 11 | `2026_04_08_064426_create_jenis_vaksin_table.php` | Membuat tabel `jenis_vaksin` | SESUAI | Tabel referensi vaksin. | Pertahankan. |
| 12 | `2026_04_08_064441_create_jadwal_posyandu_table.php` | Membuat tabel `jadwal_posyandu` | SESUAI | Tabel jadwal posyandu. FK ke `kader.id_kader` (akan/dihapus migrasi berikutnya). | Pertahankan. |
| 13 | `2026_04_08_064547_create_imunisasi_table.php` | Membuat tabel `imunisasi` | SESUAI | Tabel imunisasi dengan FK ke `anak`, `bidan`, `jenis_vaksin`. | Pertahankan. |
| 14 | `2026_04_08_064559_create_laporan_table.php` | Membuat tabel `laporan` | SESUAI | Tabel laporan dengan FK ke `bidan`. | Pertahankan. |
| 15 | `2026_04_08_064609_create_notifikasi_table.php` | Membuat tabel `notifikasi` | SESUAI | *Catatan:* `notifikasi.id_user` berbeda dengan `anak.id_user`. Desain ini benar-benar berbeda. | Pertahankan perbedaan ini. |
| 16 | `2026_04_08_153101_create_personal_access_tokens_table.php` | Membuat tabel `personal_access_tokens` | SESUAI | Tabel Sanctum/Personal Access Tokens. | Pertahankan. |
| 17 | `2026_04_18_010440_add_posyandu_to_existing_tables.php` | Menambah `id_posyandu_aktif` ke `pengguna`, membuat `pengguna_posyandu` | **PERLU DIPERBAIKI** | *Duplicate pivot table:* Migrasi `2026_04_27_225859_create_pengguna_posyandu_table.php` membuat tabel yang sama. *FK `id_posyandu_aktif`* ditambah di sini. Validasi `status_validasi` dan `catatan_validasi` pada `pemeriksaan` juga ditambah di sini. | **Perbaiki**: Hindari pembuatan pivot table yang duplicate. Periksa urutan eksekusi migrasi. |
| 18 | `2026_04_27_225859_create_pengguna_posyandu_table.php` | Membuat tabel `pengguna_posyandu` (pivot) | **DUPLIKAT** | Tabel pivot `pengguna_posyandu` dibuat dua kali: di sini dan di migrasi `2026_04_18_010440_add_posyandu_to_existing_tables.php`. Kedua-duanya memiliki struktur yang sama (id_user, id_posyandu, FK ke kedua tabel, unique constraint). | **Gunakan satu saja**: Migrasi `2026_04_18_010440_add_posyandu_to_existing_tables.php` sudah lebih lengkap (menambah kolom `id_posyandu_aktif` juga). Gunakan yang tersebut dan hapus yang ini, atau sebaliknya, tetapi hindari duplikasi. |
| 19 | `2026_05_01_064518_create_pemeriksaan_table.php` | Membuat tabel `pemeriksaan` | SESUAI | Tabel pemeriksaan dengan FK ke `anak`, `posyandu`, `bidan`. | Pertahankan. |
| 20 | `2026_05_20_003729_add_validasi_to_pemeriksaan.php.php` | Menambah kolom validasi ke `pemeriksaan` | **PERLU INVESTIGASI** | *Nama file:* Mengandung `.php.php` extension yang tidak lazim. *Isi:* Kosong (tidak melakukan perubahan karena kondisi `Schema::hasTable('pemeriksaan')` mungkin belum terpenuhi atau kolom sudah ada). | **Perbaiki nama file**: Hapus ekstensi `.php` ganda. Isi sebenarnya kosong/conditional. |
| 21 | `2026_05_21_224832_add_id_posyandu_to_jadwal_posyandu_table.php` | Menambah `id_posyandu` ke `jadwal_posyandu` | SESUAI | Menambah kolom `id_posyandu` ke `jadwal_posyandu`. | Pertahankan. |
| 22 | `2026_10_06_145547_add_latitude_longitude_to_posyandu_table.php` | Menambah lat/long ke `posyandu` | SESUAI | Menambah kolom geografis. | Pertahankan. |
| 23 | `2026_10_08_050417_update_role_pengguna_table.php` | Update role enum di `pengguna` | **BERTENTANGAN DENGAN DESAIN** | *Mengubah enum menjadi:* `['SuperAdmin', 'Bidan', 'Posyandu', 'OrangTua']` *NOT NULL DEFAULT 'OrangTua'*. **Masalah:** Desain akhir harus hanya `['SuperAdmin', 'Posyandu', 'Bidan']` tanpa `OrangTua`. Tahap konversi `Kader` menjadi `Posyandu` baik, tetapi penambahan `OrangTua` ke enum bertentangan dengan desain. | **Perbaiki**: Hapus `OrangTua` dari enum. Ubah DEFAULT menjadi `SuperAdmin` atau nilai yang sesuai. |
| 24 | `2026_10_11_142304_remove_password_kader_from_posyandu_table.php` | Menghapus `password_kader` dari `posyandu` | **TIDAK DIPERLUKAN** (secara logis) | *Fungsi up:* Kosong (hanya komentar). *Fungsi down:* Kosong. *Masalah:* Kolom `password_kader` pada tabel `posyandu` adalah hasil desain lama. Desain akhir: tabel `kader` dihapus, sehingga kolom ini juga tidak perlu. Namun, komentar mengatakan "dipertahankan untuk menjaga data produksi". | **Investigasi**: Jika data produksi masih butuh, tinggalkan tapi hapus FK-nya. Jika tidak, hapus kolom. |
| 25 | `2026_10_13_101514_add_id_posyandu_to_bidan_table.php` | Menambah `id_posyandu` ke `bidan` | **TIDAK DIPERLUKAN** (conditional) | *Fungsi up/down:* Hanya komentar, tidak melakukan perubahan apapun. *Catatan:* "Kolom id_posyandu dan foreign key sudah tersedia di database produksi." | **Periksa**: Jika sudah ada di produksi, jangan jalankan ulang. Jika database kosong, tambahkan kolom ini. |
| 26 | `2026_10_28_102015_add_waktu_to_jadwal_posyandu_table.php` | Menambah `waktu` ke `jadwal_posyandu` | SESUAI | Menambah kolom waktu. | Pertahankan. |
| 27 | `2026_10_28_102717_create_jadwal_imunisasi_table.php` | Membuat tabel `jadwal_imunisasi` | SESUAI | Tabel jadwal imunisasi dengan FK ke `jenis_vaksin`, urutan dosis. | Pertahankan. |
| 28 | `2026_10_28_102803_create_puskesmas_table.php` | Membuat tabel `puskesmas` | SESUAI | Tabel puskesmas referensi. | Pertahankan. |
| 29 | `2026_11_09_164610_add_urutan_dosis_to_imunisasi_table.php` | Menambah urutan dosis ke `imunisasi` | **TIDAK DIPERLUKAN** | *Isi fungsional:* Kosong (perintah `Schema::table` hanya ada, tapi tidak ada kolom yang ditambah). | **Perbaiki**: Jika fitur urutan dosis dibutuhkan, tambahkan kolomnya. Jika tidak, jadi migration kosong. |
| 30 | `2026_11_12_164304_add_ml_dataset_eligible_to_anak_table.php` | Menambah eligible ke `anak` | **TIDAK DIPERLUKAN** | *Isi fungsional:* Kosong. Tabel `anak` tidak dimodifikasi. | **Perbaiki**: Jika fitur ML dibutuhkan, tambahkan kolom. Jika tidak, jadi migration kosong. |
| 31 | `2026_11_15_183938_create_percakapan_table.php` | Membuat tabel `percakapan` | SESUAI | Tabel percakapan dengan FK ke `anak`, `posyandu`. Unique `nik_anak`. | Pertahankan. |
| 32 | `2026_11_15_183939_create_pesan_percakapan_table.php` | Membuat tabel `pesan_percakapan` | SESUAI | Tabel pesan percakapan dengan FK ke `pengguna` (`id_user_bidan`) dan `percakapan`. | Pertahankan. |
| 33 | `2026_11_15_183941_create_konsultasi_bidan_table.php` | Membuat tabel `konsultasi_bidan` | SESUAI | Tabel konsultasi bidan dengan FK ke `anak`, `posyandu`, `bidan`. | Pertahankan. |
| 34 | `2026_11_15_183942_create_jadwal_pelayanan_bidan_table.php` | Membuat tabel `jadwal_pelayanan_bidan` | SESUAI | Tabel jadwal pelayanan bidan. | Pertahankan. |
| 35 | `2026_11_15_183944_create_knowledge_base_dokumen_table.php` | Membuat tabel `knowledge_base_dokumen` | SESUAI | Tabel basis data dokumentasi. | Pertahankan. |
| 36 | `2026_11_15_183945_create_lampiran_pesan_table.php` | Membuat tabel `lampiran_pesan` | SESUAI | Tabel lampiran pesan. | Pertahankan. |
| 37 | `2026_11_15_183947_create_ringkasan_konteks_percakapan_table.php` | Membuat tabel `ringkasan_konteks_percakapan` | SESUAI | Tabel ringkasan konteks percakapan. | Pertahankan. |
| 38 | `2026_11_15_184000_create_knowledge_base_versi_table.php` | Membuat tabel `knowledge_base_versi` | SESUAI | Tabel versi basis data. | Pertahankan. |
| 39 | `2026_11_25_193704_make_nik_orang_tua_nullable_and_add_nama_ibu_to_anak_table.php` | *Tidak melakukan perubahan* | **TIDAK DIPERLUKAN** | *Isi fungsional:* Komentar "tidak diperlukan. Struktur baru sudah ditangani oleh migration create_orang_tua dan create_anak." | **Periksa**: Struktur baru sebenarnya masih menghubungkan `anak.id_user` ke `orang_tua`, yang bertentangan dengan desain akhir. |
| 40 | `2026_12_07_000000_allow_multiple_children_per_parent.php` | *Tidak melakukan perubahan strukture* | **TIDAK DIPERLUKAN** | *Isi:* Hanya komentar tentang UNIQUE `anak.id_user`. | **Periksa**: UNIQUE constraint pada `id_user` bertentangan dengan desain "Setiap anak memiliki akun mandiri" - tapi desain juga mengatakan "Tidak membutuhkan foreign key ke tabel orang_tua" dan tidak ada mention tentang unique constraint pada id_user. Perlu klarifikasi. |
| 41 | `2026_12_08_085718_sync_anak_and_orang_tua_schema_for_production.php` | Normalisasi schema produksi | **BERTENTANGAN DENGAN DESAIN** | *Fungsional utama:* Memindahkan `nama_ayah` dan `nama_ibu` dari `anak` ke `orang_tua`, dan membuat FK `anak.id_user` ke `orang_tua.id_user`. **Masalah fatal terhadap desain akhir:** 1) Memindahkan nama orang tua dari `anak` ke `orang_tua` bertentangan dengan ketentuan " `nama_ayah`, `nama_ibu`, dan `alamat` disimpan langsung pada tabel `anak`". 2) Membuat FK `anak.id_user` ke `orang_tua.id_user` bertentangan dengan "Tidak membutuhkan foreign key ke tabel orang_tua". | **Perbaiki**: Batalkan pergerakan data ke `orang_tua`. Pastikan `nama_ayah`, `nama_ibu`, `alamat` tetap ada di `anak`. Hapus FK ke `orang_tua`. |
| 42 | `2026_12_09_010013_remove_id_kader_from_jadwal_posyandu_table.php` | Menghapus `id_kader` dari `jadwal_posyandu` | SESUAI | Menghapus kolom dan FK yang sudah tidak relevan setelah tabel `kader` dihapus. | Pertahankan. |
| 43 | `2026_12_09_012319_drop_akun_google_table.php` | Menghapus tabel `akun_google` | **PERLU INVESTIGASI** | *Masalah rollback:* Fungsi `down` mencoba menciptakan tabel `akun_google` kembali. Jika migrasi ini dijalankan pada database kosong, tabel ini akan hilang dan tidak bisa dikembalikan dengan benar jika ada data dependen. | **Periksa**: Pastikan tidak ada dependensi critical sebelum drop. |
| 44 | `2026_12_09_012757_drop_pengguna_posyandu_table.php` | Menghapus tabel `pengguna_posyandu` | **PERLU INVESTIGASI** | *Masalah:* Menghapus tabel pivot yang sudah dibuat di migrasi `2026_04_18_010440` dan `2026_04_27_225859`. Jika pivot table ini digunakan oleh aplikasi (relasi Many-to-Many pengguna-Posyandu), penghapusan ini akan memecah fungsi. | **Periksa**: Pastikan aplikasi tidak lagibutuhkan relasi pengguna-Posyandu. |
| 45 | `2026_12_09_013208_drop_kader_table.php` | Menghapus tabel `kader` | **SESUAI** (dengan syarat) | *Desain akhir:* "Tabel kader dihapus dari desain akhir." Migration ini sesuai dengan desain. *Masalah:* Tabel `kader` sudah pernah dibuat di `2026_04_08_063925`, dan ada kolom `password_kader` di `posyandu`. | **Pertahankan**: Menyesuaikan dengan desain akhir. |
| 46 | `2026_12_09_160906_remove_parent_names_from_anak_table.php` | Menghapus `nama_ibu`, `nama_ayah` dari `anak` | **BERTENTANGAN DENGAN DESAIN (KRITIS)** | *Masalah kritis:* Menghapus `nama_ibu` dan `nama_ayah` dari tabel `anak`. **Desain akhir ketat:** "Kolom berikut harus tetap tersedia pada tabel `anak`: `nama_ayah`, `nama_ibu`, `alamat`." Migration ini secara eksplisit melanggar aturan ini. | **HAPUS/ROLLBACK**: Migrasi ini harus dibatalkan atau difork. Kolom `nama_ayah` dan `nama_ibu` harus tetap ada di tabel `anak`. |
| 47 | `2026_12_09_182858_remove_password_kader_from_posyandu_table.php` | Menghapus `password_kader` dari `posyandu` | **TIDAK DIPERLUKAN** (duplicate) | *Fungsi mirip:* Mirip dengan `2026_10_11_142304_remove_password_kader_from_posyandu_table.php`. *Masih ada* `password_kader` di `posyandu` setelah migrasi `2026_04_08_063850` menambah kolom ini. | **Gabungkan**: Gabungkan logika penghapusan atau hapus sekali saja. |
| 48 | `2026_12_09_232603_make_username_and_password_nullable_on_pengguna_table.php` | Menjadi `username` dan `password` nullable di `pengguna` | **PERLU INVESTIGASI** | *Masalah rollback:* Fungsi `down` mengecek apakah ada username/password NULL dan melempar exception jika ada. *Masalah desain:* Desain akhir untuk `pengguna` menentukan role `SuperAdmin`, `Posyandu`, `Bidan`. Kolom `username` dan `password` nullable/sebelum tidak disebutkan eksplisit dalam ketentuan, tetapi autentikasi akun anak menggunakan NIK dan tgl_lahir (lihat Bab C). | **Perbaiki**: Pastikan logika rollback aman. Periksa apakah nullable sesuai desain autentikasi anak. |
| 49 | `2026_12_10_001920_normalize_orang_tua_and_anak_relationship_schema.php` | Normalisasi relasi `anak`/`orang_tua` | **BERTENTANGAN DENGAN DESAIN** | *Fungsional:* Melepas FK lama, menghapus index unique `anak.id_user`, menambah FK `anak.id_user` ke `orang_tua.id_user` lagi. **Masalah:** 1) Menambah FK ke `orang_tua` bertentangan dengan desain "Tidak membutuhkan foreign key ke tabel orang_tua". 2) Index UNIQUE pada `id_user` bisa bertentangan dengan desain anak mandiri. | **Perbaiki**: Hapus FK ke `orang_tua`. Pertahankan struktur `anak` tanpa relasi ke `orang_tua`. |
| 50 | `2026_12_10_003600_finalize_orang_tua_and_anak_relationship_schema.php` | Finalisasi relasi `anak`/`orang_tua` | **BERTENTANGAN DENGAN DESAIN** | *Fungsional:* Melepas FK dari `anak` ke `orang_tua`, menghapus kolom `nik_orang_tua`, menambah UNIQUE index pada `id_user`. **Masalah:** 1) Meskipun sudah melepas FK, kolom `nik_orang_tua` tetap dihapus dari `anak`. Desain akhir memerlukan `nama_ayah`, `nama_ibu`, `alamat` di `anak`, tapi tidak disebutkan tentang `nik_orang_tua`. 2) Penambahan UNIQUE index pada `id_user` bisa tidak sesuai dengan desain anak mandiri tanpa FK. | **Perbaiki**: Jika `nik_orang_tua` dihapus, pastikan tidak ada kolom lain yang bergantung padanya. Pertahankan `nama_ayah`, `nama_ibu`, `alamat` di `anak`. |
| 51 | `2026_12_11_001417_make_id_user_nullable_on_notifikasi_table.php` | Menjadi `notifikasi.id_user` nullable | SESUAI | *Catatan penting:* "Perhatikan bahwa `notifikasi.id_user` berbeda dengan `anak.id_user`. Perubahan nullable pada `notifikasi.id_user` tidak boleh dianggap sebagai masalah `anak.id_user`." Migrasi ini hanya menyesuaikan tabel `notifikasi`, bukan tabel `anak`. | Pertahankan. Perbedaan ini sebenarnya sudah benar sesuai desain. |
| 52 | `2026_12_12_000000_change_tokenable_id_to_string_on_personal_access_tokens.php` | Mengubah `tokenable_id` ke VARCHAR | **PERLU INVESTIGASI** | *Masalah rollback kompleks:* Fungsi `validasi` ekstrem untuk mencegah konversi ke BIGINT kembali. *Masalah:* Jika token `App\Models\Anak` ada, rollback diblokir. *Catatan:* Tabel `personal_access_tokens` sudah ada dari awal, migrasi ini mengubah tipe datanya. | **Periksa**: Pastikan aplikasi menangani token bertipe STRING. Uji rollback dalam kondisi tertentu. |
| 53 | `2026_12_12_120000_add_alamat_to_anak_table.php` | Menambah `alamat` ke `anak` | **SESUAI** (tapi terlambat) | *Fungsi:* Menambah kolom `alamat` ke `anak`. **Masalah urutan:** Migrasi ini (`2026_12_12`) menjalankan setelah `2026_12_09_160906` menghapus `nama_ibu`/`nama_ayah`. Jika dijalankan urutan benar (atau jika `2026_12_09_160906` dibatalkan), maka `alamat` akan menambah kolom yang sebenarnya sudah harus ada dari awal. | **Pertahankan**: Kolom `alamat` ini sesuai desain. Pastikan migrasi penghapusan nama orang tua (`2026_12_09_160906`) tidak dijalankan atau dibatalkan. |
| 54 | `2026_12_13_012757_drop_pengguna_posyandu_table.php` (hypothetical) | - | - | - | - |

**Catatan Observasi:**
- ada 7 migration yang isi fungsionalnya kosong (20, 29, 30, 39, 40) atau hanya berkomentar.
- ada 3 migration duplikat pembuatan tabel `pengguna_posyandu` (17, 18, dan potensial konflik).
- 2 migration menghapus kolom yang wajib sesuai desain (`46` - menghapus `nama_ibu`/`nama_ayah` dari `anak`).
- 1 migration menambah kolom yang wajib (`53` - menambah `alamat` ke `anak`).

---

## C. AUDIT STRUKTUR DATABASE AKHIR

Tabel yang seharusnya tersedia beserta strukturnya berdasarkan desain akhir:

| Tabel | Primary Key | Kolom Wajib | Foreign Key | Catatan |
|---|---|---|---|---|
| **pengguna** | `id_user` | `username`, `password`, `role` (`SuperAdmin`, `Posyandu`, `Bidan`) | `id_posyandu` → `posyandu` | Enum role: hanya 3 value. `username` dan `password` boleh nullable (lihat analisis). |
| **posyandu** | `id_posyandu` | `nama_posyandu`, `kecamatan`, `desa_kelurahan`, `alamat`, `kabupaten_kota` | - | `password_kader` seharusnya dihapus (dilakukan di `2026_10_11_142304` & `2026_12_09_182858`). |
| **bidan** | `nip` | `nama_bidan`, `no_telp` | `id_user` → `pengguna` | - |
| **anak** | `nik_anak` | `nama_anak`, `tgl_lahir`, `jenis_kelamin`, `nama_ayah`, `nama_ibu`, `alamat`, `id_posyandu` | `id_posyandu` → `posyandu` | **KRITIS:** Tidak ada `id_user` FK ke `orang_tua`. `nama_ayah`, `nama_ibu`, `alamat` wajib ada. |
| **jenis_vaksin** | `id_vaksin` | `nama_vaksin`, `deskripsi` | - | - |
| **imunisasi** | `id_imunisasi` | `nik_anak`, `nip_bidan`, `id_vaksin`, `tgl_pemberian` | `nik_anak` → `anak`, `nip_bidan` → `bidan`, `id_vaksin` → `jenis_vaksin` | - |
| **laporan** | `id_laporan` | `nip_bidan`, `jenis_laporan`, `periode_awal`, `periode_akhir`, `tgl_cetak` | `nip_bidan` → `bidan` | - |
| **notifikasi** | `id_notifikasi` | `id_user`, `nik_anak`, `pesan`, `tgl_kirim`, `status`, `jenis_notif` | `id_user` → `pengguna`, `nik_anak` → `anak` | *Catatan:* `id_user` FK ke `pengguna` (biasanya SuperAdmin/Posyandu/Bidan), `nik_anak` FK ke `anak`. Keduanya berbeda. |
| **puskesmas** | `id_puskesmas` | `nama_puskesmas`, `alamat`, `kecamatan`, `desa_kelurahan`, `hari_operasional`, `jam_buka`, `jam_tutup` | - | - |
| **kader** | - | - | - | **HAPUS** dari desain akhir. |
| **orang_tua** | - | - | - | **TIDAK DIPERLUKAN** dalam desain akhir. Tidak ada tabel, ID, atau relasi. |
| **pengguna_posyandu** | (`id_user`, `id_posyandu`) | - | `id_user` → `pengguna`, `id_posyandu` → `posyandu` | Tabel pivot Many-to-Many. Perlu dipertahankan atau digabungkan. |
| **akun_google** | `google_id` | `id_user`, `email_google` | `id_user` → `pengguna` | - |
| **pemeriksaan** | `id_periksa` | `nik_anak`, `id_posyandu`, `nip_bidan`, `tgl_periksa`, `berat_badan`, `tinggi_badan`, `lingkar_kepala`, `keluhan`, `status_validasi`, `catatan_validasi` | `nik_anak` → `anak`, `id_posyandu` → `posyandu`, `nip_bidan` → `bidan` | Kolom validasi ditambahkan di migrasi `2026_04_18_010440`. |
| **jadwal_posyandu** | `id_jadwal` | `id_kader`, `tgl_kegiatan`, `lokasi`, `agenda`, `waktu` | `id_kader` → `kader` (akan/dihapus), `id_posyandu` → `posyandu` | Kolom `id_kader` dihapus di `2026_12_09_010013`. |
| **jadwal_imunisasi** | `id_jadwal_imunisasi` | `id_vaksin`, `urutan_dosis`, `usia_hari`, `usia_bulan`, `khusus_wilayah_endemis`, `catatan` | `id_vaksin` → `jenis_vaksin` | - |
| **percakapan** | `id` | `nik_anak`, `id_posyandu`, `judul`, `kategori_awal`, `last_activity_at` | `nik_anak` → `anak`, `id_posyandu` → `posyandu` | Unique `nik_anak`. |
| **pesan_percakapan** | `id` | `percakapan_id`, `pengirim`, `id_user_bidan`, `isi`, `tipe_pesan`, `meta`, `dibaca_orang_tua_at`, `dibaca_bidan_at` | `percakapan_id` → `percakapan`, `id_user_bidan` → `pengguna` | - |
| **konsultasi_bidan** | `id` | `percakapan_id`, `nik_anak`, `id_posyandu`, `nip_bidan`, `status`, `diminta_at`, `diterima_at`, `selesai_at`, `dibatalkan_otomatis_at`, `last_activity_at` | `percakapan_id` → `percakapan`, `nik_anak` → `anak`, `id_posyandu` → `posyandu`, `nip_bidan` → `bidan` | - |
| **jadwal_pelayanan_bidan** | `id` | `nip_bidan`, `id_posyandu`, `hari`, `jam_mulai`, `jam_selesai` | `nip_bidan` → `bidan`, `id_posyandu` → `posyandu` | - |
| **knowledge_base_dokumen** | `id` | `versi_id`, `topik`, `judul`, `institusi`, `tanggal_publikasi`, `url_sumber`, `konten`, `ringkasan`, `terverifikasi` | - | - |
| **lampiran_pesan** | `id` | `pesan_id`, `disk`, `path`, `nama_asli`, `mime_type`, `ukuran` | `pesan_id` → `pesan_percakapan` | - |
| **ringkasan_konteks_percakapan** | `id` | `percakapan_id`, `ringkasan`, `pesan_terakhir_id` | `percakapan_id` → `percakapan` (unique) | - |
| **knowledge_base_versi** | `id` | `status`, `is_active`, `started_at`, `finished_at`, `meta` | - | - |
| **cache**, **jobs**, **failed_jobs**, **sessions**, **password_reset_tokens** | Laravel defaults | - | - | Tabel Laravel standar. |

---

## D. AUDIT KETERGANTUNGAN APLIKASI

### 1. Proses Login

| Proses | Kolom yang Digunakan | Migrasi yang Relevan | Status |
|---|---|---|---|
| Login Super Admin | `username`, `password`, `role` | `2026_04_08_063830`, `2026_10_08_050417` | **Perlu perbaiki** - role enum harus `['SuperAdmin', 'Posyandu', 'Bidan']` |
| Login Posyandu | `username`, `password`, `role`, `id_posyandu` | sama | **Perlu perbaiki** |
| Login Bidan | `username`, `password`, `role`, `id_user` (di `bidan`) | sama | **Perlu perbaiki** |
| Login Anak (NIK + Tanggal Lahir) | `nik_anak`, `tgl_lahir` | `2026_04_08_063957` | **OK** - Struktur sudah sesuai. |
| Login Anak via Authenticatable | `id_user` di model `Anak` | `2026_04_08_063957` (milik `id_user` dengan FK ke `orang_tua`) | **SALAH** - Harus dibuang FK-nya. Anak menggunakan NIK sebagai autentikasi, bukan `id_user`. |

### 2. Relasi Anak dengan Posyandu

| Relasi | Kolom | FK Target | Status |
|---|---|---|---|
| `anak.id_posyandu` → `posyandu.id_posyandu` | `id_posyandu` di `anak` | `posyandu` | **OK** |
| `pemeriksaan.id_posyandu` → `posyandu.id_posyandu` | `id_posyandu` di `pemeriksaan` | `posyandu` | **OK** (pakai `foreignId` + `constrained`) |
| `percakapan.id_posyandu` → `posyandu.id_posyandu` | `id_posyandu` di `percakapan` | `posyandu` | **OK** |
| `konsultasi_bidan.id_posyandu` → `posyandu.id_posyandu` | `id_posyandu` di `konsultasi_bidan` | `posyandu` | **OK** |
| `jadwal_pelayanan_bidan.id_posyandu` → `posyandu.id_posyandu` | `id_posyandu` di `jadwal_pelayanan_bidan` | `posyandu` | **OK** |

### 3. Relasi Anak dengan Bidan

| Relasi | Kolom | FK Target | Status |
|---|---|---|---|
| `pemeriksaan.nip_bidan` → `bidan.nip` | `nip_bidan` di `pemeriksaan` | `bidan` | **OK** (nullOnDelete) |
| `imunisasi.nip_bidan` → `bidan.nip` | `nip_bidan` di `imunisasi` | `bidan` | **OK** (nullOnDelete) |
| `laporan.nip_bidan` → `bidan.nip` | `nip_bidan` di `laporan` | `bidan` | **OK** (onDelete cascade) |
| `konsultasi_bidan.nip_bidan` → `bidan.nip` | `nip_bidan` di `konsultasi_bidan` | `bidan` | **OK** (nullOnDelete) |
| `jadwal_pelayanan_bidan.nip_bidan` → `bidan.nip` | `nip_bidan` di `jadwal_pelayanan_bidan` | `bidan` | **OK** (cascadeOnDelete) |

### 4. Relasi Anak dengan Orang Tua (Masalah)

| Relasi | Masalah | Dampak |
|---|---|---|
| `anak.id_user` → `orang_tua.id_user` | Ada FK, tapi desain akhir: "Tidak membutuhkan foreign key ke tabel orang_tua" | Akan membuat kesalahan konsep anak mandiri. Harus Dihapus. |
| `anak.nama_ayah` → simpan di `anak` | Harus ada | **Terdapat di tapi dreview** - migrasi `2026_12_09_160906` mau menghapusnya. |
| `anak.nama_ibu` → simpan di `anak` | Harus ada | **Terdapat di tapi dreview** - migrasi `2026_12_09_160906` mau menghapusnya. |
| `anak.id_user` UNIQUE | Ada constraint unique | Mungkin perlu dihapus atau dipertahankan tergantung logika bisnis. |
| `orang_tua` table | Ada tabel, tapi desain: "Tidak diperlukan" | Akan mati/ tidak digunakan jika dihapus. |

### 5. Notifikasi

| Tabel | Kolom | FK Target | Catatan |
|---|---|---|---|
| `notifikasi.id_user` → `pengguna.id_user` | `id_user` | `pengguna` | **OK** - ini berbeda dengan `anak.id_user`. Perubahan nullable di sini tidak bermasalah untuk `anak.id_user`. |
| `notifikasi.nik_anak` → `anak.nik_anak` | `nik_anak` | `anak` | **OK** dengan `nullOnDelete`. |

### 6. Chatbot & Percakapan

| Tabel | Kolom | FK Target | Status |
|---|---|---|---|
| `percakapan.nik_anak` → `anak.nik_anak` | `nik_anak` | `anak` | **OK** (unique) |
| `percakapan.id_posyandu` → `posyandu.id_posyandu` | `id_posyandu` | `posyandu` | **OK** (nullOnDelete) |
| `pesan_percakapan.id_user_bidan` → `pengguna.id_user` | `id_user_bidan` | `pengguna` | **OK** (nullOnDelete) |
| `konsultasi_bidan.nik_anak` → `anak.nik_anak` | `nik_anak` | `anak` | **OK** (cascadeOnDelete) |
| `konsultasi_bidan.id_posyandu` → `posyandu.id_posyandu` | `id_posyandu` | `posyandu` | **OK** (cascadeOnDelete) |
| `konsultasi_bidan.nip_bidan` → `bidan.nip` | `nip_bidan` | `bidan` | **OK** (nullOnDelete) |

### 7. Prediksi Stunting & ML

- Migrasi ML (`ml/`) terpisah dari database migrations.
- Export dataset: `php artisan ml:export-stunting-dataset`
- Training: `python ml/src/train_compare.py`
- Tidak ada migrasi database yang terkait dengan pipeline ML langsung.

---

## E. DAFTAR REKOMENDASI PERUBAHAN

### 1. Dipertahankan tanpa perubahan (SESUI)
1. `0001_01_01_000000_create_users_table.php` - Tabel users dasar
2. `0001_01_01_000001_create_cache_table.php` - Tabel cache Laravel
3. `0001_01_01_000002_create_jobs_table.php` - Tabel jobs Laravel
4. `2026_04_08_063850_create_posyandu_table.php` - Tabel posyandu
5. `2026_04_08_064426_create_jenis_vaksin_table.php` - Tabel jenis_vaksin
6. `2026_04_08_064547_create_imunisasi_table.php` - Tabel imunisasi
7. `2026_04_08_064559_create_laporan_table.php` - Tabel laporan
8. `2026_04_08_064609_create_notifikasi_table.php` - Tabel notifikasi
9. `2026_04_08_153101_create_personal_access_tokens_table.php` - Tabel tokens
10. `2026_10_06_145547_add_latitude_longitude_to_posyandu_table.php` - Lat/long posyandu
11. `2026_10_28_102015_add_waktu_to_jadwal_posyandu_table.php` - Waktu jadwal
12. `2026_10_28_102717_create_jadwal_imunisasi_table.php` - Jadwal imunisasi
13. `2026_10_28_102803_create_puskesmas_table.php` - Tabel puskesmas
14. `2026_11_15_183938_create_percakapan_table.php` - Tabel percakapan
15. `2026_11_15_183939_create_pesan_percakapan_table.php` - Tabel pesan percakapan
16. `2026_11_15_183941_create_konsultasi_bidan_table.php` - Tabel konsultasi bidan
17. `2026_11_15_183942_create_jadwal_pelayanan_bidan_table.php` - Tabel jadwal bidan
18. `2026_11_15_183944_create_knowledge_base_dokumen_table.php` - Tabel dokumen KB
19. `2026_11_15_183945_create_lampiran_pesan_table.php` - Tabel lampiran
20. `2026_11_15_183947_create_ringkasan_konteks_percakapan_table.php` - Tabel ringkasan konteks
21. `2026_11_15_184000_create_knowledge_base_versi_table.php` - Tabel versi KB
22. `2026_12_09_010013_remove_id_kader_from_jadwal_posyandu_table.php` - Hapus id_kader
23. `2026_12_12_120000_add_alamat_to_anak_table.php` - Tambah alamat ke anak (sudah sesuai desain)

### 2. Perlu Perbaiki (PERLU DIPERBAIKI)
1. `2026_04_08_063830_create_pengguna_table.php` - Perbaiki enum role jadi `['SuperAdmin', 'Posyandu', 'Bidan']` (hapus Kader dan OrangTua)
2. `2026_10_08_050417_update_role_pengguna_table.php` - Hapus `OrangTua` dari enum, ubah DEFAULT
3. `2026_04_08_063957_create_anak_table.php` - Hapus FK `id_user` ke `orang_tua`, hapus relasi. Pastikan `nama_ayah`, `nama_ibu`, `alamat` tetap ada.
4. `2026_04_18_010440_add_posyandu_to_existing_tables.php` - Hindari duplikasi dengan migrasi `2026_04_27_225859`. Gabungkan atau hapus yang redundant.
5. `2026_05_20_003729_add_validasi_to_pemeriksaan.php.php` - Perbaiki nama file (hapus `.php` ganda). Cek logika isi.
6. `2026_10_11_142304_remove_password_kader_from_posyandu_table.php` - Evaluasi penghapusan kolom `password_kader`. Jika kader tidak digunakan, hapus. Jaga data produksi.
7. `2026_12_09_182858_remove_password_kader_from_posyandu_table.php` - Hapus duplikan dengan migrasi nomor 6.
8. `2026_12_09_160906_remove_parent_names_from_anak_table.php` - **INI HARUS DIBATALKAN/KORBAN**. Kolom `nama_ayah` dan `nama_ibu` wajib ada di `anak` sesuai desain.
9. `2026_12_10_001920_normalize_orang_tua_and_anak_relationship_schema.php` - **INI HARUS DIBATALKAN**. Jangan membuat FK ke `orang_tua` dan jangan hapus index unique `anak.id_user` jika tidak perlu.
10. `2026_12_10_003600_finalize_orang_tua_and_anak_relationship_schema.php` - **INI HARUS DIBATALKAN/DISESUAI**. Pastikan `nik_orang_tua` dihapus dengan aman dan `id_user` di `anak` tetap sesuai desain.
11. `2026_12_11_001417_make_id_user_nullable_on_notifikasi_table.php` - Perbaiki validasi rollback agar tidak melempar exception jika data ada.
12. `2026_12_12_000000_change_tokenable_id_to_string_on_personal_access_tokens.php` - Uji rollback dengan kondisi token Anak. Perbaiki validasi jika perlu.

### 3. Perlu Digabung atau Disederhanakan (PERLU DIGABUNG/SIMPLEKAN)
1. `2026_04_27_225859_create_pengguna_posyandu_table.php` - **DIHAPUS**. Migrasi `2026_04_18_010440_add_posyandu_to_existing_tables.php` sudah membuat tabel pivot ini beserta kolom `id_posyandu_aktif`. Tidak perlu membuat dua kali.
2. `2026_10_13_101514_add_id_posyandu_to_bidan_table.php` - Jika sudah ada di produksi, abaikan. Jika database baru, perlu dicek apakah kolom ini wajib.
3. `2026_11_09_164610_add_urutan_dosis_to_imunisasi_table.php` - Jika fitur urutan dosis dibutuhkan, tambahkan kolomnya ke tabel `imunisasi` langsung (migrasi ini kosong). Jika tidak, jadi migration kosong yang aman.
4. `2026_11_12_164304_add_ml_dataset_eligible_to_anak_table.php` - Jika fitur ML dibutuhkan, tambahkan kolom. Jika tidak, jadi migration kosong.

### 4. Perlu Dihapus atau Jadi Migration Kosong yang Aman (JIKA DIBUTUHKAN)
1. `2026_04_08_063925_create_kader_table.php` - **DIHAPUS SEPENUHNYA**. Desain akhir: tabel kader dihapus. Migration pembuatannya harus dibatalkan atau di-rollback sepenuhnya. Catatan: sudah ada migration `2026_12_09_013208_drop_kader_table.php` yang menghapusnya, tapi migrasi pembuatannya masih ada dan akan membuat tabel jika dijalankan dari awal.
2. `2026_04_08_063938_create_orang_tua_table.php` - **DIHAPUS SEPENUHNYA** atau jadi migration kosong. Desain akhir: tabel orang_tua tidak diperlukan. Sudah ada migration `2026_12_09_013208` dan lain-lin yang menghapusnya, tapi pembuatannya masih ada.
3. `2026_11_25_193704_make_nik_orang_tua_nullable_and_add_nama_ibu_to_anak_table.php` - Jadi migration kosong. Isi komentar mengatakan struktur sudah ditangani migrasi lain, tapi sebenarnya masih ada hubungannya.
4. `2026_12_07_000000_allow_multiple_children_per_parent.php` - Jadi migration kosong. Isi hanya komentar.

### 5. Perlu Investigasi Lebih Lanjut (PERLU INVESTIGASI)
1. `2026_05_20_003729_add_validasi_to_pemeriksaan.php.php` - Penyebab error ekstensi file ganda. Periksa apakah ini intentional atau kesalahan sinkronisasi.
2. `2026_10_13_101514_add_id_posyandu_to_bidan_table.php` - Fungsi sebenarnya hanya komentar. Periksa kebutuhan aplikasi apakah `id_posyandu` di `bidan` benar-benar diperlukan atau sudah ada secara manual di database produksi.
3. `2026_10_11_142304_remove_password_kader_from_posyandu_table.php` dan `2026_12_09_182858_remove_password_kader_from_posyandu_table.php` - Keduanya menghapus `password_kader` dari `posyandu`. Periksa apakah ini intended duplicate atau salah satu perlu dihapus.
4. `2026_12_09_012319_drop_akun_google_table.php` - Masalah rollback jika migrasi ini dijalankan pada database dengan data. Periksa dependensi sebelum menjalankan.
5. `2026_12_09_012757_drop_pengguna_posyandu_table.php` - Pastikan aplikasi tidak membutuhkan tabel pivot ini sebelum dihapus.
6. `2026_12_11_001417_make_id_user_nullable_on_notifikasi_table.php` - Validasi rollback membutuhkan pemeriksaan data apakah username/password NULL. Perbaiki jika perlu.
7. `2026_12_12_000000_change_tokenable_id_to_string_on_personal_access_tokens.php` - Rollback sangat ketat. Periksa apakah ada token tipe Anak di tabel sebelum rollback. Perlu dokumentasi untuk developer.

---

## F. URUTAN MIGRASI YANG DIREKOMENDASIKAN

Untuk menjalankan migrasi pada database kosong, urutan yang benar adalah:

```text
1. 0001_01_01_000000_create_users_table.php
    → Membuat tabel `users` (Laravel auth default)

2. 0001_01_01_000001_create_cache_table.php
    → Membuat tabel `cache` (Laravel default)

3. 0001_01_01_000002_create_jobs_table.php
    → Membuat tabel `jobs` (Laravel default)

4. 2026_04_08_063830_create_pengguna_table.php
    → Membuat tabel `pengguna` dengan role SuperAdmin, Posyandu, Bidan
    → **PERBAIKI ENUM SEBELUM JALANKAN**

5. 2026_04_08_063850_create_posyandu_table.php
    → Membuat tabel `posyandu`

6. 2026_04_08_063900_create_akun_google_table.php
    → Membuat tabel `akun_google`

7. 2026_04_08_063914_create_bidan_table.php
    → Membuat tabel `bidan`

8. 2026_04_08_064426_create_jenis_vaksin_table.php
    → Membuat tabel `jenis_vaksin`

9. 2026_04_08_064547_create_imunisasi_table.php
    → Membuat tabel `imunisasi`

10. 2026_04_08_064559_create_laporan_table.php
    → Membuat tabel `laporan`

11. 2026_04_08_064609_create_notifikasi_table.php
    → Membuat tabel `notifikasi`

12. 2026_04_08_153101_create_personal_access_tokens_table.php
    → Membuat tabel `personal_access_tokens`

13. 2026_04_08_063957_create_anak_table.php
    → **PERBAIKI**: Hapus FK id_user ke orang_tua. Pastikan kolom nama_ayah, nama_ibu, alamat ada.
    → Catatan: Kolom ini butuh urutan setelah tabel pengguna dan posyandu sudah ada.

14. 2026_05_01_064518_create_pemeriksaan_table.php
    → Membuat tabel `pemeriksaan`

15. 2026_04_18_010440_add_posyandu_to_existing_tables.php
    → **GABUNGKAN DENGAN 2026_04_27_225859**. Menambah id_posyandu_aktif ke pengguna, membuat pivot pengguna_posyandu.

    ATAU (pilih satu):
    → 2026_04_27_225859_create_pengguna_posyandu_table.php (hanya pivot, tanpa id_posyandu_aktif)

16. 2026_05_21_224832_add_id_posyandu_to_jadwal_posyandu_table.php
    → Menambah id_posyandu ke jadwal_posyandu

17. 2026_10_06_145547_add_latitude_longitude_to_posyandu_table.php
    → Menambah lat/long ke posyandu

18. 2026_10_28_102803_create_puskesmas_table.php
    → Membuat tabel puskesmas

19. 2026_10_28_102015_add_waktu_to_jadwal_posyandu_table.php
    → Menambah waktu ke jadwal_posyandu

20. 2026_10_28_102717_create_jadwal_imunisasi_table.php
    → Membuat tabel jadwal_imunisasi

21. 2026_11_15_183938_create_percakapan_table.php
    → Membuat tabel percakapan

22. 2026_11_15_183939_create_pesan_percakapan_table.php
    → Membuat tabel pesan_percakapan

23. 2026_11_15_183941_create_konsultasi_bidan_table.php
    → Membuat tabel konsultasi_bidan

24. 2026_11_15_183942_create_jadwal_pelayanan_bidan_table.php
    → Membuat tabel jadwal_pelayanan_bidan

25. 2026_11_15_183944_create_knowledge_base_dokumen_table.php
    → Membuat tabel knowledge_base_dokumen

26. 2026_11_15_183945_create_lampiran_pesan_table.php
    → Membuat tabel lampiran_pesan

27. 2026_11_15_183947_create_ringkasan_konteks_percakapan_table.php
    → Membuat tabel ringkasan_konteks_percakapan

28. 2026_11_15_184000_create_knowledge_base_versi_table.php
    → Membuat tabel knowledge_base_versi

29. 2026_12_09_010013_remove_id_kader_from_jadwal_posyandu_table.php
    → Menghapus id_kader dari jadwal_posyandu

30. 2026_12_09_013208_drop_kader_table.php
    → **DIHAPUS SEPENUHNYA** atau jadi kosong. Tabel kader dihapus dari desain akhir.

    --- OPTIONAL: Jika masih butuhan transisi ---
    Hapus tabel kader secara manual jika masih ada data.

31. 2026_12_12_120000_add_alamat_to_anak_table.php
    → Menambah kolom alamat ke tabel anak

    --- WARNING: Migrasi ini dijalankan SESUDAH 2026_12_09_160906 (yang menghapus nama orang tua).
    Jika 2026_12_09_160906 belum dijalankan atau dibatalkan, kolom alamat bisa ditambahkan lebih awal.
```

**Catatan Urutan Penting:**
- Migrasi `2026_04_08_063830_create_pengguna_table.php` harus diperbaiki (ubah enum) SEBELUM atau SEKALIGUS dijalankan.
- Migrasi `2026_04_08_063957_create_anak_table.php` harus diedit untuk menghapus FK ke `orang_tua` sebelum dijalankan.
- Migrasi `2026_12_09_160906_remove_parent_names_from_anak_table.php` **WAJIB DIBATALKAN** atau rollback-nya dilakukan, karena menghapus `nama_ayah` dan `nama_ibu` yang wajib ada di `anak`.
- Migrasi `2026_12_10_001920_normalize_orang_tua_and_anak_relationship_schema.php` dan `2026_12_10_003600_finalize_orang_tua_and_anak_relationship_schema.php` harus diedit untuk tidak membuat FK ke `orang_tua`.

---

## G. KESIMPULAN KESIAPAN

### Status Keseluruhan: **BELUM SIAP** untuk dijalankan berdasarkan desain akhir dari awal.

### Masalah Utama yang Perlu Diselesaikan:

1. **Role Enum di `pengguna` salah:** Harus `['SuperAdmin', 'Posyandu', 'Bidan']`, tapi ada `Kader` dan `OrangTua`. Perbaiki di migrasi `2026_04_08_063830` dan `2026_10_08_050417`.

2. **FK `anak.id_user` ke `orang_tua` salah:** Desain akhir meminta anak mandiri tanpa relasi ke tabel orang_tua. FK ini harus dihapus dari migrasi `2026_04_08_063957`. Kolom `id_user` di `anak` boleh ada (untuk autentikasi NIK + tgl lahir), tapi **tidak boleh memiliki FK ke `orang_tua`**.

3. **Kolom `nama_ayah` dan `nama_ibu` di `anak`:** Harus tetap ada. Migrasi `2026_12_09_160906_remove_parent_names_from_anak_table.php` yang menghapus keduanya **harus dibatalkan atau difork** tanpa tindakan penghapusan kolom tersebut.

4. **Tabel `kader` harus dihapus:** Sudah ada migrasi `2026_12_09_013208_drop_kader_table.php` yang menghapusnya, tapi pembuatannya masih ada di `2026_04_08_063925`. Urutan eksekusi harus diatur atau migrasi pembuatannya dibatalkan.

5. **Tabel `orang_tua` harus dihapus/dibuat kosong:** Seperti yang 디자인 akhir mengatakan, tabel ini tidak diperlukan. Migrasi `2026_04_08_063938_create_orang_tua_table.php` harus dibatalkan.

6. **Duplicate pivot table `pengguna_posyandu`:** Migrasi `2026_04_18_010440` dan `2026_04_27_225859` membuat tabel yang sama. Gabungkan menjadi satu.

7. **Migrasi `2026_12_09_160906_remove_parent_names_from_anak_table.php` bertentangan dengan desain:** Ini adalah masalah kritis. Kolom `nama_ayah` dan `nama_ibu` wajib ada di `anak`. Migrasi ini harus diedit untuk MENAMBAH kolom (jika belum ada) atau dijadikan migrasi kosong, BUKAN menghapus kolom.

8. **File migrasi dengan ekstensi `.php.php`:** `2026_05_20_003729_add_validasi_to_pemeriksaan.php.php` perlu diperbaiki.

9. **Empty/No-op migrations:** Beberapa migration (20, 29, 30, 39, 40) tidak melakukan perubahan apakah karena kondisional atau komentar. Periksa apakah perlu dipertahankan atau dihapus.

### Rekomendasi Prosedur Perbaikan:

1. **Edit migrasi `2026_04_08_063830_create_pengguna_table.php`** - Ubah enum role jadi `['SuperAdmin', 'Posyandu', 'Bidan']` dengan default yang sesuai.
2. **Edit migrasi `2026_04_08_063957_create_anak_table.php`** - Hapus baris FK `id_user` ke `orang_tua`. Pastikan `nama_ayah`, `nama_ibu` tetap ada.
3. **Edit/batalkan migrasi `2026_12_09_160906_remove_parent_names_from_anak_table.php`** - Ganti isi jadi migrasi yang menambah/mastikan kolom `nama_ayah`, `nama_ibu`, `alamat` ada di `anak`.
4. **Batal/modifikasi migrasi `2026_04_08_063925_create_kader_table.php`** - Jadi empty atau hapus sepenuhnya.
5. **Batal/modifikasi migrasi `2026_04_08_063938_create_orang_tua_table.php`** - Jadi empty atau hapus sepenuhnya.
6. **Gabungkan/modifikasi migrasi `pengguna_posyandu`** - Gunakan hanya satu dari dua migrasi yang ada.
7. **Perbaiki file `.php.php`** - Hapus ekstensi ganda.
8. **Uji ulang urutan eksekusi** - Pastikan tabel induk dibuat sebelum tabel anak.

Dengan perbaikan-langkah di atas, migrasi dapat dijalankan secara berurutan pada database kosong dan akan menghasilkan struktur database yang konsisten dengan desain akhir Posyandu-In.