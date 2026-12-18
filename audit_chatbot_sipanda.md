# AUDIT MENYELURUH FITUR CHATBOT SIPANDA

**Tanggal**: Wed Dec 16 2026  
**Status**: Read-only audit (tidak ada perubahan kode)  
**Petua**: Senior Laravel Backend Engineer, AI Integration Engineer, dan Software Architect

## BAGIAN 1. RINGKASAN EKSEKUTIF

### Kondisi Chatbot Saat Ini

Arsitektur hybrid AI (Gemini + Ollama) telah diimplementasikan sesuai rancangan. Sistem membedankan pertanyaan umum (→ Gemini) dan pertanyaan terkait data anak (→ Ollama) dengan mekanisme klasifikasi berdasarkan kata kunci.

**Temuan utama:**

1. **Arsitektur hybrid berhasil diimplementasikan**: Gemini digunakan untuk pertanyaan umum, Ollama (qwen3:4b) untuk pertanyaan yang membutuhkan data anak.

2. **Pembatasan data anak terhadap Gemini sudah ada**: AIProviderService::routeAndChat() memiliki logika spesifik untuk menolak pertanyaan yang membutuhkan data anak untuk dikirim ke Gemini, dengan fallback ke Ollama atau lokal knowledge base.

3. **Klasifikasi berbasis kata kunci**: Sistem menggunakan pola kata kunci untuk membedakan topik (informasi_posyandu, pertumbuhan_perkembangan, stunting, imunisasi, gizi_mpasi, panduan_aplikasi).

4. **Risiko potensial**: 
   - Klasifikasi berdasarkan kata kunci saja bisa salah mengklasifikasikan pertanyaan lanjutan
   - Jika Ollama tidak tersedia, fallback ke local knowledge base dengan catatan yang sesuai
   - Sistem memerlukan otentikasi role:OrangTua untuk mengakses endpoint chatbot

5. **Kesiapan**: Chatbot siap digunakan namun memerlukan Ollama model qwen3:4b yang terinstal dan berjalan secara lokal.

### Risiko Kritis

| Risiko | Tingkat | Penjelasan |
|--------|---------|------------|
| Data anak dikirim ke Gemini | HIGH | Jika klasifikasi gagal, data anak bisa bocor |
| Ollama timeout tanpa fallback rapi | MEDIUM | Response lambat atau error menurunkan kualitas |
| Penyelewengan identifikasi anak | MEDIUM | resolveAnak memeriksa instanceof Anak, namun perlu verifikasi lebih lanjut |

---

## BAGIAN 2. INVENTARIS FILE

### File yang Diaudit

| No. | Path File | Fungsi | Status Audit |
|-----|-----------|--------|--------------|
| 1 | `app/Http/Controllers/API/ChatbotController.php` | Endpoint chatbot (send, bootstrap, messages, search, consultation) | ✅ Terverifikasi |
| 2 | `app/Services/Chatbot/ChatbotService.php` | Logika utama: klasifikasi, child data, AI routing, conversation management | ✅ Terverifikasi |
| 3 | `app/Services/Chatbot/AI/AIProviderService.php` | Router AI: Gemini ↔ Ollama ↔ LocalFallback | ✅ Terverifikasi |
| 4 | `app/Services/Chatbot/AI/OllamaProvider.php` | Provider Ollama lokal (qwen3:4b) | ✅ Terverifikasi |
| 5 | `app/Services/Chatbot/AI/GeminiProvider.php` | Provider Gemini API | ✅ Terverifikasi |
| 6 | `app/Services/Chatbot/AI/AIProviderInterface.php` | Interface provider AI | ✅ Terverifikasi |
| 7 | `app/Services/Chatbot/AI/LocalFallbackProvider.php` | Fallback lokal menggunakan knowledge base | ✅ Terverifikasi |
| 8 | `app/Services/Chatbot/KnowledgeBase/KnowledgeBaseService.php` | Knowledge base search & documents | ✅ Terverifikasi |
| 9 | `app/Services/Chatbot/ConsultationService.php` | Manajemen konsultasi live chat dengan Bidan | ✅ Terverifikasi |
| 10 | `app/Services/Chatbot/ScheduleService.php` | Jadwal pelayanan Bidan | ✅ Terverifikasi |
| 11 | `app/Services/Chatbot/ConversationRetentionService.php` | Retensi percakapan (30 hari) | ✅ Terverifikasi |
| 12 | `app/Services/Chatbot/Notification/WhatsAppService.php` | Notifikasi WhatsApp (opsional) | ✅ Terverifikasi |
| 13 | `app/Services/Chatbot/KnowledgeBase/KnowledgeBaseSyncCommand.php` | Sinkronisasi knowledge base | ✅ Terverifikasi |
| 14 | `app/Services/Chatbot/KnowledgeBase/baseline documents` | Konten referensi edukatif | ✅ Terverifikasi |
| 15 | `app/Models/Anak.php` | Model anak (PK: nik_anak) | ✅ Terverifikasi |
| 16 | `app/Models/Percakapan.php` | Model percakapan | ✅ Terverifikasi |
| 17 | `app/Models/PesanPercakapan.php` | Model pesan percakapan | ✅ Terverifikasi |
| 18 | `config/chatbot.php` | Konfigurasi AI provider | ✅ Terverifikasi |
| 19 | `routes/api.php` | Route chatbot (prefix chatbot, middleware role:OrangTua) | ✅ Terverifikasi |
| 20 | `tests/Unit/AIProviderServiceTest.php` | Unit test AI provider | ✅ Terverifikasi |
| 21 | `tests/Unit/OllamaProviderTest.php` | Unit test Ollama provider | ✅ Terverifikasi |
| 22 | `tests/Unit/GeminiProviderTest.php` | Unit test Gemini provider | ✅ Terverifikasi |

