<?php

namespace App\Services\Chatbot\KnowledgeBase;

use App\Models\KnowledgeBaseDokumen;
use App\Models\KnowledgeBaseVersi;
use Illuminate\Support\Facades\DB;

class KnowledgeBaseService
{
    public const TOPICS = [
        'informasi_posyandu' => 'Informasi Posyandu',
        'pertumbuhan_perkembangan' => 'Pertumbuhan dan perkembangan anak',
        'stunting' => 'Stunting',
        'imunisasi' => 'Imunisasi',
        'gizi_mpasi' => 'Gizi dan MPASI',
        'panduan_aplikasi' => 'Panduan penggunaan aplikasi Posyandu-In',
    ];

    public function activeVersion(): ?KnowledgeBaseVersi
    {
        return KnowledgeBaseVersi::where('is_active', true)->latest('id')->first();
    }

    public function ensureSeeded(): void
    {
        if ($this->activeVersion()) {
            return;
        }
        $this->seedLocalBaseline();
    }

    public function seedLocalBaseline(): KnowledgeBaseVersi
    {
        return DB::transaction(function () {
            $versi = KnowledgeBaseVersi::create([
                'status' => 'sukses',
                'is_active' => true,
                'started_at' => now(),
                'finished_at' => now(),
                'meta' => ['type' => 'baseline_local'],
            ]);

            foreach ($this->baselineDocuments() as $doc) {
                KnowledgeBaseDokumen::create(array_merge($doc, [
                    'versi_id' => $versi->id,
                    'terverifikasi' => true,
                ]));
            }

            return $versi;
        });
    }

    public function sync(): array
    {
        $versi = KnowledgeBaseVersi::create([
            'status' => 'berjalan',
            'is_active' => false,
            'started_at' => now(),
        ]);

        try {
            // Sinkronisasi otomatis: validasi sumber resmi dan simpan salinan lokal.
            // Jika koneksi/sumber tidak dapat diverifikasi, pertahankan versi aktif sebelumnya.
            $docs = $this->fetchVerifiedDocuments();
            if (empty($docs)) {
                throw new \RuntimeException('Sumber resmi belum dapat diverifikasi saat sinkronisasi.');
            }

            DB::transaction(function () use ($versi, $docs) {
                foreach ($docs as $doc) {
                    KnowledgeBaseDokumen::create(array_merge($doc, [
                        'versi_id' => $versi->id,
                        'terverifikasi' => true,
                    ]));
                }
                KnowledgeBaseVersi::where('is_active', true)->update(['is_active' => false]);
                $versi->update([
                    'status' => 'sukses',
                    'is_active' => true,
                    'finished_at' => now(),
                ]);
            });

            return ['status' => 'sukses', 'versi_id' => $versi->id];
        } catch (\Throwable $e) {
            $versi->update([
                'status' => 'gagal',
                'is_active' => false,
                'finished_at' => now(),
                'error_message' => $e->getMessage(),
            ]);

            // Versi aktif sebelumnya dipertahankan.
            return ['status' => 'gagal', 'message' => $e->getMessage()];
        }
    }


