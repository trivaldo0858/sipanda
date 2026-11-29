# Posyandu-In (SIPANDA)

Posyandu-In adalah aplikasi monolith Laravel 12 untuk pemantauan kesehatan anak dan kegiatan Posyandu di Kabupaten Indramayu. Aplikasi ini menyediakan portal web berbasis Blade untuk Super Admin, Bidan, Posyandu, dan Orang Tua, serta REST API (`/api/v1`) berbasis Sanctum.

## Fitur Utama

- **Super Admin**: pengelolaan Posyandu, akun Bidan, peta sebaran, dan **jadwal pelayanan Bidan** untuk Live Chat.
- **Posyandu**: pengelolaan data anak, pemeriksaan, jadwal Posyandu, dan laporan.
- **Bidan**: data balita, riwayat pemeriksaan, dan **Live Chat konsultasi** dengan Orang Tua.
- **Orang Tua**: dashboard anak (pemeriksaan, pertumbuhan, imunisasi, jadwal) dan **Asisten Posyandu-In (Chatbot AI + Live Chat Bidan)**.

## Chatbot AI & Live Chat Bidan

### Chatbot AI (Orang Tua)
- Tersedia 24 jam melalui ikon chat mengambang di dashboard Orang Tua (satu ruang percakapan utama).
- Topik: Informasi Posyandu, Pertumbuhan dan perkembangan anak, Stunting, Imunisasi, Gizi dan MPASI, Panduan penggunaan aplikasi Posyandu-In.
- Salam awal: "Halo, Ayah/Bunda. Ada yang bisa saya bantu?" dengan pertanyaan cepat.
- Menolak pertanyaan di luar topik, tidak memberi diagnosis/resep, menampilkan sumber rujukan (detail dapat dibuka), dan menawarkan Live Chat bila perlu penilaian medis.
- Riwayat dapat dicari berdasarkan kata kunci; notifikasi titik saat ada pesan/jawaban baru ketika panel tertutup.

### Arsitektur AI Hybrid (routing backend)
- **Gemini API**: pertanyaan edukasi umum (tanpa data kesehatan pribadi anak).
- **Ollama**: pertanyaan yang membutuhkan data anak (pemeriksaan/pertumbuhan/prediksi).
- **Fallback lokal**: jika Ollama tidak tersedia, sistem **tidak** mengirim data kesehatan anak ke Gemini dan menjawab dari basis pengetahuan lokal + template keterbatasan, serta menawarkan Live Chat.
- Jika klasifikasi meragukan, sistem memprioritaskan jalur lokal.
- API key hanya di backend (`.env`), tidak pernah diekspos ke frontend.

### Knowledge Base Lokal
- Enam topik dengan salinan lokal tersimpan di database (`knowledge_base_versi`, `knowledge_base_dokumen`).
- Sumber rujukan terverifikasi: Kementerian Kesehatan RI (termasuk Buku KIA), WHO, dan IDAI (judul, institusi, tanggal publikasi jika tersedia, URL).
- Sinkronisasi otomatis setiap 24 jam; riwayat versi disimpan; jika sinkronisasi gagal versi aktif sebelumnya dipertahankan dan digunakan saat offline.
- Perintah manual: `php artisan knowledge-base:sync`.

### Live Chat Bidan
- Tombol **Hubungi Bidan** aktif hanya saat jadwal pelayanan Bidan (zona waktu **Asia/Jakarta**); di luar jam ditampilkan jadwal pelayanan berikutnya.
- Satu konsultasi aktif per Orang Tua. Status: Menunggu Bidan, Sedang Dilayani, Selesai, Dibatalkan.
- Bidan harus menerima konsultasi; jika tidak diterima dalam **15 menit** sistem membatalkan otomatis.
- Orang Tua dapat membatalkan saat menunggu; setelah diterima konsultasi dapat diakhiri (Orang Tua dengan konfirmasi, Bidan langsung). Auto-close jika tidak ada aktivitas selama **12 jam**.
- Pengajuan baru hanya setelah konsultasi sebelumnya selesai. Setelah selesai, pesan baru ke Bidan pada sesi tersebut tidak tersedia, namun chatbot AI dapat dilanjutkan di ruang yang sama.
- Bidan hanya mengakses konsultasi yang sedang ditangani (tidak dapat membuka konsultasi lama). Orang Tua dapat melihat/mencari riwayat selama masa simpan.
- Orang Tua dapat mengirim foto (JPG/JPEG/PNG, maks 5 MB) saat konsultasi; disimpan di **private storage** dan diakses via endpoint berotorisasi. Bidan dapat melihat foto di ruang konsultasi tetapi tidak dapat mengunduhnya. Bidan hanya mengirim teks.
- Halaman konsultasi Bidan menampilkan: nama anak, ringkasan pemeriksaan terakhir (BB, TB, LK, tanggal), tombol riwayat pemeriksaan lengkap, dan kategori prediksi stunting terbaru (atau "Belum tersedia") dengan catatan bukan diagnosis.

### Jadwal Pelayanan Bidan
- **Wajib diisi Super Admin saat registrasi Bidan** dan dapat diubah melalui menu **Jadwal Pelayanan Bidan**.
- Rutin mingguan per Bidan/Posyandu (hari, jam mulai, jam selesai). Setiap Posyandu memiliki satu Bidan pendamping.

