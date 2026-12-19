<?php

namespace App\Services;

use App\Models\Anak;
use App\Models\Pemeriksaan;
use Carbon\Carbon;
use InvalidArgumentException;
use JsonException;
use RuntimeException;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use UnexpectedValueException;

class PredictionService
{
    /**
     * Memastikan fitur tidak berada di luar
     * rentang data pelatihan simulasi V2.
     *
     * Rentang ini hanya untuk pemeriksaan teknis,
     * bukan batas klinis.
     */
    private function validasiRentangSimulasi(array $fitur): void
    {
        $rentang = [
            'umur_hari_awal' => [210, 1710],
            'berat_badan_awal_kg' => [4.31, 19.65],
            'tinggi_badan_awal_cm' => [57.42, 105.29],
            'haz_awal' => [-4.278, 1.0901],
            'waz_awal' => [-4.3069, 1.6931],
            'whz_awal' => [-2.9046, 1.2759],
            'baz_awal' => [-3.3117, 1.7509],
        ];

        foreach ($rentang as $nama => [$minimum, $maksimum]) {
            $nilai = $fitur[$nama] ?? null;

            if (
                ! is_numeric($nilai) ||
                $nilai < $minimum ||
                $nilai > $maksimum
            ) {
                throw new RuntimeException(
                    "Fitur {$nama} berada di luar rentang "
                    .'data pelatihan simulasi V2. Prediksi dihentikan.'
                );
            }
        }
    }

    /**
     * Menjalankan model prediksi Python.
     */

