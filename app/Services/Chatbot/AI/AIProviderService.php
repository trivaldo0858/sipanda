<?php

namespace App\Services\Chatbot\AI;

use Illuminate\Support\Facades\Log;

class AIProviderService
{
    private const ALLOWED_TOPICS = [
        'informasi_posyandu',
        'pertumbuhan_perkembangan',
        'stunting',
        'imunisasi',
        'gizi_mpasi',
        'panduan_aplikasi',
    ];

    public function __construct(
        private GeminiProvider $gemini,
        private LocalFallbackProvider $local,
        private ChildDataPrivacyGuard $privacyGuard,
    ) {
    }

    /**
     * Mendeteksi pertanyaan yang membutuhkan data pribadi anak.
     *
     * Deteksi dibuat berdasarkan konteks personal.
     * Kata umum seperti "anak", "berat badan", dan "imunisasi"
     * tidak otomatis dianggap sebagai permintaan data pribadi.
     */
    public function needsChildData(string $message): bool
    {
        return $this->privacyGuard->isPrivateQuestion($message);
    }

    /**
     * Mendeteksi kebutuhan rujukan medis.
     */
    public function needsMedicalReferral(string $message): bool
    {
        $m = mb_strtolower(trim($message));

        $patterns = [
            'diagnosa',
            'diagnosis',
            'obat',
            'resep',
            'dosis',
            'demam',
            'hangat',
            'panas',
            'batuk',
            'pilek',
            'diare',
            'muntah',
            'ruam',
            'bengkak',
            'kejang',
            'sesak',
            'lemas',
            'tidak mau minum',
            'darurat',
            'sakit',
            'pengobatan',
            'antibiotik',
            'penyakit apa',
            'normal gak',
            'normal tidak',
            'bahaya gak',
            'bahaya tidak',
        ];

        foreach ($patterns as $pattern) {
            if (str_contains($m, $pattern)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Memeriksa apakah topik berada di luar cakupan chatbot.
     */
    public function isOutOfScope(
        string $message,
        ?string $topicKey
    ): bool {
        return $topicKey === null
            && $this->inferTopicKey($message) === null;
    }

    /**
     * Mengatur alur Gemini dan fallback lokal.
     *
     * Pertanyaan pribadi langsung ditolak.
     * Pertanyaan umum dikirim ke Gemini.
     * Jika Gemini gagal, gunakan Knowledge Base lokal.
     */
    public function routeAndChat(
        string $message,
        array $chatHistory,
        array $context = []
    ): array {
        // Jangan mempercayai force_child_context dari request.
        // Pemeriksaan dilakukan berdasarkan isi pesan.
        if (
            $this->needsChildData($message)
            || $this->privacyGuard->containsPrivateData($message)
        ) {
            return $this->privateDataResponse();
        }

        $topicKey = $context['topic_key'] ?? $this->inferTopicKey($message);

        if (
            $topicKey !== null
            && !in_array($topicKey, self::ALLOWED_TOPICS, true)
        ) {
            $topicKey = null;
        }

        // Pertanyaan di luar cakupan hanya masuk ke fallback lokal.
        if ($this->isOutOfScope($message, $topicKey)) {
            return $this->local->chat(
                [
                    [
                        'role' => 'user',
                        'content' => $message,
                    ],
                ],
                [
                    'topic_key' => null,
                ]
            );
        }

        // Hanya konteks umum yang boleh diteruskan.
        $safeContext = [
            'topic_key' => $topicKey,
            'kb_context' => $this->sanitizeKnowledgeContext(
                $context['kb_context'] ?? ''
            ),
        ];

        $system = $this->systemPrompt($safeContext);

        // Riwayat harus melalui penyaringan.
        $safeHistory = $this->safeGeneralHistory($chatHistory);

        $safeMessages = $safeHistory;

        // Pesan terbaru tetap diperiksa sebelum diteruskan.
        $safeMessages[] = [
            'role' => 'user',
            'content' => $message,
        ];

        // Gemini merupakan satu-satunya provider AI eksternal.
        $providerMode = mb_strtolower(trim((string) config('chatbot.ai.provider_mode', env('AI_PROVIDER_MODE', 'hybrid'))));
        $useGemini = in_array($providerMode, ['hybrid', 'gemini', 'gemini_only'], true);

        if ($useGemini && $this->gemini->isAvailable()) {
            try {
                $result = $this->gemini->chat(
                    $safeMessages,
                    [
                        'system' => $system,
                    ]
                );

                if (
                    isset($result['content'])
                    && trim((string) $result['content']) !== ''
                ) {
                    $answer = trim((string) $result['content']);

                    if (!$this->privacyGuard->containsPrivateData($answer)) {
                        return $result;
                    }

                    Log::warning(
                        'Chatbot: Jawaban Gemini mengandung pola data pribadi.'
                    );
                }
            } catch (\Throwable $e) {
                Log::warning(
                    'Chatbot: Gemini gagal. Menggunakan Knowledge Base lokal.',
                    [
                        'exception' => get_class($e),
                        'message' => mb_substr($e->getMessage(), 0, 500),
                        'provider_mode' => $providerMode,
                        'gemini_model' => config('chatbot.ai.gemini.model'),
                    ]
                );
            }
        } else {
            Log::info('Chatbot: Gemini dilewati, menggunakan fallback lokal.', [
                'provider_mode' => $providerMode,
                'gemini_available' => $this->gemini->isAvailable(),
                'gemini_model' => config('chatbot.ai.gemini.model'),
            ]);
        }

        // Fallback hanya menerima konteks umum yang sudah disaring.
        $safeContext['fallback_note'] =
            'Jawaban diberikan berdasarkan basis pengetahuan lokal Posyandu-In.';

        return $this->local->chat(
            $safeMessages,
            $safeContext
        );
    }

    /**
     * Pesan penolakan untuk permintaan data pribadi anak.
     */
    private function privateDataResponse(): array
    {
        return [
            'content' => 'Maaf, saat ini saya belum dapat mengakses atau menganalisis data pribadi dan riwayat pemeriksaan anak. Silakan periksa informasi tersebut melalui menu yang tersedia pada aplikasi Posyandu-In atau hubungi Bidan.',
            'provider' => 'system',
            'model' => null,
        ];
    }

    /**
     * Menyaring riwayat percakapan.
     *
     * Hanya pasangan pesan umum yang diteruskan.
     * Ringkasan percakapan tidak diteruskan.
     * Pasangan yang mengandung pertanyaan pribadi dibuang.
     */
    private function safeGeneralHistory(array $history): array
    {
        $safeHistory = [];
        $pendingUserMessage = null;

        foreach ($history as $turn) {
            if (!is_array($turn)) {
                continue;
            }

            $role = $turn['role'] ?? null;
            $content = trim((string) ($turn['content'] ?? ''));

            if ($content === '') {
                continue;
            }

            // Jangan meneruskan ringkasan percakapan.
            if (
                $role === 'assistant'
                && str_starts_with(
                    $content,
                    'Ringkasan percakapan sebelumnya:'
                )
            ) {
                continue;
            }

            if ($role === 'user') {
                // Pesan user sebelumnya yang belum memiliki jawaban dibuang.
                $pendingUserMessage = $content;
                continue;
            }

            if (
                $role !== 'assistant'
                || $pendingUserMessage === null
            ) {
                continue;
            }

            $userIsPrivate = $this->needsChildData(
                $pendingUserMessage
            ) || $this->privacyGuard->containsPrivateData(
                        $pendingUserMessage
                    );

            $assistantIsPrivate = $this->privacyGuard
                ->containsPrivateData($content);

            if (!$userIsPrivate && !$assistantIsPrivate) {
                $safeHistory[] = [
                    'role' => 'user',
                    'content' => $pendingUserMessage,
                ];

                $safeHistory[] = [
                    'role' => 'assistant',
                    'content' => $content,
                ];
            }

            $pendingUserMessage = null;
        }

        return $safeHistory;
    }

    /**
     * Membersihkan konteks Knowledge Base.
     */
    private function sanitizeKnowledgeContext($context): string
    {
        if (!is_string($context)) {
            return '';
        }

        $context = trim($context);

        if ($context === '') {
            return '';
        }

        // Jangan teruskan konteks yang terdeteksi mengandung data pribadi.
        if ($this->privacyGuard->containsPrivateData($context)) {
            Log::warning(
                'Chatbot: Konteks Knowledge Base mengandung pola data pribadi.'
            );

            return '';
        }

        return mb_substr($context, 0, 12000);
    }

    /**
     * Menentukan topik jika pemanggil tidak mengirim topic_key.
     */
    private function inferTopicKey(string $message): ?string
    {
        $m = mb_strtolower(trim($message));

        $topics = [
            'informasi_posyandu' => [
                'posyandu',
                'jadwal pelayanan',
                'jam pelayanan',
                'kader',
                'vitamin a',
                'buku kia',
                'penimbangan',
            ],
            'pertumbuhan_perkembangan' => [
                'pertumbuhan',
                'perkembangan',
                'tumbuh kembang',
                'berat badan',
                'tinggi badan',
                'lingkar kepala',
                'kurva pertumbuhan',
                'kms',
                'bb/u',
                'tb/u',
                'bb/tb',
                'pb/u',
                'bb/pb',
            ],
            'stunting' => [
                'stunting',
                'gagal tumbuh',
                'anak pendek',
            ],
            'imunisasi' => [
                'imunisasi',
                'vaksin',
                'vaksinasi',
            ],
            'gizi_mpasi' => [
                'gizi',
                'mpasi',
                'nutrisi',
                'asi',
                'pola makan',
                'susah makan',
                'nafsu makan',
                'menu makanan',
            ],
            'panduan_aplikasi' => [
                'aplikasi',
                'posyandu-in',
                'dashboard',
                'kata sandi',
                'password',
                'cara login',
                'login',
                'akun',
            ],
        ];

        foreach ($topics as $key => $keywords) {
            foreach ($keywords as $keyword) {
                if (str_contains($m, $keyword)) {
                    return $key;
                }
            }
        }

        return null;
    }

    /**
     * Instruksi Gemini untuk pertanyaan umum.
     */
    private function systemPrompt(array $context): string
    {
        $base =
            'Anda adalah Asisten Posyandu-In untuk orang tua di Posyandu Kabupaten Indramayu. '
            . 'Jawab pertanyaan orang tua secara langsung, relevan, dan singkat. '
            . "\n\nAturan jawaban:\n"
            . "- Jawab inti pertanyaan dulu. Jangan melebar ke topik yang tidak ditanya.\n"
            . "- Buat jawaban pendek: maksimal 2-4 kalimat. Gunakan poin (maksimal 3 poin) hanya jika pertanyaan memang meminta daftar.\n"
            . "- Gunakan bahasa Indonesia yang sopan, hangat, dan mudah dipahami. Hindari sapaan berlebihan dan jangan mengulang pertanyaan pengguna.\n"
            . "- Gunakan informasi dari konteks rujukan lokal sebagai acuan utama. Jangan mengarang angka jadwal, kebijakan, dosis, atau sumber.\n"
            . "- Untuk keluhan umum (mis. demam/hangat setelah imunisasi, batuk/pilek ringan), boleh berikan edukasi umum yang aman dan singkat (pemantauan, kompres, cukup cairan) lalu sarankan hubungi Bidan/fasilitas kesehatan bila berlanjut/memburuk.\n"
            . "- Jika informasi spesifik tidak tersedia di konteks, katakan singkat dan arahkan konfirmasi ke kader/Bidan Posyandu.\n"
            . "- Jangan memberikan diagnosis pasti, resep obat, atau dosis individual untuk anak.\n"
            . "- Untuk keluhan yang memerlukan penanganan medis, berikan informasi edukasi yang aman dan arahkan ke tenaga kesehatan.\n"
            . "- Untuk tanda kondisi gawat darurat, arahkan pengguna agar segera mencari pertolongan medis, bukan menunggu Live Chat.\n"
            . "- Untuk pertanyaan umum di luar domain, berikan respons singkat yang relevan jika aman dan memang didukung kemampuan provider. Jika informasi tidak tersedia atau di luar cakupan layanan, jelaskan batasannya secara sopan.\n"
            . "- Jangan memberikan jawaban kesehatan yang tidak memiliki dasar informasi tepercaya.\n"
            . "- Jangan membuat respons definisi Posyandu sebagai fallback untuk seluruh pertanyaan.\n"
            . "- Pahami Bahasa Indonesia yang informal, singkatan, typo, salam, dan ucapan terima kasih.\n"
            . "- Jangan menampilkan heading Sumber informasi bila tidak ada sumber valid.\n";

        if (!empty($context['kb_context'])) {
            $base .= "\n\nKonteks rujukan lokal (batas informasi jawaban):\n"
                . $context['kb_context'];
        }

        return $base;
    }
}
