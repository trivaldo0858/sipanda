<?php

namespace App\Services\Chatbot\AI;

use Illuminate\Support\Facades\Log;

class AIProviderService
{
    public function __construct(
        private GeminiProvider $gemini,
        private OllamaProvider $ollama,
        private LocalFallbackProvider $local,
    ) {
    }


    public function needsChildData(string $message): bool
    {
        $m = mb_strtolower(trim($message));

        $patterns = [
            'anak saya',
            'anak ku',
            'anakku',
            'berat badan anak',
            'berat anak',
            'tinggi badan anak',
            'tinggi anak',
            'lingkar kepala',
            'hasil pemeriksaan',
            'riwayat pemeriksaan',
            'perkembangan anak saya',
            'data anak',
            'prediksi stunting anak',
            'grafik anak',
            'pemeriksaan terakhir',
            'bb anak',
            'tb anak',
            'umur anak saya',
            'usia anak saya',
            'imunisasi anak saya',
            'apakah anak saya',
            'pertumbuhan anak saya',
            'status gizi anak',
            'status pertumbuhan anak',
            'hasil timbang',
            'hasil pengukuran',
        ];

        foreach ($patterns as $pattern) {
            if (str_contains($m, $pattern)) {
                return true;
            }
        }

        return false;
    }


    public function needsMedicalReferral(string $message): bool
    {
        $m = mb_strtolower($message);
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
        foreach ($patterns as $p) {
            if (str_contains($m, $p)) {
                return true;
            }
        }

        return false;
    }

    public function isOutOfScope(string $message, ?string $topicKey): bool
    {
        // Pemanggil utama mengirim topic_key dari ChatbotService. Untuk
        // pemanggilan langsung (mis. job/integrasi), tetap kenali pertanyaan
        // yang jelas berada dalam cakupan sebelum menolaknya.
        return $topicKey === null && $this->inferTopicKey($message) === null;
    }


    public function routeAndChat(string $message, array $chatHistory, array $context = []): array
    {
        $topicKey = $context['topic_key'] ?? $this->inferTopicKey($message);
        if ($topicKey !== null) {
            $context['topic_key'] = $topicKey;
        }

        if ($this->isOutOfScope($message, $topicKey)) {
            return $this->local->chat(
                [['role' => 'user', 'content' => $message]],
                ['topic_key' => null]
            );
        }
        $needsChild = $this->needsChildData($message)
            || !empty($context['force_child_context']);

        $promptContext = $context;

        if (!$needsChild) {
            unset($promptContext['child_summary']);
        }

        $system = $this->systemPrompt($promptContext);

        $messages = $chatHistory;
        $messages[] = ['role' => 'user', 'content' => $message];

        // Pertanyaan yang membutuhkan data pribadi anak.
        // Gemini tidak boleh menerima data anak.
        if ($needsChild) {
            if ($this->ollama->isAvailable()) {
                try {
                    return $this->ollama->chat(
                        $messages,
                        ['system' => $system]
                    );
                } catch (\Throwable $e) {
                    Log::warning(
                        'Chatbot: Ollama gagal untuk pertanyaan data anak. Menggunakan fallback lokal.',
                        ['error' => $e->getMessage()]
                    );
                }
            }

            $context['fallback_note'] = 'Layanan analisis data anak belum tersedia. Jawaban berikut berasal dari basis pengetahuan lokal dan belum menganalisis data pemeriksaan anak secara langsung. Silakan hubungi Bidan untuk mendapatkan penilaian lebih lanjut.';

            return $this->local->chat($messages, $context);
        }

        // Pertanyaan edukasi umum menggunakan Gemini.
        if ($this->gemini->isAvailable()) {
            try {
                $generalHistory = $this->safeGeneralHistory($chatHistory);
                $generalHistory[] = ['role' => 'user', 'content' => $message];

                return $this->gemini->chat($generalHistory, ['system' => $system]);
            } catch (\Throwable $e) {
                Log::warning(
                    'Chatbot: Gemini gagal. Langsung menggunakan fallback lokal.',
                    ['error' => $e->getMessage()]
                );
            }
        }

        $context['fallback_note'] = 'Jawaban ini diberikan dari basis pengetahuan lokal.';

        return $this->local->chat($messages, $context);
    }

    private function safeGeneralHistory(array $history): array
    {
        $safeHistory = [];
        $pendingUserMessage = null;

        foreach ($history as $turn) {
            $role = $turn['role'] ?? null;
            $content = trim((string) ($turn['content'] ?? ''));

            if ($content === '') {
                continue;
            }

            if (
                $role === 'assistant'
                && str_starts_with($content, 'Ringkasan percakapan sebelumnya:')
            ) {
                continue;
            }

            if ($role === 'user') {
                $pendingUserMessage = $content;

                continue;
            }

            if ($role !== 'assistant' || $pendingUserMessage === null) {
                continue;
            }

            if (!$this->needsChildData($pendingUserMessage)) {
                $safeHistory[] = ['role' => 'user', 'content' => $pendingUserMessage];
                $safeHistory[] = ['role' => 'assistant', 'content' => $content];
            }

            $pendingUserMessage = null;
        }

        return $safeHistory;
    }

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
                'pemeriksaan',
            ],
            'stunting' => ['stunting', 'gagal tumbuh'],
            'imunisasi' => ['imunisasi', 'vaksin', 'vaksinasi'],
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


    private function systemPrompt(array $context): string
    {
        $base = 'Anda adalah Asisten Posyandu-In untuk orang tua di Posyandu Kabupaten Indramayu. ' .
            'Gunakan bahasa Indonesia semi-formal, profesional, hangat, dan komunikatif. ' .
            'Jawab hanya terkait enam topik: informasi Posyandu, pertumbuhan dan perkembangan anak, stunting, imunisasi, gizi dan MPASI, serta panduan penggunaan aplikasi Posyandu-In. ' .
            'Tolak dengan sopan jika pertanyaan di luar topik tersebut. ' .
            'Jangan memberikan diagnosis medis atau resep pengobatan. ' .
            'Jika pertanyaan membutuhkan penilaian tenaga medis, sarankan untuk menghubungi Bidan. ' .
            'Gunakan riwayat percakapan yang tersedia untuk memahami pertanyaan lanjutan dan rujukan seperti "itu". Jawab pertanyaan terbaru secara langsung, tetap pada konteks yang relevan, dan minta klarifikasi jika maksudnya belum jelas. ' .
            'Jangan mengarang sumber atau referensi.';
        if (!empty($context['child_summary'])) {
            $base .= "\n\nKonteks anak (gunakan hanya jika relevan, jangan sebut NIK):\n" . $context['child_summary'];
        }
        if (!empty($context['kb_context'])) {
            $base .= "\n\nInformasi rujukan lokal:\n" . $context['kb_context'];
        }

        return $base;
    }
}