### Notifikasi
- **Bidan**: notifikasi dashboard dan adapter WhatsApp (Fonnte/Wablas) — siap dikonfigurasi via `.env` (pengiriman aktual memerlukan API key/akun).
- **Orang Tua**: notifikasi/pembaruan pesan baru melalui dashboard chat (polling/notifikasi titik).

### Retensi & Penghapusan
- Jika tidak ada aktivitas selama **30 hari**, seluruh percakapan (pesan, ringkasan konteks, metadata konsultasi, lampiran/foto fisik di private storage) dihapus otomatis oleh scheduler. Data pemeriksaan kesehatan anak **tidak** dihapus.
- Perintah manual: `php artisan chatbot:maintenance`.

## Teknologi

- PHP 8.2+ / Laravel 12, MariaDB/MySQL (produksi) & SQLite in-memory (testing)
- Blade + Tailwind CSS (CDN pada sebagian besar portal, Vite pada layout tertentu)
- Python (pipeline ML terpisah di `ml/`)

## Instalasi & Menjalankan Aplikasi

```bash
composer setup
```

Atau manual:

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
npm install
npm run build
```

Jalankan server:

```bash
php artisan serve
# atau
composer dev
```

### Migrasi & Seeder
```bash
php artisan migrate
php artisan db:seed
# opsional, untuk analisis antropometri WHO:
php artisan db:seed --class=ReferensiAntropometriWhoSeeder
```

Akun demo (dari `DatabaseSeeder`): `superadmin`/`admin123`, `posyandu_mawar`/`kader123`, `bidan_sari`/`password123`.

## Konfigurasi `.env` (Chatbot/AI/Notifikasi)

```env
# Chatbot AI (hybrid)
AI_PROVIDER_MODE=hybrid
GEMINI_API_KEY=
GEMINI_MODEL=gemini-1.5-flash
OLLAMA_BASE_URL=http://127.0.0.1:11434
OLLAMA_MODEL=llama3.1

# WhatsApp adapter (opsional, fonnte|wablas)
WHATSAPP_PROVIDER=
WHATSAPP_API_KEY=
WHATSAPP_BASE_URL=
```

- Model AI dapat diganti melalui `.env` tanpa perubahan kode.
- Tanpa `GEMINI_API_KEY`/Ollama, chatbot tetap berjalan dengan fallback basis pengetahuan lokal (terutama untuk pertanyaan data anak, sistem tidak pernah mengirim data anak ke Gemini).
- WhatsApp: atur provider + API key + nomor Bidan agar notifikasi WA aktif; tanpa konfigurasi, notifikasi WA dilewati (notifikasi dashboard tetap berfungsi).

## Queue & Scheduler

Beberapa proses (sinkronisasi knowledge base, pemeliharaan/retensi, dan pekerjaan antrian lain bila diaktifkan) dijalankan melalui scheduler/queue.

```bash
# worker antrian (QUEUE_CONNECTION=database secara default)
php artisan queue:work

# jalankan scheduler (development)
php artisan schedule:work
# atau daftarkan cron (production):
# * * * * * cd /path-to-app && php artisan schedule:run >> /dev/null 2>&1
```

Jadwal otomatis:
- `knowledge-base:sync` — harian 02:00 (sinkronisasi KB, pertahankan versi lama jika gagal)
- `chatbot:maintenance` — tiap 5 menit (auto-cancel 15 menit, auto-close 12 jam, retensi 30 hari)

## Pengujian

```bash
php artisan test
# atau
composer test
```

Pengujian menggunakan SQLite in-memory (tidak menyentuh database MySQL lokal). Test mencakup unit antropometri/prediksi, fitur dashboard Orang Tua, serta fitur Chatbot & Live Chat (hak akses, routing AI & keamanan data anak, fallback/KB, alur konsultasi & jadwal, upload foto, retensi, dsb.) dengan provider AI tiruan (mock).

## Catatan Keamanan & Batasan

- Data kesehatan pribadi anak tidak dikirim ke Gemini; endpoint AI dan chat memiliki rate limiting.
- Lampiran chat disimpan privat dan hanya dapat diakses oleh pemilik (Orang Tua sesi terkait) atau Bidan yang sedang menangani konsultasi aktif; Bidan tidak memiliki akses unduh.
- Super Admin tidak memiliki endpoint untuk membaca isi percakapan.
- Prediksi stunting adalah informasi pendukung, bukan diagnosis medis.

## Struktur Terkait Fitur Chat

- Migrasi: `database/migrations/*percakapan*`, `*pesan_percakapan*`, `*konsultasi_bidan*`, `*jadwal_pelayanan_bidan*`, `*knowledge_base*`, `*lampiran_pesan*`, `*ringkasan_konteks_percakapan*`
- Layanan: `app/Services/Chatbot/*`
- Controller: `app/Http/Controllers/Web/Chat/*`, `app/Http/Controllers/Web/Bidan/KonsultasiController.php`, `app/Http/Controllers/Web/SuperAdmin/JadwalPelayananBidanController.php`
- Konfigurasi: `config/chatbot.php`
- Perintah: `chatbot:maintenance`, `knowledge-base:sync`