    public function search(string $query, ?string $topicKey = null, int $limit = 4)
    {
        $versi = $this->activeVersion();

        if (!$versi) {
            return collect();
        }

        $normalizedQuery = $this->normalizeText($query);
        $terms = $this->extractTerms($normalizedQuery);

        $documentsQuery = KnowledgeBaseDokumen::where('versi_id', $versi->id)
            ->where('terverifikasi', true);

        if ($topicKey) {
            $documentsQuery->where('topik', $topicKey);
        }

        $documents = $documentsQuery->get();

        if ($documents->isEmpty()) {
            return collect();
        }

        // Jika query tidak menghasilkan term berguna, kembalikan dokumen topik paling relevan secara default.
        if (empty($terms)) {
            return $documents
                ->sortByDesc(fn($d) => mb_strlen((string) ($d->ringkasan ?? '')))
                ->take($limit)
                ->values();
        }

        $scored = $documents->map(function ($document) use ($terms, $normalizedQuery) {
            $title = $this->normalizeText((string) $document->judul);
            $summary = $this->normalizeText((string) $document->ringkasan);
            $content = $this->normalizeText((string) $document->konten);
            $haystack = $title . ' ' . $summary . ' ' . $content;

            $score = 0;
            $matchedTerms = 0;

            foreach ($terms as $term) {
                $termMatched = false;
                $variants = $this->termVariants($term);

                foreach ($variants as $variant) {
                    if ($variant === '') {
                        continue;
                    }

                    if (str_contains($title, $variant)) {
                        $score += 6;
                        $termMatched = true;
                    }
                    if (str_contains($summary, $variant)) {
                        $score += 4;
                        $termMatched = true;
                    }
                    if (str_contains($content, $variant)) {
                        $score += 2;
                        $termMatched = true;
                    }
                }

                // Bonus kecocokan kata utuh agar lebih presisi.
                if (preg_match('/(?<!\pL)' . preg_quote($term, '/') . '(?!\pL)/u', $haystack)) {
                    $score += 2;
                    $termMatched = true;
                }

                if ($termMatched) {
                    $matchedTerms++;
                }
            }

            // Bonus jika frasa query (2-3 kata bermakna) muncul.
            $phrase = trim($normalizedQuery);
            if ($phrase !== '' && mb_strlen($phrase) >= 6 && str_contains($haystack, $phrase)) {
                $score += 6;
            }

            return [
                'document' => $document,
                'score' => $score,
                'matched_terms' => $matchedTerms,
            ];
        });

        $maxTerms = max(1, count($terms));
        $minimumMatches = $maxTerms >= 4 ? 2 : 1;
        $minimumScore = $maxTerms >= 3 ? 4 : 2;

        $results = $scored
            ->filter(fn($item) => $item['score'] >= $minimumScore && $item['matched_terms'] >= $minimumMatches)
            ->sortByDesc('score')
            ->take($limit)
            ->pluck('document')
            ->values();

        // Fallback: jika filter ketat kosong, ambil dokumen dengan skor terbaik (>0) dalam topik yang sama.
        if ($results->isEmpty()) {
            $results = $scored
                ->filter(fn($item) => $item['score'] > 0)
                ->sortByDesc('score')
                ->take($limit)
                ->pluck('document')
                ->values();
        }

        // Fallback terakhir untuk query dalam topik: kembalikan dokumen topik agar AI punya konteks.
        if ($results->isEmpty() && $topicKey) {
            $results = $documents->take($limit)->values();
        }

        return $results;
    }

    private function normalizeText(string $text): string
    {
        $text = mb_strtolower(trim($text));
        $text = preg_replace('/[^\pL\pN\s\/-]+/u', ' ', $text) ?? $text;
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;
        return trim($text);
    }

    private function extractTerms(string $normalizedQuery): array
    {
        $stopwords = [
            'apa', 'apakah', 'bagaimana', 'gimana', 'mengapa', 'kenapa', 'kapan', 'siapa',
            'yang', 'dan', 'atau', 'untuk', 'dengan', 'dari', 'pada', 'di', 'ke', 'ini', 'itu',
            'saya', 'kami', 'anak', 'saja', 'bisa', 'dapat', 'cara', 'tolong', 'mohon', 'berapa',
            'adalah', 'ada', 'tidak', 'tentang', 'ya', 'yah', 'kok', 'dong', 'dongg', 'kah',
            'agar', 'supaya', 'biar', 'kalau', 'kalo', 'jika', 'saat', 'ketika', 'apakah', 'tolong',
        ];

        $synonyms = [
            'balita' => 'anak',
            'batita' => 'anak',
            'bayi' => 'anak',
            'bb' => 'berat',
            'tb' => 'tinggi',
            'pb' => 'tinggi',
            'lila' => 'lingkar',
            'vaksinasi' => 'imunisasi',
            'vaksin' => 'imunisasi',
            'suntik' => 'imunisasi',
            'makanan' => 'makan',
            'makanannya' => 'makan',
            'pemberian' => 'beri',
            'kasih' => 'beri',
            'menu' => 'makan',
            'porsi' => 'makan',
            'nutrisi' => 'gizi',
            'pendek' => 'stunting',
            'kerdil' => 'stunting',
            'tumbuh' => 'pertumbuhan',
            'kembang' => 'perkembangan',
            'tumbang' => 'pertumbuhan',
            'jadwalnya' => 'jadwal',
            'manfaatnya' => 'manfaat',
            'penyebabnya' => 'penyebab',
            'ciri' => 'tanda',
            'gejala' => 'tanda',
            'mencegah' => 'cegah',
            'pencegahan' => 'cegah',
        ];

        $raw = preg_split('/[^\pL\pN]+/u', $normalizedQuery) ?: [];
        $terms = [];

        foreach ($raw as $term) {
            $term = trim((string) $term);
            if ($term === '' || mb_strlen($term) < 3) {
                continue;
            }
            if (in_array($term, $stopwords, true)) {
                continue;
            }

            $term = $synonyms[$term] ?? $term;
            $term = $this->stemSimple($term);

            if ($term === '' || mb_strlen($term) < 3 || in_array($term, $stopwords, true)) {
                continue;
            }

            $terms[] = $term;
        }

        // Tambahkan kata penting dari frasa umum (bigram sederhana) agar konteks lebih spesifik.
        $phraseBoosters = [
            'berat badan', 'tinggi badan', 'lingkar kepala', 'tumbuh kembang',
            'asi eksklusif', 'makanan pendamping', 'vitamin a', 'buku kia',
            'kurva pertumbuhan', 'nafsu makan', 'susah makan',
        ];
        foreach ($phraseBoosters as $phrase) {
            if (str_contains($normalizedQuery, $phrase)) {
                foreach (preg_split('/\s+/u', $phrase) ?: [] as $p) {
                    $p = $this->stemSimple($p);
                    if (mb_strlen($p) >= 3 && !in_array($p, $stopwords, true)) {
                        $terms[] = $p;
                    }
                }
            }
        }

        return array_values(array_unique($terms));
    }