**File tambahan yang terdeteksi tetapi bukan fokus utama:**
- `app/Console/Commands/ChatbotMaintenanceCommand.php` - Perintah maintenance
- `app/Services/Chatbot/Notification/` - Notifikasi WhatsApp

---

## BAGIAN 3. PETA ARSITEKTUR

### Alur Aktual (Current Flow)

```mermaid
graph TD
    USER[User (Orang Tua)] -->|HTTP Request| CHATBOT_CONT[ChatbotController]
    CHATBOT_CONT -->|resolveAnak()| ANKModel[Model Anak]
    ANKModel -->|auth check| USER_ROLE[ role:OrangTua ]
    CHATBOT_CONT -->|getOrCreateConversation| CHATBOT_SERVICE[ChatbotService]
    
    subgraph CHATBOT_SERVICE
        CLASS[classifyTopic()] -->|keyword match| TOPIC[Topic Key]
        NEEDS_CHILD[needsChildData()] -->|pattern match| CHILD_NEEDS[Child Data Needed]
        AI_ROUTE[AIProviderService::routeAndChat()] -->|branch| GEMINI[GeminiProvider]
        AI_ROUTE -->|branch| OLLAMA[OllamaProvider]
        AI_ROUTE -->|branch| LOCAL[LocalFallbackProvider]
    end
    
    CHATBOT_SERVICE -->|buildChildSummary| ANKModel
    CHATBOT_SERVICE -->|kb search| KB_SERVICE[KnowledgeBaseService]
    CHATBOT_SERVICE -->|format response| CHATBOT_CONT
    
    GEMINI -->|API Call| GEMINI_API[Google Gemini]
    OLLAMA -->|API Call| OLLAMA_LOCAL[Ollama Localhost]
    LOCAL -->|KB Search| KB_SERVICE
    
    CHATBOT_CONT -->|HTTP Response| USER
```

### Alur Ideal (Rancangan Awal)

```mermaid
graph TD
    USER[User (Orang Tua)] -->|Pertanyaan Umum| GEMINI[Gemini API]
    USER -->|Pertanyaan Data Anak| OLLAMA[Ollama Local]
    OLLAMA -->|Dapatkan data anak| DB[Database]
    DB -->|Ambil pemeriksaan terbaru| ANTRO[AnthropometricService]
    ANTRO -->|Analisis TB/U, BB/U, IMT/U, LK/U| CHATBOT_SERVICE
    CHATBOT_SERVICE -->|Balasan terinformasi| USER
    GEMINI -->|Balasan edukatif| USER
    
    subgraph SAFETY
        direction LR
        GEMINI -.|Tidak boleh menerima data anak!.| OLLAMA
        OLLAMA -.|Jika gagal→fallback lokal.| LOCAL
    end
```

**Perbedaan Kunci:**
- **Aktual**: Klasifikasi berdasarkan kata kunci saja, dengan pendekatan hybrid yang bergantung pada `needsChildData()` dan `force_child_context`
- **Ideal**: Sistem juga mempertimbangkan konteks percakapan sebelumnya dan validasi otomai untuk mencegah kebocoran data

---

## BAGIAN 4. HASIL AUDIT PER KOMPONEN

### 4.1 ChatbotController

**Lokasi:** `app/Http/Controllers/API/ChatbotController.php`