    /**
     * Menyiapkan 12 fitur dari dua pemeriksaan terakhir.
     */
    public function buildFeatures(
        Anak $anak,
        Pemeriksaan $terbaru,
        ?Pemeriksaan $sebelumnya,
        array $analisisTerbaru,
        ?array $analisisSebelumnya
    ): array {

        if ($terbaru->nik_anak !== $anak->nik_anak) {
            throw new InvalidArgumentException(
                'Pemeriksaan terbaru tidak sesuai dengan anak.'
            );
        }

        if (
            $sebelumnya &&
            $sebelumnya->nik_anak !== $anak->nik_anak
        ) {
            throw new InvalidArgumentException(
                'Pemeriksaan sebelumnya tidak sesuai dengan anak.'
            );
        }

        // Pemetaan empat Z-score dari hasil antropometri.
        $mappingZScore = [
            'TB_U' => 'haz_awal',
            'BB_U' => 'waz_awal',
            'BB_PB_TB' => 'whz_awal',
            'IMT_U' => 'baz_awal',
        ];

        $fiturZScore = [];

        foreach ($mappingZScore as $indikator => $namaFitur) {
            $zScore = $this->ambilZScore(
                $analisisTerbaru,
                $indikator
            );

            if ($zScore === null) {
                throw new RuntimeException(
                    "Indikator {$indikator} belum tersedia. "
                    .'Model tidak dapat diuji dengan fitur lengkap.'
                );
            }

            $fiturZScore[$namaFitur] = $zScore;
        }

        $tanggalLahir = Carbon::parse($anak->tgl_lahir);
        $tanggalTerbaru = Carbon::parse($terbaru->tgl_periksa);

        if ($tanggalTerbaru->lt($tanggalLahir)) {
            throw new InvalidArgumentException(
                'Tanggal pemeriksaan lebih awal dari tanggal lahir.'
            );
        }

        $umurHari = (int) $tanggalLahir->diffInDays(
            $tanggalTerbaru
        );

        $beratTerbaru = $terbaru->berat_badan;
        $tinggiTerbaru = $terbaru->tinggi_badan;

        if (! is_numeric($beratTerbaru) || ! is_numeric($tinggiTerbaru)) {
            throw new RuntimeException(
                'Berat dan tinggi pemeriksaan terbaru harus tersedia.'
            );
        }

        $beratTerbaru = (float) $beratTerbaru;
        $tinggiTerbaru = (float) $tinggiTerbaru;

        // Rentang ini mengikuti batas dataset simulasi V2.
        if ($umurHari < 180 || $umurHari > 1721) {
            throw new RuntimeException(
                'Umur berada di luar rentang dataset simulasi.'
            );
        }

        if (
            $beratTerbaru < 2.5 ||
            $beratTerbaru > 30 ||
            $tinggiTerbaru < 45 ||
            $tinggiTerbaru > 120
        ) {
            throw new RuntimeException(
                'Pengukuran berada di luar rentang dataset simulasi.'
            );
        }

        // Empat fitur riwayat dimulai dengan null.
        $fiturRiwayat = [
            'jarak_pemeriksaan_sebelumnya_hari' => null,
            'perubahan_berat_badan_kg' => null,
            'perubahan_tinggi_badan_cm' => null,
            'perubahan_haz' => null,
        ];

        if ($sebelumnya !== null) {
            if ($analisisSebelumnya === null) {
                throw new RuntimeException(
                    'Analisis pemeriksaan sebelumnya tidak tersedia.'
                );
            }

            $tanggalSebelumnya = Carbon::parse(
                $sebelumnya->tgl_periksa
            );

            if (! $tanggalSebelumnya->lt($tanggalTerbaru)) {
                throw new RuntimeException(
                    'Urutan tanggal pemeriksaan tidak valid.'
                );
            }

            $beratSebelumnya = $sebelumnya->berat_badan;
            $tinggiSebelumnya = $sebelumnya->tinggi_badan;

            $hazSebelumnya = $this->ambilZScore(
                $analisisSebelumnya,
                'TB_U'
            );

            if (
                ! is_numeric($beratSebelumnya) ||
                ! is_numeric($tinggiSebelumnya) ||
                $hazSebelumnya === null
            ) {
                throw new RuntimeException(
                    'Data pemeriksaan sebelumnya tidak lengkap.'
                );
            }

            $jarakHari = (int) $tanggalSebelumnya->diffInDays(
                $tanggalTerbaru
            );

            $perubahanBerat = round(
                $beratTerbaru - (float) $beratSebelumnya,
                2
            );

            $perubahanTinggi = round(
                $tinggiTerbaru - (float) $tinggiSebelumnya,
                2
            );

            $perubahanHaz = round(
                $fiturZScore['haz_awal'] - $hazSebelumnya,
                4
            );

            $rentangRiwayat = [
                'jarak pemeriksaan' => [$jarakHari, 60, 180],
                'perubahan berat badan' => [$perubahanBerat, 0.11, 0.79],
                'perubahan tinggi badan' => [$perubahanTinggi, 0.52, 2.19],
                'perubahan HAZ' => [$perubahanHaz, -0.5556, 0.315],
            ];

            foreach ($rentangRiwayat as $nama => [$nilai, $minimum, $maksimum]) {
                if ($nilai < $minimum || $nilai > $maksimum) {
                    throw new RuntimeException(
                        "Nilai {$nama} berada di luar rentang "
                        .'dataset simulasi V2. Periksa kembali data pemeriksaan.'
                    );
                }
            }

            $fiturRiwayat = [
                'jarak_pemeriksaan_sebelumnya_hari' => $jarakHari,
                'perubahan_berat_badan_kg' => $perubahanBerat,
                'perubahan_tinggi_badan_cm' => $perubahanTinggi,
                'perubahan_haz' => $perubahanHaz,
            ];
        }

        $fitur = [
            'umur_hari_awal' => $umurHari,
            'jenis_kelamin' => $anak->jenis_kelamin,
            'berat_badan_awal_kg' => $beratTerbaru,
            'tinggi_badan_awal_cm' => $tinggiTerbaru,

            'haz_awal' => $fiturZScore['haz_awal'],
            'waz_awal' => $fiturZScore['waz_awal'],
            'whz_awal' => $fiturZScore['whz_awal'],
            'baz_awal' => $fiturZScore['baz_awal'],

            ...$fiturRiwayat,
        ];
        $this->validasiRentangSimulasi($fitur);

        return $fitur;
    }

    /**
     * Mengambil Z-score jika indikator tersedia.
     */
    private function ambilZScore(
        array $analisis,
        string $indikator
    ): ?float {

        $hasil = $analisis['indikator'][$indikator] ?? null;

        if (
            ! is_array($hasil) ||
            ($hasil['tersedia'] ?? false) !== true ||
            ! is_numeric($hasil['z_score'] ?? null)
        ) {
            return null;
        }

        return (float) $hasil['z_score'];
    }