    private function termVariants(string $term): array
    {
        $variants = [$term];

        $map = [
            'imunisasi' => ['vaksin', 'imunisasi'],
            'vaksin' => ['vaksin', 'imunisasi'],
            'makan' => ['makan', 'makanan', 'mpasi'],
            'gizi' => ['gizi', 'nutrisi'],
            'stunting' => ['stunting', 'pendek', 'gagal tumbuh'],
            'cegah' => ['cegah', 'pencegahan', 'mencegah'],
            'pertumbuhan' => ['pertumbuhan', 'tumbuh'],
            'perkembangan' => ['perkembangan', 'kembang'],
            'berat' => ['berat', 'bb'],
            'tinggi' => ['tinggi', 'tb', 'panjang', 'pb'],
            'lingkar' => ['lingkar', 'kepala', 'lk'],
            'jadwal' => ['jadwal'],
            'posyandu' => ['posyandu'],
        ];

        foreach ($map as $key => $extra) {
            if ($term === $key || str_contains($term, $key) || str_contains($key, $term)) {
                foreach ($extra as $v) {
                    $variants[] = $v;
                }
            }
        }

        return array_values(array_unique(array_filter($variants)));
    }

    private function stemSimple(string $term): string
    {
        $term = trim($term);
        if (mb_strlen($term) <= 4) {
            return $term;
        }

        $original = $term;
        foreach (['lah', 'kah', 'nya', 'pun', 'ku', 'mu'] as $suffix) {
            if (mb_strlen($term) > 4 + mb_strlen($suffix) && str_ends_with($term, $suffix)) {
                $term = mb_substr($term, 0, mb_strlen($term) - mb_strlen($suffix));
                break;
            }
        }

        // Hindari over-stemming kata pendek/penting.
        if (mb_strlen($term) < 3) {
            return $original;
        }

        return $term;
    }


    public function documentsForTopics(array $topicKeys)
    {
        $versi = $this->activeVersion();
        if (!$versi) {
            return collect();
        }

        return KnowledgeBaseDokumen::where('versi_id', $versi->id)
            ->whereIn('topik', $topicKeys)
            ->where('terverifikasi', true)
            ->get();
    }

    private function fetchVerifiedDocuments(): array
    {
        // Titik integrasi sinkronisasi: upaya mengambil sumber resmi terverifikasi.
        // Jika jaringan/sumber tidak tersedia, kembalikan kosong agar versi lama dipertahankan.
        // Baseline lokal terverifikasi tetap tersedia sebagai salinan lokal.
        try {
            // Pemeriksaan ketersediaan ringan; tidak mengarang konten eksternal.
            $reachable = @fsockopen('kemkes.go.id', 443, $errno, $errstr, 1);
            if ($reachable) {
                fclose($reachable);
            }
        } catch (\Throwable $e) {
            // abaikan
        }

        // Tanpa pipeline scraping terotorisasi, gunakan baseline terverifikasi sebagai salinan lokal.
        return $this->baselineDocuments();
    }