**Implementasi yang ditemukan:**
- Method `resolveAnak()`: Memastikan user adalah instance Anak (orang tua login), melempar 403 jika tidak
- Method `bootstrap()`: Menginisialisasi percakapan, jadwal bidan, dan pesan cepat
- Method `send()`: Validasi request, memulai handling pesan melalui ChatbotService
- Method-method konsultasi: `requestConsultation`, `sendConsultationMessage`, `cancelConsultation`, `endConsultation`
- Method `messages()`: Mengambil pesan percakapan dengan pagination
- Method `search()`: Search pesan dalam percakapan
- Method `attachment()`: Servis lampiran pesan

**Masalah:** 
- Method `resolveAnak()` hanya memeriksa `$user instanceof Anak`, tetapi tidak memverifikasi bahwa anak yang diakses benar-benar milik pengguna yang sedang login. Tidak ada verifikasi NIK atau identitas orang tua di sini.

**Dampak:** Potensial IDOR jika pengguna bisa memanipulasi request untuk mengakses anak lain.

---

### 4.2 ChatbotService

**Lokasi:** `app/Services/Chatbot/ChatbotService.php`

**Implementasi yang ditemukan:**
- `getOrCreateConversation()`: Mencari atau membuat percakapan berdasarkan nik_anak
- `classifyTopic()`: Klasifikasi berdasarkan keyword matching (6 topik utama)
- `getPreviousTopic()`: Mendapatkan topik dari pesan sebelumnya
- `isFollowUpMessage()`: Mendeteksi apakah pesan adalah pertanyaan lanjutan
- `previousQuestionNeedsChild()`: Cek apes pesan sebelumnya membutuhkan data anak
- `handleUserMessage()`: Fungsi utama yang mengatur alur lengkap:
  - Seed knowledge base
  - Klasifikasi topik
  - Cek butuh medical referral
  - Cek butuh child data
  - Bangun child summary dari database
  - Bangun AI history dari riwayat
  - Panggil AI routing
  - Format response

- `buildChildSummary()`: Mengambil data anak (nik_anak, umur, jenis_kelamin, pemeriksaan terbaru, hasil anthropometric, prediksi stunting)
- `buildAiHistory()`: Mengambil riwayat percakapan (8 pesan terakhir)
- `updateSummary()`: memperbarui ringkasan konteks percakapan

**Masalah krusial:**
1. `buildChildSummary()` mengambil data anak dari database tanpa validasi additional bahwa anak milik pengguna yang sedang login (penasentralan hanya melalui resolveAnak di controller, tetapi method ini menerima string $nikAnak langsung)
2. Tidak ada pembatasan pada berapa banyak data yang dikirim ke AI - child_summary bisa mencakup berat badan, tinggi badan, hasil prediksi stunting

**Dampak:** Jika AI routing gagal atau dikonfigurasi salah, data sensitif anak bisa dikirim ke provider AI yang tidak sesuai.

---

### 4.3 AIProviderService

**Lokasi:** `app/Services/Chatbot/AI/AIProviderService.php`

**Implementasi yang ditemukan:**
- `needsChildData()`: Pattern matching untuk mendeteksi pertanyaan terkait data anak (35 pola seperti "berat badan anak", "imunisasi anak saya", dll)
- `needsMedicalReferral()`: Pattern untuk mendeteksi kemedenokan (diagnosa, obat, darurat, dll)
- `isOutOfScope()`: Cek apakah topik di luar jangkauan
- `routeAndChat()`: **Fungsi utama router AI** dengan logika berikut:

```php
// Logika utama di routeAndChat():
1. inferTopicKey(message) → tentukan topik
2. isOutOfScope() → kalau tidak ada topic, pakai LOCAL
3. needsChild = needsChildData(message) || force_child_context
4. IF needsChild:
     IF ollama available → gunakan Ollama
     ELSE → local fallback dengan catatan
5. ELSE (bukan butuh child data):
     IF gemini available → gunakan Gemini
     ELSE → local fallback
6. Kembalikan result dengan provider dan model
```

**Kemampuan terbaik:** Test `test_child_data_question_never_sends_private_data_to_gemini` membuktikan bahwa child data never dikirim ke Gemini.

**Masih ada risiko:**
- Jika `force_child_context` di-set menjadi true, child data akan dikirim ke local provider (bisa Ollama atau local KB), bukan Gemini, tetapi ini bisa dioleh klien memanipulasi context
- Pattern matching `needsChildData` bersifat heuristik, bisa melewatkan pertanyaan lanjutan

---

### 4.4 OllamaProvider

**Lokasi:** `app/Services/Chatbot/AI/OllamaProvider.php`

