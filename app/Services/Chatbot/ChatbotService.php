<?php

namespace App\Services\Chatbot;

use App\Models\Anak;
use App\Services\Chatbot\AI\ChildDataPrivacyGuard;
use App\Models\Pemeriksaan;
use App\Models\Percakapan;
use App\Models\PesanPercakapan;
use App\Models\Notifikasi;
use App\Models\RingkasanKonteksPercakapan;
use App\Services\AnthropometricService;
use App\Services\Chatbot\AI\AIProviderService;
use App\Services\Chatbot\KnowledgeBase\KnowledgeBaseService;
use App\Services\PredictionService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ChatbotService
{
    public function __construct(
        private AIProviderService $ai,
        private KnowledgeBaseService $kb,
        private ScheduleService $scheduleService,
        private ChildDataPrivacyGuard $privacyGuard,
    ) {
    }

    public function getOrCreateConversation(string $nikAnak): Percakapan
    {
        $anak = Anak::findOrFail($nikAnak);

        return Percakapan::firstOrCreate(
            ['nik_anak' => $nikAnak],
            [
                'id_posyandu' => $anak->id_posyandu,
                'last_activity_at' => now(),
            ]
        );
    }

    /**
     * Mengelompokkan pertanyaan ke topik chatbot.
     */
    public function classifyTopic(
        string $message,
        ?string $previousTopic = null
    ): ?array {
        $m = mb_strtolower(trim($message));
        $m = preg_replace('/[^\pL\pN\s\/-]/u', ' ', $m);
        $m = preg_replace('/\s+/u', ' ', $m);

        $map = [
            'informasi_posyandu' => [
                'posyandu',
                'jadwal posyandu',
                'kegiatan posyandu',
                'lokasi posyandu',
                'alamat posyandu',
                'jam pelayanan',
                'pelayanan posyandu',
                'kader posyandu',
                'hari buka',
                'vitamin a',
                'penimbangan',
                'buku kia',
            ],

            'pertumbuhan_perkembangan' => [
                'pertumbuhan',
                'perkembangan',
                'tumbuh kembang',
                'berat badan',
                'tinggi badan',
                'lingkar kepala',
                'hasil pemeriksaan',
                'riwayat pemeriksaan',
                'pemeriksaan anak',
                'grafik pertumbuhan',
                'antropometri',
                'bb/u',
                'tb/u',
                'bb/tb',
                'pb/u',
                'bb/pb',
                'imt',
                'kurva pertumbuhan',
                'kms',
                'naik berat',
                'berat naik',
                'berat turun',
                'tidak naik',
                'merangkak',
                'berjalan',
                'bicara',
                'motorik',
            ],

            'stunting' => [
                'stunting',
                'anak pendek',
                'cegah stunting',
                'pencegahan stunting',
                'risiko stunting',
                'tinggi badan kurang',
                'gagal tumbuh',
            ],

            'imunisasi' => [
                'imunisasi',
                'vaksin',
                'vaksinasi',
                'jadwal vaksin',
                'imunisasi dasar',
                'imunisasi lengkap',
                'efek imunisasi',
            ],

            'gizi_mpasi' => [
                'gizi',
                'mpasi',
                'makanan pendamping asi',
                'nutrisi',
                'asi',
                'air susu ibu',
                'menu makanan',
                'porsi makan',
                'pola makan',
                'makanan anak',
                'susah makan',
                'nafsu makan',
                'tidak mau makan',
                'makan susah',
                'protein',
                'sayuran',
                'buah',
                'menu mpasi',
                'tekstur makanan',
                'frekuensi makan',
            ],

            'panduan_aplikasi' => [
                'aplikasi',
                'posyandu-in',
                'cara pakai',
                'cara menggunakan',
                'cara login',
                'dashboard',
                'fitur aplikasi',
                'akun',
                'kata sandi',
                'password',
                'panduan aplikasi',
            ],
        ];

        foreach ($map as $key => $keywords) {
            foreach ($keywords as $keyword) {
                $pattern = '/(?<![\pL\pN])'
                    . preg_quote($keyword, '/')
                    . '(?![\pL\pN])/u';

                if (preg_match($pattern, $m)) {
                    return [
                        'key' => $key,
                        'label' => KnowledgeBaseService::TOPICS[$key] ?? $key,
                    ];
                }
            }
        }

        // Hanya pertanyaan lanjutan yang benar-benar merujuk
        // pada percakapan sebelumnya yang mewarisi topik.
        if (
            $previousTopic
            && $this->isFollowUpMessage($m)
        ) {
            return [
                'key' => $previousTopic,
                'label' => KnowledgeBaseService::TOPICS[$previousTopic]
                    ?? $previousTopic,
            ];
        }

        return null;
    }

    /**
     * Mengambil topik dari pertanyaan orang tua sebelumnya.
     */
    private function getPreviousTopic(Percakapan $percakapan): ?string
    {
        $messages = PesanPercakapan::where(
            'percakapan_id',
            $percakapan->id
        )
            ->where('pengirim', 'orang_tua')
            ->latest('id')
            ->limit(10)
            ->get();

        foreach ($messages as $message) {
            $topic = $this->classifyTopic($message->isi);

            if ($topic) {
                return $topic['key'];
            }
        }

        return null;
    }

    /**
     * Mengenali pertanyaan lanjutan yang ambigu.
     *
     * Pertanyaan lanjutan mewarisi topik sebelumnya hanya bila memang merujuk
     * ke konteks sebelumnya atau terlalu singkat/ambigu untuk berdiri sendiri.
     */
    private function isFollowUpMessage(string $message): bool
    {
        $message = mb_strtolower(trim($message));
        $message = preg_replace('/[^\pL\pN\s\/-]/u', ' ', $message);
        $message = preg_replace('/\s+/u', ' ', trim((string) $message));

        if ($message === '') {
            return false;
        }

        $patterns = [
            '/^itu\b/u',
            '/^ini\b/u',
            '/^hal tersebut\b/u',
            '/^yang tadi\b/u',
            '/^tadi\b/u',
            '/^bagaimana dengan itu\b/u',
            '/^apakah itu\b/u',
            '/^kenapa begitu\b/u',
            '/^mengapa begitu\b/u',
            '/^lalu\b/u',
            '/^terus\b/u',
            '/^kalau begitu\b/u',
            '/^kalau seperti itu\b/u',
            '/^apa maksudnya\b/u',
            '/^maksudnya\b/u',
            '/^jelaskan lagi\b/u',
            '/^jelaskan lebih lanjut\b/u',
            '/^contohnya\b/u',
            '/^apa contohnya\b/u',
            '/^apakah benar\b/u',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $message)) {
                return true;
            }
        }

        // Pertanyaan pendek/ambigu yang biasanya lanjutan dari topik sebelumnya.
        $wordCount = count(array_filter(preg_split('/\s+/u', $message) ?: []));
        $hasQuestionCue = preg_match('/\b(berapa|bagaimana|gimana|kapan|apa|apakah|mengapa|kenapa|berapa kali|berapa lama|bolehkah|boleh|perlu|harus|aman kah|aman)\b/u', $message) === 1;
        $hasOwnTopicKeyword = $this->containsAnyTopicKeyword($message);

        return $wordCount <= 6 && $hasQuestionCue && !$hasOwnTopicKeyword;
    }

    private function isSimpleGreeting(string $message): bool
    {
        $m = mb_strtolower(trim($message));
        $m = preg_replace('/[^\pL\pN\s]/u', ' ', $m);
        $m = preg_replace('/\s+/u', ' ', trim((string) $m));

        if ($m === '') {
            return false;
        }

        // Normalisasi ketikan berulang: halloo/haiii/helooo -> halo/hai/helo
        $compact = preg_replace('/(.)\1{2,}/u', '$1$1', $m);
        $compact = preg_replace('/\b(hallo+|haloo+|helo+|helloo+|hello+)\b/u', 'halo', (string) $compact);
        $compact = preg_replace('/\b(hai+|haai+|heyy+)\b/u', 'hai', (string) $compact);
        $compact = preg_replace('/\b(ass?alamu?\'?alaikum|ass?alamualaikum|asalamualaikum|salamualaikum)\b/u', 'assalamualaikum', (string) $compact);

        $greetings = [
            'halo', 'hai', 'hi', 'hey', 'hello', 'helo', 'assalamualaikum', 'assalamu alaikum', 'salam',
            'pagi', 'selamat pagi', 'siang', 'selamat siang', 'sore', 'selamat sore',
            'malam', 'selamat malam', 'permisi', 'misi', 'tes', 'test', 'p', 'ping',
            'terima kasih', 'makasih', 'thanks', 'thank you', 'nuhun',
        ];

        if (in_array($m, $greetings, true) || in_array($compact, $greetings, true)) {
            return true;
        }

        // Sapaan singkat dengan tambahan kecil (mis. "halo kak", "pagi min", "hallo bund") tapi tanpa pertanyaan topik.
        $words = array_filter(preg_split('/\s+/u', (string) $compact) ?: []);
        if (count($words) <= 4) {
            $known = ['halo','hai','hi','hey','hello','helo','assalamualaikum','assalamu','alaikum','salam','pagi','siang','sore','malam','selamat','permisi','misi','kak','min','admin','bidan','bu','pak','bun','bund','bunda','ayah','terima','kasih','makasih','thanks','thank','you','nuhun'];
            $allKnown = true;
            foreach ($words as $w) {
                if (!in_array($w, $known, true)) { $allKnown = false; break; }
            }
            if ($allKnown && preg_match('/\b(halo|hai|hi|hey|hello|helo|assalamualaikum|salam|pagi|siang|sore|malam|permisi|misi|terima|makasih|thanks|nuhun)\b/u', (string) $compact)) {
                return true;
            }
        }

        return false;
    }

    private function greetingReply(string $message): string
    {
        $m = mb_strtolower(trim($message));
        if (preg_match('/\b(terima kasih|makasih|thanks|thank you)\b/u', $m)) {
            return 'Sama-sama, Ayah/Bunda. Jika ada pertanyaan seputar imunisasi, MPASI/gizi, pertumbuhan anak, stunting, jadwal Posyandu, atau cara pakai aplikasi Posyandu-In, saya siap membantu.';
        }

        return 'Halo, Ayah/Bunda. Saya bisa bantu menjawab pertanyaan seputar imunisasi, MPASI/gizi, pertumbuhan anak, stunting, jadwal Posyandu, atau cara pakai aplikasi Posyandu-In. Apa yang ingin ditanyakan?';
    }

    /**
     * Mengecek apakah pesan sudah mengandung kata kunci topik eksplisit.
     */
    private function containsAnyTopicKeyword(string $message): bool
    {
        $keywords = [
            'posyandu', 'kader', 'lokasi posyandu', 'alamat posyandu',
            'pertumbuhan', 'perkembangan', 'tumbuh kembang', 'berat badan', 'tinggi badan',
            'lingkar kepala', 'bb/u', 'tb/u', 'pb/u', 'imt', 'grafik pertumbuhan',
            'stunting', 'anak pendek', 'gagal tumbuh',
            'imunisasi', 'vaksin', 'vaksinasi',
            'gizi', 'mpasi', 'asi', 'nutrisi',
            'aplikasi', 'posyandu-in', 'login', 'dashboard', 'akun', 'password', 'kata sandi',
        ];

        foreach ($keywords as $keyword) {
            $pattern = '/(?<![\pL\pN])' . preg_quote($keyword, '/') . '(?![\pL\pN])/u';
            if (preg_match($pattern, $message)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Memeriksa apakah pertanyaan orang tua terakhir membutuhkan
     * data pribadi anak.
     *
     * Hanya memeriksa pesan orang tua terakhir, bukan seluruh
     * percakapan lama. Ini mencegah pertanyaan umum ikut terblokir.
     */
    private function previousQuestionNeedsChild(
        Percakapan $percakapan
    ): bool {
        $lastMessage = PesanPercakapan::where(
            'percakapan_id',
            $percakapan->id
        )
            ->where('pengirim', 'orang_tua')
            ->latest('id')
            ->first();

        if (!$lastMessage) {
            return false;
        }

        return $this->isPersonalChildQuestion(
            $lastMessage->isi,
            $percakapan->nik_anak
        );
    }

    /**
     * Memeriksa apakah pertanyaan merujuk pada data anak yang sedang login.
     */

    private function isPersonalChildQuestion(
        string $message,
        string $nikAnak
    ): bool {
        // Periksa kebutuhan data pribadi dan pola data sensitif.
        if (
            $this->ai->needsChildData($message)
            || $this->privacyGuard->containsPrivateData($message)
        ) {
            return true;
        }

        $normalizedMessage = mb_strtolower(trim($message));

        // Deteksi pertanyaan usia atau umur anak milik pengguna.
        $personalAgePatterns = [
            '/\b(?:berapa\s+)?(?:usia|umur)\b.{0,50}\b(?:anak\s+(?:saya|kami|ku)|anakku)\b/iu',
            '/\b(?:anak\s+(?:saya|kami|ku)|anakku)\b.{0,50}\b(?:usia|umur|sekarang|berapa)\b/iu',
        ];

        foreach ($personalAgePatterns as $pattern) {
            if (preg_match($pattern, $normalizedMessage)) {
                return true;
            }
        }

        // Ambil nama anak dari percakapan yang terautentikasi.
        $anak = Anak::where('nik_anak', $nikAnak)
            ->first(['nama_anak']);

        if (!$anak || !$anak->nama_anak) {
            return false;
        }

        $normalizedName = mb_strtolower(
            trim((string) $anak->nama_anak)
        );

        if ($normalizedName === '') {
            return false;
        }

        $namePattern = '/(?<![\pL\pN])'
            . preg_quote($normalizedName, '/')
            . '(?![\pL\pN])/u';

        if (!preg_match($namePattern, $normalizedMessage)) {
            return false;
        }

        // Nama anak disertai indikator informasi personal.
        $personalIndicators = [
            'normal',
            'berat',
            'tinggi',
            'lingkar kepala',
            'pemeriksaan',
            'perkembangan',
            'pertumbuhan',
            'imunisasi',
            'stunting',
            'gizi',
            'sehat',
            'sakit',
            'makan',
            'jadwal',
            'hasil',
            'risiko',
            'grafik',
            'status',
            'sudah',
            'belum',
            'terakhir',
            'usia',
            'umur',
            'sekarang',
        ];

        foreach ($personalIndicators as $indicator) {
            if (str_contains($normalizedMessage, $indicator)) {
                return true;
            }
        }

        return false;
    }


    public function handleUserMessage(
        Percakapan $percakapan,
        string $message,
        ?string $attachmentRoute = null
    ): array {
        $previousTopic = $this->getPreviousTopic($percakapan);

        $topic = $this->classifyTopic(
            $message,
            $previousTopic
        );

        $needsChild = $this->isPersonalChildQuestion(
            $message,
            $percakapan->nik_anak
        );

        // Pertanyaan lanjutan yang ambigu setelah pembahasan
        // data pribadi anak juga harus ditolak.
        if (
            !$needsChild
            && $this->isFollowUpMessage($message)
            && $this->previousQuestionNeedsChild($percakapan)
        ) {
            $needsChild = true;
        }

        $needsMedical = $needsChild
            ? false
            : $this->ai->needsMedicalReferral($message);

        return DB::transaction(function () use ($percakapan, $message, $topic, $needsMedical, $needsChild, $attachmentRoute) {
            $percakapan->refresh();

            if (!$percakapan->judul && $topic) {
                $percakapan->judul = $topic['label'];
                $percakapan->kategori_awal = $topic['key'];
            }

            $percakapan->last_activity_at = now();
            $percakapan->save();

            $userMsg = PesanPercakapan::create([
                'percakapan_id' => $percakapan->id,
                'pengirim' => 'orang_tua',
                'isi' => $message,
                'tipe_pesan' => 'text',
                'dibaca_orang_tua_at' => now(),
            ]);

            $aktif = $percakapan->konsultasi()
                ->whereIn('status', [
                    'menunggu',
                    'sedang_dilayani',
                ])
                ->latest('id')
                ->first();

            // Prioritaskan sesi Live Chat yang sedang berjalan.
            if ($aktif && $aktif->status === 'sedang_dilayani') {
                $reply = 'Saat ini Anda sedang dalam sesi Live Chat dengan Bidan. Silakan kirim pesan melalui percakapan konsultasi yang sedang berlangsung.';

                $aiMsg = PesanPercakapan::create([
                    'percakapan_id' => $percakapan->id,
                    'pengirim' => 'sistem',
                    'isi' => $reply,
                    'tipe_pesan' => 'system',
                    'dibaca_orang_tua_at' => now(),
                ]);

                return $this->formatResponse(
                    $percakapan,
                    $aiMsg,
                    false,
                    null,
                    $aktif,
                    false,
                    $attachmentRoute
                );
            }

            // Sapaan singkat: jawab ramah dan langsung, tanpa KB dump/Gemini.
            if ($this->isSimpleGreeting($message)) {
                $reply = $this->greetingReply($message);

                $aiMsg = PesanPercakapan::create([
                    'percakapan_id' => $percakapan->id,
                    'pengirim' => 'ai',
                    'isi' => $reply,
                    'sumber' => [],
                    'tipe_pesan' => 'text',
                ]);

                $this->createChatbotNotification($percakapan);
                $this->updateSummary($percakapan, $message, $reply);

                return $this->formatResponse(
                    $percakapan,
                    $aiMsg,
                    false,
                    null,
                    $aktif,
                    false,
                    $attachmentRoute
                );
            }

            // Permintaan data pribadi ditolak sebelum pencarian KB
            // dan sebelum pemanggilan Gemini atau provider lainnya.
            if ($needsChild) {
                $reply = 'Maaf, saat ini saya belum dapat mengakses atau menganalisis data pribadi dan riwayat pemeriksaan anak. Silakan periksa informasi tersebut melalui menu pertumbuhan, pemeriksaan, atau imunisasi pada aplikasi Posyandu-In.';

                $aiMsg = PesanPercakapan::create([
                    'percakapan_id' => $percakapan->id,
                    'pengirim' => 'ai',
                    'isi' => $reply,
                    'sumber' => [],
                    'tipe_pesan' => 'text',
                ]);

                $this->createChatbotNotification($percakapan);

                $this->updateSummary(
                    $percakapan,
                    $message,
                    $reply
                );

                return $this->formatResponse(
                    $percakapan,
                    $aiMsg,
                    false,
                    null,
                    $aktif,
                    false,
                    $attachmentRoute
                );
            }

            // Pertanyaan di luar enam topik utama.
            if (!$topic) {
                $reply = 'Mohon maaf, saya hanya dapat membantu topik seputar informasi Posyandu, pertumbuhan dan perkembangan anak, stunting, imunisasi, gizi dan MPASI, serta panduan penggunaan aplikasi Posyandu-In. Silakan ajukan pertanyaan terkait topik tersebut, ya.';

                $aiMsg = PesanPercakapan::create([
                    'percakapan_id' => $percakapan->id,
                    'pengirim' => 'ai',
                    'isi' => $reply,
                    'sumber' => [],
                    'tipe_pesan' => 'text',
                ]);

                $this->createChatbotNotification($percakapan);

                $this->updateSummary(
                    $percakapan,
                    $message,
                    $reply
                );

                return $this->formatResponse(
                    $percakapan,
                    $aiMsg,
                    false,
                    null,
                    $aktif,
                    false,
                    $attachmentRoute
                );
            }

            // Ambil referensi lokal hanya untuk pertanyaan umum.
            $this->kb->ensureSeeded();

            $docs = $this->kb->search(
                $message,
                $topic['key'],
                3
            );

            // Saring seluruh metadata dan isi dokumen Knowledge Base
// sebelum digunakan AI maupun ditampilkan sebagai sumber jawaban.
            $safeDocs = $docs->filter(function ($doc) {
                $fields = [
                    $doc->judul,
                    $doc->institusi,
                    $doc->konten,
                    $doc->ringkasan,
                    $doc->url_sumber,
                ];

                foreach ($fields as $field) {
                    if (
                        $this->privacyGuard->containsPrivateData(
                            trim((string) $field)
                        )
                    ) {
                        return false;
                    }
                }

                return true;
            })->values();

            $kbContext = $safeDocs->map(function ($d) {
                $ringkasan = trim((string) ($d->ringkasan ?? ''));
                $konten = preg_replace('/\s+/u', ' ', trim((string) ($d->konten ?? '')));
                $excerpt = $ringkasan !== ''
                    ? $ringkasan
                    : mb_substr((string) $konten, 0, 450);

                // Tambahkan potongan konten bila ringkasan terlalu pendek agar jawaban lebih spesifik.
                if ($ringkasan !== '' && $konten !== '' && mb_strlen($ringkasan) < 180) {
                    $excerpt .= ' ' . mb_substr($konten, 0, 350);
                }

                return "- {$d->judul} ({$d->institusi}): " . trim($excerpt);
            })->implode("\n");

            $sources = $safeDocs->map(fn($d) => [
                'judul' => $d->judul,
                'institusi' => $d->institusi,
                'tanggal_publikasi' => optional(
                    $d->tanggal_publikasi
                )->toDateString(),
                'url' => $d->url_sumber,
            ])->values()->all();

            // Riwayat hanya digunakan setelah dibersihkan.
            // Ringkasan percakapan tidak dimasukkan.
            $history = $this->buildAiHistory(
                $percakapan,
                $userMsg->id
            );

            $result = $this->ai->routeAndChat(
                $message,
                $history,
                [
                    'topic_key' => $topic['key'],
                    'kb_context' => $kbContext,
                ]
            );

            $reply = (string) ($result['content'] ?? '');

            if (trim($reply) === '') {
                $reply = 'Maaf, saat ini saya belum dapat memberikan jawaban. Silakan coba kembali atau hubungi Bidan melalui fitur Hubungi Bidan.';
            }

            if ($needsMedical) {
                $reply .= "\n\nJika keluhan memerlukan penilaian tenaga medis, saya dapat membantu menghubungkan Anda dengan Bidan melalui fitur Hubungi Bidan pada jam pelayanan.";
            }

            $aiMsg = PesanPercakapan::create([
                'percakapan_id' => $percakapan->id,
                'pengirim' => 'ai',
                'isi' => $reply,
                'sumber' => $sources,
                'meta' => [
                    'provider' => $result['provider'] ?? null,
                    'model' => $result['model'] ?? null,
                ],
                'tipe_pesan' => 'text',
            ]);

            $this->createChatbotNotification($percakapan);

            $this->updateSummary(
                $percakapan,
                $message,
                $reply
            );

            $bidan = $this->scheduleService
                ->bidanPendampingUntukAnak(
                    $percakapan->nik_anak
                );

            $canContact = $bidan
                ? $this->scheduleService->isDalamJamPelayanan($bidan)
                : false;

            $nextSchedule = $bidan
                ? $this->scheduleService->formatJadwalBerikutnya(
                    $this->scheduleService->jadwalBerikutnya($bidan)
                )
                : null;

            return $this->formatResponse(
                $percakapan,
                $aiMsg,
                $canContact,
                $nextSchedule,
                $aktif,
                $needsMedical,
                $attachmentRoute
            );
        });
    }

    /**
     * Membuat notifikasi pesan chatbot.
     */
    private function createChatbotNotification(
        Percakapan $percakapan
    ): void {
        try {
            Notifikasi::create([
                'nik_anak' => $percakapan->nik_anak,
                'pesan' => 'Chatbot mengirim pesan baru.',
                'tgl_kirim' => now(),
                'status' => 'Belum Dibaca',
                'jenis_notif' => 'Chatbot',
            ]);
        } catch (\Throwable $e) {
            Log::warning('Chatbot: gagal membuat notifikasi chatbot.', [
                'percakapan_id' => $percakapan->id,
                'error' => mb_substr($e->getMessage(), 0, 300),
            ]);
        }
    }

    /**
     * Metode ini dipertahankan untuk kompatibilitas internal.
     * Hasilnya tidak boleh dikirim ke Gemini atau provider eksternal.
     */
    public function buildChildSummary(string $nikAnak): string
    {
        $anak = Anak::with(['posyandu'])
            ->where('nik_anak', $nikAnak)
            ->first();

        if (!$anak) {
            return 'Data anak tidak ditemukan.';
        }

        $pemeriksaan = Pemeriksaan::where('nik_anak', $nikAnak)
            ->orderByDesc('tgl_periksa')
            ->orderByDesc('id_periksa')
            ->first();

        $lines = [];

        $lines[] = 'Nama: ' . $anak->nama_anak;
        $lines[] = 'Umur: ' . $anak->umur_format;
        $lines[] = 'Jenis kelamin: ' . $anak->jenis_kelamin_label;

        if ($pemeriksaan) {
            $lines[] = 'Pemeriksaan terakhir: '
                . optional($pemeriksaan->tgl_periksa)->format('Y-m-d');

            $lines[] = 'Berat badan: '
                . ($pemeriksaan->berat_badan ?? '-') . ' kg';

            $lines[] = 'Tinggi/panjang badan: '
                . ($pemeriksaan->tinggi_badan ?? '-') . ' cm';

            $lines[] = 'Lingkar kepala: '
                . ($pemeriksaan->lingkar_kepala ?? '-') . ' cm';

            try {
                $analisis = app(AnthropometricService::class)
                    ->analyzeAll($anak, $pemeriksaan);

                $tb = data_get($analisis, 'indikator.TB_U');

                if (is_array($tb) && ($tb['tersedia'] ?? false)) {
                    $lines[] = 'Status TB/U: '
                        . ($tb['kategori'] ?? '-');
                }

                $prediksi = $this->latestPredictionSummary($anak);

                if ($prediksi) {
                    $lines[] = 'Prediksi risiko stunting terbaru: '
                        . $prediksi;
                }
            } catch (\Throwable $e) {
                // Kesalahan analisis tidak menghentikan chatbot.
            }
        } else {
            $lines[] = 'Belum ada data pemeriksaan.';
        }

        return implode("\n", $lines);
    }

    private function latestPredictionSummary(Anak $anak): ?string
    {
        try {
            $dua = Pemeriksaan::where('nik_anak', $anak->nik_anak)
                ->orderByDesc('tgl_periksa')
                ->orderByDesc('id_periksa')
                ->limit(2)
                ->get();

            if ($dua->count() < 2) {
                return null;
            }

            $terbaru = $dua->get(0);
            $sebelumnya = $dua->get(1);

            $anthro = app(AnthropometricService::class);

            $a1 = $anthro->analyzeAll($anak, $terbaru);
            $a0 = $anthro->analyzeAll($anak, $sebelumnya);

            if (
                ($a1['tersedia'] ?? false) !== true
                || ($a0['tersedia'] ?? false) !== true
            ) {
                return null;
            }

            $pred = app(PredictionService::class);

            $fitur = $pred->buildFeatures(
                $anak,
                $terbaru,
                $sebelumnya,
                $a1,
                $a0
            );

            $hasil = $pred->predict($fitur);

            if (($hasil['status'] ?? null) !== 'success') {
                return null;
            }

            $p = $hasil['prediction'] ?? null;

            return $p ? ucfirst((string) $p) : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Membentuk riwayat percakapan tanpa ringkasan pribadi.
     *
     * Penyaringan tambahan di AIProviderService tetap dilakukan
     * sebagai lapisan perlindungan kedua.
     */

    public function buildAiHistory(
        Percakapan $percakapan,
        ?int $excludeMessageId = null
    ): array {
        $query = PesanPercakapan::where(
            'percakapan_id',
            $percakapan->id
        )->whereIn('pengirim', [
                    'orang_tua',
                    'ai',
                ]);

        if ($excludeMessageId !== null) {
            $query->where('id', '!=', $excludeMessageId);
        }

        $messages = $query
            ->orderByDesc('id')
            ->limit(8)
            ->get()
            ->reverse()
            ->values();

        $history = [];
        $pendingUserMessage = null;

        foreach ($messages as $msg) {
            $content = trim((string) $msg->isi);

            if ($content === '') {
                continue;
            }

            if ($msg->pengirim === 'orang_tua') {
                $pendingUserMessage = $content;
                continue;
            }

            if (
                $msg->pengirim !== 'ai'
                || $pendingUserMessage === null
            ) {
                continue;
            }

            $userIsPrivate = $this->isPersonalChildQuestion(
                $pendingUserMessage,
                $percakapan->nik_anak
            );

            $assistantIsPrivate = $this->privacyGuard->containsPrivateData(
                $content
            ) || $this->containsChildNameSensitiveContent(
                        $content,
                        $percakapan->nik_anak
                    );

            if (!$userIsPrivate && !$assistantIsPrivate) {
                $history[] = [
                    'role' => 'user',
                    'content' => $pendingUserMessage,
                ];

                $history[] = [
                    'role' => 'assistant',
                    'content' => $content,
                ];
            }

            $pendingUserMessage = null;
        }

        return $history;
    }

    /**
     * Memeriksa apakah jawaban sebelumnya menyebut nama anak
     * bersama informasi pribadi atau pemeriksaan.
     */
    private function containsChildNameSensitiveContent(
        string $content,
        string $nikAnak
    ): bool {
        $anak = Anak::where('nik_anak', $nikAnak)
            ->first(['nama_anak']);

        if (!$anak || !$anak->nama_anak) {
            return false;
        }

        $name = mb_strtolower(trim((string) $anak->nama_anak));
        $text = mb_strtolower($content);

        if ($name === '') {
            return false;
        }

        $namePattern = '/(?<![\pL\pN])'
            . preg_quote($name, '/')
            . '(?![\pL\pN])/u';

        if (!preg_match($namePattern, $text)) {
            return false;
        }

        $sensitiveIndicators = [
            'berat',
            'tinggi',
            'lingkar kepala',
            'pemeriksaan',
            'pertumbuhan',
            'perkembangan',
            'imunisasi',
            'stunting',
            'status gizi',
            'hasil timbang',
            'hasil pengukuran',
            'riwayat',
            'jadwal anak',
            'risiko',
        ];

        foreach ($sensitiveIndicators as $indicator) {
            if (str_contains($text, $indicator)) {
                return true;
            }
        }

        return false;
    }


    /**
     * Ringkasan tetap disimpan untuk kebutuhan internal aplikasi.
     * Ringkasan ini tidak diteruskan ke Gemini.
     */
    private function updateSummary(
        Percakapan $percakapan,
        string $user,
        string $ai
    ): void {
        $row = RingkasanKonteksPercakapan::firstOrNew([
            'percakapan_id' => $percakapan->id,
        ]);

        $prev = $row->ringkasan
            ? $row->ringkasan . ' '
            : '';

        $snippet = 'Orang tua: '
            . mb_substr($user, 0, 120)
            . ' | Asisten: '
            . mb_substr($ai, 0, 160);

        $row->ringkasan = mb_substr(
            $prev . $snippet,
            -2000
        );

        $row->save();
    }

    public function formatResponse(
        Percakapan $percakapan,
        PesanPercakapan $aiMsg,
        bool $canContact,
        ?string $nextSchedule,
        $konsultasiAktif = null,
        bool $offerContact = false,
        ?string $attachmentRoute = null
    ): array {
        $buttonActive = $canContact && (
            !$konsultasiAktif
            || !in_array(
                $konsultasiAktif->status,
                [
                    'menunggu',
                    'sedang_dilayani',
                ],
                true
            )
        );

        return [
            'percakapan' => [
                'id' => $percakapan->id,
                'judul' => $percakapan->judul,
            ],

            'message' => $this->serializeMessage(
                $aiMsg,
                $attachmentRoute
            ),

            'contact_bidan' => [
                'visible' => true,
                'active' => $buttonActive,
                'next_schedule' => $nextSchedule,
                'has_active_consultation' => $konsultasiAktif
                    && in_array(
                        $konsultasiAktif->status,
                        [
                            'menunggu',
                            'sedang_dilayani',
                        ],
                        true
                    ),
                'active_status' => $konsultasiAktif?->status,
            ],
        ];
    }

    public function serializeMessage(
        PesanPercakapan $msg,
        ?string $attachmentRoute = null
    ): array {
        return [
            'id' => $msg->id,
            'pengirim' => $msg->pengirim,
            'isi' => $msg->isi,
            'sumber' => $msg->sumber ?? [],
            'tipe_pesan' => $msg->tipe_pesan,
            'created_at' => optional(
                $msg->created_at
            )->toIso8601String(),

            'lampiran' => $msg->relationLoaded('lampiran')
                ? $msg->lampiran->map(fn($l) => [
                    'id' => $l->id,
                    'nama_asli' => $l->nama_asli,
                    'mime_type' => $l->mime_type,
                    'url' => route(
                        $attachmentRoute ?: 'chat.attachment',
                        ['id' => $l->id],
                        false
                    ),
                ])->all()
                : [],
        ];
    }
}
