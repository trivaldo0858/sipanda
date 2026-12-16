<?php

namespace Database\Seeders;

use App\Models\Anak;
use App\Models\Pemeriksaan;
use App\Services\AnthropometricService;
use App\Services\PredictionService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class DummyAnakPemeriksaanSeeder extends Seeder
{
    private const TANGGAL_TERBARU = '2026-12-01';
    private const JARAK_PEMERIKSAAN = 90;

    private const SKOR_Z = [
        -0.5,
        -0.25,
        0.0,
        0.25,
        0.5,
    ];

    public function run(): void
    {
        $posyandu = [
            17 => 'Kenanga 1',
            18 => 'Kenanga 2',
            19 => 'Kenanga 3',
            20 => 'Kenanga 4',
            21 => 'Cempaka',
            22 => 'Melati',
            23 => 'Dahlia',
            24 => 'Mawar',
        ];

        $namaAnak = [
            ['Aisyah Putri', 'Rizky Pratama', 'Nabila Zahra', 'Fajar Ramadhan', 'Siti Aulia'],
            ['Dimas Saputra', 'Amira Safitri', 'Rafi Maulana', 'Keyla Anjani', 'Ilham Akbar'],
            ['Zahra Amelia', 'Rangga Firmansyah', 'Nadya Permata', 'Alif Hidayat', 'Tiara Maharani'],
            ['Farhan Fauzi', 'Alya Nuraini', 'Raka Kurniawan', 'Syifa Rahma', 'Daffa Setiawan'],
            ['Citra Lestari', 'Arkan Wijaya', 'Naura Khairunnisa', 'Bagas Prakoso', 'Salma Nurfadila'],
            ['Fauzan Hakim', 'Aqila Ramadhani', 'Rendra Saputra', 'Zaskia Amalia', 'Rizal Firmansyah'],
            ['Hana Safitri', 'Aditya Nugraha', 'Vania Putri', 'Rafi Alfarizi', 'Dewi Anggraini'],
            ['Fikri Ramadhan', 'Naila Azzahra', 'Galang Pratama', 'Mila Oktaviani', 'Rizwan Maulana'],
        ];

        if (!config('ml.simulation_mode')) {
            throw new RuntimeException(
                'Mode simulasi ML belum aktif.'
            );
        }

        if (Anak::exists() || Pemeriksaan::exists()) {
            throw new RuntimeException(
                'Tabel anak atau pemeriksaan sudah berisi data. Seeder dihentikan.'
            );
        }

        foreach ($posyandu as $id => $nama) {
            if (!DB::table('posyandu')->where('id_posyandu', $id)->exists()) {
                throw new RuntimeException(
                    "Posyandu {$nama} dengan ID {$id} tidak ditemukan."
                );
            }
        }

        $anthro = app(AnthropometricService::class);
        $predictionService = app(PredictionService::class);

        $tanggalTerbaru = CarbonImmutable::parse(self::TANGGAL_TERBARU);
        $dataSiapDisimpan = [];
        $nomor = 1;

        $this->command->info('Mempersiapkan 40 data anak dan 80 pemeriksaan.');

        foreach ($posyandu as $idPosyandu => $namaPosyandu) {
            $indexPosyandu = array_search(
                $idPosyandu,
                array_keys($posyandu),
                true
            );

            for ($i = 0; $i < 5; $i++) {
                $nama = $namaAnak[$indexPosyandu][$i];
                $jenisKelamin = ($i % 2 === 0) ? 'P' : 'L';

                // Umur terbaru bervariasi dari 240 sampai 1566 hari.
                $umurHari = 500 + (($nomor - 1) * 24);

                $tanggalLahir = $tanggalTerbaru->subDays($umurHari);
                $tanggalPertama = $tanggalTerbaru->subDays(
                    self::JARAK_PEMERIKSAAN
                );

                $nik = str_pad(
                    (string) (9000000000000000 + $nomor),
                    16,
                    '0',
                    STR_PAD_LEFT
                );

                $anak = new Anak();
                $anak->nik_anak = $nik;
                $anak->id_posyandu = $idPosyandu;
                $anak->nama_anak = $nama;
                $anak->tgl_lahir = $tanggalLahir->toDateString();
                $anak->jenis_kelamin = $jenisKelamin;
                $anak->nama_ibu = 'Ibu ' . $nama;
                $anak->nama_ayah = 'Bapak ' . $nama;
                $anak->alamat = 'Desa ' . $namaPosyandu;

                $hasilKandidat = $this->cariPengukuranValid(
                    $anak,
                    $tanggalPertama,
                    $tanggalTerbaru,
                    $anthro,
                    $predictionService
                );

                if ($hasilKandidat === null) {
                    throw new RuntimeException(
                        "Tidak ditemukan pengukuran valid untuk {$nama} ({$nik})."
                    );
                }

                $dataSiapDisimpan[] = [
                    'anak' => $anak,
                    'pemeriksaan' => $hasilKandidat['pemeriksaan'],
                    'prediksi' => $hasilKandidat['prediksi'],
                    'nama_posyandu' => $namaPosyandu,
                ];

                $this->command->info(
                    "{$nomor}/40: {$nama} siap. Prediksi: " .
                    $hasilKandidat['prediksi']['prediction']
                );

                $nomor++;
            }
        }

        if (count($dataSiapDisimpan) !== 40) {
            throw new RuntimeException(
                'Jumlah kandidat anak tidak mencapai 40.'
            );
        }

        $this->command->info(
            'Seluruh kandidat lolos validasi awal. Menyimpan data...'
        );

        DB::transaction(function () use ($dataSiapDisimpan, $predictionService) {
            foreach ($dataSiapDisimpan as $item) {
                $anak = $item['anak'];
                $anak->save();

                foreach ($item['pemeriksaan'] as $pemeriksaan) {
                    $pemeriksaan->save();
                }
            }

            // Verifikasi kembali melalui alur prediksi yang digunakan aplikasi.
            foreach (Anak::query()->get() as $anak) {
                $prediksi = $predictionService->predictForAnak($anak);

                if (($prediksi['status'] ?? null) !== 'success') {
                    throw new RuntimeException(
                        "Prediksi gagal untuk anak {$anak->nik_anak}. " .
                        ($prediksi['message'] ?? 'Penyebab tidak diketahui.')
                    );
                }
            }
        });

        $this->command->info('Seeder berhasil dijalankan.');
        $this->command->info('Jumlah anak: ' . Anak::count());
        $this->command->info('Jumlah pemeriksaan: ' . Pemeriksaan::count());

        $hasil = [];

        foreach (Anak::with('pemeriksaan', 'posyandu')->get() as $anak) {
            $prediksi = $predictionService->predictForAnak($anak);

            $hasil[] = [
                $anak->nik_anak,
                $anak->nama_anak,
                $anak->posyandu->nama_posyandu ?? '-',
                count($anak->pemeriksaan),
                $prediksi['prediction'] ?? '-',
            ];
        }

        $this->command->table(
            ['NIK', 'Nama', 'Posyandu', 'Pemeriksaan', 'Risiko'],
            $hasil
        );
    }

    private function cariPengukuranValid(
        Anak $anak,
        CarbonImmutable $tanggalPertama,
        CarbonImmutable $tanggalTerbaru,
        AnthropometricService $anthro,
        PredictionService $predictionService
    ): ?array {
        $umurTerbaru = CarbonImmutable::parse($anak->tgl_lahir)
            ->diffInDays($tanggalTerbaru);

        $umurPertama = CarbonImmutable::parse($anak->tgl_lahir)
            ->diffInDays($tanggalPertama);
        $alasanTerakhir = null;
        foreach (self::SKOR_Z as $hazPertama) {
            foreach (self::SKOR_Z as $hazTerbaru) {
                $perubahanHaz = $hazTerbaru - $hazPertama;

                if ($perubahanHaz < -0.5556 || $perubahanHaz > 0.315) {
                    continue;
                }

                $tinggiPertama = $this->nilaiDariZScore(
                    'TB_U',
                    $anak->jenis_kelamin,
                    $umurPertama,
                    $hazPertama
                );

                $tinggiTerbaru = $this->nilaiDariZScore(
                    'TB_U',
                    $anak->jenis_kelamin,
                    $umurTerbaru,
                    $hazTerbaru
                );

                if ($tinggiPertama === null || $tinggiTerbaru === null) {
                    continue;
                }

                foreach (self::SKOR_Z as $wazPertama) {
                    foreach (self::SKOR_Z as $wazTerbaru) {
                        $beratPertama = $this->nilaiDariZScore(
                            'BB_U',
                            $anak->jenis_kelamin,
                            $umurPertama,
                            $wazPertama
                        );

                        $beratTerbaru = $this->nilaiDariZScore(
                            'BB_U',
                            $anak->jenis_kelamin,
                            $umurTerbaru,
                            $wazTerbaru
                        );

                        if ($beratPertama === null || $beratTerbaru === null) {
                            continue;
                        }

                        $kenaikanBerat = $beratTerbaru - $beratPertama;
                        $kenaikanTinggi = $tinggiTerbaru - $tinggiPertama;

                        if ($kenaikanBerat < 0.11 || $kenaikanBerat > 0.79) {
                            continue;
                        }

                        if ($kenaikanTinggi < 0.52 || $kenaikanTinggi > 2.19) {
                            continue;
                        }

                        $lingkarKepalaPertama = $this->nilaiDariZScore(
                            'LK_U',
                            $anak->jenis_kelamin,
                            $umurPertama,
                            0.0
                        );

                        $lingkarKepalaTerbaru = $this->nilaiDariZScore(
                            'LK_U',
                            $anak->jenis_kelamin,
                            $umurTerbaru,
                            0.0
                        );

                        if (
                            $lingkarKepalaPertama === null ||
                            $lingkarKepalaTerbaru === null
                        ) {
                            continue;
                        }

                        $pemeriksaanPertama = $this->buatPemeriksaan(
                            $anak,
                            $tanggalPertama,
                            $beratPertama,
                            $tinggiPertama,
                            $lingkarKepalaPertama
                        );

                        $pemeriksaanTerbaru = $this->buatPemeriksaan(
                            $anak,
                            $tanggalTerbaru,
                            $beratTerbaru,
                            $tinggiTerbaru,
                            $lingkarKepalaTerbaru
                        );

                        try {
                            $analisisPertama = $anthro->analyzeAll(
                                $anak,
                                $pemeriksaanPertama
                            );

                            $analisisTerbaru = $anthro->analyzeAll(
                                $anak,
                                $pemeriksaanTerbaru
                            );

                            $fitur = $predictionService->buildFeatures(
                                $anak,
                                $pemeriksaanTerbaru,
                                $pemeriksaanPertama,
                                $analisisTerbaru,
                                $analisisPertama
                            );

                            $prediksi = $predictionService->predict($fitur);

                            if (($prediksi['status'] ?? null) !== 'success') {
                                continue;
                            }

                            return [
                                'pemeriksaan' => [
                                    $pemeriksaanPertama,
                                    $pemeriksaanTerbaru,
                                ],
                                'prediksi' => $prediksi,
                            ];
                        } catch (Throwable $e) {
                            $alasanTerakhir ??= $e->getMessage();
                            continue;
                        }
                    }
                }
            }
        }
        if ($alasanTerakhir !== null) {
            $this->command->warn(
                "Error kandidat {$anak->nama_anak}: {$alasanTerakhir}"
            );
        }
        return null;
    }

    private function nilaiDariZScore(
        string $indikator,
        string $jenisKelamin,
        int $umurHari,
        float $zScore
    ): ?float {
        $referensi = DB::table('referensi_antropometri_who')
            ->where('indikator', $indikator)
            ->where('jenis_kelamin', $jenisKelamin)
            ->where('umur_hari', $umurHari)
            ->first();

        if (!$referensi) {
            return null;
        }

        $l = (float) $referensi->l;
        $m = (float) $referensi->m;
        $s = (float) $referensi->s;

        if ($m <= 0 || $s <= 0) {
            return null;
        }

        if (abs($l) < 0.00000001) {
            $nilai = $m * exp($s * $zScore);
        } else {
            $dasar = 1 + ($l * $s * $zScore);

            if ($dasar <= 0) {
                return null;
            }

            $nilai = $m * pow($dasar, 1 / $l);
        }

        return round($nilai, 2);
    }

    private function buatPemeriksaan(
        Anak $anak,
        CarbonImmutable $tanggal,
        float $berat,
        float $tinggi,
        float $lingkarKepala
    ): Pemeriksaan {
        $pemeriksaan = new Pemeriksaan();

        $pemeriksaan->nik_anak = $anak->nik_anak;
        $pemeriksaan->id_posyandu = $anak->id_posyandu;
        $pemeriksaan->tgl_periksa = $tanggal->toDateString();
        $pemeriksaan->berat_badan = $berat;
        $pemeriksaan->tinggi_badan = $tinggi;
        $pemeriksaan->lingkar_kepala = $lingkarKepala;
        $pemeriksaan->keluhan = 'Pemeriksaan rutin data demonstrasi.';

        return $pemeriksaan;
    }
}