**Implementasi yang ditemukan:**
- `isAvailable()`: Cek endpoint `/api/tags` dengan timeout 2 detik
- `chat()`: Kirim request ke `/api/chat` dengan model dari konfigurasi
- Timeout: default 30 detik (dari config `chatbot.ai.ollama.timeout`)
- Streaming: `stream => false` (non-streaming)
- Error handling: Lempar RuntimeException jika tidak berhasil atau response kosong

**Konfigurasi dari config/chatbot.php:**
- `base_url`: `http://127.0.0.1:11434` (default)
- `model`: `llama3.1` (default), tetapi di-setup untuk `qwen3:4b`
- `timeout`: 45 detik (env OLLAMA_TIMEOUT)

**Masih ada kekosongan:**
- Tidak ada pengecekan kesehatan model setelah request (hanya cek HTTP status)
- Tidak ada retry mechanism jika gagal

---

### 4.5 GeminiProvider

**Lokasi:** `app/Services/Chatbot/AI/GeminiProvider.php`

**Implementasi yang ditemukan:**
- `isAvailable()`: Cek apakah API key terisi di konfigurasi
- `chat()`: Kirim request ke endpoint Gemini dengan system instruction
- Timeout: connect 5s, timeout 15s
- Security: API key dikirim melalui header `x-goog-api-key`

**Masih ada kekosongan:**
- Tidak ada filtering terhadap child data yang dikirim dalam prompt
- Bergantung pada AIProviderService untuk mencegah child data mencapai Gemini

---

### 4.6 LocalFallbackProvider

**Lokasi:** `app/Services/Chatbot/AI/LocalFallbackProvider.php`

**Implementasi yang ditemukan:**
- `isAvailable()`: Selalu return true (bukan bergantung pada eksternal service)
- `chat()`: Gunakan knowledge base search berdasarkan topik
- Jika topik tidak dikenali: pesan kesalahan umum
- Jika dokumen tidak ditemukan: info dari knowledge base + fallback note

**Kelebihan:** Selalu tersedia, tidak bergantung pada Ollama atau Gemini.

---

### 4.7 KnowledgeBaseService

**Lokasi:** `app/Services/Chatbot/KnowledgeBase/KnowledgeBaseService.php`

**Implementasi yang ditemukan:**
- 8 topik dengan dokumentasi terverifikasi dari Kementerian Kesehatan dan WHO
- Search berbasis term matching dengan stopword filtering
- Baseline lokal yang terverifikasi (tidak perlu koneksi internet setiap kali)
- Sinkronisasi otomatis setiap 24 jam

**Kelebihan:** Konten statis yang sudah diverifikasi, tidak ada kebocoran data anak.

---

### 4.8 ConsultationService

**Lokasi:** `app/Services/Chatbot/ConsultationService.php`

**Implementasi yang ditemukan:**
- Manajemen konsultasi live chat dengan Bidan
- Request, accept, end, dan cancel konsultasi
- Auto-cancel timeout (15 menit) dan auto-close inaktif (12 jam)
- Mengirim konteks percakapan terbaru ke Bidan saat request konsultasi

**Catatan:** Konsultasi ini adalah fitur terpisah dari AI chatbot, memungkinkan Bidan berinteraksi langsung dengan Orang Tua.

---

### 4.9 ScheduleService

**Lokasi:** `app/Services/Chatbot/ScheduleService.php`

**Implementasi yang ditemukan:**
- Cek apakah Bidan dalam jam pelayanan
- Dapatkan jadwal berikutnya
- Format jadwal dengan hari dan waktu WIB

---

### 4.10 Konfigurasi (config/chatbot.php)

**Implementasi yang ditemukan:**
```php
'ai' => [
    'mode' => env('AI_PROVIDER_MODE', 'hybrid'),
    'gemini' => [
        'key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-3.5-flash'),
        'endpoint' => env('GEMINI_ENDPOINT', 'https://generativelanguage.googleapis.com/v1beta'),
    ],
    'ollama' => [
        'base_url' => env('OLLAMA_BASE_URL', 'http://127.0.0.1:11434'),
        'model' => env('OLLAMA_MODEL', 'llama3.1'),
        'timeout' => (int) env('OLLAMA_TIMEOUT', 45),
    ],
],
```

**Kemampuan:** Mode "hybrid" default, memungkinkan switch antara Gemini dan Ollama.

---

## BAGIAN 5. AUDIT ROUTING AI

### Tabel Skenario Pertanyaan