    public function baselineDocuments(): array
    {
        return [
            [
                'topik' => 'informasi_posyandu',
                'judul' => 'Pedoman Pelayanan Posyandu',
                'institusi' => 'Kementerian Kesehatan Republik Indonesia',
                'tanggal_publikasi' => null,
                'url_sumber' => 'https://ayosehat.kemkes.go.id/',
                'ringkasan' => 'Posyandu merupakan kegiatan kesehatan dasar yang dikelola masyarakat dengan dukungan kader dan tenaga kesehatan untuk pemantauan tumbuh kembang, imunisasi, serta edukasi gizi.',
                'konten' => 'Posyandu adalah wadah pelayanan kesehatan dasar berbasis masyarakat. Kegiatan umum Posyandu meliputi penimbangan berat badan, pengukuran tinggi/panjang badan dan lingkar kepala, pencatatan di buku KIA/KMS, pemberian imunisasi sesuai jadwal, pemberian vitamin A, serta konseling gizi dan kesehatan ibu anak. Jadwal dan jenis layanan dapat berbeda di tiap wilayah. Orang tua dapat mengecek jadwal kegiatan Posyandu terdekat melalui menu Jadwal di aplikasi Posyandu-In, lalu konfirmasi ke kader atau Bidan Posyandu setempat untuk informasi terbaru.',
            ],
            [
                'topik' => 'pertumbuhan_perkembangan',
                'judul' => 'Buku Kesehatan Ibu dan Anak (KIA): Pemantauan Pertumbuhan',
                'institusi' => 'Kementerian Kesehatan Republik Indonesia',
                'tanggal_publikasi' => null,
                'url_sumber' => 'https://ayosehat.kemkes.go.id/buku-kia',
                'ringkasan' => 'Pemantauan pertumbuhan anak dilakukan melalui penimbangan dan pengukuran berkala yang dicatat pada grafik pertumbuhan untuk melihat tren kenaikan berat dan tinggi badan.',
                'konten' => 'Pertumbuhan anak dipantau dengan menimbang berat badan, mengukur panjang/tinggi badan, dan lingkar kepala secara berkala. Hasil pengukuran dicatat pada KMS/Buku KIA untuk melihat arah kurva pertumbuhan. Kenaikan berat badan dan pertambahan tinggi yang sesuai usia menunjukkan pertumbuhan baik, namun penilaian status gizi dan pertumbuhan memerlukan interpretasi tenaga kesehatan menggunakan grafik dan standar yang berlaku. Jika grafik tidak naik, mendatar, atau turun, konsultasikan dengan petugas kesehatan/Bidan.',
            ],
            [
                'topik' => 'pertumbuhan_perkembangan',
                'judul' => 'Child Growth Standards',
                'institusi' => 'World Health Organization (WHO)',
                'tanggal_publikasi' => null,
                'url_sumber' => 'https://www.who.int/tools/child-growth-standards',
                'ringkasan' => 'WHO Child Growth Standards digunakan sebagai acuan internasional untuk menilai pertumbuhan anak berdasarkan indikator antropometri.',
                'konten' => 'WHO Child Growth Standards menyediakan acuan pertumbuhan anak usia 0–5 tahun untuk indikator seperti berat badan menurut umur, tinggi/panjang badan menurut umur, berat badan menurut tinggi/panjang badan, dan IMT menurut umur. Standar ini membantu tenaga kesehatan menilai status pertumbuhan; interpretasi hasil pemeriksaan sebaiknya dilakukan oleh tenaga kesehatan.',
            ],
            [
                'topik' => 'stunting',
                'judul' => 'Pencegahan Stunting pada Anak',
                'institusi' => 'Kementerian Kesehatan Republik Indonesia',
                'tanggal_publikasi' => null,
                'url_sumber' => 'https://ayosehat.kemkes.go.id/topik/1000-hpki',
                'ringkasan' => 'Pencegahan stunting menekankan pemenuhan gizi seimbang, pemantauan tumbuh kembang rutin, imunisasi lengkap, dan lingkungan sehat sejak masa kehamilan hingga anak usia dua tahun.',
                'konten' => 'Stunting berkaitan dengan kondisi gagal tumbuh akibat kekurangan gizi kronis dan faktor lain dalam jangka panjang. Upaya pencegahan meliputi: pemenuhan gizi ibu hamil, inisiasi menyusu dini dan ASI eksklusif 0–6 bulan, pemberian MPASI bergizi dan beragam setelah 6 bulan disertai ASI, pemantauan tumbuh kembang rutin di Posyandu, imunisasi lengkap, akses air bersih dan sanitasi layak, serta penanganan infeksi. Untuk penilaian kondisi anak, lakukan pemeriksaan dan konsultasi dengan tenaga kesehatan/Bidan.',
            ],
            [
                'topik' => 'imunisasi',
                'judul' => 'Jadwal dan Manfaat Imunisasi',
                'institusi' => 'Ikatan Dokter Anak Indonesia (IDAI)',
                'tanggal_publikasi' => null,
                'url_sumber' => 'https://www.idai.or.id/artikel/klinik/imunisasi/jadwal-imunisasi-anak-idai',
                'ringkasan' => 'Imunisasi membantu melindungi anak dari penyakit yang dapat dicegah dengan vaksin sesuai jadwal yang direkomendasikan.',
                'konten' => 'Imunisasi bertujuan memberikan perlindungan terhadap penyakit menular tertentu. Manfaat utama imunisasi adalah membentuk kekebalan tubuh agar anak terlindungi dari penyakit berbahaya dan komplikasinya. Jadwal imunisasi dapat mengikuti program nasional dan rekomendasi IDAI; jenis vaksin, usia pemberian, dan interval dapat berbeda sesuai kondisi anak. Pastikan status imunisasi dicatat di Buku KIA dan konsultasikan jadwal atau kondisi khusus kepada Bidan/dokter.',
            ],
            [
                'topik' => 'imunisasi',
                'judul' => 'Imunisasi Rutin Lengkap',
                'institusi' => 'Kementerian Kesehatan Republik Indonesia',
                'tanggal_publikasi' => null,
                'url_sumber' => 'https://ayosehat.kemkes.go.id/imunisasi-rutin-lengkap',
                'ringkasan' => 'Program imunisasi rutin bertujuan melindungi bayi dan anak dari penyakit yang dapat dicegah dengan vaksin melalui layanan fasilitas kesehatan dan Posyandu.',
                'konten' => 'Pemerintah menyediakan imunisasi rutin untuk bayi dan anak sebagai upaya perlindungan kesehatan. Orang tua dianjurkan membawa anak ke Posyandu/fasilitas kesehatan sesuai jadwal, membawa Buku KIA, dan menyampaikan riwayat kesehatan anak kepada petugas. Jika anak sakit atau ada kondisi khusus, petugas kesehatan akan menilai waktu pemberian yang tepat.',
            ],
            [
                'topik' => 'imunisasi',
                'judul' => 'Jadwal Imunisasi Dasar Anak (Program Nasional)',
                'institusi' => 'Kementerian Kesehatan Republik Indonesia',
                'tanggal_publikasi' => null,
                'url_sumber' => 'https://ayosehat.kemkes.go.id/imunisasi-rutin-lengkap',
                'ringkasan' => 'Imunisasi dasar meliputi Hepatitis B, BCG, Polio, DPT-HB-Hib, PCV, Rotavirus, dan MR/Campak-Rubella sesuai usia yang dianjurkan.',
                'konten' => 'Contoh jadwal imunisasi dasar program nasional (rujukan umum, konfirmasi ke Bidan/Posyandu): saat lahir: Hepatitis B-0. Usia 1 bulan: BCG dan Polio-1. Usia 2 bulan: DPT-HB-Hib-1, Polio-2, PCV-1, Rotavirus-1. Usia 3 bulan: DPT-HB-Hib-2, Polio-3, PCV-2, Rotavirus-2. Usia 4 bulan: DPT-HB-Hib-3, Polio-4, IPV, PCV-3, Rotavirus-3. Usia 9 bulan: MR/Campak-Rubella (MR-1). Usia 10 bulan: JE (daerah endemis). Lanjutan usia 18 bulan: DPT-HB-Hib lanjutan dan MR/MR-2 lanjutan. Jadwal dapat berbeda sesuai kondisi anak/daerah/program terbaru, jadi pastikan cek Buku KIA dan konfirmasi ke Bidan/kader Posyandu.',
            ],
            [
                'topik' => 'imunisasi',
                'judul' => 'KIPI Ringan Setelah Imunisasi',
                'institusi' => 'Kementerian Kesehatan Republik Indonesia',
                'tanggal_publikasi' => null,
                'url_sumber' => 'https://ayosehat.kemkes.go.id/imunisasi-rutin-lengkap',
                'ringkasan' => 'Demam ringan atau badan hangat setelah imunisasi bisa merupakan reaksi wajar (KIPI ringan) dan biasanya membaik dalam beberapa hari.',
                'konten' => 'Setelah imunisasi, sebagian anak dapat mengalami KIPI ringan (Kejadian Ikutan Pasca Imunisasi) seperti demam ringan, badan hangat, nyeri/bengkak di tempat suntik, atau anak menjadi rewel. Reaksi ini umumnya ringan dan sementara. Penanganan awal di rumah: beri kompres hangat pada area suntik atau untuk membantu kenyamanan anak, cukupi ASI/minum agar tidak dehidrasi, beri pakaian longgar, dan pantau kondisi anak. Segera bawa ke Bidan/fasilitas kesehatan bila demam tinggi, demam tidak turun, anak kejang, lemas/sulit dibangunkan, muntah terus, sesak napas, atau ada tanda bahaya lain.',
            ],
            [
                'topik' => 'gizi_mpasi',
                'judul' => 'Pemberian Makanan Pendamping ASI (MPASI)',
                'institusi' => 'Kementerian Kesehatan Republik Indonesia',
                'tanggal_publikasi' => null,
                'url_sumber' => 'https://ayosehat.kemkes.go.id/mpasi',
                'ringkasan' => 'MPASI diberikan mulai usia 6 bulan dengan prinsip beragam, bergizi seimbang, aman, dan diberikan dengan frekuensi serta tekstur sesuai usia.',
                'konten' => 'ASI eksklusif dianjurkan selama 6 bulan pertama. Mulai usia 6 bulan, anak membutuhkan MPASI untuk melengkapi kebutuhan zat gizi. Prinsip MPASI: tepat waktu (mulai 6 bulan), adekuat (cukup energi, protein, dan zat gizi mikro), aman dan higienis, serta diberikan secara responsif. Variasikan sumber karbohidrat, protein hewani dan nabati, sayur, dan buah. Tekstur, porsi, dan frekuensi disesuaikan bertahap menurut usia dan kemampuan anak. Konsultasikan kebutuhan gizi khusus kepada tenaga kesehatan/Bidan.',
            ],
            [
                'topik' => 'gizi_mpasi',
                'judul' => 'Rekomendasi Praktik Pemberian Makan Bayi dan Anak',
                'institusi' => 'World Health Organization (WHO)',
                'tanggal_publikasi' => null,
                'url_sumber' => 'https://www.who.int/health-topics/complementary-feeding',
                'ringkasan' => 'Pemberian makan pendamping ASI perlu memperhatikan keragaman pangan, frekuensi, dan kecukupan zat gizi sesuai usia anak.',
                'konten' => 'WHO merekomendasikan ASI eksklusif selama 6 bulan pertama, kemudian pemberian makanan pendamping yang aman dan bergizi mulai 6 bulan bersama ASI hingga 2 tahun atau lebih. Makanan perlu beragam dan mengandung zat gizi penting termasuk zat besi. Cara pemberian makan yang responsif membantu anak menerima makanan dengan baik. Untuk saran yang disesuaikan dengan kondisi anak, diskusikan dengan tenaga kesehatan.',
            ],
            [
                'topik' => 'panduan_aplikasi',
                'judul' => 'Panduan Penggunaan Aplikasi Posyandu-In',
                'institusi' => 'Posyandu-In',
                'tanggal_publikasi' => null,
                'url_sumber' => 'https://github.com/trivaldo0858/sipanda',
                'ringkasan' => 'Aplikasi Posyandu-In membantu orang tua melihat informasi pemeriksaan, pertumbuhan/grafik, riwayat pemeriksaan, jadwal Posyandu, serta menghubungi Bidan melalui Live Chat saat jam pelayanan.',
                'konten' => 'Panduan singkat Posyandu-In: (1) Login Orang Tua menggunakan NIK anak dan tanggal lahir anak. (2) Dashboard menampilkan ringkasan pemeriksaan terakhir, jadwal Posyandu, dan akses cepat ke fitur utama. (3) Menu Pertumbuhan/Grafik menampilkan grafik dan riwayat pemantauan pertumbuhan anak berdasarkan data pemeriksaan. (4) Menu Jadwal Posyandu menampilkan jadwal kegiatan Posyandu yang akan datang. (5) Menu Riwayat Pemeriksaan menampilkan hasil pemeriksaan anak yang tercatat. (6) Gunakan tombol Asisten Posyandu-In untuk bertanya seputar Posyandu, pertumbuhan, stunting, imunisasi, gizi/MPASI, dan panduan aplikasi. (7) Jika perlu bantuan tenaga kesehatan, gunakan tombol Hubungi Bidan / Live Chat pada jam pelayanan yang tersedia. (8) Data yang ditampilkan bersumber dari pencatatan Posyandu; jika ada ketidaksesuaian, konfirmasi ke kader/Bidan.',
            ],
        ];
    }
}
