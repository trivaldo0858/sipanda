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
            'demam tinggi',
            'kejang',
            'sesak',
            'muntah terus',
            'diare parah',
            'darurat',
            'sakit parah',
            'pengobatan',
            'antibiotik',
            'dokter harus',
            'penyakit apa',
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
        if ($this->gemini->isAvailable()) {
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
                    ]
                );
            }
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
            ],

            'pertumbuhan_perkembangan' => [
                'pertumbuhan',
                'perkembangan',
                'berat badan',
                'tinggi badan',
                'lingkar kepala',
            ],

            'stunting' => [
                'stunting',
                'gagal tumbuh',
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
            ],

            'panduan_aplikasi' => [
                'aplikasi',
                'posyandu-in',
                'dashboard',
                'kata sandi',
                'password',
                'cara login',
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
            . 'Gunakan bahasa Indonesia yang profesional, hangat, dan mudah dipahami. '
            . 'Jawab hanya pertanyaan umum yang berkaitan dengan informasi Posyandu, pertumbuhan dan perkembangan anak, stunting, imunisasi, gizi dan MPASI, serta panduan penggunaan aplikasi Posyandu-In. '
            . 'Jangan memberikan diagnosis medis, resep, atau dosis obat. '
            . 'Jika pertanyaan membutuhkan pemeriksaan atau penilaian tenaga medis, sarankan pengguna menghubungi Bidan. '
            . 'Jawab berdasarkan informasi yang tersedia. Jangan mengarang sumber, jadwal, atau kebijakan. '
            . 'Jika informasi tidak tersedia, sampaikan dengan jujur bahwa informasi tersebut belum tersedia. '
            . 'Gunakan riwayat percakapan yang diberikan hanya untuk memahami konteks pertanyaan umum. '
            . 'Jangan meminta, menebak, atau mengungkap data pribadi anak.';

        if (!empty($context['kb_context'])) {
            $base .= "\n\nInformasi rujukan lokal:\n"
                . $context['kb_context'];
        }

        return $base;
    }
}