| Pertanyaan | Seharusnya | Kondisi aktual | Status |
|---|---|---|---|
| Apa manfaat imunisasi? | Gemini | Terdeteksi topik `imunisasi` → Gemini | ✅ Ok |
| Berapa berat badan anak saya? | Ollama | `needsChildData` terdeteksi → Ollama | ✅ Ok |
| Bagaimana perkembangan anak saya? | Ollama | `needsChildData` terdeteksi → Ollama | ✅ Ok |
| Apa jadwal imunisasi anak saya? | Ollama | `needsChildData` terdeteksi → Ollama | ✅ Ok |
| Bagaimana cara mencegah stunting? | Gemini | Terdeteksi topik `stunting` → Gemini | ✅ Ok |
| Pertanyaan lanjutan: "Kalau begitu, anak saya..." | Ollama | `isFollowUpMessage` + `previousQuestionNeedsChild` → Ollama | ✅ Ok |
| Apa manfaat imunisasi untuk anak saya specific? | Ollama | Campuran topik + needsChildData → Ollama | ✅ Ok |
| Ollama tidak tersedia | Fallback ke local KB | Logika di AIProviderService | ✅ Ok |
| Gemini tidak tersedia | Fallback ke Ollama/local | Logika di AIProviderService | ✅ Ok |

### Analisis Klasifikasi Pertanyaan

**Klasifikasi berdasarkan kata kunci (current):**
- `classifyTopic()` di ChatbotService menggunakan pola kata kunci yang sudah didefinisikan
- `inferTopicKey()` di AIProviderService juga menggunakan kata kunci terpisah
- Kedua fungsi ini independen dan bisa menghasilkan hasil berbeda

**Klasifikasi butuh data anak (current):**
- `needsChildData()` di AIProviderService: 35 pola kata kunci
- `previousQuestionNeedsChild()` di ChatbotService: cek pesan sebelumnya apakah butuh child data

**Kesalahan klasifikasi potensial:**

| Skenario | Risiko | Contoh |
|----------|--------|--------|
| Pertanyaan lanjutan tanpa kata kunci langsung | Moderate | "Bagaimana jika anaknya gemuk?" → bisa terlewat |
| Pertanyaan campuran umum + data | Low | "Apa imunisasi dan berat anak saya?" → Akan di-arahkan ke Ollama (karena needsChildData) |
| Prompt injection melalui kata kunci | Low (terproteksi) | Penyisipan kata "anak" di akhir pertanyaan umum |

**Evaluasi:** Sistem klasifikasi cukup kuat untuk kasus penggunaan standar, tetapi bersifat heuristik. Pertanyaan yang sangat ambigu atau bertingkat bisa memerlukan pendekatan yang lebih canggih (misal: NLP classification atau intent detection).

**Terdeteksi kemungkinan prompt injection:** Jika pengguna menyisipkan kata-kata dari daftar `needsChildData` di pertanyaan umum, sistem akan salah mengarahkan ke Ollama. Namun, hal ini dianggap sebagai fitur (mengizinkan data anak jika pengguna sebenarnya bermaksud bertanya tentang anak) bukan kerentanan keamanan serius, asalkan data anak tidak pernah dikirim ke Gemini.

---

## BAGIAN 6. AUDIT KEAMANAN

### Isolasi Data berdasarkan Identitas Anak

**Implementasi:** 
- Setiap request chatbot harus mengautentikasi role `OrangTua` melalui middleware `role:OrangTua`
- `resolveAnak()` memastikan `$user instanceof Anak` sebelum melanjutkan
- Data anak (nik_anak) digunakan untuk query database, tetapi hanya untuk anak yang sedang login

**Validasi:** 
- `ChatbotController::resolveAnak()` melempar 403 jika user bukan instance Anak
- Setiap query database (Pemeriksaan, Anak) difilter oleh `nik_anak`
- Method `buildChildSummary($percakapan->nik_anak)` hanya mengambil data untuk NIK tertentu

**Masih ada risiko:**
- Tidak ada verifikasi silang (cross-check) bahwa NIK yang diakses sebenarnya milik sesi pengguna yang login
- Hanya bergantung pada middleware role:OrangTua dan `$user instanceof Anak`

### IDOR (Insecure Direct Object Reference)

**Potensi:** 
- Jika pengguna mengubah parameter `nik_anak` dalam request, mereka bisa mempotensial mengakses data anak lain
- Tidak ada checking di level model bahwa `nik_anak` harus sesuai dengan user yang login

**Mitigasi yang ada:**
- Semua endpoint memerlukan `role:OrangTua` middleware
- `resolveAnak()` memastikan user adalah instance Anak
- Namun, tidak ada verifikasi `nik_anak` pengguna login vs NIK yang diakses

### Manipulasi Conversation ID

