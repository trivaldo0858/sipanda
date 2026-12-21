@extends('layouts.orang_tua')

@section('title', 'Dashboard')

@section('content')
    @php
        $tanggalSekarang = now();
        $tanggalLahir = $anak?->tgl_lahir
            ? \Carbon\Carbon::parse($anak->tgl_lahir)
            : null;

        $usiaAnak = $tanggalLahir
            ? $tanggalLahir->diff($tanggalSekarang)
            : null;

        $jadwalPosyandu = ($jadwalTerdekat ?? collect())->first();
        $jadwalImunisasi = ($jadwalImunisasiTerdekat ?? collect())->first();

        $jadwal = null;

        if ($jadwalPosyandu && $jadwalImunisasi) {
            $tanggalPosyandu = \Carbon\Carbon::parse(
                $jadwalPosyandu->tgl_kegiatan
            );

            $tanggalImunisasi = \Carbon\Carbon::parse(
                $jadwalImunisasi->tanggal_jadwal
            );

            $jadwal = $tanggalImunisasi->lte($tanggalPosyandu)
                ? (object) [
                    'jenis' => 'Imunisasi',
                    'tgl_kegiatan' => $jadwalImunisasi->tanggal_jadwal,
                    'agenda' => 'Imunisasi ' . $jadwalImunisasi->nama_vaksin
                        . ' dosis ' . $jadwalImunisasi->urutan_dosis,
                    'lokasi' => $jadwalImunisasi->alamat_praktik,
                    'waktu_tampilan' => $jadwalImunisasi->waktu,
                ]
                : (object) [
                    'jenis' => 'Posyandu',
                    'tgl_kegiatan' => $jadwalPosyandu->tgl_kegiatan,
                    'agenda' => $jadwalPosyandu->agenda,
                    'lokasi' => $jadwalPosyandu->lokasi,
                    'waktu_tampilan' => $jadwalPosyandu->waktu
                        ? \Carbon\Carbon::parse($jadwalPosyandu->waktu)->format('H:i')
                        : null,
                ];
        } elseif ($jadwalImunisasi) {
            $jadwal = (object) [
                'jenis' => 'Imunisasi',
                'tgl_kegiatan' => $jadwalImunisasi->tanggal_jadwal,
                'agenda' => 'Imunisasi ' . $jadwalImunisasi->nama_vaksin
                    . ' dosis ' . $jadwalImunisasi->urutan_dosis,
                'lokasi' => $jadwalImunisasi->alamat_praktik,
                'waktu_tampilan' => $jadwalImunisasi->waktu,
            ];
        } elseif ($jadwalPosyandu) {
            $jadwal = (object) [
                'jenis' => 'Posyandu',
                'tgl_kegiatan' => $jadwalPosyandu->tgl_kegiatan,
                'agenda' => $jadwalPosyandu->agenda,
                'lokasi' => $jadwalPosyandu->lokasi,
                'waktu_tampilan' => $jadwalPosyandu->waktu
                    ? \Carbon\Carbon::parse($jadwalPosyandu->waktu)->format('H:i')
                    : null,
            ];
        }
        $pemeriksaan = $pemeriksaanTerakhir ?? null;

        $awalBulan = $tanggalSekarang->copy()->startOfMonth();
        $akhirBulan = $tanggalSekarang->copy()->endOfMonth();
        $jumlahHari = $akhirBulan->day;
        $hariPertama = $awalBulan->dayOfWeekIso; // Senin = 1

        $daftarJadwalPosyandu = $jadwalPosyanduBulanIni ?? collect();
        $daftarJadwalImunisasi = $jadwalImunisasiBulanIni ?? collect();

        /*
         * Data kalender interaktif.
         *
         * Jadwal Posyandu diambil dari seluruh jadwal unit anak agar penanda
         * tetap akurat ketika pengguna berpindah bulan. Jadwal imunisasi
         * menggunakan target yang sudah dihitung controller dari data anak.
         */
        $jadwalPosyanduKalender = $jadwalPosyanduKalender ?? $daftarJadwalPosyandu;
        $jadwalImunisasiKalender = $semuaJadwalImunisasi ?? $daftarJadwalImunisasi;

        $eventKalender = [];

        foreach ($jadwalPosyanduKalender as $itemJadwal) {
            if (empty($itemJadwal->tgl_kegiatan)) {
                continue;
            }

            $eventKalender[] = [
                'tanggal' => \Carbon\Carbon::parse($itemJadwal->tgl_kegiatan)->toDateString(),
                'jenis' => 'Posyandu',
                'nama' => !empty($itemJadwal->agenda)
                    ? (string) $itemJadwal->agenda
                    : 'Kegiatan Posyandu',
                'waktu' => !empty($itemJadwal->waktu)
                    ? \Carbon\Carbon::parse($itemJadwal->waktu)->format('H:i')
                    : null,
                'lokasi' => !empty($itemJadwal->lokasi)
                    ? (string) $itemJadwal->lokasi
                    : null,
                'keterangan' => null,
            ];
        }


        foreach ($daftarJadwalImunisasi as $itemImunisasi) {
            $tanggalImunisasi = $itemImunisasi->tanggal_jadwal ?? null;

            if (!$tanggalImunisasi) {
                continue;
            }

            $tanggalImunisasi = $tanggalImunisasi instanceof \Carbon\CarbonInterface
                ? $tanggalImunisasi->toDateString()
                : \Carbon\Carbon::parse($tanggalImunisasi)->toDateString();

            $eventKalender[] = [
                'tanggal' => $tanggalImunisasi,
                'jenis' => 'Imunisasi',
                'nama' => trim(
                    'Imunisasi ' . ($itemImunisasi->nama_vaksin ?? '')
                    . ' dosis ' . ($itemImunisasi->urutan_dosis ?? '-')
                ),
                'waktu' => $itemImunisasi->waktu ?? null,
                'lokasi' => $itemImunisasi->alamat_praktik ?? null,
                'keterangan' => $itemImunisasi->status ?? null,
            ];
        }
    @endphp

    <div class="space-y-7 pb-20">
        <section class="dashboard-welcome px-1 sm:px-2">
            <h1>
                Selamat Datang, Bunda!
            </h1>

            <p>
                {{ \Illuminate\Support\Str::title($anak?->nama_anak ?? 'Data anak belum tersedia') }}

                @if ($usiaAnak)
                    , {{ $usiaAnak->y }} Tahun {{ $usiaAnak->m }} Bulan
                @endif
            </p>
        </section>
        {{-- Data Pemeriksaan Terakhir --}}
        <section id="perkembangan-anak" class="scroll-mt-6 space-y-6">

            {{-- Judul section --}}
            <div class="dashboard-section-heading">
                <span class="dashboard-section-bar" aria-hidden="true"></span>

                <h2>Data Pemeriksaan Terakhir</h2>
            </div>

            {{-- Kartu pemeriksaan --}}
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">

                {{-- Berat badan --}}
                <article class="dashboard-metric-card">

                    <div class="min-w-0 flex-1">
                        <p class="dashboard-metric-label">
                            Berat Badan
                        </p>

                        <p class="dashboard-metric-value">
                            @if ($pemeriksaan?->berat_badan !== null)
                                {{ number_format((float) $pemeriksaan->berat_badan, 2, '.', '') }}
                                <span class="dashboard-metric-unit">KG</span>
                            @else
                                —
                            @endif
                        </p>
                    </div>

                    <div class="dashboard-metric-icon">


                        <svg xmlns="http://www.w3.org/2000/svg" width="37" height="37" viewBox="0 0 24 24" fill="none"
                            stroke="#155DFC" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">

                            <!-- Badan timbangan -->
                            <rect x="3.5" y="2.5" width="17" height="19" rx="3" />

                            <!-- Panel indikator analog -->
                            <path
                                d="M7 7.5
                                                                                                                                                                                                                                                                                                                                                                                                                                     C7 5.6 9.2 4.7 12 4.7
                                                                                                                                                                                                                                                                                                                                                                                                                                     C14.8 4.7 17 5.6 17 7.5
                                                                                                                                                                                                                                                                                                                                                                                                                                     L15.8 10
                                                                                                                                                                                                                                                                                                                                                                                                                                     C13.3 10.8 10.7 10.8 8.2 10
                                                                                                                                                                                                                                                                                                                                                                                                                                     Z" />

                            <!-- Jarum penunjuk -->
                            <path d="M12 9.7 L10.2 6.8" />

                        </svg>

                    </div>
                </article>

                {{-- Tinggi badan --}}
                <article class="dashboard-metric-card">

                    <div class="min-w-0 flex-1">
                        <p class="dashboard-metric-label">
                            Tinggi Badan
                        </p>

                        <p class="dashboard-metric-value">
                            @if ($pemeriksaan?->tinggi_badan !== null)
                                {{ number_format((float) $pemeriksaan->tinggi_badan, 2, '.', '') }}
                                <span class="dashboard-metric-unit">CM</span>
                            @else
                                —
                            @endif
                        </p>
                    </div>

                    <div class="dashboard-metric-icon">

                        <svg xmlns="http://www.w3.org/2000/svg" width="37" height="37" viewBox="0 0 24 24" fill="none"
                            stroke="#155DFC" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"
                            aria-label="Ikon pengukur tinggi badan" role="img">
                            <path d="M8 2.5h8v19H8z" />
                            <path d="M8 6h5" />
                            <path d="M8 9h3" />
                            <path d="M8 12h5" />
                            <path d="M8 15h3" />
                            <path d="M8 18h5" />
                        </svg>
                    </div>
                </article>

                {{-- Lingkar kepala --}}
                <article class="dashboard-metric-card">

                    <div class="min-w-0 flex-1">
                        <p class="dashboard-metric-label">
                            Lingkar Kepala
                        </p>

                        <p class="dashboard-metric-value">
                            @if ($pemeriksaan?->lingkar_kepala !== null)
                                {{ number_format((float) $pemeriksaan->lingkar_kepala, 2, '.', '') }}
                                <span class="dashboard-metric-unit">CM</span>
                            @else
                                —
                            @endif
                        </p>
                    </div>

                    <div class="dashboard-metric-icon">



                        <svg xmlns="http://www.w3.org/2000/svg" width="45" height="45" viewBox="0 0 48 48" fill="none">
                            <path fill-rule="evenodd" clip-rule="evenodd"
                                d="M14.698 29.3103C13.3292 27.7399 11.0369 24.3692 11.0004 20.046C9.37497 19.8203 7.96011 19.5407 6.90689 19.1989C6.3859 19.0299 5.83306 18.8081 5.37048 18.4979C4.99757 18.2477 4.12207 17.5607 4.12207 16.3433C4.12207 15.126 4.99757 14.4389 5.37048 14.1888C5.83306 13.8785 6.3859 13.6568 6.90689 13.4877C7.9764 13.1407 9.41884 12.8577 11.076 12.6302C11.3012 12.5993 11.5318 12.5693 11.7677 12.54C11.1667 13.3346 10.6049 14.1069 10.2221 14.7813C9.28649 14.9362 8.48727 15.1072 7.84965 15.2907C7.8171 15.3001 7.78497 15.3095 7.75327 15.319C6.70615 15.6306 6.12207 15.9776 6.12207 16.3433C6.12207 16.7091 6.70615 17.0561 7.75327 17.3677C7.78497 17.3772 7.8171 17.3866 7.84965 17.3959C8.70174 17.6412 9.84241 17.864 11.2114 18.0561C11.5177 16.6423 12.1849 15.0602 13.3906 13.6681C15.2076 11.5703 18.1646 10 22.6704 10C24.9378 10 26.6467 10.2886 28.0399 10.8294C29.4444 11.3746 30.4647 12.1516 31.3788 13.0293C31.4485 13.0962 31.5201 13.1638 31.5929 13.2325C32.1852 13.7916 32.8549 14.4237 33.1923 15.3546C33.4972 16.1957 33.8824 17.2303 34.3005 18.3398C36.7656 18.0989 38.7655 17.7742 40.0793 17.3959C40.1119 17.3866 40.1441 17.377 40.1757 17.3677C41.2228 17.0561 41.8069 16.7091 41.8069 16.3433C41.8069 15.9776 41.2228 15.6306 40.1757 15.319C39.5093 15.1266 38.8102 14.9726 38 14.8311V17.5L34 14L38 10V12.8026C39.1771 12.9963 40.2074 13.2235 41.0221 13.4877C41.5431 13.6568 42.0959 13.8785 42.5585 14.1888C42.9314 14.4389 43.8069 15.126 43.8069 16.3433C43.8069 17.5607 42.9314 18.2477 42.5585 18.4979C42.0959 18.8081 41.5431 19.0299 41.0221 19.1989C39.9526 19.546 38.5101 19.829 36.8529 20.0564C36.2809 20.135 35.6733 20.2081 35.0342 20.2755C35.6697 21.9443 36.3181 23.6286 36.8371 24.9715C37.5146 26.7244 36.4363 28.5964 34.7018 28.9848V31.0186C34.7018 32.6754 33.3587 34.0186 31.7018 34.0186H28.7165V38H26.7165V32.0186H31.7018C32.2541 32.0186 32.7018 31.5709 32.7018 31.0186V27.0578H34.0354C34.7401 27.0578 35.2256 26.3499 34.9716 25.6925C34.399 24.2114 33.6665 22.3075 32.9663 20.4645C30.2948 20.6742 27.2219 20.7923 23.9645 20.7923C19.8785 20.7923 16.0831 20.6066 13.0058 20.2871C13.1321 24.0642 15.296 27.0269 16.4302 28.2459L16.698 28.5337V38H14.698V29.3103Z"
                                fill="#155DFC" />
                        </svg>


                    </div>
                </article>

            </div>
        </section>



        {{-- Prediksi Risiko Stunting --}}
        <section id="prediksi-stunting" class="scroll-mt-6 space-y-4">

            {{-- Judul section --}}
            <div class="dashboard-section-heading">
                <span class="dashboard-section-bar" aria-hidden="true"></span>

                <div>
                    <h2>Prediksi Risiko Stunting</h2>
                </div>
            </div>

            {{-- Card hasil prediksi --}}
            @php
                $statusPrediksi = $prediksiStunting['status'] ?? null;

                $daftarProbabilitas = [
                    'rendah' => [
                        'label' => 'Rendah',
                        'deskripsi' => 'Hasil prediksi menunjukkan kategori risiko rendah berdasarkan data pertumbuhan terbaru.',
                    ],
                    'sedang' => [
                        'label' => 'Sedang',
                        'deskripsi' => 'Hasil prediksi menunjukkan kategori risiko sedang berdasarkan data pertumbuhan terbaru.',
                    ],
                    'tinggi' => [
                        'label' => 'Tinggi',
                        'deskripsi' => 'Hasil prediksi menunjukkan kategori risiko tinggi berdasarkan data pertumbuhan terbaru.',
                    ],
                ];

                $probabilitasModel = is_array($prediksiStunting['probabilities'] ?? null)
                    ? $prediksiStunting['probabilities']
                    : [];

                $persentaseProbabilitas = [];
                $totalPersentase = 0.0;

                foreach ($daftarProbabilitas as $kunci => $info) {
                    $nilai = $probabilitasModel[$kunci] ?? null;

                    if (!is_numeric($nilai)) {
                        $persentaseProbabilitas[$kunci] = null;
                        continue;
                    }

                    /*
                     * Python mengembalikan probabilitas desimal 0-1.
                     * Konversi ke persen hanya dilakukan satu kali di sini.
                     */
                    $persen = max(0, min(1, (float) $nilai)) * 100;
                    $persentaseProbabilitas[$kunci] = $persen;
                    $totalPersentase += $persen;
                }

                $kategoriPrediksi = strtolower(
                    (string) ($prediksiStunting['prediction'] ?? '')
                );

                $kategoriTampil = array_key_exists($kategoriPrediksi, $daftarProbabilitas)
                    ? $kategoriPrediksi
                    : null;

                $semuaProbabilitasTersedia = !in_array(
                    null,
                    $persentaseProbabilitas,
                    true
                );

                $prediksiBerhasil = $statusPrediksi === 'success'
                    && $kategoriTampil !== null
                    && $semuaProbabilitasTersedia;

                $alasanPrediksi = $prediksiBerhasil
                    ? null
                    : ($prediksiStunting['reason'] ?? (
                        $statusPrediksi === 'success' ? 'invalid_probability' : null
                    ));

                $statusMeta = match (true) {
                    $prediksiBerhasil => [
                        'label' => 'Hasil tersedia',
                        'class' => 'is-success',
                    ],
                    $statusPrediksi === 'disabled' => [
                        'label' => 'Belum tersedia',
                        'class' => 'is-neutral',
                    ],
                    in_array($alasanPrediksi, ['prediction_failed', 'invalid_probability'], true) => [
                        'label' => 'Belum dapat ditampilkan',
                        'class' => 'is-danger',
                    ],
                    default => [
                        'label' => 'Belum tersedia',
                        'class' => 'is-warning',
                    ],
                };

                $judulBelumTersedia = match ($alasanPrediksi) {
                    'no_exam' => 'Data pemeriksaan belum tersedia',
                    'insufficient_exams' => 'Data pemeriksaan belum mencukupi',
                    'anthropometry_unavailable' => 'Data pertumbuhan belum lengkap',
                    'invalid_data' => 'Data pertumbuhan belum lengkap',
                    'invalid_probability' => 'Hasil prediksi belum dapat ditampilkan',
                    'prediction_failed' => 'Hasil prediksi belum dapat ditampilkan',
                    'simulation_disabled' => 'Prediksi belum tersedia',
                    default => 'Hasil prediksi belum tersedia',
                };

                $probabilitasKategoriTerpilih = $prediksiBerhasil
                    ? $persentaseProbabilitas[$kategoriTampil]
                    : null;
            @endphp

            <div class="dashboard-prediction-card">

                {{-- Header prediksi --}}
                <div class="dashboard-prediction-header">
                    <div class="dashboard-prediction-header-main">
                        <div class="dashboard-prediction-header-icon" aria-hidden="true">
                            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none"
                                stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z" />
                                <path d="m9 12 2 2 4-4" />
                            </svg>
                        </div>

                        <div class="min-w-0">
                            <h3 class="dashboard-prediction-title">
                                Hasil Prediksi Risiko Stunting
                            </h3>

                            <p class="dashboard-prediction-description">
                                Berikut hasil prediksi berdasarkan data
                                pertumbuhan anak.
                            </p>
                        </div>
                    </div>

                    <span class="dashboard-prediction-status {{ $statusMeta['class'] }}">
                        <span class="dashboard-prediction-status-dot" aria-hidden="true"></span>
                        {{ $statusMeta['label'] }}
                    </span>
                </div>

                @if ($prediksiBerhasil)
                    <div class="dashboard-prediction-body">

                        <div class="dashboard-prediction-grid">

                            {{-- Hasil utama --}}
                            <div class="dashboard-prediction-highlight is-{{ $kategoriTampil }}">
                                <div class="dashboard-prediction-highlight-icon" aria-hidden="true">
                                    @if ($kategoriTampil === 'rendah')
                                        <svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" viewBox="0 0 24 24"
                                            fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                                            stroke-linejoin="round">
                                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                                            <path d="m9 11 3 3L22 4" />
                                        </svg>
                                    @elseif ($kategoriTampil === 'sedang')
                                        <svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" viewBox="0 0 24 24"
                                            fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                                            stroke-linejoin="round">
                                            <circle cx="12" cy="12" r="10" />
                                            <path d="M12 8v4" />
                                            <path d="M12 16h.01" />
                                        </svg>
                                    @else
                                        <svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" viewBox="0 0 24 24"
                                            fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                                            stroke-linejoin="round">
                                            <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z" />
                                            <path d="M12 9v4" />
                                            <path d="M12 17h.01" />
                                        </svg>
                                    @endif
                                </div>

                                <p class="dashboard-prediction-highlight-label">
                                    Kategori risiko
                                </p>

                                <p class="dashboard-prediction-highlight-value">
                                    {{ $daftarProbabilitas[$kategoriTampil]['label'] }}
                                </p>

                                <p class="dashboard-prediction-highlight-description">
                                    {{ $daftarProbabilitas[$kategoriTampil]['deskripsi'] }}
                                </p>

                                <div class="dashboard-prediction-highlight-probability">
                                    <span>Probabilitas kategori ini</span>
                                    <strong>
                                        {{ number_format($probabilitasKategoriTerpilih, 1, ',', '.') }}%
                                    </strong>
                                </div>
                            </div>

                            {{-- Probabilitas setiap kategori --}}
                            <div class="dashboard-prediction-probabilities">
                                <div class="dashboard-prediction-probabilities-header">
                                    <h4>Probabilitas tiap kategori</h4>

                                    <span class="dashboard-prediction-total">
                                        Total {{ number_format($totalPersentase, 1, ',', '.') }}%
                                    </span>
                                </div>

                                <div class="dashboard-prediction-probability-list">
                                    @foreach ($daftarProbabilitas as $kunci => $info)
                                        @php
                                            $persen = $persentaseProbabilitas[$kunci];
                                        @endphp

                                        <div class="dashboard-prediction-probability is-{{ $kunci }}">
                                            <div class="dashboard-prediction-probability-label">
                                                <span class="dashboard-prediction-probability-name">
                                                    <span class="dashboard-prediction-probability-dot" aria-hidden="true"></span>
                                                    {{ $info['label'] }}
                                                </span>

                                                <span class="dashboard-prediction-probability-value">
                                                    {{ number_format($persen, 1, ',', '.') }}%
                                                </span>
                                            </div>

                                            <div class="dashboard-prediction-probability-track" role="progressbar"
                                                aria-label="Probabilitas risiko {{ $info['label'] }}" aria-valuemin="0"
                                                aria-valuemax="100" aria-valuenow="{{ number_format($persen, 1, '.', '') }}">
                                                <div class="dashboard-prediction-probability-fill"
                                                    style="width: {{ number_format($persen, 2, '.', '') }}%">
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        {{-- Informasi tambahan --}}
                        <div class="dashboard-prediction-meta">
                            <div class="dashboard-prediction-meta-item">
                                <span class="dashboard-prediction-meta-icon" aria-hidden="true">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24"
                                        fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                                        stroke-linejoin="round">
                                        <rect x="3" y="5" width="18" height="16" rx="2" />
                                        <path d="M16 3v4M8 3v4M3 10h18" />
                                    </svg>
                                </span>

                                <div class="min-w-0">
                                    <p class="dashboard-prediction-meta-label">
                                        Pemeriksaan terakhir
                                    </p>

                                    <p class="dashboard-prediction-meta-value">
                                        @if ($pemeriksaan?->tgl_periksa)
                                            {{ \Carbon\Carbon::parse($pemeriksaan->tgl_periksa)->translatedFormat('d F Y') }}
                                        @else
                                            Belum tersedia
                                        @endif
                                    </p>
                                </div>
                            </div>

                            <div class="dashboard-prediction-meta-item">
                                <span class="dashboard-prediction-meta-icon" aria-hidden="true">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24"
                                        fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                                        stroke-linejoin="round">
                                        <path d="M3 12h4l2.5-7 4 14 2.5-7h5" />
                                    </svg>
                                </span>

                                <div class="min-w-0">
                                    <p class="dashboard-prediction-meta-label">
                                        Informasi hasil
                                    </p>

                                    <p class="dashboard-prediction-meta-value">
                                        Hasil prediksi diperbarui berdasarkan
                                        pemeriksaan pertumbuhan anak.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="dashboard-prediction-empty">
                        <div class="dashboard-prediction-empty-icon" aria-hidden="true">
                            <svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" viewBox="0 0 24 24" fill="none"
                                stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M9 2h6a2 2 0 0 1 2 2v2H7V4a2 2 0 0 1 2-2Z" />
                                <path d="M7 4H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2h-2" />
                                <path d="M9 12h6M9 16h6" />
                            </svg>
                        </div>

                        <h4>{{ $judulBelumTersedia }}</h4>

                        <p>
                            {{ $prediksiStunting['message'] ?? 'Hasil prediksi belum dapat ditampilkan.' }}
                        </p>
                    </div>
                @endif

                {{-- Disclaimer --}}
                <div class="dashboard-prediction-disclaimer">
                    <span class="dashboard-prediction-disclaimer-icon" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10" />
                            <path d="M12 16v-4" />
                            <path d="M12 8h.01" />
                        </svg>
                    </span>

                    <p>
                        Hasil ini merupakan informasi pendukung pemantauan
                        pertumbuhan anak dan bukan diagnosis medis.
                    </p>
                </div>
            </div>

        </section>



        {{-- Styling khusus kalender dan jadwal --}}
        @push('styles')
            <style>
                .dashboard-schedule-grid {
                    display: grid;
                    grid-template-columns: minmax(0, 1.55fr) minmax(0, 1fr);
                    gap: 24px;
                    align-items: start;
                }

                .dashboard-calendar-weekdays,
                .dashboard-calendar-days {
                    display: grid;
                    grid-template-columns: repeat(7, minmax(0, 1fr));
                }

                .dashboard-calendar-day {
                    position: relative;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    min-width: 0;
                    height: 44px;
                    padding: 0;
                    border: 0;
                    border-radius: 12px;
                    background: transparent;
                    color: inherit;
                    font: inherit;
                    cursor: pointer;
                    -webkit-tap-highlight-color: transparent;
                }

                .dashboard-calendar-day--empty {
                    cursor: default;
                    pointer-events: none;
                }

                .dashboard-calendar-number {
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    width: 32px;
                    height: 32px;
                    border: 2px solid transparent;
                    border-radius: 9999px;
                    color: #475569;
                    font-size: 13px;
                    line-height: 1;
                    transition: background-color .2s ease, border-color .2s ease, color .2s ease;
                }

                .dashboard-calendar-day:hover:not(.is-selected) .dashboard-calendar-number {
                    background: #F1F5F9;
                }

                .dashboard-calendar-day.is-today .dashboard-calendar-number {
                    border-color: #155DFC;
                    color: #155DFC;
                    font-weight: 700;
                }

                .dashboard-calendar-day.is-today:hover:not(.is-selected) .dashboard-calendar-number {
                    background: #EFF6FF;
                }

                .dashboard-calendar-day.is-selected .dashboard-calendar-number {
                    border-color: #155DFC;
                    background: #155DFC;
                    color: #FFFFFF;
                    font-weight: 700;
                }

                .dashboard-calendar-day.is-today.is-selected .dashboard-calendar-number {
                    outline: 2px solid #155DFC;
                    outline-offset: 2px;
                }

                .dashboard-calendar-dot {
                    position: absolute;
                    left: 50%;
                    bottom: 0;
                    width: 5px;
                    height: 5px;
                    margin-left: -2.5px;
                    border-radius: 9999px;
                    background: #155DFC;
                }

                .dashboard-calendar-day:focus-visible {
                    outline: 2px solid #93C5FD;
                    outline-offset: 1px;
                }

                .dashboard-calendar-nav {
                    display: inline-flex;
                    align-items: center;
                    gap: 6px;
                    flex-shrink: 0;
                }

                .dashboard-calendar-nav-button {
                    display: inline-flex;
                    width: 34px;
                    height: 34px;
                    align-items: center;
                    justify-content: center;
                    border: 1px solid #DCE9FF;
                    border-radius: 10px;
                    background: #FFFFFF;
                    color: #155DFC;
                    cursor: pointer;
                    transition: background-color .2s ease, border-color .2s ease;
                }

                .dashboard-calendar-nav-button:hover {
                    border-color: #BFD6FF;
                    background: #EFF6FF;
                }

                .dashboard-calendar-nav-button:focus-visible {
                    outline: 2px solid #93C5FD;
                    outline-offset: 2px;
                }

                .dashboard-calendar-nav-button svg {
                    display: block;
                    width: 16px;
                    height: 16px;
                    flex: 0 0 16px;
                }

                .dashboard-calendar-month {
                    min-width: 108px;
                    padding: 8px 12px;
                    border-radius: 10px;
                    background: #EBF3FF;
                    color: #155DFC;
                    font-size: 13px;
                    font-weight: 800;
                    line-height: 1.3;
                    text-align: center;
                    white-space: nowrap;
                }

                .dashboard-calendar-legend {
                    display: flex;
                    flex-wrap: wrap;
                    align-items: center;
                    gap: 6px 18px;
                    padding: 11px 16px;
                    border-top: 1px solid #F1F5F9;
                    background: #FFFFFF;
                }

                .dashboard-calendar-legend-item {
                    display: inline-flex;
                    align-items: center;
                    gap: 7px;
                    color: #64748B;
                    font-size: 11px;
                    line-height: 1.4;
                }

                .dashboard-calendar-legend-marker {
                    display: block;
                    flex: 0 0 auto;
                }

                .dashboard-calendar-legend-marker.is-today {
                    width: 12px;
                    height: 12px;
                    border: 2px solid #155DFC;
                    border-radius: 9999px;
                    background: #FFFFFF;
                }

                .dashboard-calendar-legend-marker.is-event {
                    width: 6px;
                    height: 6px;
                    border-radius: 9999px;
                    background: #155DFC;
                }

                .dashboard-calendar-legend-marker.is-selected {
                    width: 12px;
                    height: 12px;
                    border-radius: 9999px;
                    background: #155DFC;
                }

                .dashboard-calendar-detail {
                    padding: 14px 16px 16px;
                    border-top: 1px solid #F1F5F9;
                    background: #FFFFFF;
                }

                .dashboard-calendar-detail-header {
                    display: flex;
                    flex-wrap: wrap;
                    align-items: flex-start;
                    justify-content: space-between;
                    gap: 10px;
                    margin-bottom: 10px;
                }

                .dashboard-calendar-detail-eyebrow {
                    margin: 0;
                    color: #155DFC;
                    font-size: 9px;
                    font-weight: 800;
                    line-height: 1.4;
                    letter-spacing: .8px;
                    text-transform: uppercase;
                }

                .dashboard-calendar-detail-title {
                    margin: 2px 0 0;
                    color: #172B4D;
                    font-size: 13px;
                    font-weight: 750;
                    line-height: 1.45;
                }

                .dashboard-calendar-detail-count {
                    flex-shrink: 0;
                    padding: 3px 8px;
                    border-radius: 999px;
                    background: #EFF6FF;
                    color: #155DFC;
                    font-size: 10px;
                    font-weight: 750;
                    line-height: 1.5;
                    white-space: nowrap;
                }

                .dashboard-calendar-event-list {
                    display: flex;
                    flex-direction: column;
                    gap: 8px;
                    min-width: 0;
                }

                .dashboard-calendar-event {
                    display: flex;
                    flex-direction: column;
                    gap: 6px;
                    min-width: 0;
                    padding: 10px 11px;
                    border: 1px solid #EEF2F7;
                    border-radius: 12px;
                    background: #F8FAFC;
                }

                .dashboard-calendar-event-head {
                    display: flex;
                    flex-wrap: wrap;
                    align-items: flex-start;
                    gap: 7px;
                    min-width: 0;
                }

                .dashboard-calendar-event-badge {
                    display: inline-flex;
                    flex-shrink: 0;
                    align-items: center;
                    padding: 2px 7px;
                    border-radius: 999px;
                    font-size: 9px;
                    font-weight: 800;
                    line-height: 1.5;
                    letter-spacing: .3px;
                    text-transform: uppercase;
                    white-space: nowrap;
                }

                .dashboard-calendar-event-badge.is-posyandu {
                    background: #DBEAFE;
                    color: #155DFC;
                }

                .dashboard-calendar-event-badge.is-imunisasi {
                    background: #DCFCE7;
                    color: #15803D;
                }

                .dashboard-calendar-event-title {
                    flex: 1 1 150px;
                    min-width: 0;
                    margin: 0;
                    color: #1E293B;
                    font-size: 12px;
                    font-weight: 700;
                    line-height: 1.5;
                    overflow-wrap: anywhere;
                }

                .dashboard-calendar-event-meta {
                    display: flex;
                    flex-wrap: wrap;
                    gap: 3px 12px;
                    min-width: 0;
                }

                .dashboard-calendar-event-meta-item {
                    display: inline-flex;
                    align-items: baseline;
                    gap: 3px;
                    min-width: 0;
                    color: #64748B;
                    font-size: 11px;
                    line-height: 1.5;
                }

                .dashboard-calendar-event-meta-item strong {
                    color: #475569;
                    font-weight: 700;
                }

                .dashboard-calendar-event-note {
                    margin: 0;
                    color: #64748B;
                    font-size: 10.5px;
                    line-height: 1.5;
                }

                .dashboard-calendar-detail-empty {
                    display: flex;
                    align-items: flex-start;
                    gap: 10px;
                    min-width: 0;
                    padding: 11px 12px;
                    border: 1px dashed #D8E1EE;
                    border-radius: 12px;
                    background: #F8FAFC;
                }

                .dashboard-calendar-detail-empty-icon {
                    display: flex;
                    width: 34px;
                    height: 34px;
                    flex: 0 0 34px;
                    align-items: center;
                    justify-content: center;
                    border-radius: 10px;
                    background: #EFF6FF;
                    color: #155DFC;
                }

                .dashboard-calendar-detail-empty-icon svg {
                    display: block;
                    width: 18px;
                    height: 18px;
                    flex: 0 0 18px;
                }

                .dashboard-calendar-detail-empty-copy {
                    min-width: 0;
                }

                .dashboard-calendar-detail-empty-title {
                    margin: 0;
                    color: #334155;
                    font-size: 12px;
                    font-weight: 700;
                    line-height: 1.5;
                }

                .dashboard-calendar-detail-empty-text {
                    margin: 2px 0 0;
                    color: #64748B;
                    font-size: 11px;
                    line-height: 1.55;
                }

                @media (max-width: 1023px) {
                    .dashboard-schedule-grid {
                        grid-template-columns: minmax(0, 1fr);
                    }
                }

                @media (max-width: 480px) {
                    .dashboard-calendar-day {
                        height: 40px;
                    }

                    .dashboard-calendar-number {
                        width: 29px;
                        height: 29px;
                        font-size: 12px;
                    }

                    .dashboard-calendar-dot {
                        bottom: 0;
                        width: 4px;
                        height: 4px;
                        margin-left: -2px;
                    }

                    .dashboard-calendar-month {
                        min-width: 96px;
                        padding: 7px 9px;
                        font-size: 12px;
                    }

                    .dashboard-calendar-legend {
                        gap: 6px 14px;
                        padding: 10px 12px;
                    }

                    .dashboard-calendar-legend-item {
                        font-size: 10.5px;
                    }

                    .dashboard-calendar-detail {
                        padding: 12px;
                    }
                }

                /* Layar sangat sempit: jaga area klik dan navigasi tetap muat. */
                @media (max-width: 340px) {
                    .dashboard-calendar-weekdays {
                        font-size: 10.5px;
                    }

                    .dashboard-calendar-day {
                        height: 38px;
                    }

                    .dashboard-calendar-number {
                        width: 23px;
                        height: 23px;
                        font-size: 11px;
                    }

                    .dashboard-calendar-nav {
                        gap: 4px;
                    }

                    .dashboard-calendar-nav-button {
                        width: 30px;
                        height: 30px;
                    }

                    .dashboard-calendar-nav-button svg {
                        width: 14px;
                        height: 14px;
                        flex-basis: 14px;
                    }

                    .dashboard-calendar-month {
                        min-width: 82px;
                        padding: 6px 8px;
                        font-size: 11.5px;
                    }
                }


                /* Pastikan ikon pada empty state tidak membesar */
                .dashboard-empty-state-icon svg {
                    display: block !important;
                    width: 28px !important;
                    height: 28px !important;
                    min-width: 28px !important;
                    min-height: 28px !important;
                    max-width: 28px !important;
                    max-height: 28px !important;
                    flex: 0 0 28px !important;
                }

                /* Jarak judul ke panel, konsisten dengan ringkasan pemeriksaan */
                .dashboard-content-section {
                    display: flex;
                    flex-direction: column;
                    gap: 16px;
                    min-width: 0;
                }

                /* Jarak isi section yang memakai heading dengan subjudul */
                .dashboard-section-content {
                    display: flex;
                    flex-direction: column;
                    gap: 16px;
                    min-width: 0;
                    margin-top: 16px;
                }

                /* =========================================
                                                                                                                                                                                                                                                                                                                                                                   CHATBOT FLOATING BUTTON & POPUP
                                                                                                                                                                                                                                                                                                                                                                ========================================= */

                .dashboard-chatbot-widget {
                    position: fixed;
                    right: max(24px, env(safe-area-inset-right));
                    bottom: max(24px, env(safe-area-inset-bottom));
                    z-index: 10050;
                }

                .dashboard-chatbot-button {
                    position: relative;
                    display: flex;
                    width: 64px;
                    height: 64px;
                    align-items: center;
                    justify-content: center;
                    padding: 0;
                    border: none;
                    border-radius: 0;
                    background: transparent;
                    box-shadow: none;
                    cursor: pointer;
                    transition: transform .2s ease;
                    -webkit-tap-highlight-color: transparent;
                    overflow: visible;
                }

                .dashboard-chatbot-button:hover {
                    background: transparent;
                    box-shadow: none;
                    transform: scale(1.06);
                }

                .dashboard-chatbot-button:focus,
                .dashboard-chatbot-button:focus-visible {
                    outline: none;
                    box-shadow: none;
                }

                .dashboard-chatbot-button img {
                    display: block;
                    width: 64px;
                    height: 64px;
                    padding: 0;
                    object-fit: contain;
                    pointer-events: none;
                }

                .dashboard-chatbot-button:focus-visible::before {
                    background: url('/assets/Friendly Posyandu Health Robot.png') center / contain no-repeat;
                }

                .dashboard-chatbot-button:focus-visible,
                .dashboard-chatbot-close:focus-visible,
                .dashboard-chatbot-icon-button:focus-visible,
                .dashboard-chatbot-send:focus-visible,
                .dashboard-chatbot-photo:focus-within,
                .dashboard-chatbot-search-input:focus-visible,
                .dashboard-chatbot-input:focus-visible {
                    outline: 3px solid #93C5FD;
                    outline-offset: 2px;
                }

                .dashboard-chatbot-overlay {
                    position: fixed;
                    z-index: 10060;
                    box-sizing: border-box;
                    overflow: hidden;
                    opacity: 0;
                    visibility: hidden;
                    pointer-events: none;
                    transition: opacity .2s ease, visibility .2s ease;
                }

                .dashboard-chatbot-overlay.is-open {
                    opacity: 1;
                    visibility: visible;
                    pointer-events: auto;
                }

                .dashboard-chatbot-backdrop {
                    position: absolute;
                    inset: 0;
                    background: rgba(15, 23, 42, .06);
                    border-radius: inherit;
                    border: 0;
                    outline: none;
                }

                .dashboard-chatbot-panel {
                    position: absolute;
                    right: 24px;
                    bottom: 24px;
                    z-index: 1;
                    display: flex;
                    flex-direction: column;
                    width: min(440px, calc(100% - 48px));
                    height: min(700px, calc(100% - 48px));
                    max-height: calc(100% - 48px);
                    min-height: min(440px, calc(100% - 48px));
                    overflow: hidden;
                    box-sizing: border-box;
                    border: 1px solid #E2E8F0;
                    border-radius: 20px;
                    background: #FFFFFF;
                    box-shadow: 0 10px 30px rgba(15, 23, 42, .12), 0 2px 8px rgba(15, 23, 42, .08);
                    transform: translateY(12px) scale(.98);
                    transform-origin: right bottom;
                    opacity: 0;
                    transition: transform .25s ease, opacity .25s ease;
                }

                .dashboard-chatbot-overlay.is-open .dashboard-chatbot-panel {
                    transform: translateY(0) scale(1);
                    opacity: 1;
                }

                .dashboard-chatbot-header {
                    display: flex;
                    flex: 0 0 auto;
                    align-items: center;
                    justify-content: space-between;
                    gap: 12px;
                    min-height: 78px;
                    padding: 16px 18px;
                    background: #155DFC;
                    color: #FFFFFF;
                    border-bottom: 1px solid #E2E8F0;
                }

                .dashboard-chatbot-brand {
                    display: flex;
                    min-width: 0;
                    align-items: center;
                    gap: 10px;
                }

                .dashboard-chatbot-avatar {
                    display: flex;
                    width: 40px;
                    height: 40px;
                    flex: 0 0 40px;
                    align-items: center;
                    justify-content: center;
                    border: none;
                    border-radius: 0;
                    background: transparent;
                    overflow: hidden;
                }

                .dashboard-chatbot-avatar img {
                    display: block;
                    width: 100%;
                    height: 100%;
                    object-fit: contain;
                }

                .dashboard-chatbot-brand-title {
                    margin: 0;
                    overflow: hidden;
                    color: #FFFFFF;
                    font-size: 14px;
                    font-weight: 700;
                    line-height: 1.35;
                    text-overflow: ellipsis;
                    white-space: nowrap;
                }

                .dashboard-chatbot-brand-subtitle {
                    margin: 3px 0 0;
                    overflow: hidden;
                    color: #BDD7FF;
                    font-size: 10px;
                    font-weight: 500;
                    line-height: 1.4;
                    text-overflow: ellipsis;
                    white-space: nowrap;
                }

                .dashboard-chatbot-header-actions {
                    display: flex;
                    flex: 0 0 auto;
                    align-items: center;
                    gap: 4px;
                }

                .dashboard-chatbot-close,
                .dashboard-chatbot-icon-button {
                    display: flex;
                    width: 38px;
                    height: 38px;
                    align-items: center;
                    justify-content: center;
                    flex: 0 0 38px;
                    border: 0;
                    border-radius: 10px;
                    background: rgba(255, 255, 255, .14);
                    color: #FFFFFF;
                    cursor: pointer;
                    transition: background-color .18s ease, color .18s ease;
                    -webkit-tap-highlight-color: transparent;
                }

                .dashboard-chatbot-close:hover,
                .dashboard-chatbot-icon-button:hover {
                    background: rgba(255, 255, 255, .25);
                }

                .dashboard-chatbot-close svg,
                .dashboard-chatbot-icon-button svg {
                    width: 18px;
                    height: 18px;
                }

                .dashboard-chatbot-search-bar {
                    flex: 0 0 auto;
                    padding: 12px 16px;
                    border-bottom: 1px solid #E8EEF7;
                    background: #FFFFFF;
                }

                .dashboard-chatbot-search-wrap {
                    display: flex;
                    align-items: center;
                    gap: 8px;
                    min-width: 0;
                }

                .dashboard-chatbot-search-input {
                    min-width: 0;
                    width: 100%;
                    height: 40px;
                    padding: 0 12px;
                    border: 1px solid #D9E3F1;
                    border-radius: 11px;
                    background: #F8FAFC;
                    color: #334155;
                    font-family: inherit;
                    font-size: 12px;
                    line-height: 1.4;
                }

                .dashboard-chatbot-search-input::placeholder {
                    color: #94A3B8;
                }

                .dashboard-chatbot-search-clear,
                .dashboard-chatbot-history-close {
                    display: inline-flex;
                    min-height: 40px;
                    align-items: center;
                    justify-content: center;
                    flex: 0 0 auto;
                    padding: 0 8px;
                    border: 0;
                    background: transparent;
                    color: #155DFC;
                    cursor: pointer;
                    font-family: inherit;
                    font-size: 11px;
                    font-weight: 700;
                }

                .dashboard-chatbot-consultation-status {
                    margin-top: 8px;
                    padding: 9px 11px;
                    border: 1px solid #DCEBFF;
                    border-radius: 10px;
                    background: #F4F8FF;
                    color: #475569;
                    font-size: 11px;
                    line-height: 1.5;
                }

                .dashboard-chatbot-history {
                    flex: 0 0 auto;
                    max-height: 238px;
                    overflow-y: auto;
                    padding: 14px 16px;
                    border-bottom: 1px solid #E8EEF7;
                    background: #FFFFFF;
                }

                .dashboard-chatbot-history-heading {
                    display: flex;
                    align-items: flex-start;
                    justify-content: space-between;
                    gap: 12px;
                    margin-bottom: 11px;
                }

                .dashboard-chatbot-history-title {
                    margin: 0;
                    color: #1E293B;
                    font-size: 13px;
                    font-weight: 800;
                    line-height: 1.4;
                }

                .dashboard-chatbot-history-description {
                    margin: 3px 0 0;
                    color: #94A3B8;
                    font-size: 11px;
                    line-height: 1.4;
                }

                .dashboard-chatbot-history-list {
                    display: flex;
                    flex-direction: column;
                    gap: 7px;
                }

                .dashboard-chatbot-history-empty {
                    margin: 0;
                    padding: 10px 11px;
                    border-radius: 10px;
                    background: #F8FAFC;
                    color: #64748B;
                    font-size: 11px;
                    line-height: 1.5;
                }

                .dashboard-chatbot-history-item {
                    display: block;
                    min-height: 44px;
                    border: 1px solid #E8EEF7;
                    border-radius: 10px;
                    background: #F8FAFC;
                    cursor: pointer;
                    font-family: inherit;
                    transition: background-color .18s ease, border-color .18s ease;
                }

                .dashboard-chatbot-history-item:hover {
                    border-color: #CFE0FF;
                    background: #F4F8FF;
                }

                .dashboard-chatbot-body {
                    display: flex;
                    flex: 1 1 auto;
                    flex-direction: column;
                    min-height: 0;
                    gap: 12px;
                    overflow-x: hidden;
                    overflow-y: auto;
                    padding: 18px 16px;
                    background: #F8FAFD;
                    overscroll-behavior: contain;
                    -webkit-overflow-scrolling: touch;
                }

                .dashboard-chatbot-body::-webkit-scrollbar,
                .dashboard-chatbot-history::-webkit-scrollbar {
                    width: 5px;
                }

                .dashboard-chatbot-message {
                    max-width: 92%;
                    padding: 13px 14px;
                    border: 1px solid #DCE7F8;
                    border-radius: 15px 15px 15px 5px;
                    background: #FFFFFF;
                    color: #334155;
                    box-shadow: 0 2px 5px rgba(15, 23, 42, .03);
                }

                .dashboard-chatbot-message-row {
                    width: 100%;
                }

                .dashboard-chatbot-message p {
                    margin: 0;
                }

                .dashboard-chatbot-message-icon {
                    display: flex;
                    width: 28px;
                    height: 28px;
                    align-items: center;
                    justify-content: center;
                    margin-bottom: 8px;
                    border-radius: 9px;
                    background: #EFF6FF;
                    color: #155DFC;
                }

                .dashboard-chatbot-bubble {
                    max-width: 88%;
                    padding: 11px 13px;
                    border-radius: 15px 15px 5px 15px;
                    overflow-wrap: anywhere;
                    box-shadow: 0 2px 5px rgba(15, 23, 42, .04);
                }

                .dashboard-chatbot-bubble p {
                    margin: 0;
                    font-size: 13px;
                    line-height: 1.65;
                }

                .dashboard-chatbot-bubble .chatbot-message-author {
                    margin-bottom: 5px;
                    font-size: 10px;
                    font-weight: 800;
                    line-height: 1.4;
                }

                .dashboard-chatbot-bubble .chatbot-message-time {
                    margin-top: 7px;
                    color: #94A3B8;
                    font-size: 10px;
                    line-height: 1.4;
                    text-align: right;
                }

                .dashboard-chatbot-bubble.user {
                    border: 0;
                    border-radius: 15px 15px 5px 15px;
                    background: #155DFC;
                    color: #FFFFFF;
                }

                .dashboard-chatbot-bubble.user .chatbot-message-time {
                    color: #DCEBFF;
                }

                .dashboard-chatbot-bubble.ai,
                .dashboard-chatbot-bubble.bidan {
                    border: 1px solid #DCE7F8;
                    border-radius: 15px 15px 15px 5px;
                    background: #FFFFFF;
                    color: #334155;
                }

                .dashboard-chatbot-bubble.system {
                    border-color: #E2E8F0;
                    border-radius: 15px;
                    background: #F1F5F9;
                    color: #475569;
                }

                .dashboard-chatbot-bubble img {
                    display: block;
                    max-width: 100%;
                    max-height: 220px;
                    border: 1px solid #DCE3ED;
                    border-radius: 10px;
                    object-fit: cover;
                }

                .dashboard-chatbot-sources {
                    margin-top: 9px;
                    border-top: 1px solid #E8EEF7;
                    padding-top: 7px;
                }

                .dashboard-chatbot-sources summary {
                    color: #155DFC;
                    cursor: pointer;
                    font-size: 11px;
                    font-weight: 800;
                }

                .dashboard-chatbot-typing {
                    flex: 0 0 auto;
                    padding: 8px 16px;
                    background: #F8FAFD;
                }

                .dashboard-chatbot-typing-indicator {
                    display: inline-flex;
                    align-items: center;
                    gap: 6px;
                    padding: 8px 10px;
                    border-radius: 12px 12px 8px 8px;
                    background: #F0F4F8;
                    color: #64748B;
                    font-size: 11px;
                    line-height: 1.4;
                }

                .dashboard-chatbot-typing-dots {
                    display: inline-flex;
                    gap: 3px;
                    align-items: center;
                }

                .dashboard-chatbot-typing-dots span {
                    display: block;
                    width: 5px;
                    height: 5px;
                    border-radius: 999px;
                    background: #1E40AF;
                    animation: chatbot-bounce 1s infinite ease-in-out;
                }

                .dashboard-chatbot-typing-dots span:nth-child(2) {
                    animation-delay: .15s;
                }

                .dashboard-chatbot-typing-dots span:nth-child(3) {
                    animation-delay: .3s;
                }

                @keyframes chatbot-bounce {

                    0%,
                    80%,
                    100% {
                        transform: translateY(0);
                        opacity: .45;
                    }

                    40% {
                        transform: translateY(-3px);
                        opacity: 1;
                    }
                }

                .dashboard-chatbot-quick,
                .dashboard-chatbot-contact {
                    flex: 0 0 auto;
                    border-top: 1px solid #E2E8F0;
                    background: #FFFFFF;
                }

                .dashboard-chatbot-quick-inner {
                    padding: 12px 16px 13px;
                }

                .dashboard-chatbot-eyebrow {
                    margin: 0 0 8px;
                    color: #64748B;
                    font-size: 10px;
                    font-weight: 800;
                    letter-spacing: .08em;
                    line-height: 1.4;
                    text-transform: uppercase;
                }

                .dashboard-chatbot-quick-list {
                    display: grid;
                    grid-template-columns: repeat(2, minmax(0, 1fr));
                    gap: 7px;
                    max-height: 92px;
                    overflow-y: auto;
                }

                .dashboard-chatbot-quick-button {
                    min-width: 0;
                    min-height: 40px;
                    padding: 8px 10px;
                    border: 1px solid #E2E8F0;
                    border-radius: 10px;
                    background: #F8FAFD;
                    color: #1E40AF;
                    cursor: pointer;
                    font-family: inherit;
                    font-size: 11px;
                    font-weight: 700;
                    line-height: 1.4;
                    text-align: left;
                    transition: background-color .18s ease, border-color .18s ease;
                }

                .dashboard-chatbot-quick-button:hover {
                    border-color: #CBD5E1;
                    background: #F1F5F9;
                }

                .dashboard-chatbot-contact-inner {
                    display: flex;
                    flex-wrap: wrap;
                    align-items: center;
                    gap: 8px 10px;
                    padding: 10px 16px;
                }

                .dashboard-chatbot-contact-inner .chatbot-contact-status {
                    flex: 1 1 150px;
                    min-width: 0;
                    color: #64748B;
                    font-size: 11px;
                    line-height: 1.5;
                }

                .dashboard-chatbot-contact-action,
                .dashboard-chatbot-contact-secondary {
                    display: inline-flex;
                    min-height: 36px;
                    align-items: center;
                    justify-content: center;
                    padding: 0 11px;
                    border-radius: 9px;
                    cursor: pointer;
                    font-family: inherit;
                    font-size: 11px;
                    font-weight: 800;
                    line-height: 1.3;
                }

                .dashboard-chatbot-contact-action {
                    border: 0;
                    background: #1E40AF;
                    color: #FFFFFF;
                }

                .dashboard-chatbot-contact-action:hover {
                    background: #1E3A8A;
                }

                .dashboard-chatbot-contact-action.is-disabled,
                .dashboard-chatbot-contact-action.is-disabled:hover {
                    background: #E2E8F0;
                    color: #94A3B8;
                    cursor: not-allowed;
                }

                .dashboard-chatbot-contact-secondary {
                    border: 1px solid #D9E2EF;
                    background: #FFFFFF;
                    color: #64748B;
                }

                .dashboard-chatbot-contact-secondary.is-danger {
                    border-color: #FECACA;
                    background: #FEF2F2;
                    color: #B91C1C;
                }

                .dashboard-chatbot-contact-note {
                    flex-basis: 100%;
                    margin: 0;
                    color: #64748B;
                    font-size: 10px;
                    line-height: 1.5;
                }

                .dashboard-chatbot-footer {
                    flex: 0 0 auto;
                    min-height: 0;
                    padding: 11px 14px max(12px, env(safe-area-inset-bottom));
                    border-top: 1px solid #E2E8F0;
                    background: #FFFFFF;
                }

                .dashboard-chatbot-form {
                    display: flex;
                    align-items: flex-end;
                    gap: 6px;
                }

                .dashboard-chatbot-photo {
                    display: flex;
                    width: 40px;
                    height: 40px;
                    flex: 0 0 40px;
                    align-items: center;
                    justify-content: center;
                    border: 1px solid #E2E8F0;
                    border-radius: 10px;
                    color: #64748B;
                    cursor: pointer;
                    transition: background-color .18s ease, color .18s ease;
                }

                .dashboard-chatbot-photo:hover {
                    background: #F8FAFC;
                    color: #1E40AF;
                }

                .dashboard-chatbot-input {
                    flex: 1 1 auto;
                    min-width: 0;
                    min-height: 44px;
                    max-height: 120px;
                    resize: none;
                    padding: 10px 12px;
                    border: 1px solid #E2E8F0;
                    border-radius: 12px;
                    background: #FFFFFF;
                    color: #334155;
                    font-family: inherit;
                    font-size: 13px;
                    line-height: 1.5;
                    overflow-x: hidden;
                }

                .dashboard-chatbot-input::placeholder {
                    color: #94A3B8;
                }

                .dashboard-chatbot-send {
                    display: flex;
                    width: 44px;
                    height: 44px;
                    flex: 0 0 44px;
                    align-items: center;
                    justify-content: center;
                    border: 0;
                    border-radius: 11px;
                    background: #1E40AF;
                    color: #FFFFFF;
                    cursor: pointer;
                    transition: background-color .18s ease, opacity .18s ease;
                }

                .dashboard-chatbot-send:hover {
                    background: #1E3A8A;
                }

                .dashboard-chatbot-send:disabled {
                    cursor: not-allowed;
                    opacity: .5;
                }

                .dashboard-chatbot-hint {
                    margin: 6px 0 0;
                    color: #94A3B8;
                    font-size: 10px;
                    line-height: 1.4;
                    text-align: center;
                }

                @media (max-width: 768px) {
                    .dashboard-chatbot-widget {
                        right: max(16px, env(safe-area-inset-right));
                        bottom: calc(max(.75rem, env(safe-area-inset-bottom)) + 5.75rem);
                    }

                    .dashboard-chatbot-panel {
                        right: 16px;
                        bottom: calc(max(.75rem, env(safe-area-inset-bottom)) + 5.75rem);
                        width: min(440px, calc(100% - 32px));
                        height: min(700px, calc(100% - 32px - 5.75rem));
                        max-height: calc(100% - 32px - 5.75rem);
                    }
                }

                @media (max-width: 640px) {
                    .dashboard-chatbot-overlay.is-mobile-full .dashboard-chatbot-backdrop {
                        background: rgba(15, 23, 42, .3);
                        border-radius: 0;
                    }

                    .dashboard-chatbot-overlay.is-mobile-full .dashboard-chatbot-panel {
                        inset: 10px;
                        width: auto;
                        height: auto;
                        max-height: none;
                        min-height: 0;
                        border-radius: 18px;
                    }

                    .dashboard-chatbot-header {
                        min-height: 72px;
                        padding: 13px 14px;
                    }

                    .dashboard-chatbot-header-actions {
                        gap: 2px;
                    }

                    .dashboard-chatbot-close,
                    .dashboard-chatbot-icon-button {
                        width: 36px;
                        height: 36px;
                        flex-basis: 36px;
                    }

                    .dashboard-chatbot-body {
                        padding: 14px 12px;
                    }

                    .dashboard-chatbot-quick-list {
                        grid-template-columns: 1fr;
                        max-height: 112px;
                    }
                }

                @media (max-width: 360px) {
                    .dashboard-chatbot-avatar {
                        width: 38px;
                        height: 38px;
                        flex-basis: 38px;
                    }

                    .dashboard-chatbot-brand {
                        gap: 9px;
                    }

                    .dashboard-chatbot-brand-title {
                        font-size: 13px;
                    }

                    .dashboard-chatbot-header-actions .dashboard-chatbot-icon-button {
                        display: none;
                    }

                    .dashboard-chatbot-header-actions .dashboard-chatbot-icon-button:first-child {
                        display: flex;
                    }
                }

                @media (prefers-reduced-motion: reduce) {

                    .dashboard-chatbot-overlay,
                    .dashboard-chatbot-panel,
                    .dashboard-chatbot-button,
                    .dashboard-chatbot-quick-button,
                    .dashboard-chatbot-send {
                        transition: none;
                    }

                    .dashboard-chatbot-typing-dots span {
                        animation: none;
                    }
                }

                /* =========================================
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                       WELCOME SECTION
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    ========================================= */

                .dashboard-welcome h1 {
                    margin: 0;
                    color: #142D59;
                    font-size: clamp(24px, 2.4vw, 32px);
                    font-weight: 800;
                    line-height: 1.2;
                    letter-spacing: -0.8px;
                }

                .dashboard-welcome p {
                    margin-top: 8px;
                    color: #334B73;
                    font-size: clamp(16px, 1.3vw, 18px);
                    font-weight: 500;
                    line-height: 1.5;
                }

                /* =========================================
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                       SECTION HEADING
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    ========================================= */

                .dashboard-section-heading {
                    display: flex;
                    align-items: center;
                    gap: 10px;
                    min-width: 0;
                }

                .dashboard-section-bar {
                    display: block;
                    width: 8px;
                    height: 24px;
                    flex: 0 0 8px;
                    border-radius: 999px;
                    background: #155DFC;
                    box-shadow: 0 1px 3px rgba(21, 93, 252, 0.15);
                }

                .dashboard-section-heading>div {
                    min-width: 0;
                }

                .dashboard-section-heading h2 {
                    margin: 0;
                    color: #1E293B;
                    font-size: 20px;
                    font-weight: 800;
                    line-height: 1.3;
                    letter-spacing: -0.5px;
                }

                .dashboard-section-heading p {
                    margin-top: 4px;
                    color: #64748B;
                    font-size: 13px;
                    line-height: 20px;
                }

                /* =========================================
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                       METRIC CARDS
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    ========================================= */

                .dashboard-metric-card {
                    display: flex;
                    align-items: center;
                    justify-content: space-between;
                    gap: 12px;
                    min-width: 0;
                    min-height: 112px;
                    padding: 20px;
                    background: #FFFFFF;
                    border: 1px solid #E8EEF8;
                    border-radius: 20px;
                    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.05);
                }

                .dashboard-metric-label {
                    margin: 0;
                    color: #64748B;
                    font-size: 11px;
                    font-weight: 700;
                    line-height: 16px;
                    letter-spacing: 1.2px;
                    text-transform: uppercase;
                }

                .dashboard-metric-value {
                    margin: 6px 0 0;
                    color: #1E293B;
                    font-size: 28px;
                    font-weight: 800;
                    line-height: 1.2;
                    white-space: nowrap;
                }

                .dashboard-metric-unit {
                    margin-left: 2px;
                    color: #64748B;
                    font-size: 14px;
                    font-weight: 700;
                    line-height: 1;
                    vertical-align: baseline;
                }

                .dashboard-metric-icon {
                    display: flex;
                    flex: 0 0 56px;
                    width: 56px;
                    height: 56px;
                    align-items: center;
                    justify-content: center;
                    border-radius: 16px;
                    background-color: #EFF6FF;
                    color: #155DFC;
                    box-shadow: 0 1px 1px rgba(0, 0, 0, 0.05);
                }

                @media (max-width: 640px) {
                    .dashboard-metric-card {
                        min-height: 100px;
                        padding: 16px;
                        border-radius: 16px;
                    }

                    .dashboard-metric-value {
                        font-size: 24px;
                    }

                    .dashboard-metric-icon {
                        flex: 0 0 48px;
                        width: 48px;
                        height: 48px;
                    }
                }

                /* =========================================
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                           BOTTOM DASHBOARD GRID
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        ========================================= */

                .dashboard-bottom-grid {
                    display: grid;
                    grid-template-columns: minmax(0, 1.55fr) minmax(0, 1fr);
                    gap: 20px;
                    align-items: stretch;
                }

                .dashboard-bottom-card {
                    min-width: 0;
                    padding: 20px;
                    border: 1px solid #E8EEF8;
                    border-radius: 26px;
                    background: #FFFFFF;
                    box-shadow: 0 5px 16px rgba(15, 23, 42, 0.055);
                }

                @media (max-width: 1100px) {
                    .dashboard-bottom-grid {
                        grid-template-columns: minmax(0, 1fr);
                    }
                }

                @media (max-width: 640px) {
                    .dashboard-bottom-card {
                        padding: 16px;
                        border-radius: 20px;
                    }

                    .dashboard-section-heading h2 {
                        font-size: 18px;
                        line-height: 25px;
                    }
                }


                /* =========================================
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                               DASHBOARD CLEAN DESIGN
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            ========================================= */

                .dashboard-page {
                    width: 100%;
                    max-width: 1180px;
                    margin: 0 auto;
                    padding: 8px 0 40px;
                    display: flex;
                    flex-direction: column;
                    gap: 28px;
                }

                /* Welcome */
                .dashboard-welcome {
                    padding: 26px 28px;
                    background: #FFFFFF;
                    border: 1px solid #E8EEF8;
                    border-radius: 18px;
                }

                .dashboard-welcome h1 {
                    font-size: 26px;
                    font-weight: 750;
                    color: #172B4D;
                    letter-spacing: -0.6px;
                }

                .dashboard-welcome p {
                    margin-top: 7px;
                    color: #64748B;
                    font-size: 15px;
                }

                /* Judul section */
                .dashboard-section-heading {
                    gap: 12px;
                    margin-bottom: 2px;
                }

                .dashboard-section-heading h2 {
                    font-size: 19px;
                    font-weight: 750;
                    color: #172B4D;
                }

                .dashboard-section-heading p {
                    margin-top: 5px;
                    color: #718096;
                    font-size: 13px;
                }

                /* Kartu pemeriksaan */
                .dashboard-metric-card {
                    min-height: 104px;
                    padding: 20px;
                    border: 1px solid #E9EEF5;
                    border-radius: 16px;
                    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.025);
                    transition: border-color .2s ease, transform .2s ease;
                }

                .dashboard-metric-card:hover {
                    border-color: #C7D9FF;
                    transform: translateY(-2px);
                }

                .dashboard-metric-value {
                    font-size: 26px;
                    font-weight: 750;
                    color: #172B4D;
                }

                .dashboard-metric-icon {
                    width: 48px;
                    height: 48px;
                    flex-basis: 48px;
                    border-radius: 14px;
                    background: #F0F5FF;
                }

                /* Kalender dan jadwal */
                .dashboard-schedule-grid {
                    grid-template-columns: minmax(0, 1.35fr) minmax(0, 1fr);
                    gap: 18px;
                }

                .dashboard-bottom-card {
                    padding: 22px;
                    border-radius: 18px;
                    border-color: #E9EEF5;
                    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.025);
                }

                .dashboard-section-content {
                    gap: 14px;
                    margin-top: 18px;
                }

                /* Responsif */
                @media (max-width: 1024px) {
                    .dashboard-schedule-grid {
                        grid-template-columns: minmax(0, 1fr);
                    }
                }

                @media (max-width: 640px) {
                    .dashboard-page {
                        gap: 20px;
                    }

                    .dashboard-welcome {
                        padding: 20px;
                    }

                    .dashboard-welcome h1 {
                        font-size: 23px;
                    }

                    #pemantauan-pertumbuhan,
                    #prediksi-stunting {
                        padding: 18px;
                    }
                }

                /* =========================================
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            PREDIKSI RISIKO STUNTING
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        ========================================= */

                .dashboard-prediction-card {
                    overflow: hidden;
                    border: 1px solid #E9EEF5;
                    border-radius: 18px;
                    background: #FFFFFF;
                    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.025);
                }

                .dashboard-prediction-header {
                    display: flex;
                    align-items: flex-start;
                    justify-content: space-between;
                    gap: 16px;
                    padding: 20px 22px;
                    border-bottom: 1px solid #EEF2F7;
                }

                .dashboard-prediction-header-main {
                    display: flex;
                    align-items: flex-start;
                    gap: 12px;
                    min-width: 0;
                }

                .dashboard-prediction-header-icon {
                    display: flex;
                    width: 42px;
                    height: 42px;
                    flex: 0 0 42px;
                    align-items: center;
                    justify-content: center;
                    border-radius: 12px;
                    background: #F0F5FF;
                    color: #155DFC;
                }

                .dashboard-prediction-title {
                    margin: 0;
                    color: #172B4D;
                    font-size: 16px;
                    font-weight: 750;
                    line-height: 1.4;
                }

                .dashboard-prediction-description {
                    max-width: 640px;
                    margin: 4px 0 0;
                    color: #718096;
                    font-size: 13px;
                    line-height: 1.6;
                }

                .dashboard-prediction-status {
                    display: inline-flex;
                    align-items: center;
                    gap: 6px;
                    flex-shrink: 0;
                    padding: 6px 11px;
                    border: 1px solid transparent;
                    border-radius: 999px;
                    font-size: 11px;
                    font-weight: 700;
                    line-height: 1.2;
                    white-space: nowrap;
                }

                .dashboard-prediction-status-dot {
                    width: 6px;
                    height: 6px;
                    border-radius: 999px;
                    background: currentColor;
                }

                .dashboard-prediction-status.is-success {
                    border-color: #ABEFC6;
                    background: #ECFDF3;
                    color: #067647;
                }

                .dashboard-prediction-status.is-warning {
                    border-color: #FEDF89;
                    background: #FFFAEB;
                    color: #B54708;
                }

                .dashboard-prediction-status.is-danger {
                    border-color: #FECDCA;
                    background: #FEF3F2;
                    color: #B42318;
                }

                .dashboard-prediction-status.is-neutral {
                    border-color: #E2E8F0;
                    background: #F1F5F9;
                    color: #475569;
                }

                .dashboard-prediction-body {
                    padding: 22px;
                }

                .dashboard-prediction-grid {
                    display: grid;
                    grid-template-columns: minmax(0, 0.95fr) minmax(0, 1.25fr);
                    gap: 18px;
                    align-items: stretch;
                }

                .dashboard-prediction-highlight {
                    --prediction-tone: #475569;
                    --prediction-soft: #F1F5F9;
                    --prediction-surface: #F8FAFC;
                    --prediction-border: #E2E8F0;
                    display: flex;
                    flex-direction: column;
                    min-width: 0;
                    padding: 20px;
                    border: 1px solid var(--prediction-border);
                    border-radius: 16px;
                    background: var(--prediction-surface);
                }

                .dashboard-prediction-highlight.is-rendah,
                .dashboard-prediction-probability.is-rendah {
                    --prediction-tone: #15803D;
                    --prediction-soft: #DCFCE7;
                    --prediction-surface: #F0FDF4;
                    --prediction-border: #BBF7D0;
                }

                .dashboard-prediction-highlight.is-sedang,
                .dashboard-prediction-probability.is-sedang {
                    --prediction-tone: #B45309;
                    --prediction-soft: #FEF3C7;
                    --prediction-surface: #FFFBEB;
                    --prediction-border: #FDE68A;
                }

                .dashboard-prediction-highlight.is-tinggi,
                .dashboard-prediction-probability.is-tinggi {
                    --prediction-tone: #B91C1C;
                    --prediction-soft: #FEE2E2;
                    --prediction-surface: #FEF2F2;
                    --prediction-border: #FECACA;
                }

                .dashboard-prediction-highlight-icon {
                    display: flex;
                    width: 48px;
                    height: 48px;
                    align-items: center;
                    justify-content: center;
                    border-radius: 14px;
                    background: var(--prediction-soft);
                    color: var(--prediction-tone);
                }

                .dashboard-prediction-highlight-label {
                    margin: 16px 0 0;
                    color: #64748B;
                    font-size: 11px;
                    font-weight: 700;
                    letter-spacing: 1px;
                    text-transform: uppercase;
                }

                .dashboard-prediction-highlight-value {
                    margin: 4px 0 0;
                    color: var(--prediction-tone);
                    font-size: clamp(28px, 3.2vw, 36px);
                    font-weight: 800;
                    line-height: 1.1;
                    letter-spacing: -0.5px;
                }

                .dashboard-prediction-highlight-description {
                    margin: 8px 0 0;
                    color: #52627A;
                    font-size: 13px;
                    line-height: 1.6;
                }

                .dashboard-prediction-highlight-probability {
                    display: flex;
                    align-items: center;
                    justify-content: space-between;
                    gap: 12px;
                    margin-top: auto;
                    padding-top: 16px;
                    border-top: 1px solid var(--prediction-border);
                    color: #52627A;
                    font-size: 12px;
                    line-height: 1.5;
                }

                .dashboard-prediction-highlight-probability strong {
                    color: var(--prediction-tone);
                    font-size: 14px;
                    font-weight: 800;
                    white-space: nowrap;
                }

                .dashboard-prediction-probabilities {
                    display: flex;
                    flex-direction: column;
                    justify-content: center;
                    min-width: 0;
                    padding: 4px 2px;
                }

                .dashboard-prediction-probabilities-header {
                    display: flex;
                    align-items: center;
                    justify-content: space-between;
                    gap: 12px;
                    flex-wrap: wrap;
                }

                .dashboard-prediction-probabilities-header h4 {
                    margin: 0;
                    color: #334155;
                    font-size: 14px;
                    font-weight: 750;
                }

                .dashboard-prediction-total {
                    padding: 4px 9px;
                    border: 1px solid #E2E8F0;
                    border-radius: 999px;
                    background: #F8FAFC;
                    color: #64748B;
                    font-size: 11px;
                    font-weight: 700;
                    white-space: nowrap;
                }

                .dashboard-prediction-probability-list {
                    display: flex;
                    flex-direction: column;
                    gap: 16px;
                    margin-top: 18px;
                }

                .dashboard-prediction-probability {
                    min-width: 0;
                }

                .dashboard-prediction-probability-label {
                    display: flex;
                    align-items: center;
                    justify-content: space-between;
                    gap: 12px;
                    margin-bottom: 7px;
                }

                .dashboard-prediction-probability-name {
                    display: inline-flex;
                    align-items: center;
                    gap: 7px;
                    color: #475569;
                    font-size: 13px;
                    font-weight: 600;
                }

                .dashboard-prediction-probability-dot {
                    width: 8px;
                    height: 8px;
                    flex: 0 0 8px;
                    border-radius: 999px;
                    background: var(--prediction-tone);
                }

                .dashboard-prediction-probability-value {
                    color: #1E293B;
                    font-size: 13px;
                    font-weight: 750;
                    white-space: nowrap;
                }

                .dashboard-prediction-probability-track {
                    width: 100%;
                    height: 9px;
                    overflow: hidden;
                    border-radius: 999px;
                    background: #EEF2F7;
                }

                .dashboard-prediction-probability-fill {
                    height: 100%;
                    max-width: 100%;
                    border-radius: inherit;
                    background: var(--prediction-tone);
                    transition: width .35s ease;
                }

                .dashboard-prediction-meta {
                    display: grid;
                    grid-template-columns: repeat(2, minmax(0, 1fr));
                    gap: 12px;
                    margin-top: 18px;
                }

                .dashboard-prediction-meta-item {
                    display: flex;
                    align-items: center;
                    gap: 10px;
                    min-width: 0;
                    padding: 12px 14px;
                    border: 1px solid #EEF2F7;
                    border-radius: 12px;
                    background: #F8FAFC;
                }

                .dashboard-prediction-meta-icon {
                    display: flex;
                    width: 34px;
                    height: 34px;
                    flex: 0 0 34px;
                    align-items: center;
                    justify-content: center;
                    border-radius: 10px;
                    background: #EFF6FF;
                    color: #155DFC;
                }

                .dashboard-prediction-meta-label {
                    margin: 0;
                    color: #718096;
                    font-size: 10px;
                    font-weight: 700;
                    letter-spacing: .7px;
                    text-transform: uppercase;
                }

                .dashboard-prediction-meta-value {
                    margin: 2px 0 0;
                    color: #334155;
                    font-size: 12px;
                    font-weight: 600;
                    line-height: 1.45;
                    overflow-wrap: anywhere;
                }

                .dashboard-prediction-empty {
                    display: flex;
                    flex-direction: column;
                    align-items: center;
                    justify-content: center;
                    padding: 34px 22px;
                    text-align: center;
                }

                .dashboard-prediction-empty-icon {
                    display: flex;
                    width: 54px;
                    height: 54px;
                    align-items: center;
                    justify-content: center;
                    border-radius: 16px;
                    background: #F0F5FF;
                    color: #155DFC;
                }

                .dashboard-prediction-empty h4 {
                    margin: 14px 0 0;
                    color: #172B4D;
                    font-size: 15px;
                    font-weight: 750;
                }

                .dashboard-prediction-empty p {
                    max-width: 460px;
                    margin: 6px 0 0;
                    color: #64748B;
                    font-size: 13px;
                    line-height: 1.65;
                }

                .dashboard-prediction-disclaimer {
                    display: flex;
                    align-items: flex-start;
                    gap: 10px;
                    padding: 14px 22px;
                    border-top: 1px solid #EEF2F7;
                    background: #F8FAFC;
                }

                .dashboard-prediction-disclaimer-icon {
                    display: flex;
                    flex: 0 0 18px;
                    margin-top: 1px;
                    color: #64748B;
                }

                .dashboard-prediction-disclaimer p {
                    margin: 0;
                    color: #64748B;
                    font-size: 12px;
                    line-height: 1.65;
                }

                @media (max-width: 900px) {
                    .dashboard-prediction-grid {
                        grid-template-columns: minmax(0, 1fr);
                    }

                    .dashboard-prediction-highlight-probability {
                        margin-top: 16px;
                    }
                }

                @media (max-width: 640px) {
                    .dashboard-prediction-header {
                        flex-direction: column;
                        gap: 12px;
                        padding: 16px;
                    }

                    .dashboard-prediction-header-icon {
                        width: 38px;
                        height: 38px;
                        flex-basis: 38px;
                    }

                    .dashboard-prediction-body {
                        padding: 16px;
                    }

                    .dashboard-prediction-highlight {
                        padding: 16px;
                    }

                    .dashboard-prediction-meta {
                        grid-template-columns: minmax(0, 1fr);
                    }

                    .dashboard-prediction-empty {
                        padding: 28px 16px;
                    }

                    .dashboard-prediction-disclaimer {
                        padding: 14px 16px;
                    }
                }

                @media (max-width: 480px) {
                    .dashboard-prediction-probabilities-header {
                        flex-direction: column;
                        align-items: flex-start;
                        gap: 6px;
                    }
                }

                @media (prefers-reduced-motion: reduce) {
                    .dashboard-prediction-probability-fill {
                        transition: none;
                    }
                }

                /* Jarak heading ke kartu pemeriksaan */
                #perkembangan-anak>.dashboard-section-heading,
                #prediksi-stunting>.dashboard-section-heading {
                    margin-bottom: 20px;
                }

                /* =========================================
                                                                                                                                                                                                                                                                                                                                                                   JADWAL TERDEKAT
                                                                                                                                                                                                                                                                                                                                                                ========================================= */

                .dashboard-schedule-card {
                    display: flex;
                    flex-direction: column;
                    min-width: 0;
                    overflow: hidden;
                    border: 1px solid #E9EEF5;
                    border-radius: 18px;
                    background: #FFFFFF;
                    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.025);
                }

                .dashboard-schedule-card-header {
                    display: flex;
                    align-items: center;
                    gap: 12px;
                    min-width: 0;
                    padding: 16px 18px;
                    border-bottom: 1px solid #EEF2F7;
                    background: #F8FAFF;
                }

                .dashboard-schedule-card-header-icon,
                .dashboard-schedule-date-icon,
                .dashboard-schedule-detail-icon,
                .dashboard-schedule-empty-icon {
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    flex-shrink: 0;
                    color: #155DFC;
                }

                /* Kunci ukuran semua ikon agar tidak membesar mengikuti container. */
                .dashboard-schedule-card svg,
                .dashboard-schedule-empty svg {
                    display: block;
                    flex: 0 0 auto;
                }

                .dashboard-schedule-card-header-icon {
                    width: 38px;
                    height: 38px;
                    flex-basis: 38px;
                    border-radius: 12px;
                    background: #EAF2FF;
                }

                .dashboard-schedule-card-header-icon svg {
                    width: 20px;
                    height: 20px;
                    max-width: 20px;
                    max-height: 20px;
                }

                .dashboard-schedule-card-header-text {
                    min-width: 0;
                }

                .dashboard-schedule-card-eyebrow {
                    margin: 0;
                    color: #155DFC;
                    font-size: 10px;
                    font-weight: 800;
                    line-height: 1.4;
                    letter-spacing: 0.9px;
                    text-transform: uppercase;
                }

                .dashboard-schedule-card-title {
                    margin: 2px 0 0;
                    color: #172B4D;
                    font-size: 15px;
                    font-weight: 750;
                    line-height: 1.4;
                    overflow-wrap: anywhere;
                }

                .dashboard-schedule-card-body {
                    display: flex;
                    flex-direction: column;
                    gap: 14px;
                    min-width: 0;
                    padding: 16px 18px 18px;
                }

                .dashboard-schedule-date {
                    display: flex;
                    align-items: center;
                    gap: 12px;
                    min-width: 0;
                    padding: 11px 13px;
                    border: 1px solid #DCE9FF;
                    border-radius: 14px;
                    background: #F4F8FF;
                }

                .dashboard-schedule-date-icon {
                    width: 36px;
                    height: 36px;
                    flex-basis: 36px;
                    border-radius: 10px;
                    background: #E3EEFF;
                }

                .dashboard-schedule-date-icon svg {
                    width: 20px;
                    height: 20px;
                    max-width: 20px;
                    max-height: 20px;
                }

                .dashboard-schedule-date-text {
                    min-width: 0;
                }

                .dashboard-schedule-date-label {
                    margin: 0;
                    color: #5B7192;
                    font-size: 10px;
                    font-weight: 700;
                    line-height: 1.4;
                    letter-spacing: 0.7px;
                    text-transform: uppercase;
                }

                .dashboard-schedule-date-value {
                    margin: 2px 0 0;
                    color: #172B4D;
                    font-size: 15px;
                    font-weight: 750;
                    line-height: 1.4;
                }

                .dashboard-schedule-details {
                    display: flex;
                    flex-direction: column;
                    gap: 12px;
                    min-width: 0;
                    margin: 0;
                    padding: 0;
                }

                .dashboard-schedule-detail {
                    display: flex;
                    align-items: flex-start;
                    gap: 10px;
                    min-width: 0;
                }

                .dashboard-schedule-detail-icon {
                    width: 32px;
                    height: 32px;
                    flex-basis: 32px;
                    border-radius: 10px;
                    background: #F1F5FF;
                }

                .dashboard-schedule-detail-icon svg {
                    width: 20px;
                    height: 20px;
                    max-width: 20px;
                    max-height: 20px;
                }

                .dashboard-schedule-detail-content {
                    flex: 1 1 auto;
                    min-width: 0;
                }

                .dashboard-schedule-detail-label {
                    margin: 0;
                    color: #718096;
                    font-size: 10px;
                    font-weight: 700;
                    line-height: 1.4;
                    letter-spacing: 0.7px;
                    text-transform: uppercase;
                }

                .dashboard-schedule-detail-value {
                    margin: 1px 0 0;
                    color: #334155;
                    font-size: 13px;
                    font-weight: 600;
                    line-height: 1.55;
                }

                .dashboard-schedule-detail-value--wrap {
                    overflow-wrap: anywhere;
                }

                .dashboard-schedule-detail-value--nowrap {
                    white-space: nowrap;
                }

                .dashboard-schedule-empty {
                    display: flex;
                    flex-direction: column;
                    align-items: center;
                    justify-content: center;
                    gap: 6px;
                    min-width: 0;
                    padding: 30px 20px;
                    border: 1px dashed #D8E1EE;
                    border-radius: 18px;
                    background: #F8FAFC;
                    text-align: center;
                }

                .dashboard-schedule-empty-icon {
                    width: 48px;
                    height: 48px;
                    flex-basis: 48px;
                    margin-bottom: 4px;
                    border-radius: 14px;
                    background: #EFF6FF;
                }

                .dashboard-schedule-empty-icon svg {
                    width: 24px;
                    height: 24px;
                    max-width: 24px;
                    max-height: 24px;
                }

                .dashboard-schedule-empty-title {
                    margin: 0;
                    color: #334155;
                    font-size: 14px;
                    font-weight: 750;
                    line-height: 1.45;
                }

                .dashboard-schedule-empty-description {
                    max-width: 280px;
                    margin: 0;
                    color: #64748B;
                    font-size: 12px;
                    line-height: 1.65;
                }

                @media (max-width: 640px) {
                    .dashboard-schedule-card-header {
                        padding: 14px;
                    }

                    .dashboard-schedule-card-body {
                        gap: 12px;
                        padding: 14px;
                    }

                    .dashboard-schedule-card-title {
                        font-size: 14px;
                    }

                    .dashboard-schedule-date {
                        padding: 10px 12px;
                    }

                    .dashboard-schedule-date-value {
                        font-size: 14px;
                    }

                    .dashboard-schedule-empty {
                        padding: 26px 16px;
                    }
                }

                /* Layar sangat sempit: rapatkan badge tanggal agar teks tetap terbaca utuh. */
                @media (max-width: 380px) {
                    .dashboard-schedule-date {
                        gap: 10px;
                        padding: 10px;
                    }

                    .dashboard-schedule-date-icon {
                        width: 32px;
                        height: 32px;
                        flex-basis: 32px;
                    }

                    .dashboard-schedule-date-value {
                        font-size: 13px;
                    }
                }

                #chatbot-unread-dot {
                    width: 12px !important;
                    height: 12px !important;
                    min-width: 12px;
                    min-height: 12px;
                    aspect-ratio: 1 / 1;
                    border-radius: 50% !important;
                    box-sizing: border-box;
                    display: block;
                }
            </style>

        @endpush

        {{-- Kalender dan jadwal terdekat --}}
        <div class="dashboard-schedule-grid">

            {{-- Kalender Kegiatan Posyandu --}}
            <section id="jadwal-posyandu" class="dashboard-content-section min-w-0">

                {{-- Judul --}}
                <div class="dashboard-section-heading">
                    <span class="dashboard-section-bar" aria-hidden="true"></span>

                    <h2>Kalender Kegiatan Posyandu</h2>
                </div>

                {{-- Panel kalender --}}
                <div id="dashboard-calendar" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"
                    data-calendar-root data-calendar-view-year="{{ $awalBulan->year }}"
                    data-calendar-view-month="{{ $awalBulan->month - 1 }}"
                    data-calendar-today="{{ $tanggalSekarang->toDateString() }}">

                    {{-- Header bulan --}}
                    <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-4">
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-slate-700">
                                Jadwal Posyandu & Imunisasi
                            </p>

                            <p class="mt-1 text-xs text-slate-400">
                                Pantau tanggal kegiatan anak
                            </p>
                        </div>

                        <div class="dashboard-calendar-nav">
                            <button type="button" class="dashboard-calendar-nav-button" data-calendar-prev
                                aria-label="Bulan sebelumnya">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                                    aria-hidden="true">
                                    <path d="m15 18-6-6 6-6" />
                                </svg>
                            </button>

                            <span class="dashboard-calendar-month" data-calendar-month aria-live="polite">
                                {{ $awalBulan->translatedFormat('F Y') }}
                            </span>

                            <button type="button" class="dashboard-calendar-nav-button" data-calendar-next
                                aria-label="Bulan berikutnya">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                                    aria-hidden="true">
                                    <path d="m9 18 6-6-6-6" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    {{-- Kalender --}}
                    <div class="mx-2 mb-4 overflow-hidden rounded-xl border border-slate-100 sm:mx-4">

                        {{-- Nama hari: selalu tujuh kolom --}}
                        <div
                            class="dashboard-calendar-weekdays border-b border-slate-100 bg-slate-50 px-1 py-3 text-center text-xs font-bold text-slate-500 sm:px-2">
                            @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $hari)
                                <div class="min-w-0">
                                    {{ $hari }}
                                </div>
                            @endforeach
                        </div>

                        {{-- Tanggal --}}
                        <div class="dashboard-calendar-days gap-y-1 p-1 sm:p-2" data-calendar-days>

                            {{-- Sel kosong sebelum tanggal 1 --}}
                            @for ($i = 1; $i < $hariPertama; $i++)
                                <div class="dashboard-calendar-day dashboard-calendar-day--empty" aria-hidden="true"></div>
                            @endfor

                            @for ($tanggal = 1; $tanggal <= $jumlahHari; $tanggal++)
                                @php
                                    $tanggalKalender = $awalBulan->copy()->day($tanggal);
                                    $tanggalKalenderKunci = $tanggalKalender->toDateString();

                                    $adalahHariIni = $tanggalKalender->isToday();

                                    $adaJadwalPosyandu = $daftarJadwalPosyandu->contains(
                                        function ($item) use ($tanggalKalender) {
                                            return !empty($item->tgl_kegiatan)
                                                && $tanggalKalender->isSameDay(\Carbon\Carbon::parse($item->tgl_kegiatan));
                                        }
                                    );

                                    $adaJadwalImunisasi = $daftarJadwalImunisasi->contains(
                                        function ($item) use ($tanggalKalender) {
                                            return !empty($item->tanggal_jadwal)
                                                && $tanggalKalender->isSameDay($item->tanggal_jadwal);
                                        }
                                    );

                                    $adalahTanggalJadwal = $adaJadwalPosyandu || $adaJadwalImunisasi;
                                @endphp

                                <button type="button" class="dashboard-calendar-day{{ $adalahHariIni ? ' is-today' : '' }}"
                                    data-date="{{ $tanggalKalenderKunci }}" aria-pressed="false"
                                    title="{{ $tanggalKalender->translatedFormat('d F Y') }}"
                                    aria-label="{{ $tanggalKalender->translatedFormat('d F Y') }}{{ $adalahTanggalJadwal ? ', terdapat jadwal kegiatan' : '' }}{{ $adalahHariIni ? ', hari ini' : '' }}"
                                    @if ($adalahHariIni) aria-current="date" @endif>
                                    <span class="dashboard-calendar-number">{{ $tanggal }}</span>

                                    @if ($adalahTanggalJadwal)
                                        <span class="dashboard-calendar-dot" aria-hidden="true"></span>
                                    @endif
                                </button>
                            @endfor
                        </div>
                    </div>

                    {{-- Legenda kalender --}}
                    <div class="dashboard-calendar-legend">
                        <span class="dashboard-calendar-legend-item">
                            <span class="dashboard-calendar-legend-marker is-today" aria-hidden="true"></span>
                            Hari ini
                        </span>

                        <span class="dashboard-calendar-legend-item">
                            <span class="dashboard-calendar-legend-marker is-event" aria-hidden="true"></span>
                            Terdapat jadwal kegiatan
                        </span>

                        <span class="dashboard-calendar-legend-item">
                            <span class="dashboard-calendar-legend-marker is-selected" aria-hidden="true"></span>
                            Tanggal yang dipilih
                        </span>
                    </div>

                    {{-- Detail kegiatan tanggal terpilih --}}
                    <div id="dashboard-calendar-detail" class="dashboard-calendar-detail" aria-live="polite">
                        <div class="dashboard-calendar-detail-empty">
                            <span class="dashboard-calendar-detail-empty-icon" aria-hidden="true">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3" y="5" width="18" height="16" rx="2" />
                                    <path d="M16 3v4M8 3v4M3 10h18" />
                                </svg>
                            </span>

                            <div class="dashboard-calendar-detail-empty-copy">
                                <p class="dashboard-calendar-detail-empty-title">
                                    Pilih tanggal pada kalender
                                </p>

                                <p class="dashboard-calendar-detail-empty-text">
                                    Klik tanggal untuk melihat kegiatan Posyandu dan
                                    imunisasi pada hari tersebut.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Jadwal Terdekat --}}
            <section id="jadwal-terdekat" class="dashboard-content-section min-w-0">

                {{-- Judul --}}
                <div class="dashboard-section-heading">
                    <span class="dashboard-section-bar" aria-hidden="true"></span>

                    <h2>Jadwal Terdekat</h2>
                </div>

                @if ($jadwal)
                        <article class="dashboard-schedule-card">

                            {{-- Header kartu --}}
                            <div class="dashboard-schedule-card-header">
                                <div class="dashboard-schedule-card-header-icon" aria-hidden="true">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none"
                                        stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="3" y="5" width="18" height="16" rx="2" />
                                        <path d="M16 3v4M8 3v4M3 10h18" />
                                        <path d="m9 15 2 2 4-4" />
                                    </svg>
                                </div>

                                <div class="dashboard-schedule-card-header-text">
                                    <p class="dashboard-schedule-card-eyebrow">
                                        Kegiatan Mendatang
                                    </p>

                                    <h3 class="dashboard-schedule-card-title">
                                        Jadwal {{ $jadwal->jenis }} Mendatang
                                    </h3>
                                </div>
                            </div>

                            <div class="dashboard-schedule-card-body">

                                {{-- Tanggal kegiatan --}}
                                <div class="dashboard-schedule-date">
                                    <div class="dashboard-schedule-date-icon" aria-hidden="true">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24"
                                            fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                                            stroke-linejoin="round">
                                            <rect x="3" y="5" width="18" height="16" rx="2" />
                                            <path d="M16 3v4M8 3v4M3 10h18" />
                                        </svg>
                                    </div>

                                    <div class="dashboard-schedule-date-text">
                                        <p class="dashboard-schedule-date-label">
                                            Tanggal kegiatan
                                        </p>

                                        <p class="dashboard-schedule-date-value">
                                            {{ $jadwal->tgl_kegiatan
                    ? \Carbon\Carbon::parse($jadwal->tgl_kegiatan)->translatedFormat('d F Y')
                    : 'Tanggal belum tersedia' }}
                                        </p>
                                    </div>
                                </div>

                                {{-- Detail kegiatan --}}
                                <dl class="dashboard-schedule-details">

                                    @if (!empty($jadwal->agenda))
                                        <div class="dashboard-schedule-detail">
                                            <span class="dashboard-schedule-detail-icon" aria-hidden="true">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24"
                                                    fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                                                    stroke-linejoin="round">
                                                    <path d="M9 2h6a2 2 0 0 1 2 2v2H7V4a2 2 0 0 1 2-2Z" />
                                                    <path
                                                        d="M7 4H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2h-2" />
                                                    <path d="M9 12h6M9 16h6" />
                                                </svg>
                                            </span>

                                            <div class="dashboard-schedule-detail-content">
                                                <dt class="dashboard-schedule-detail-label">
                                                    Jenis kegiatan
                                                </dt>

                                                <dd class="dashboard-schedule-detail-value dashboard-schedule-detail-value--wrap">
                                                    {{ $jadwal->agenda }}
                                                </dd>
                                            </div>
                                        </div>
                                    @endif

                                    @if (!empty($jadwal->lokasi))
                                        <div class="dashboard-schedule-detail">
                                            <span class="dashboard-schedule-detail-icon" aria-hidden="true">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24"
                                                    fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                                                    stroke-linejoin="round">
                                                    <path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z" />
                                                    <circle cx="12" cy="10" r="2.5" />
                                                </svg>
                                            </span>

                                            <div class="dashboard-schedule-detail-content">
                                                <dt class="dashboard-schedule-detail-label">
                                                    Lokasi
                                                </dt>

                                                <dd class="dashboard-schedule-detail-value dashboard-schedule-detail-value--wrap">
                                                    {{ $jadwal->lokasi }}
                                                </dd>
                                            </div>
                                        </div>
                                    @endif

                                    @if (!empty($jadwal->waktu_tampilan))
                                        <div class="dashboard-schedule-detail">
                                            <span class="dashboard-schedule-detail-icon" aria-hidden="true">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24"
                                                    fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                                                    stroke-linejoin="round">
                                                    <circle cx="12" cy="12" r="9" />
                                                    <path d="M12 7v5l3 2" />
                                                </svg>
                                            </span>

                                            <div class="dashboard-schedule-detail-content">
                                                <dt class="dashboard-schedule-detail-label">
                                                    Waktu
                                                </dt>

                                                <dd class="dashboard-schedule-detail-value dashboard-schedule-detail-value--nowrap">
                                                    {{ $jadwal->waktu_tampilan }}
                                                </dd>
                                            </div>
                                        </div>
                                    @endif

                                </dl>
                            </div>
                        </article>
                @else
                    {{-- Empty state: jadwal belum tersedia --}}
                    <div class="dashboard-schedule-empty">
                        <div class="dashboard-schedule-empty-icon" aria-hidden="true">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                                stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="5" width="18" height="16" rx="2.5" />
                                <path d="M16 3v4M8 3v4M3 10h18" />
                                <path d="M8 14h.01M12 14h.01M16 14h.01" />
                            </svg>
                        </div>

                        <h3 class="dashboard-schedule-empty-title">
                            Belum ada jadwal kegiatan mendatang
                        </h3>

                        <p class="dashboard-schedule-empty-description">
                            Jadwal kegiatan Posyandu akan ditampilkan di sini
                            setelah tersedia. Silakan hubungi kader Posyandu
                            untuk informasi lebih lanjut.
                        </p>
                    </div>
                @endif
            </section>
        </div>

        {{-- Chatbot Posyandu-In --}}
        <div class="dashboard-chatbot-widget" id="posyandu-chatbot-root">
            <button type="button" id="chatbot-toggle" class="dashboard-chatbot-button" aria-label="Buka Asisten Posyandu-In"
                aria-expanded="false" aria-controls="chatbot-panel" aria-haspopup="dialog" title="Asisten Posyandu-In">
                <span id="chatbot-unread-dot" class="hidden" aria-hidden="true"
                    style="position:absolute;top:6px;right:6px;width:10px;height:10px;background:#EF4444;border:2px solid #fff;border-radius:999px z-index: 2;"></span>
                <img src="{{ asset('assets/Friendly Posyandu Health Robot.png') }}" alt="" aria-hidden="true">
                <path
                    d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8z" />
                <path d="M8 11h8M8 14h5" />
                </svg>
            </button>

            <div id="chatbot-overlay" class="dashboard-chatbot-overlay" aria-hidden="true">
                <div id="chatbot-backdrop" class="dashboard-chatbot-backdrop" aria-hidden="true"></div>
                <section id="chatbot-panel" class="dashboard-chatbot-panel" role="dialog" aria-labelledby="chatbot-title"
                    aria-modal="true">

                    <div class="dashboard-chatbot-header">
                        <div class="dashboard-chatbot-brand">
                            <div class="dashboard-chatbot-avatar" aria-hidden="true">
                                <img src="{{ asset('assets/Friendly Posyandu Health Robot.png') }}" alt="">
                            </div>

                            <div class="min-w-0">
                                <h2 id="chatbot-title" class="dashboard-chatbot-brand-title">Asisten Posyandu-In</h2>
                                <p id="chatbot-subtitle" class="dashboard-chatbot-brand-subtitle">
                                    Informasi kesehatan anak
                                </p>
                            </div>
                        </div>


                        <div class="dashboard-chatbot-header-actions">
                            {{-- Tombol riwayat percakapan --}}
                            <button type="button" id="chatbot-history-button" class="dashboard-chatbot-icon-button"
                                aria-label="Riwayat percakapan" title="Riwayat percakapan">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                                    aria-hidden="true">
                                    <path d="M3 12a9 9 0 1 0 2.6-6.4L3 8" />
                                    <path d="M3 3v5h5" />
                                    <path d="M12 7v5l3 2" />
                                </svg>
                            </button>

                            {{-- Tombol pencarian --}}
                            <button type="button" id="chatbot-history-toggle" class="dashboard-chatbot-icon-button"
                                aria-label="Cari riwayat percakapan" aria-expanded="false" title="Cari riwayat">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                                    aria-hidden="true">
                                    <circle cx="11" cy="11" r="7" />
                                    <path d="m20 20-4-4" />
                                </svg>
                            </button>

                            {{-- Tombol tutup --}}
                            <button type="button" id="chatbot-close" class="dashboard-chatbot-close"
                                aria-label="Tutup chatbot">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                                    aria-hidden="true">
                                    <path d="m18 6-12 12M6 6l12 12" />
                                </svg>
                            </button>
                        </div>

                    </div>

                    <div id="chatbot-search-bar" class="dashboard-chatbot-search-bar hidden">
                        <div class="dashboard-chatbot-search-wrap">
                            <input id="chat-search" type="search" placeholder="Cari riwayat percakapan..."
                                class="dashboard-chatbot-search-input" aria-label="Cari riwayat percakapan" />
                            <button type="button" id="chat-search-clear"
                                class="dashboard-chatbot-search-clear hidden">Hapus</button>
                        </div>
                        <div id="consultation-status-bar" class="dashboard-chatbot-consultation-status hidden">
                        </div>
                    </div>


                    {{-- Panel riwayat percakapan --}}
                    <div id="chatbot-history-panel" class="dashboard-chatbot-history hidden">

                        <div class="dashboard-chatbot-history-heading">
                            <div>
                                <h4 class="dashboard-chatbot-history-title">
                                    Riwayat Percakapan
                                </h4>
                                <p class="dashboard-chatbot-history-description">
                                    Pesan percakapan sebelumnya
                                </p>
                            </div>
                            <button type="button" id="chatbot-history-close" class="dashboard-chatbot-history-close">
                                Tutup
                            </button>
                        </div>

                        <div id="chatbot-history-list" class="dashboard-chatbot-history-list">
                            <p class="dashboard-chatbot-history-empty">
                                Memuat riwayat percakapan...
                            </p>
                        </div>
                    </div>


                    <div id="chatbot-messages" class="dashboard-chatbot-body">
                        <div class="dashboard-chatbot-message">
                            <div class="dashboard-chatbot-message-icon" aria-hidden="true">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24"
                                    fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                                    stroke-linejoin="round">
                                    <path d="M12 3a7 7 0 0 0-7 7v3a3 3 0 0 0 3 3h1v-5H7" />
                                    <path d="M12 3a7 7 0 0 1 7 7v3a3 3 0 0 1-3 3h-1v-5h3" />
                                    <path d="M9 19h6M12 16v3" />
                                </svg>
                            </div>
                            <p>Halo, Ayah/Bunda. Ada yang bisa saya bantu?</p>
                        </div>
                    </div>

                    <div id="chatbot-typing" class="dashboard-chatbot-typing hidden">
                        <div class="dashboard-chatbot-typing-indicator">
                            <span class="dashboard-chatbot-typing-dots"
                                aria-hidden="true"><span></span><span></span><span></span></span>
                            Asisten sedang mengetik...
                        </div>
                    </div>

                    <div id="quick-questions-section" class="dashboard-chatbot-quick hidden">
                        <div class="dashboard-chatbot-quick-inner">
                            <p class="dashboard-chatbot-eyebrow">Pertanyaan cepat</p>
                            <div id="quick-questions" class="dashboard-chatbot-quick-list"></div>
                        </div>
                    </div>

                    <div id="contact-bidan-section" class="dashboard-chatbot-contact hidden">
                        <div id="contact-bidan-wrap" class="dashboard-chatbot-contact-inner"></div>
                    </div>

                    <div class="dashboard-chatbot-footer">
                        <form id="chat-form" class="dashboard-chatbot-form">
                            <textarea id="chat-input" rows="1" placeholder="Tulis pesan Anda..."
                                class="dashboard-chatbot-input w-full"
                                style="height:44px; overflow-y:hidden; width:100%;"></textarea>
                            <button type="submit" id="chat-send" class="dashboard-chatbot-send" aria-label="Kirim pesan">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="m22 2-7 20-4-9-9-4Z" />
                                    <path d="M22 2 11 13" />
                                </svg>
                            </button>
                        </form>
                        <p id="chat-hint" class="dashboard-chatbot-hint">Informasi pendukung, bukan diagnosis medis.</p>
                    </div>
                </section>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const root = document.getElementById('posyandu-chatbot-root');
            const toggle = document.getElementById('chatbot-toggle');
            const overlay = document.getElementById('chatbot-overlay');
            const backdrop = document.getElementById('chatbot-backdrop');
            const panel = document.getElementById('chatbot-panel');
            const close = document.getElementById('chatbot-close');
            const messagesEl = document.getElementById('chatbot-messages');
            const form = document.getElementById('chat-form');
            const input = document.getElementById('chat-input');
            const sendBtn = document.getElementById('chat-send');
            const typing = document.getElementById('chatbot-typing');
            const quickSection = document.getElementById('quick-questions-section');
            const quickWrap = document.getElementById('quick-questions');
            const contactSection = document.getElementById('contact-bidan-section');
            const contactWrap = document.getElementById('contact-bidan-wrap');
            const statusBar = document.getElementById('consultation-status-bar');
            const unreadDot = document.getElementById('chatbot-unread-dot');
            const searchInput = document.getElementById('chat-search');
            const searchClear = document.getElementById('chat-search-clear');
            const searchBar = document.getElementById('chatbot-search-bar');
            const historyToggle = document.getElementById('chatbot-history-toggle');
            const historyButton = document.getElementById('chatbot-history-button');
            const historyPanel = document.getElementById('chatbot-history-panel');
            const historyList = document.getElementById('chatbot-history-list');
            const historyClose = document.getElementById('chatbot-history-close');
            const mainContent = document.getElementById('mainContent');
            if (!toggle || !overlay || !panel || !messagesEl || !form || !input) return;

            const routes = {
                bootstrap: @json(route('chat.bootstrap')),
                send: @json(route('chat.send')),
                messages: @json(route('chat.messages')),
                search: @json(route('chat.search')),
                request: @json(route('chat.consultation.request')),
                msgConsult: @json(route('chat.consultation.message')),
                cancel: @json(route('chat.consultation.cancel')),
                end: @json(route('chat.consultation.end')),
                archive: @json(route('chat.archive')),
                history: @json(route('chat.history')),
            };
            let state = { messages: [], lastId: 0, contact: {}, consultation: null, initialized: false, searching: false, quickQuestions: [], isSending: false, conversationId: null, archiveCutoff: 0 };
            let chatVersion = 0;
            let closingChat = false;
            let bootstrapping = false;
            let pendingWrites = 0;
            let historyVersion = 0;
            let historyMessages = [];
            let historyBefore = null;

            function escapeHtml(s) { return String(s ?? '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m])); }
            function isNearBottom() { return (messagesEl.scrollHeight - messagesEl.scrollTop - messagesEl.clientHeight) < 48; }
            function scrollBottom(force) {
                if (force || isNearBottom()) {
                    requestAnimationFrame(() => { messagesEl.scrollTop = messagesEl.scrollHeight; });
                }
            }
            function autoResizeInput() {
                if (!input.value) {
                    input.style.height = '44px';
                    input.style.overflowY = 'hidden';
                    return;
                }
                input.style.height = '44px';
                const next = Math.min(Math.max(input.scrollHeight, 44), 120);
                input.style.height = next + 'px';
                input.style.overflowY = input.scrollHeight > 120 ? 'auto' : 'hidden';
            }
            function hasUserMessage() { return state.messages.some(m => m.pengirim === 'orang_tua'); }
            function isMobileViewport() { return window.innerWidth <= 640; }

            function positionOverlayToMainContent() {
                if (!overlay) return;
                const vv = window.visualViewport;
                const viewportH = vv ? vv.height : window.innerHeight;
                const viewportW = vv ? vv.width : window.innerWidth;
                const viewportTop = vv ? vv.offsetTop : 0;
                const viewportLeft = vv ? vv.offsetLeft : 0;

                if (isMobileViewport() || !mainContent) {
                    overlay.classList.add('is-mobile-full');
                    overlay.style.top = viewportTop + 'px';
                    overlay.style.left = viewportLeft + 'px';
                    overlay.style.width = viewportW + 'px';
                    overlay.style.height = viewportH + 'px';
                    overlay.style.borderRadius = '0px';
                    return;
                }

                overlay.classList.remove('is-mobile-full');
                const rect = mainContent.getBoundingClientRect();
                const gap = 8;
                const visibleTop = Math.max(rect.top, viewportTop + gap);
                const visibleLeft = Math.max(rect.left, viewportLeft + gap);
                const visibleBottom = Math.min(rect.bottom, viewportTop + viewportH - gap);
                const visibleRight = Math.min(rect.right, viewportLeft + viewportW - gap);
                const width = Math.max(320, visibleRight - visibleLeft);
                const height = Math.max(320, visibleBottom - visibleTop);

                overlay.style.top = visibleTop + 'px';
                overlay.style.left = visibleLeft + 'px';
                overlay.style.width = width + 'px';
                overlay.style.height = height + 'px';
                overlay.style.borderRadius = window.getComputedStyle(mainContent).borderRadius || '2rem';
            }

            function isPanelOpen() { return overlay.classList.contains('is-open'); }

            function resetAuxiliaryPanels() {
                clearTimeout(searchTimer);
                state.searching = false;
                searchInput.value = '';
                searchClear.classList.add('hidden');
                searchBar.classList.add('hidden');
                historyToggle.setAttribute('aria-expanded', 'false');
                historyPanel.classList.add('hidden');
                historyButton.setAttribute('aria-expanded', 'false');
                historyVersion++;
                historyMessages = [];
                historyBefore = null;
                historyList.innerHTML = '';
            }

            function openPanel() {
                if (closingChat) return;
                chatVersion++;
                positionOverlayToMainContent();
                overlay.classList.add('is-open');
                overlay.setAttribute('aria-hidden', 'false');
                toggle.setAttribute('aria-expanded', 'true');
                toggle.setAttribute('aria-label', 'Tutup Asisten Posyandu-In');
                unreadDot.classList.add('hidden');
                bootstrap();
                setTimeout(() => { if (isPanelOpen()) input.focus(); }, 50);
            }

            async function closePanel() {
                if (closingChat || !isPanelOpen()) return;
                if (state.isSending || pendingWrites > 0 || bootstrapping) {
                    window.alert('Pesan atau konsultasi sedang diproses. Silakan coba lagi setelah selesai.');
                    return;
                }
                closingChat = true;
                chatVersion++;
                panel.inert = true;
                try {
                    if (state.initialized && state.conversationId) {
                        const data = await api(routes.archive, {
                            method: 'POST',
                            body: { conversation_id: state.conversationId, through_id: state.lastId }
                        });
                        state.archiveCutoff = Number(data.archived_through_id || 0);
                        if (data.status === 'archived') {
                            state.messages = [];
                            state.lastId = state.archiveCutoff;
                            state.consultation = null;
                            state.contact.has_active_consultation = false;
                            state.contact.active_status = null;
                        } else if (data.status === 'preserved') {
                            state.consultation = data.active_consultation;
                            state.contact.has_active_consultation = true;
                            state.contact.active_status = state.consultation.status;
                        } else {
                            throw new Error('Status arsip tidak valid.');
                        }
                    }
                    resetAuxiliaryPanels();
                    overlay.classList.remove('is-open');
                    overlay.setAttribute('aria-hidden', 'true');
                    toggle.setAttribute('aria-expanded', 'false');
                    toggle.setAttribute('aria-label', 'Buka Asisten Posyandu-In');
                    renderAll({ forceBottom: true });
                    renderContact(state.contact);
                } catch (error) {
                    window.alert('Percakapan belum berhasil diarsipkan. Silakan coba kembali.');
                } finally {
                    closingChat = false;
                    panel.inert = false;
                }
            }

            toggle.addEventListener('click', () => isPanelOpen() ? closePanel() : openPanel());
            close?.addEventListener('click', closePanel);
            backdrop?.addEventListener('click', closePanel);
            panel.addEventListener('click', (e) => e.stopPropagation());
            document.addEventListener('keydown', e => { if (e.key === 'Escape' && isPanelOpen()) closePanel(); });
            window.addEventListener('resize', () => { if (isPanelOpen()) positionOverlayToMainContent(); });
            window.addEventListener('scroll', () => { if (isPanelOpen()) positionOverlayToMainContent(); }, { passive: true });
            window.visualViewport?.addEventListener('resize', () => { if (isPanelOpen()) positionOverlayToMainContent(); });
            window.visualViewport?.addEventListener('scroll', () => { if (isPanelOpen()) positionOverlayToMainContent(); });
            window.addEventListener('sidebar:changed', () => { if (isPanelOpen()) setTimeout(positionOverlayToMainContent, 360); });

            async function api(url, options = {}) {
                const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const opts = Object.assign({ headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } }, options);
                if (opts.body && !(opts.body instanceof FormData) && typeof opts.body === 'object') {
                    opts.headers['Content-Type'] = 'application/json';
                    opts.body = JSON.stringify(opts.body);
                }
                const isWrite = String(opts.method || 'GET').toUpperCase() !== 'GET';
                if (isWrite) pendingWrites++;
                try {
                    const res = await fetch(url, { ...opts, cache: 'no-store' });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok) throw data;
                    return data;
                } finally {
                    if (isWrite) pendingWrites--;
                }
            }

            function renderSources(sources) {
                if (!sources || !sources.length) return '';
                const items = sources.map(s => `<li><div class="font-semibold text-slate-700">${escapeHtml(s.judul || '')}</div><div class="text-slate-500">${escapeHtml(s.institusi || '')}${s.tanggal_publikasi ? ' · ' + escapeHtml(s.tanggal_publikasi) : ''}</div>${s.url ? `<a class="text-[#155DFC] underline break-all" href="${escapeHtml(s.url)}" target="_blank" rel="noopener">Sumber asli</a>` : ''}</li>`).join('');
                return `<details class="dashboard-chatbot-sources"><summary>Sumber informasi</summary><ul class="mt-1 list-disc pl-4 text-[11px] leading-5">${items}</ul></details>`;
            }

            function renderMessage(m) {
                const mine = m.pengirim === 'orang_tua';
                const isSystem = m.pengirim === 'sistem';
                const align = mine ? 'justify-end' : 'justify-start';
                const bubble = mine ? 'user' : (isSystem ? 'system' : (m.pengirim === 'bidan' ? 'bidan' : 'ai'));
                const who = m.pengirim === 'ai' ? 'Asisten Posyandu-In' : (m.pengirim === 'bidan' ? 'Bidan' : (isSystem ? 'Sistem' : 'Anda'));
                const waktu = m.created_at
                    ? new Date(m.created_at).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })
                    : '';
                let body = m.isi ? `<p class="whitespace-pre-line">${escapeHtml(m.isi)}</p>` : '';
                if (m.lampiran && m.lampiran.length) {
                    body += m.lampiran.map(a => `<div class="mt-2"><img src="${escapeHtml(a.url)}" alt="Foto konsultasi" loading="lazy"/></div>`).join('');
                }
                const src = (!mine && m.sumber && m.sumber.length) ? renderSources(m.sumber) : '';
                const waktuHtml = waktu ? `<div class="chatbot-message-time">${escapeHtml(waktu)}</div>` : '';
                return `<div id="chat-message-${m.id}" data-message-id="${m.id}" class="dashboard-chatbot-message-row flex ${align}"><div class="dashboard-chatbot-bubble ${bubble}">${!mine ? `<p class="chatbot-message-author">${who}</p>` : ''}${body}${src}${waktuHtml}</div></div>`;
            }

            function renderQuickQuestions() {
                const show = !state.searching && !state.consultation && !hasUserMessage() && Array.isArray(state.quickQuestions) && state.quickQuestions.length > 0;
                if (!show) {
                    quickSection.classList.add('hidden');
                    quickWrap.innerHTML = '';
                    return;
                }
                quickSection.classList.remove('hidden');
                quickWrap.innerHTML = state.quickQuestions.map(q => `<button type="button" class="quick-q dashboard-chatbot-quick-button">${escapeHtml(q)}</button>`).join('');
                quickWrap.querySelectorAll('.quick-q').forEach(btn => btn.addEventListener('click', () => {
                    input.value = btn.textContent || '';
                    autoResizeInput();
                    form.requestSubmit();
                }));
            }

            function renderContact(info) {
                info = info || {};
                let html = '';
                const st = state.consultation?.status || info.active_status;

                // Jika konsultasi sudah selesai, tampilkan tombol Hubungi Bidan berdasarkan jadwal
                if (st === 'selesai') {
                    const active = !!info.active;
                    const label = active ? 'Hubungi Bidan' : 'Hubungi Bidan (di luar jam pelayanan)';
                    html = `<span class="chatbot-contact-status">Konsultasi telah selesai</span><button id="btn-contact-bidan" type="button" class="dashboard-chatbot-contact-action ${active ? '' : 'is-disabled'}" ${active ? '' : 'disabled'}>${label}</button>`;
                    if (!active && info.next_schedule) html += `<p class="dashboard-chatbot-contact-note">Jadwal pelayanan berikutnya: ${escapeHtml(info.next_schedule)}</p>`;
                } else if (info.has_active_consultation && st === 'menunggu') {
                    html = `<span class="chatbot-contact-status">Status: <strong>Menunggu Bidan</strong></span><button id="btn-cancel-consult" type="button" class="dashboard-chatbot-contact-secondary">Batalkan</button>`;
                } else if (info.has_active_consultation && st === 'sedang_dilayani') {
                    html = `<span class="chatbot-contact-status"><strong class="text-green-700">Sedang dilayani Bidan</strong></span><button id="btn-end-consult" type="button" class="dashboard-chatbot-contact-secondary is-danger">Akhiri Konsultasi</button>`;
                } else {
                    const active = !!info.active;
                    const label = active ? 'Hubungi Bidan' : 'Hubungi Bidan (di luar jam pelayanan)';
                    html = `<span class="chatbot-contact-status">Konsultasi langsung dengan Bidan</span><button id="btn-contact-bidan" type="button" class="dashboard-chatbot-contact-action ${active ? '' : 'is-disabled'}" ${active ? '' : 'disabled'}>${label}</button>`;
                    if (!active && info.next_schedule) html += `<p class="dashboard-chatbot-contact-note">Jadwal pelayanan berikutnya: ${escapeHtml(info.next_schedule)}</p>`;
                }
                if (html) {
                    contactSection.classList.remove('hidden');
                    contactWrap.innerHTML = html;
                } else {
                    contactSection.classList.add('hidden');
                    contactWrap.innerHTML = '';
                }

                // Event listener tombol Hubungi Bidan
                document.getElementById('btn-contact-bidan')
                    ?.addEventListener('click', requestConsult);

                // Event listener tombol Batalkan Konsultasi
                document.getElementById('btn-cancel-consult')
                    ?.addEventListener('click', cancelConsult);

                // Event listener tombol Akhiri Konsultasi
                document.getElementById('btn-end-consult')
                    ?.addEventListener('click', endConsult);

            }

            async function renderHistory(before = null) {
                if (!state.conversationId) {
                    historyList.innerHTML = '<p class="dashboard-chatbot-history-empty">Belum ada riwayat percakapan.</p>';
                    return;
                }
                const version = ++historyVersion;
                if (!before) {
                    historyMessages = [];
                    historyBefore = null;
                    historyList.innerHTML = '<p class="dashboard-chatbot-history-empty">Memuat riwayat percakapan...</p>';
                }
                try {
                    const params = new URLSearchParams({ conversation_id: state.conversationId });
                    if (before) params.set('before', before);
                    const data = await api(routes.history + '?' + params.toString());
                    if (version !== historyVersion || historyPanel.classList.contains('hidden')) return;
                    historyMessages = [...(data.messages || []), ...historyMessages];
                    historyBefore = data.next_before || null;
                    if (!historyMessages.length) {
                        historyList.innerHTML = '<p class="dashboard-chatbot-history-empty">Belum ada riwayat percakapan.</p>';
                        return;
                    }
                    const more = historyBefore ? '<button type="button" data-history-load-more class="dashboard-chatbot-history-item px-3 py-2 text-xs text-blue-600">Muat riwayat sebelumnya</button>' : '';
                    historyList.innerHTML = more + historyMessages.map(m => {
                        const wrapper = document.createElement('div');
                        wrapper.innerHTML = renderMessage(m);
                        wrapper.firstElementChild?.removeAttribute('id');
                        return wrapper.innerHTML;
                    }).join('');
                } catch (error) {
                    if (version !== historyVersion) return;
                    if (before) {
                        const button = historyList.querySelector('[data-history-load-more]');
                        if (button) button.disabled = false;
                        window.alert('Gagal memuat riwayat sebelumnya.');
                    } else {
                        historyList.innerHTML = '<p class="dashboard-chatbot-history-empty">Gagal memuat riwayat. Silakan coba kembali.</p>';
                    }
                }
            }

            function renderAll(opts = {}) {
                if (!state.messages.length && !state.consultation) {
                    messagesEl.innerHTML = `
                            <div class="flex flex-1 flex-col items-center justify-center text-center px-5 py-8">
                                <div class="w-14 h-14 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center mb-4">
                                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11.5a8.5 8.5 0 0 1-8.5 8.5 9 9 0 0 1-4-.9L3 21l1.9-5.6a8.5 8.5 0 1 1 16.1-3.9Z"/></svg>
                                </div>
                                <h3 class="text-sm font-bold text-slate-800">Halo, Ayah/Bunda!</h3>
                                <p class="text-xs text-slate-500 mt-2">Apa yang bisa kami bantu?</p>
                                <button type="button" id="welcome-history-button" class="mt-4 px-4 py-2 border border-blue-600 rounded-lg text-xs font-semibold text-blue-600 hover:bg-blue-50">Riwayat Percakapan</button>
                            </div>`;
                    document.getElementById('welcome-history-button')?.addEventListener('click', () => {
                        if (historyPanel.classList.contains('hidden')) historyButton.click();
                    });
                } else {
                    messagesEl.innerHTML = state.messages.map(renderMessage).join('');
                }
                renderQuickQuestions();
                scrollBottom(!!opts.forceBottom);
            }

            async function bootstrap() {
                const version = chatVersion;
                state.initialized = false;
                bootstrapping = true;
                sendBtn.disabled = true;
                try {
                    const data = await api(routes.bootstrap);
                    if (version !== chatVersion || closingChat) return;
                    state.conversationId = data.percakapan?.id || null;
                    state.archiveCutoff = Number(data.archived_through_id || 0);
                    state.messages = data.messages || [];
                    state.lastId = Math.max(state.archiveCutoff, ...state.messages.map(m => Number(m.id) || 0));
                    state.contact = data.contact_bidan || {};
                    state.quickQuestions = data.quick_questions || [];
                    state.consultation = data.active_consultation || null;
                    state.initialized = true;
                    if (!state.searching) renderAll({ forceBottom: true });
                    renderContact(state.contact);
                } catch (error) {
                    if (version === chatVersion && !closingChat) {
                        messagesEl.innerHTML = '<p class="text-xs text-red-600">Gagal memuat percakapan. Silakan buka kembali chatbot.</p>';
                    }
                } finally {
                    if (version === chatVersion) {
                        bootstrapping = false;
                        sendBtn.disabled = !state.initialized || state.isSending;
                    }
                }
            }

            let isPolling = false;
            async function poll() {
                if (!state.initialized || state.searching || state.isSending || closingChat || pendingWrites > 0 || isPolling) return;
                const version = chatVersion;
                const wasOpen = isPanelOpen();
                isPolling = true;
                try {
                    const data = await api(routes.messages + '?after=' + state.lastId + '&mark_read=' + (wasOpen ? '1' : '0'));
                    if (version !== chatVersion || closingChat || state.isSending || pendingWrites > 0 || state.searching) return;
                    if (String(data.conversation_id) !== String(state.conversationId) || Number(data.archived_through_id || 0) !== state.archiveCutoff) {
                        if (isPanelOpen()) await bootstrap();
                        else state.initialized = false;
                        return;
                    }
                    const hadConsultation = !!state.consultation;
                    state.consultation = data.active_consultation || null;
                    state.contact.has_active_consultation = !!state.consultation;
                    state.contact.active_status = state.consultation?.status || null;
                    if (state.consultation) state.contact.active = false;
                    const stick = isNearBottom();
                    if (data.messages?.length) {
                        const ids = new Set(state.messages.map(m => String(m.id)));
                        state.messages.push(...data.messages.filter(m => !ids.has(String(m.id))));
                        state.lastId = Math.max(state.lastId, ...data.messages.map(m => Number(m.id) || 0));
                        if (isPanelOpen()) renderAll({ forceBottom: stick });
                    }
                    if (!isPanelOpen()) unreadDot.classList.toggle('hidden', !data.has_unread);
                    if (hadConsultation && !state.consultation && isPanelOpen()) {
                        await bootstrap();
                    } else {
                        renderContact(state.contact);
                    }
                } catch (error) {
                    console.error('Polling chatbot gagal');
                } finally {
                    isPolling = false;
                }
            }

            async function submitMessage() {
                if (state.isSending || closingChat || pendingWrites > 0 || !state.initialized || state.searching) return;

                const text = input.value.trim();

                if (!text) return;

                const inConsult =
                    state.consultation?.status === 'sedang_dilayani';

                const optimisticId = -Date.now();
                let optimisticAdded = false;

                chatVersion++;
                state.isSending = true;
                sendBtn.disabled = true;
                input.disabled = true;
                typing.classList.remove('hidden');

                try {
                    if (inConsult) {
                        const data = await api(routes.msgConsult, {
                            method: 'POST',
                            body: { message: text }
                        });

                        if (data.message) {
                            state.messages.push(data.message);
                            state.lastId = Math.max(
                                state.lastId,
                                Number(data.message.id) || 0
                            );
                        }

                        input.value = '';
                        autoResizeInput();
                        renderAll({ forceBottom: true });

                    } else {
                        // Tampilkan pesan sementara selama menunggu server.
                        state.messages.push({
                            id: optimisticId,
                            pengirim: 'orang_tua',
                            isi: text,
                            sumber: [],
                            tipe_pesan: 'text',
                            lampiran: []
                        });

                        optimisticAdded = true;
                        renderAll({ forceBottom: true });

                        // Kirim pesan ke server.
                        await api(routes.send, {
                            method: 'POST',
                            body: { message: text }
                        });

                        // Kosongkan input setelah server menerima pesan.
                        input.value = '';
                        autoResizeInput();

                        // Muat ulang percakapan dari database.
                        state.initialized = false;
                        await bootstrap();
                        scrollBottom(true);
                    }

                } catch (err) {
                    // Hapus pesan sementara jika pengiriman gagal.
                    if (optimisticAdded) {
                        state.messages = state.messages.filter(
                            message => message.id !== optimisticId
                        );
                    }

                    // Pertahankan teks agar pengguna bisa mencoba kembali.
                    input.value = text;
                    autoResizeInput();

                    renderAll({ forceBottom: true });

                    const msg =
                        err?.errors?.message?.[0] ||
                        err?.errors?.photo?.[0] ||
                        err?.errors?.consultation?.[0] ||
                        err?.message ||
                        'Gagal mengirim pesan. Silakan coba kembali.';

                    window.alert(msg);

                } finally {
                    state.isSending = false;
                    sendBtn.disabled = false;
                    input.disabled = false;
                    typing.classList.add('hidden');

                    if (isPanelOpen()) {
                        try {
                            input.focus();
                        } catch (e) { }
                    }
                }
            }


            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                await submitMessage();
            });

            input.addEventListener('keydown', (e) => {
                if (e.key !== 'Enter' || e.shiftKey) return;
                if (e.isComposing) return;
                e.preventDefault();
                form.requestSubmit();
            });
            input.addEventListener('input', autoResizeInput);
            autoResizeInput();

            async function requestConsult() {
                if (closingChat || state.isSending || pendingWrites > 0 || !state.initialized) return;
                chatVersion++;
                try {
                    await api(routes.request, { method: 'POST', body: {} });
                    await bootstrap();
                    scrollBottom(true);
                } catch (err) {
                    window.alert(err?.errors?.consultation?.[0] || err?.message || 'Gagal mengajukan konsultasi.');
                }
            }
            async function cancelConsult() {
                if (closingChat || state.isSending || pendingWrites > 0 || !state.initialized) return;
                if (!window.confirm('Batalkan pengajuan konsultasi?')) return;
                chatVersion++;
                try {
                    await api(routes.cancel, { method: 'POST', body: {} });
                    await bootstrap();
                } catch (err) {
                    window.alert(err?.errors?.consultation?.[0] || 'Gagal membatalkan.');
                }
            }
            async function endConsult() {
                if (closingChat || state.isSending || pendingWrites > 0 || !state.initialized) return;
                if (!window.confirm('Akhiri konsultasi dengan Bidan?')) return;
                chatVersion++;
                try {
                    const res = await api(routes.end, { method: 'POST', body: { confirm: 1 } });

                    // Sinkronkan state dari respons server
                    if (res.status === 'ok') {
                        await bootstrap();
                        scrollBottom(true);
                    } else {
                        // Tampilkan pesan error dari server
                        window.alert(res.message || 'Gagal mengakhiri konsultasi.');
                    }
                } catch (err) {
                    // Jika error jaringan, coba sinkronisasi terlebih dahulu
                    if (err?.errors?.consultation?.[0]) {
                        window.alert(err.errors.consultation[0]);
                    } else {
                        window.alert('Gagal mengakhiri konsultasi. Periksa koneksi lalu coba kembali.');
                    }
                }
            }

            historyButton.addEventListener('click', async () => {
                if (!state.initialized || closingChat) return;
                if (historyPanel.classList.contains('hidden')) {
                    resetAuxiliaryPanels();
                    renderAll({ forceBottom: false });
                    historyPanel.classList.remove('hidden');
                    historyButton.setAttribute('aria-expanded', 'true');
                    await renderHistory();
                } else {
                    historyVersion++;
                    historyPanel.classList.add('hidden');
                    historyButton.setAttribute('aria-expanded', 'false');
                }
            });

            historyClose.addEventListener('click', () => {
                historyVersion++;
                historyPanel.classList.add('hidden');
                historyButton.setAttribute('aria-expanded', 'false');
            });

            historyList.addEventListener('click', async (event) => {
                const button = event.target.closest('[data-history-load-more]');
                if (!button || !historyBefore) return;
                button.disabled = true;
                await renderHistory(historyBefore);
            });

            let searchTimer;
            historyToggle.addEventListener('click', () => {
                const isHidden = searchBar.classList.contains('hidden');

                if (isHidden) {
                    historyVersion++;
                    historyPanel.classList.add('hidden');
                    historyButton.setAttribute('aria-expanded', 'false');
                    searchBar.classList.remove('hidden');
                    historyToggle.setAttribute('aria-expanded', 'true');
                    historyToggle.setAttribute('aria-label', 'Tutup pencarian riwayat');
                    historyToggle.title = 'Tutup pencarian riwayat';
                    searchInput.focus();
                } else {
                    resetAuxiliaryPanels();
                    renderAll({ forceBottom: false });
                    renderContact(state.contact);
                    historyToggle.setAttribute('aria-label', 'Cari riwayat percakapan');
                    historyToggle.title = 'Riwayat percakapan';
                }
            });
            searchInput.addEventListener('input', () => {
                clearTimeout(searchTimer);
                const q = searchInput.value.trim();
                if (!q) {
                    state.searching = false;
                    searchClear.classList.add('hidden');
                    renderAll({ forceBottom: false });
                    renderContact(state.contact);
                    return;
                }
                searchClear.classList.remove('hidden');
                state.searching = true;
                searchTimer = setTimeout(async () => {
                    try {
                        if (!state.searching || closingChat || searchInput.value.trim() !== q) return;
                        quickSection.classList.add('hidden');
                        const version = chatVersion;
                        const data = await api(routes.search + '?q=' + encodeURIComponent(q));
                        if (version !== chatVersion || closingChat || !state.searching || searchInput.value.trim() !== q) return;
                        messagesEl.innerHTML = (data.messages || []).map(renderMessage).join('') || '<p class="text-xs text-slate-500">Tidak ada hasil.</p>';
                    } catch (e) { }
                }, 300);
            });
            searchClear.addEventListener('click', () => {
                clearTimeout(searchTimer);
                searchInput.value = '';
                state.searching = false;
                searchClear.classList.add('hidden');
                renderAll({ forceBottom: false });
                renderContact(state.contact);
            });

            setInterval(poll, 5000);
        });
    </script>

    {{-- Interaksi kalender: penanda kegiatan, pilih tanggal, navigasi bulan --}}
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const root = document.querySelector('[data-calendar-root]');

                if (!root) {
                    return;
                }

                const grid = root.querySelector('[data-calendar-days]');
                const monthLabel = root.querySelector('[data-calendar-month]');
                const prevButton = root.querySelector('[data-calendar-prev]');
                const nextButton = root.querySelector('[data-calendar-next]');
                const detail = document.getElementById('dashboard-calendar-detail');

                if (!grid || !monthLabel || !detail) {
                    return;
                }

                const events = @json($eventKalender);

                const formatterTanggal = new Intl.DateTimeFormat('id-ID', {
                    weekday: 'long',
                    day: 'numeric',
                    month: 'long',
                    year: 'numeric'
                });

                const formatterBulan = new Intl.DateTimeFormat('id-ID', {
                    month: 'long',
                    year: 'numeric'
                });

                const eventsByDate = {};

                events.forEach(function (event) {
                    if (!event || typeof event.tanggal !== 'string') {
                        return;
                    }

                    if (!eventsByDate[event.tanggal]) {
                        eventsByDate[event.tanggal] = [];
                    }

                    eventsByDate[event.tanggal].push(event);
                });

                Object.keys(eventsByDate).forEach(function (tanggal) {
                    eventsByDate[tanggal].sort(function (a, b) {
                        return (a.waktu || '99:99').localeCompare(b.waktu || '99:99');
                    });
                });

                const kunciHariIni = root.dataset.calendarToday
                    || kunciTanggal(new Date());

                let tahunTampil = parseInt(root.dataset.calendarViewYear, 10);
                let bulanTampil = parseInt(root.dataset.calendarViewMonth, 10);
                let tanggalDipilih = null;

                if (Number.isNaN(tahunTampil) || Number.isNaN(bulanTampil)) {
                    const sekarang = new Date();
                    tahunTampil = sekarang.getFullYear();
                    bulanTampil = sekarang.getMonth();
                }

                function duaDigit(angka) {
                    return String(angka).padStart(2, '0');
                }

                function kunciTanggal(tanggal) {
                    return tanggal.getFullYear()
                        + '-' + duaDigit(tanggal.getMonth() + 1)
                        + '-' + duaDigit(tanggal.getDate());
                }

                function tanggalDariKunci(kunci) {
                    const bagian = kunci.split('-').map(Number);

                    return new Date(bagian[0], bagian[1] - 1, bagian[2]);
                }

                function labelTanggal(kunci) {
                    return formatterTanggal.format(tanggalDariKunci(kunci));
                }

                function buatTombolTanggal(tanggal) {
                    const kunci = kunciTanggal(tanggal);
                    const daftarKegiatan = eventsByDate[kunci] || [];
                    const adalahHariIni = kunci === kunciHariIni;

                    const tombol = document.createElement('button');
                    tombol.type = 'button';
                    tombol.className = 'dashboard-calendar-day';
                    tombol.dataset.date = kunci;
                    tombol.setAttribute('aria-pressed', 'false');
                    tombol.title = labelTanggal(kunci);

                    let label = labelTanggal(kunci);

                    if (daftarKegiatan.length > 0) {
                        label += ', ' + daftarKegiatan.length + ' kegiatan';
                    }

                    if (adalahHariIni) {
                        label += ', hari ini';
                        tombol.classList.add('is-today');
                        tombol.setAttribute('aria-current', 'date');
                    }

                    tombol.setAttribute('aria-label', label);

                    const nomor = document.createElement('span');
                    nomor.className = 'dashboard-calendar-number';
                    nomor.textContent = String(tanggal.getDate());
                    tombol.appendChild(nomor);

                    if (daftarKegiatan.length > 0) {
                        const titik = document.createElement('span');
                        titik.className = 'dashboard-calendar-dot';
                        titik.setAttribute('aria-hidden', 'true');
                        tombol.appendChild(titik);
                    }

                    if (kunci === tanggalDipilih) {
                        tombol.classList.add('is-selected');
                        tombol.setAttribute('aria-pressed', 'true');
                    }

                    return tombol;
                }

                function gambarBulan() {
                    monthLabel.textContent = formatterBulan.format(
                        new Date(tahunTampil, bulanTampil, 1)
                    );

                    const awalBulan = new Date(tahunTampil, bulanTampil, 1);
                    const offsetAwal = (awalBulan.getDay() + 6) % 7;
                    const jumlahHari = new Date(tahunTampil, bulanTampil + 1, 0).getDate();

                    grid.innerHTML = '';

                    for (let i = 0; i < offsetAwal; i++) {
                        const kosong = document.createElement('div');
                        kosong.className = 'dashboard-calendar-day dashboard-calendar-day--empty';
                        kosong.setAttribute('aria-hidden', 'true');
                        grid.appendChild(kosong);
                    }

                    for (let tanggal = 1; tanggal <= jumlahHari; tanggal++) {
                        grid.appendChild(
                            buatTombolTanggal(new Date(tahunTampil, bulanTampil, tanggal))
                        );
                    }
                }

                function buatKosongDetail(judulTeks, keterangan) {
                    const kosong = document.createElement('div');
                    kosong.className = 'dashboard-calendar-detail-empty';

                    const ikon = document.createElement('span');
                    ikon.className = 'dashboard-calendar-detail-empty-icon';
                    ikon.setAttribute('aria-hidden', 'true');
                    ikon.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"'
                        + ' fill="none" stroke="currentColor" stroke-width="1.8"'
                        + ' stroke-linecap="round" stroke-linejoin="round">'
                        + '<rect x="3" y="5" width="18" height="16" rx="2" />'
                        + '<path d="M16 3v4M8 3v4M3 10h18" /></svg>';

                    const salinan = document.createElement('div');
                    salinan.className = 'dashboard-calendar-detail-empty-copy';

                    const judul = document.createElement('p');
                    judul.className = 'dashboard-calendar-detail-empty-title';
                    judul.textContent = judulTeks;

                    const teks = document.createElement('p');
                    teks.className = 'dashboard-calendar-detail-empty-text';
                    teks.textContent = keterangan;

                    salinan.append(judul, teks);
                    kosong.append(ikon, salinan);

                    return kosong;
                }

                function buatMeta(label, nilai) {
                    const item = document.createElement('span');
                    item.className = 'dashboard-calendar-event-meta-item';

                    const nama = document.createElement('strong');
                    nama.textContent = label;

                    item.append(nama, document.createTextNode(': ' + nilai));

                    return item;
                }

                function buatKartuKegiatan(kegiatan) {
                    const kartu = document.createElement('div');
                    kartu.className = 'dashboard-calendar-event';

                    const kepala = document.createElement('div');
                    kepala.className = 'dashboard-calendar-event-head';

                    const adalahImunisasi = kegiatan.jenis === 'Imunisasi';

                    const badge = document.createElement('span');
                    badge.className = 'dashboard-calendar-event-badge '
                        + (adalahImunisasi ? 'is-imunisasi' : 'is-posyandu');
                    badge.textContent = adalahImunisasi ? 'Imunisasi' : 'Posyandu';

                    const judul = document.createElement('p');
                    judul.className = 'dashboard-calendar-event-title';
                    judul.textContent = kegiatan.nama || 'Kegiatan Posyandu';

                    kepala.append(badge, judul);

                    const meta = document.createElement('div');
                    meta.className = 'dashboard-calendar-event-meta';

                    if (kegiatan.waktu) {
                        meta.appendChild(buatMeta('Waktu', kegiatan.waktu));
                    }

                    if (kegiatan.lokasi) {
                        meta.appendChild(buatMeta('Lokasi', kegiatan.lokasi));
                    }

                    kartu.appendChild(kepala);

                    if (meta.childNodes.length > 0) {
                        kartu.appendChild(meta);
                    }

                    if (kegiatan.keterangan) {
                        const catatan = document.createElement('p');
                        catatan.className = 'dashboard-calendar-event-note';
                        catatan.textContent = kegiatan.keterangan;
                        kartu.appendChild(catatan);
                    }

                    return kartu;
                }

                function tampilkanDetail(kunci) {
                    detail.innerHTML = '';

                    const daftarKegiatan = eventsByDate[kunci] || [];

                    if (daftarKegiatan.length === 0) {
                        detail.appendChild(buatKosongDetail(
                            'Tidak ada kegiatan pada tanggal ini',
                            labelTanggal(kunci)
                            + ' belum memiliki jadwal Posyandu atau imunisasi.'
                        ));

                        return;
                    }

                    const header = document.createElement('div');
                    header.className = 'dashboard-calendar-detail-header';

                    const teks = document.createElement('div');
                    teks.className = 'min-w-0';

                    const eyebrow = document.createElement('p');
                    eyebrow.className = 'dashboard-calendar-detail-eyebrow';
                    eyebrow.textContent = 'Kegiatan pada tanggal';

                    const judul = document.createElement('p');
                    judul.className = 'dashboard-calendar-detail-title';
                    judul.textContent = labelTanggal(kunci);

                    teks.append(eyebrow, judul);

                    const jumlah = document.createElement('span');
                    jumlah.className = 'dashboard-calendar-detail-count';
                    jumlah.textContent = daftarKegiatan.length + ' kegiatan';

                    header.append(teks, jumlah);

                    const daftar = document.createElement('div');
                    daftar.className = 'dashboard-calendar-event-list';

                    daftarKegiatan.forEach(function (kegiatan) {
                        daftar.appendChild(buatKartuKegiatan(kegiatan));
                    });

                    detail.append(header, daftar);
                }

                function tampilkanPrompt() {
                    detail.innerHTML = '';
                    detail.appendChild(buatKosongDetail(
                        'Pilih tanggal pada kalender',
                        'Klik tanggal untuk melihat kegiatan Posyandu dan imunisasi pada hari tersebut.'
                    ));
                }

                function pilihTanggal(kunci) {
                    tanggalDipilih = kunci;

                    grid.querySelectorAll('[data-date]').forEach(function (tombol) {
                        const terpilih = tombol.dataset.date === kunci;

                        tombol.classList.toggle('is-selected', terpilih);
                        tombol.setAttribute('aria-pressed', terpilih ? 'true' : 'false');
                    });

                    tampilkanDetail(kunci);
                }

                function geserBulan(arah) {
                    const tujuan = new Date(tahunTampil, bulanTampil + arah, 1);

                    tahunTampil = tujuan.getFullYear();
                    bulanTampil = tujuan.getMonth();
                    tanggalDipilih = null;

                    gambarBulan();
                    tampilkanPrompt();
                }

                grid.addEventListener('click', function (event) {
                    const tombol = event.target.closest('[data-date]');

                    if (!tombol || !grid.contains(tombol)) {
                        return;
                    }

                    pilihTanggal(tombol.dataset.date);
                });

                if (prevButton) {
                    prevButton.addEventListener('click', function () {
                        geserBulan(-1);
                    });
                }

                if (nextButton) {
                    nextButton.addEventListener('click', function () {
                        geserBulan(1);
                    });
                }
            });
        </script>
    @endpush

@endsection