    /**
     * Memvalidasi keluaran probabilitas model.
     *
     * Nilai dari Python berupa desimal 0-1 dan tidak diubah
     * menjadi persen di service ini. Konversi persentase
     * dilakukan tepat satu kali pada tampilan dashboard.
     */
    private function validasiProbabilitas(array $probabilities): array
    {
        $kelasWajib = ['rendah', 'sedang', 'tinggi'];
        $hasil = [];

        foreach ($probabilities as $kelas => $nilai) {
            $namaKelas = strtolower(trim((string) $kelas));

            if (! in_array($namaKelas, $kelasWajib, true)) {
                throw new UnexpectedValueException(
                    "Kelas probabilitas tidak dikenal: {$kelas}."
                );
            }

            if (array_key_exists($namaKelas, $hasil)) {
                throw new UnexpectedValueException(
                    "Kelas probabilitas ganda: {$namaKelas}."
                );
            }

            if (! is_numeric($nilai)) {
                throw new UnexpectedValueException(
                    "Nilai probabilitas {$namaKelas} bukan angka."
                );
            }

            $nilai = (float) $nilai;

            if (! is_finite($nilai) || $nilai < 0 || $nilai > 1) {
                throw new UnexpectedValueException(
                    "Nilai probabilitas {$namaKelas} di luar rentang 0-1."
                );
            }

            $hasil[$namaKelas] = $nilai;
        }

        foreach ($kelasWajib as $kelas) {
            if (! array_key_exists($kelas, $hasil)) {
                throw new UnexpectedValueException(
                    "Probabilitas kelas {$kelas} tidak tersedia."
                );
            }
        }

        /*
         * predict_proba menghasilkan total 1. Toleransi kecil
         * diberikan untuk pembulatan angka dari Python, tetapi
         * nilai tidak dipaksa menjadi 100%.
         */
        $total = array_sum($hasil);

        if (abs($total - 1.0) > 0.01) {
            throw new UnexpectedValueException(
                'Total probabilitas model tidak valid: '.$total.'.'
            );
        }

        // Urutan kategori selalu sama agar pemetaan tidak tertukar.
        return [
            'rendah' => $hasil['rendah'],
            'sedang' => $hasil['sedang'],
            'tinggi' => $hasil['tinggi'],
        ];
    }