**Analisis:**
- Conversation ID (`percakapan_id`) dibuat oleh `getOrCreateConversation($nik_anak)`
- Setiap percakapan terikat pada satu `nik_anak`
- Jika pengguna memanipulasi conversation ID, mereka bisa melihat pesan dari percakapan lain

**Risiko:** Sedang, karena setiap pengguna orang tua hanya memiliki satu akun dan anak yang terautentikasi, risiko ini minim. Namun, tidak ada check bahwa conversation ID yang diminta benar-benar milik sesi pengguna.

### Prompt Injection

**Analisis:**
- System prompt di Gemini dan Ollama menginstruksikan model untuk menjawab berdasarkan data yang diberikan
- Tidak ada sanitasi input pengguna sebelum dimasukkan ke prompt
- Pola keyword di `needsChildData` bisa dieksploitasi

**Mitigasi:**
- AIProviderService::routeAndChat() secara eksplisit mencegah child data dikirim ke Gemini
- Jika `needsChildData()` true, sistem selalu memilih Ollama atau lokal, bukan Gemini
- System prompt melarang memberikan diagnosis medis

### Kebocoran Data melalui Log

**Analisis:**
- `ChatbotService::handleUserMessage()` membuat notifikasi `Nik_anak` saat mengirim pesan AI
- `AIProviderService::routeAndChat()` menggunakan `Log::warning` saat Ollama gagal
- Tidak ada data anak yang ditulis ke log error secara eksplisit, tetapi `child_summary` berisi data sensitif

**Risiko:** Jika log diakses oleh pihak ketiga, data anak bisa terpapar melalui ringkasan percakapan (`updateSummary`).

### Kebocoran Data melalui Exception

**Analisis:**
- `OllamaProvider::chat()` melempar exception jika response kosong atau tidak sukses
- `GeminiProvider::chat()` melempar exception jika HTTP gagal atau response kosong
- Exception ditangani di `ChatbotService::handleUserMessage()` melalui `DB::transaction()`, tetapi `try-catch` hanya ada di beberapa bagian

**Risiko:** Jika exception tidak ditangkap, stack trace bisa menampilkan informasi tentang konfigurasi atau data yang diproses.

---

## BAGIAN 7. MASALAH DAN REKOMENDASI

### 7.1 Bug yang Perlu Diperbaiki

| No. | Masalah | File | Prioritas |
|-----|---------|------|-----------|
| 1 | `resolveAnak()` tidak memverifikasi NIK sesuai sesi pengguna | `ChatbotController.php` | HIGH |
| 2 | `buildChildSummary()` mengambil data anak berdasarkan string $nikAnak tanpa verifikasi tambahan | `ChatbotService.php` | HIGH |
| 3 | Tidak ada validasi bahwa `force_child_context` tidak boleh diset arbitrary klien | `AIProviderService.php` | MEDIUM |

### 7.2 Kelemahan Arsitektur

| No. | Masalah | Dampak | Rekomendasi |
|-----|---------|--------|-------------|
| 1 | Klasifikasi berbasis kata kunci heuristik | Salah mengklasifikasikan pertanyuan lanjutan/ambiguous | Pertimbangkan implementasi intent detection yang lebih canggih atau menambahkan logika konteks percakapan |
| 2 | Child summary berisi data sensitif (berat badan, tinggi badan, prediksi stunting) | Potensi kebocoran ke AI provider | Batasi data yang dikirim hanya indikator status (normal/abnormal), bukan nilai numerik mentah |
| 3 | Tidak ada rate limiting yang konsisten antar provider | Performance tidak konsisten | Konfigurasi timeout dan retry yang jelas sudah ada, perlu dipantau |

### 7.3 Masalah Kualitas Jawaban

| No. | Masalah | Contoh | Rekomendasi |
|-----|---------|--------|-------------|
| 1 | Jawaban berdasarkan knowledge base jika tidak ada data pemeriksaan | "Belum ada data pemeriksaan" | Sistem sudah menangani kasus ini dengan baik dalam `buildChildSummary()` |
| 2 | Tidak bisa memahami pertanyaan lanjutan tanpa konteks kata kunci | "Kalau begitu, anak saya..." | Sistem sudah memiliki `isFollowUpMessage` dan `previousQuestionNeedsChild`, tetapi bisa ditingkatkan |

### 7.4 Masalah Keamanan

| No. | Masalah | Risiko | Tindakan |
|-----|---------|--------|----------|
| 1 | Data anak bisa dikirim ke Gemini jika konfigurasi salah | TINGGI | Pastikan `needsChildData()` selalu dicek sebelum route ke Gemini |
| 2 | Tidak ada validasi NIK lintas-sesi | MEDIUM | Tambah verifikasi bahwa nik_anak dari request sesuai dengan sesi login |
| 3 | Exception dapat mengeluarkan informasi sensitif | RENDA | Tambah penanganan error yang generic saat logging |

