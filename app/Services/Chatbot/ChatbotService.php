<?php

namespace App\Services\Chatbot;

use App\Models\Anak;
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

class ChatbotService
{
    public function __construct(
        private AIProviderService $ai,
        private KnowledgeBaseService $kb,
        private ScheduleService $scheduleService,
    ) {
    }

    public function getOrCreateConversation(string $nikAnak): Percakapan
    {
        $anak = Anak::findOrFail($nikAnak);

        $percakapan = Percakapan::firstOrCreate(
            ['nik_anak' => $nikAnak],
            [
                'id_posyandu' => $anak->id_posyandu,
                'last_activity_at' => now(),
            ]
        );

        return $percakapan;
    }

    public function classifyTopic(string $message, ?string $previousTopic = null): ?array
    {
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
                'bb',
                'tb',
                'imt',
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
                'protein',
                'sayuran',
                'buah',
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
                $pattern = '/(?<![\pL\pN])' . preg_quote($keyword, '/') . '(?![\pL\pN])/u';

                if (preg_match($pattern, $m)) {
                    return [
                        'key' => $key,
                        'label' => KnowledgeBaseService::TOPICS[$key] ?? $key,
                    ];
                }
            }
        }

        if (preg_match('/\b(halo|hai|assalamualaikum|pagi|siang|sore|malam|terima kasih|makasih)\b/u', $m)) {
            return [
                'key' => 'panduan_aplikasi',
                'label' => KnowledgeBaseService::TOPICS['panduan_aplikasi'],
            ];
        }

        if ($previousTopic && $this->isFollowUpMessage($m)) {
            return [
                'key' => $previousTopic,
                'label' => KnowledgeBaseService::TOPICS[$previousTopic] ?? $previousTopic,
            ];
        }

        return null;
    }

    private function getPreviousTopic(Percakapan $percakapan): ?string
    {
        $messages = PesanPercakapan::where('percakapan_id', $percakapan->id)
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

    private function isFollowUpMessage(string $message): bool
    {
        $message = mb_strtolower(trim($message));

        $patterns = [
            'bagaimana',
            'kenapa',
            'mengapa',
            'apa manfaatnya',
            'apa akibatnya',
            'jelaskan lagi',
            'jelaskan lebih lanjut',
            'contohnya',
            'berapa',
            'kapan',
            'lalu bagaimana',
            'terus bagaimana',
            'kalau begitu',
            'hal tersebut',
            'yang tadi',
            'itu bagaimana',
            'apakah begitu',
            'bagaimana dengan',
        ];

        foreach ($patterns as $pattern) {
            if (str_contains($message, $pattern)) {
                return true;
            }
        }

        return false;
    }

    private function previousQuestionNeedsChild(Percakapan $percakapan): bool
    {
        $messages = PesanPercakapan::where('percakapan_id', $percakapan->id)
            ->where('pengirim', 'orang_tua')
            ->latest('id')
            ->limit(10)
            ->get();

        foreach ($messages as $message) {
            if ($this->ai->needsChildData($message->isi)) {
                return true;
            }

            if ($this->classifyTopic($message->isi)) {
                return false;
            }
        }

        return false;
    }

    public function handleUserMessage(
        Percakapan $percakapan,
        string $message,
        ?string $attachmentRoute = null
    ): array {
        $this->kb->ensureSeeded();

        $previousTopic = $this->getPreviousTopic($percakapan);
        $topic = $this->classifyTopic($message, $previousTopic);
        $needsMedical = $this->ai->needsMedicalReferral($message);

        $needsChild = $this->ai->needsChildData($message)
            || (
                $this->isFollowUpMessage($message)
                && $this->previousQuestionNeedsChild($percakapan)
            );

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
                ->whereIn('status', ['menunggu', 'sedang_dilayani'])
                ->latest('id')
                ->first();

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

            if (!$topic) {
                $reply = 'Mohon maaf, saya hanya dapat membantu topik seputar informasi Posyandu, pertumbuhan dan perkembangan anak, stunting, imunisasi, gizi dan MPASI, serta panduan penggunaan aplikasi Posyandu-In. Silakan ajukan pertanyaan terkait topik tersebut, ya.';

                $aiMsg = PesanPercakapan::create([
                    'percakapan_id' => $percakapan->id,
                    'pengirim' => 'ai',
                    'isi' => $reply,
                    'sumber' => [],
                    'tipe_pesan' => 'text',
                ]);

                Notifikasi::create([
                    'nik_anak' => $percakapan->nik_anak,
                    'pesan' => 'Chatbot mengirim pesan baru.',
                    'tgl_kirim' => now(),
                    'status' => 'Belum Dibaca',
                    'jenis_notif' => 'Chatbot',
                ]);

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

            $docs = $this->kb->search($message, $topic['key'], 3);

            $kbContext = $docs->map(
                fn($d) => "- {$d->judul} ({$d->institusi}): "
                    . ($d->ringkasan ?: mb_substr((string) $d->konten, 0, 300))
            )->implode("\n");

            $sources = $docs->map(fn($d) => [
                'judul' => $d->judul,
                'institusi' => $d->institusi,
                'tanggal_publikasi' => optional($d->tanggal_publikasi)->toDateString(),
                'url' => $d->url_sumber,
            ])->values()->all();

            $childSummary = $needsChild
                ? $this->buildChildSummary($percakapan->nik_anak)
                : null;

            $history = $this->buildAiHistory($percakapan, $userMsg->id);

            $result = $this->ai->routeAndChat($message, $history, [
                'topic_key' => $topic['key'],
                'kb_context' => $kbContext,
                'child_summary' => $childSummary,
                'force_child_context' => $needsChild,
            ]);

            $reply = $result['content'] ?? '';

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

            Notifikasi::create([
                'nik_anak' => $percakapan->nik_anak,
                'pesan' => 'Chatbot mengirim pesan baru.',
                'tgl_kirim' => now(),
                'status' => 'Belum Dibaca',
                'jenis_notif' => 'Chatbot',
            ]);

            $this->updateSummary($percakapan, $message, $reply);

            $bidan = $this->scheduleService->bidanPendampingUntukAnak(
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
                    $lines[] = 'Status TB/U: ' . ($tb['kategori'] ?? '-');
                }

                $prediksi = $this->latestPredictionSummary($anak);

                if ($prediksi) {
                    $lines[] = 'Prediksi risiko stunting terbaru: ' . $prediksi;
                }
            } catch (\Throwable $e) {
                // Abaikan kesalahan analisis.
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

            if (($a1['tersedia'] ?? false) !== true || ($a0['tersedia'] ?? false) !== true) {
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

    public function buildAiHistory(
        Percakapan $percakapan,
        ?int $excludeMessageId = null
    ): array {
        $summary = RingkasanKonteksPercakapan::where(
            'percakapan_id',
            $percakapan->id
        )->first();

        $history = [];

        if ($summary && $summary->ringkasan) {
            $history[] = [
                'role' => 'assistant',
                'content' => 'Ringkasan percakapan sebelumnya: ' . $summary->ringkasan,
            ];
        }

        $query = PesanPercakapan::where('percakapan_id', $percakapan->id)
            ->whereIn('pengirim', ['orang_tua', 'ai']);

        if ($excludeMessageId !== null) {
            $query->where('id', '!=', $excludeMessageId);
        }

        $messages = $query
            ->orderByDesc('id')
            ->limit(8)
            ->get()
            ->reverse()
            ->values();

        foreach ($messages as $msg) {
            $history[] = [
                'role' => $msg->pengirim === 'orang_tua'
                    ? 'user'
                    : 'assistant',
                'content' => (string) $msg->isi,
            ];
        }

        return $history;
    }

    private function updateSummary(
        Percakapan $percakapan,
        string $user,
        string $ai
    ): void {
        $row = RingkasanKonteksPercakapan::firstOrNew([
            'percakapan_id' => $percakapan->id,
        ]);

        $prev = $row->ringkasan ? $row->ringkasan . ' ' : '';

        $snippet = 'Orang tua: '
            . mb_substr($user, 0, 120)
            . ' | Asisten: '
            . mb_substr($ai, 0, 160);

        $row->ringkasan = mb_substr($prev . $snippet, -2000);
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
        $showContact = $offerContact || $canContact;

        $buttonActive = $canContact && (
            !$konsultasiAktif
            || !in_array(
                $konsultasiAktif->status,
                ['menunggu', 'sedang_dilayani'],
                true
            )
        );

        return [
            'percakapan' => [
                'id' => $percakapan->id,
                'judul' => $percakapan->judul,
            ],
            'message' => $this->serializeMessage($aiMsg, $attachmentRoute),
            'contact_bidan' => [
                'visible' => true,
                'active' => $buttonActive,
                'next_schedule' => $nextSchedule,
                'has_active_consultation' => $konsultasiAktif
                    && in_array(
                        $konsultasiAktif->status,
                        ['menunggu', 'sedang_dilayani'],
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
            'created_at' => optional($msg->created_at)->toIso8601String(),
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