    /**
     * Menghasilkan ringkasan prediksi untuk anak tertentu menggunakan
     * alur yang sama dengan Dashboard Orang Tua versi web.
     */
    public function predictForAnak(Anak $anak): array
    {
        $duaPemeriksaan = Pemeriksaan::query()
            ->where('nik_anak', $anak->nik_anak)
            ->orderByDesc('tgl_periksa')
            ->orderByDesc('id_periksa')
            ->limit(2)
            ->get();

        $pemeriksaanTerakhir = $duaPemeriksaan->get(0);
        $pemeriksaanSebelumnya = $duaPemeriksaan->get(1);

        $hasilAnalisisPertumbuhan = null;

        if ($pemeriksaanTerakhir) {
            try {
                $hasilAnalisisPertumbuhan = app(
                    AnthropometricService::class
                )->analyzeAll($anak, $pemeriksaanTerakhir);
            } catch (InvalidArgumentException|RuntimeException $exception) {
                report($exception);
                $hasilAnalisisPertumbuhan = [
                    'tersedia' => false,
                    'alasan' => 'Data pemeriksaan belum dapat dianalisis.',
                ];
            }
        }

        $prediksi = [
            'status' => 'disabled',
            'reason' => 'simulation_disabled',
            'mode' => 'simulation',
            'message' => 'Prediksi risiko stunting belum tersedia saat ini.',
        ];

        if (! config('ml.simulation_mode')) {
            return $prediksi + [
                'tanggal_pemeriksaan_terakhir' => $pemeriksaanTerakhir?->tgl_periksa?->format('Y-m-d'),
            ];
        }

        if (! $pemeriksaanTerakhir) {
            return [
                'status' => 'unavailable',
                'reason' => 'no_exam',
                'mode' => 'simulation',
                'message' => 'Belum ada data pemeriksaan pertumbuhan anak. '
                    .'Hasil prediksi akan tersedia setelah pemeriksaan di Posyandu.',
            ];
        }

        if (($hasilAnalisisPertumbuhan['tersedia'] ?? false) !== true) {
            return [
                'status' => 'unavailable',
                'reason' => 'anthropometry_unavailable',
                'mode' => 'simulation',
                'message' => 'Data pertumbuhan dari pemeriksaan terakhir belum lengkap '
                    .'sehingga hasil prediksi belum dapat ditampilkan.',
            ];
        }

        if (! $pemeriksaanSebelumnya) {
            return [
                'status' => 'unavailable',
                'reason' => 'insufficient_exams',
                'mode' => 'simulation',
                'message' => 'Hasil prediksi memerlukan data dari dua pemeriksaan '
                    .'pertumbuhan. Saat ini baru tersedia satu pemeriksaan untuk anak ini.',
            ];
        }

        try {
            $analisisSebelumnya = app(
                AnthropometricService::class
            )->analyzeAll($anak, $pemeriksaanSebelumnya);
        } catch (InvalidArgumentException|RuntimeException $exception) {
            report($exception);
            $analisisSebelumnya = null;
        }

        if (
            ! is_array($analisisSebelumnya)
            || ($analisisSebelumnya['tersedia'] ?? false) !== true
        ) {
            return [
                'status' => 'unavailable',
                'reason' => 'anthropometry_unavailable',
                'mode' => 'simulation',
                'message' => 'Data pertumbuhan dari pemeriksaan sebelumnya belum lengkap '
                    .'sehingga hasil prediksi belum dapat ditampilkan.',
            ];
        }

        try {
            $fitur = $this->buildFeatures(
                $anak,
                $pemeriksaanTerakhir,
                $pemeriksaanSebelumnya,
                $hasilAnalisisPertumbuhan,
                $analisisSebelumnya
            );

            $prediksi = $this->predict($fitur);
            $prediksi['mode'] = 'simulation';
            $prediksi['is_demo'] = true;
            $prediksi['message'] = 'Hasil prediksi diperbarui berdasarkan '
                .'pemeriksaan pertumbuhan anak.';
            $prediksi['tanggal_pemeriksaan_terakhir'] =
                $pemeriksaanTerakhir->tgl_periksa->format('Y-m-d');

            return $prediksi;
        } catch (UnexpectedValueException $exception) {
            report($exception);

            return [
                'status' => 'unavailable',
                'reason' => 'invalid_probability',
                'mode' => 'simulation',
                'message' => 'Hasil prediksi belum dapat ditampilkan karena '
                    .'data perhitungan belum lengkap.',
            ];
        } catch (InvalidArgumentException|RuntimeException $exception) {
            report($exception);

            return [
                'status' => 'unavailable',
                'reason' => 'invalid_data',
                'mode' => 'simulation',
                'message' => 'Data pertumbuhan anak belum lengkap untuk '
                    .'menghitung hasil prediksi. Periksa kembali hasil '
                    .'pengukuran di Posyandu.',
                'tanggal_pemeriksaan_terakhir' =>
                    $pemeriksaanTerakhir->tgl_periksa->format('Y-m-d'),
            ];
        } catch (\Throwable $exception) {
            report($exception);

            return [
                'status' => 'unavailable',
                'reason' => 'prediction_failed',
                'mode' => 'simulation',
                'message' => 'Hasil prediksi belum dapat ditampilkan saat ini. '
                    .'Silakan coba kembali beberapa saat lagi.',
            ];
        }
    }

    /**
     * Menjalankan prediksi menggunakan data demonstrasi sintetis.
     * Tidak menggunakan data anak dari database.
     */
    public function predictDemo(): array
    {
        $features = [
            'umur_hari_awal' => 878,
            'jenis_kelamin' => 'P',
            'berat_badan_awal_kg' => 11.45,
            'tinggi_badan_awal_cm' => 79.05,
            'haz_awal' => -3.2099,
            'waz_awal' => -1.7988,
            'whz_awal' => -0.6747,
            'baz_awal' => -1.6641,

            'jarak_pemeriksaan_sebelumnya_hari' => null,
            'perubahan_berat_badan_kg' => null,
            'perubahan_tinggi_badan_cm' => null,
            'perubahan_haz' => null,
        ];

        // Menjalankan model Python menggunakan data simulasi.
        $hasil = $this->predict($features);

        // Memberikan penanda bahwa hasil bukan prediksi anak login.
        $hasil['mode'] = 'simulation';
        $hasil['is_demo'] = true;
        $hasil['message'] = (
            'Hasil demonstrasi menggunakan data sintetis. '
            .'Hasil ini tidak menggambarkan kondisi anak.'
        );

        return $hasil;
    }