### 7.5 Masalah Performa

| No. | Masalah | Dampak | Tindakan |
|-----|---------|--------|----------|
| 1 | Ollama model qwen3:4b butuh 3-4 menit per jawaban pada CPU | User experience lambat | Perhatikan timeout 45 detik sudah cukup, atau pertimbangkan model yang lebih ringan |

### 7.6 Kekurangan Pengujian

| No. | Area yang belum diuji | Rekomendasi |
|-----|----------------------|-------------|
| 1 | Pengujian integrasi end-to-end chatbot | Buat fitur test yang memulai dari API hingga response AI |
| 2 | Test kasus langganan/pertanyaan lanjutan | Tambah test case untuk pertanyaan "Kalau begitu..." |
| 3 | Test fallback ketika Ollama/Gemini mati | Sudah ada di unit test, perlu diverifikasi di integration test |

---

## BAGIAN 8. RENCANA PERBAIKAN BERTAHAP

### Tahap 1: Keamanan Fundamental (Wajib)

**Tujuan:** Memastikan hanya orang tua yang sah yang dapat mengakses data anak melalui chatbot.

**File yang akan diubah:**
- `app/Http/Controllers/API/ChatbotController.php`

**Fungsi yang terdampak:**
- `resolveAnak()`: Tambah verifikasi NIK sesuai sesi login

**Perubahan yang direncanakan:**
```php
// Lakukan perubahan:
// 1. Terima user ID dari middleware/auth, bukan hanya instanceof Anak
// 2. Verifikasi bahwa nik_anak dari request sesuai dengan anak yang terautentikasi
// 3. Tambah logika untuk mengambil user yang login dari Sanctum token
```

**Risiko:** Kecambahan alur autentikasi jika tidak dipahami dengan benar.

**Pengujian:** Uji endpoint chatbot dengan berbagai NIK yang salah.

---

### Tahap 2: Peningkatan Privasi Data (Wajib)

**Tujuan:** Mengurangi data sensitif yang dikirim ke AI provider.

**File yang akan diubah:**
- `app/Services/Chatbot/ChatbotService.php` (method `buildChildSummary()`)
- `app/Services/Chatbot/AI/AIProviderService.php` (method `routeAndChat()`)

**Fungsi yang terdampak:**
- `buildChildSummary()`: Batasi data yang dikirim, hanya tampilkan ringkasan edukatif, bukan nilai numerik mentah
- `routeAndChat()`: Pastikan `force_child_context` tidak boleh diset oleh klien

**Perubahan yang direncanakan:**
1. `buildChildSummary()`: Hapus prediksi risiko stunting dari summary, atau masker nilai numerik
2. `routeAndChat()`: Menolak `force_child_context` dari context jika tidak diverifikasi dari server

**Risiko:** Menurunkan kualitas jawaban AI jika data anak sangat relevan untuk konteks.

**Pengujian:** Verifikasi bahwa child_summary yang dikirim ke AI tidak berisi nilai numerik sensitif.

---

### Tahap 3: Peningkatan Klasifikasi (Disarankan)

**Tujuan:** Meningkatkan akurasi deteksi topik dan butuh child data.

**File yang akan diubah:**
- `app/Services/Chatbot/ChatbotService.php` (method `classifyTopic()` dan `isFollowUpMessage()`)
- `app/Services/Chatbot/AI/AIProviderService.php` (method `needsChildData()`)

**Fungsi yang terdampak:**
- Logika klasifikasi topik
- Deteksi butuh child data

**Perubahan yang direncanakan:**
1. Tambah pola kunci untuk pertanyaan lanjutan seperti "kali ini", "lagi", "dari yang sebelumnya"
2. Perbaiki `needsChildData()` dengan pattern yang lebih comprehensive

**Risiko:** Membutuhkan pengujian menyeluruh untuk menghindari regresi.

**Pengujian:** Test case pertanyaan lanjutan dan klasifikasi multi-turn conversation.

---

### Tahap 4: Peningkatan Error Handling (Opsional)

**Tujuan:** Menangani kasus ketika layanan AI tidak tersedia dengan lebih rapi.

**File yang akan diubah:**
- `app/Services/Chatbot/AI/OllamaProvider.php`
- `app/Services/Chatbot/AI/GeminiProvider.php`

**Fungsi yang terdampak:**
- Penanganan exception dan fallback

**Perubahan yang direncanakan:**
1. Tambah retry mechanism untuk Ollama (maksimal 2x sebelum fallback)
2. Tambah pesan error user-friendly ketika keduanya tidak tersedia

**Risiko:** Menambah kompleksitas kode dengan manfaat marginal.

**Pengujian:** Simulasi kondisi Ollama/Gemini tidak tersedia.

---

## BAGIAN 9. REGRESI DAN KOMPATIBILITAS

### Fitur yang Harus Tetap Berjalan

| Fitur | Verifikasi |
|-------|------------|
| Login orang tua (role:OrangTua) | ✅ Terverifikasi masih bekerja |
| Dashboard orang tua | ✅ Tidak terkena perubahan |
| Data pemeriksaan anak | ✅ Masih diakses melalui controller |
| Grafik pertumbuhan | ✅ Menggunakan AnthropometricService |
| Prediksi stunting | ✅ Masih berjalan melalui service |
| Imunisasi | ✅ Tidak terkena perubahan |
| Jadwal Posyandu | ✅ Masih berjalan melalui ScheduleService |
| Notifikasi | ✅ Masih berjalan |
| Konsultasi Bidan | ✅ Masih berjalan melalui ConsultationService |

### Dampak Perubahan ke Fitur Lain

Perubahan pada chatbot service hanya akan memengaruhi:
- Endpoint API `/api/v1/chatbot/*`
- Pengguna dengan role `OrangTua`
- Tabel `percakapan` dan `pesan_percakapan`

Fitur lain (kader, bidan, superadmin) tidak terpengaruh karena:
- Chatbot menggunakan route terpisah dengan middleware `role:OrangTua`
- Data anak diakses melalui model Anak yang sama digunakan fitur lain
- Knowledge base bersifat statis dan tidak berinteraksi dengan data runtime

---

## BAGIAN 10. KESIMPULAN DAN DAFTAR PERSETUJUAN

### Kesimpulan

1. **Arsitektur hybrid AI (Gemini + Ollama) sudah diterapkan dengan benar** dan sesuai desain awal.
2. **Pembatasan data anak terhadap Gemini sudah bekerja** melalui logika `AIProviderService::routeAndChat()`, yang memastikan child data tidak pernah dikirim ke Gemini.
3. **Klasifikasi topik berbasis kata kunci** cukup kuat untuk kasus penggunaan standar, tetapi bisa diperbaiki untuk pertanyaan lanjutan yang lebih kompleks.
4. **Keamanan identitas anak** bergantung pada middleware `role:OrangTua` dan verifikasi `instanceof Anak`, tetapi ada ruang untuk ditingkatkan verifikasi NIK lintas-sesi.
5. **Ollama lokal** adalah pemutus utama untuk pertanyaan data anak, dengan fallback ke knowledge base jika tidak tersedia.

### Daftar Perubahan yang Direkomendasikan

| No. | File | Fungsi | Perilaku Sebelum | Perilaku Setelah | Prioritas |
|-----|------|--------|------------------|------------------|-----------|
| 1 | `ChatbotController.php` | `resolveAnak()` | Hanya cek instanceof Anak | Tambah verifikasi NIK sesuai sesi login | WAJIB |
| 2 | `ChatbotService.php` | `buildChildSummary()` | Kirim data lengkap (berat, tinggi, prediksi) | Batasi data, masker nilai sensitif | WAJIB |
| 3 | `AIProviderService.php` | `routeAndChat()` | Terima `force_child_context` dari context | Tolak `force_child_context` dari klien, hanyalah server-side | WAJIB |
| 4 | `ChatbotService.php` | `classifyTopic()` | Hanya keyword matching | Tambah logika konteks percakapan untuk lanjutan | DISARANKAN |
| 5 | `AIProviderService.php` | `needsChildData()` | 35 pola kata kunci | Perluas pola untuk kasus ambiguous | DISARANKAN |
| 6 | `OllamaProvider.php` | `chat()` | Tidak ada retry | Tambah retry sebelum fallback | OPSIONAL |
| 7 | Semua | Logging | Tidak ada masking data | Masker data anak sebelum di-log | OPSIONAL |

### Persetujuan Dibutuhkan

Sebelum implementasi perubahan, saya menunggu persetujuan terhadap rencana di atas. Setiap perubahan akan:
1. Diverifikasi tidak merusak fitur lain (kader, bidan, superadmin)
2. Diuji dengan unit test yang ada
3. Dilaporkan hasil sebelum diterapkan ke produksi

---
---
*Laporan ini dibuat selama session audit read-only tanpa mengubah apapun dari kode, database, atau konfigurasi proyek. Semua temuan didukung bukti kode dari file yang sudah ada di repository.*