    /**
     * Menentukan executable Python yang tersedia di Windows maupun Linux.
     */
    private function resolvePythonExecutable(): string
    {
        $configured = getenv('ML_PYTHON_BIN')
            ?: ($_ENV['ML_PYTHON_BIN'] ?? null)
            ?: ($_SERVER['ML_PYTHON_BIN'] ?? null);

        if (is_string($configured) && $configured !== '') {
            if (is_file($configured)) {
                return $configured;
            }

            $found = (new ExecutableFinder)->find($configured);

            if ($found) {
                return $found;
            }

            throw new RuntimeException(
                'Python dari ML_PYTHON_BIN tidak ditemukan: '.$configured
            );
        }

        $candidates = [
            base_path('ml/.venv/Scripts/python.exe'),
            base_path('ml/.venv/bin/python'),
            base_path('ml/.venv/bin/python3'),
        ];

        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        $finder = new ExecutableFinder;

        foreach (['python3', 'python'] as $command) {
            $found = $finder->find($command);

            if ($found) {
                return $found;
            }
        }

        throw new RuntimeException(
            'Python tidak ditemukan. Atur ML_PYTHON_BIN atau pasang python3 di server.'
        );
    }

    public function predict(array $features): array
    {
        $python = $this->resolvePythonExecutable();

        $script = base_path(
            'ml/src/predict_simulation_v2.py'
        );

        $model = base_path(
            'ml/models/decision_tree_simulasi_v2.joblib'
        );

        // Memastikan script prediksi tersedia.
        if (! is_file($script)) {
            throw new RuntimeException(
                'Script prediksi tidak ditemukan: '.$script
            );
        }

        // Memastikan model prediksi tersedia.
        if (! is_file($model)) {
            throw new RuntimeException(
                'Model prediksi tidak ditemukan: '.$model
            );
        }

        try {
            $input = json_encode(
                $features,
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
            );
        } catch (JsonException $e) {
            throw new RuntimeException(
                'Gagal mengubah data menjadi JSON.',
                0,
                $e
            );
        }

        // Meneruskan environment proses ke Python.
        $environment = getenv();

        if (! is_array($environment)) {
            $environment = [];
        }

        if (PHP_OS_FAMILY === 'Windows') {
            $systemRoot = getenv('SystemRoot')
                ?: getenv('SYSTEMROOT')
                ?: getenv('windir')
                ?: getenv('WINDIR')
                ?: 'C:\\Windows';

            $environment['SystemRoot'] = $systemRoot;
            $environment['windir'] = $systemRoot;
        }

        // Menjalankan Python dengan environment lengkap.
        $process = new Process(
            [$python, $script],
            base_path(),
            $environment
        );

        $process->setInput($input);
        $process->setTimeout((float) config('ml.process_timeout_seconds', 10));

        try {
            $process->run();
        } catch (ProcessTimedOutException $exception) {
            throw new RuntimeException(
                'Proses prediksi Python melewati batas waktu.',
                0,
                $exception
            );
        }

        // Periksa kegagalan proses sebelum membaca JSON.
        if (! $process->isSuccessful()) {
            $errorOutput = trim($process->getErrorOutput());
            $stdoutResult = json_decode(trim($process->getOutput()), true);
            $pythonMessage = is_array($stdoutResult) && isset($stdoutResult['message'])
                ? trim((string) $stdoutResult['message'])
                : '';

            throw new RuntimeException(
                'Proses Python gagal. Exit code: '
                .$process->getExitCode()
                .'. Pesan: '
                .($pythonMessage ?: ($errorOutput ?: 'Tidak ada pesan error.'))
            );
        }

        $output = trim($process->getOutput());

        if ($output === '') {
            throw new RuntimeException(
                'Python tidak menghasilkan output JSON.'
            );
        }

        try {
            $result = json_decode(
                $output,
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        } catch (JsonException $e) {
            throw new RuntimeException(
                'Respons Python bukan JSON yang valid: '.$output,
                0,
                $e
            );
        }

        if (($result['status'] ?? null) !== 'success') {
            throw new RuntimeException(
                'Prediksi gagal: '
                .($result['message'] ?? 'Kesalahan tidak diketahui.')
            );
        }

        if (
            ! isset($result['prediction']) ||
            ! isset($result['probabilities']) ||
            ! is_array($result['probabilities'])
        ) {
            throw new RuntimeException(
                'Format hasil prediksi tidak lengkap.'
            );
        }

        $prediksi = strtolower(trim((string) $result['prediction']));

        if (! in_array($prediksi, ['rendah', 'sedang', 'tinggi'], true)) {
            throw new UnexpectedValueException(
                'Kategori prediksi tidak dikenal: '
                .$result['prediction'].'.'
            );
        }

        $result['prediction'] = $prediksi;
        $result['probabilities'] = $this->validasiProbabilitas(
            $result['probabilities']
        );

        return $result;
    }
}
