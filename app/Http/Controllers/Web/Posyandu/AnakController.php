<?php

namespace App\Http\Controllers\Web\Posyandu;

use App\Exports\AnakTemplateExport;
use App\Http\Controllers\Controller;
use App\Imports\AnakImport;
use App\Models\Anak;
use App\Models\JadwalPosyandu;
use App\Models\Pemeriksaan;
use DateTimeInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Illuminate\Support\Facades\Log;

class AnakController extends Controller
{
    /**
     * Menampilkan ringkasan operasional Posyandu.
     */
    public function dashboard()
    {
        $user = Auth::user();
        abort_unless($user->id_posyandu, 403, 'Akun belum terhubung dengan Posyandu.');

        $idPosyandu = $user->id_posyandu;
        $monthStart = today()->startOfMonth()->toDateString();
        $today = today()->toDateString();

        $ringkasanAnak = Anak::where('id_posyandu', $idPosyandu)
            ->selectRaw("COUNT(*) AS total, SUM(CASE WHEN jenis_kelamin = 'L' THEN 1 ELSE 0 END) AS laki_laki, SUM(CASE WHEN jenis_kelamin = 'P' THEN 1 ELSE 0 END) AS perempuan")
            ->first();

        $belumDiperiksaQuery = Anak::where('id_posyandu', $idPosyandu)
            ->whereDoesntHave('pemeriksaan', fn($query) => $query
                ->whereBetween('tgl_periksa', [$monthStart, $today]));

        $anakBelumDiperiksa = (clone $belumDiperiksaQuery)
            ->orderBy('nama_anak')
            ->limit(5)
            ->get();

        $jadwalMendatang = JadwalPosyandu::where('id_posyandu', $idPosyandu)
            ->whereDate('tgl_kegiatan', '>=', $today)
            ->orderBy('tgl_kegiatan')
            ->limit(3)
            ->get();

        $statistik = [
            'total' => (int) $ringkasanAnak->total,
            'laki_laki' => (int) $ringkasanAnak->laki_laki,
            'perempuan' => (int) $ringkasanAnak->perempuan,
            'belum_diperiksa' => (clone $belumDiperiksaQuery)->count(),
        ];

        return view('posyandu.dashboard', compact(
            'anakBelumDiperiksa',
            'jadwalMendatang',
            'statistik'
        ));
    }

    /**
     * Menampilkan daftar anak milik Posyandu yang sedang login.
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        if (!$user->id_posyandu) {
            abort(403, 'Akun belum terhubung dengan Posyandu.');
        }

        $idPosyandu = $user->id_posyandu;

        $query = Anak::with('posyandu')
            ->where('id_posyandu', $idPosyandu);

        $search = trim((string) $request->input('q', ''));

        if ($search !== '') {
            $query->where(function ($query) use ($search) {
                $query->where('nama_anak', 'like', '%' . $search . '%')
                    ->orWhere('nik_anak', 'like', '%' . $search . '%')
                    ->orWhere('nama_ibu', 'like', '%' . $search . '%')
                    ->orWhere('nama_ayah', 'like', '%' . $search . '%');
            });
        }

        if (in_array($request->input('jenis_kelamin'), ['L', 'P'], true)) {
            $query->where('jenis_kelamin', $request->input('jenis_kelamin'));
        }

        $anak = $query->orderBy('nama_anak')
            ->paginate(10)
            ->withQueryString();

        return view('posyandu.anak.index', compact('anak'));
    }

    /**
     * Menampilkan profil dan riwayat layanan seorang anak.
     */
    public function show(string $nik)
    {
        $user = Auth::user();

        if (!$user->id_posyandu) {
            abort(403, 'Akun belum terhubung dengan Posyandu.');
        }

        $idPosyandu = $user->id_posyandu;

        $anak = Anak::with('posyandu')
            ->where('id_posyandu', $idPosyandu)
            ->where('nik_anak', $nik)
            ->firstOrFail();

        $riwayatPemeriksaan = $anak->pemeriksaan()
            ->where('id_posyandu', $idPosyandu)
            ->orderByDesc('tgl_periksa')
            ->paginate(10);

        $riwayatImunisasi = $anak->imunisasi()
            ->with('jenisVaksin')
            ->orderByDesc('tgl_pemberian')
            ->get();

        return view('posyandu.anak.show', compact(
            'anak',
            'riwayatPemeriksaan',
            'riwayatImunisasi'
        ));
    }

    /**`
     * Menampilkan formulir perubahan data anak.
     */
    public function edit(Request $request, string $nik)
    {
        $anak = $this->anakMilikPosyandu($nik);

        $returnUrl = url()->previous();
        $previousHost = parse_url($returnUrl, PHP_URL_HOST);
        $previousPath = parse_url($returnUrl, PHP_URL_PATH);

        if (
            !$previousHost ||
            $previousHost !== $request->getHost() ||
            $previousPath === request()->path()
        ) {
            $returnUrl = route('posyandu.anak.show', $anak->nik_anak);
        }

        return view('posyandu.anak.edit', [
            'anak' => $anak,
            'returnUrl' => $returnUrl,
        ]);
    }

    /**
     * Menampilkan formulir pendaftaran anak.
     */
    public function create()
    {
        return view('posyandu.anak.create');
    }

    /**
     * Mengunduh template Excel data anak dan pemeriksaan.
     */

    /**
     * Mengunduh template Excel data anak dan pemeriksaan.
     */
    public function downloadTemplate()
    {
        $user = Auth::user();

        abort_unless(
            $user->id_posyandu,
            403,
            'Akun belum terhubung dengan Posyandu.'
        );

        // Kirim model Anak langsung ke Export.
        // Data pemeriksaan tidak dimasukkan ke template.
        $anakData = Anak::where('id_posyandu', $user->id_posyandu)
            ->orderBy('nama_anak')
            ->get();

        return Excel::download(
            new AnakTemplateExport($anakData),
            'template-data-anak-posyandu.xlsx'
        );
    }


    /**
     * Mengimpor data anak dan pemeriksaan.
     */
    public function import(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
        ], [
            'file.required' => 'Pilih file Excel atau CSV terlebih dahulu.',
            'file.mimes' => 'File harus berformat .xlsx, .xls, atau .csv.',
            'file.max' => 'Ukuran file maksimal 10 MB.',
        ]);

        $allowExcelDateSerial = in_array(
            strtolower($request->file('file')->getClientOriginalExtension()),
            ['xlsx', 'xls'],
            true
        );

        $sheets = Excel::toCollection(
            new AnakImport,
            $request->file('file')
        );

        $rows = $sheets->first() ?? collect();

        $rowData = [];

        foreach ($rows as $rowIndex => $row) {
            $values = $row->toArray();
            // Normalisasi nama kolom Excel agar kompatibel
// dengan format heading yang digunakan Laravel Excel.
            $headerAliases = [
                'nik_anak' => ['nik_anak', 'nik_anak_16_digit'],
                'tgl_lahir' => ['tgl_lahir', 'tanggal_lahir'],
                'tgl_periksa' => ['tgl_periksa', 'tanggal_pemeriksaan'],
            ];

            foreach ($headerAliases as $target => $aliases) {
                if (!array_key_exists($target, $values)) {
                    foreach ($aliases as $alias) {
                        if (array_key_exists($alias, $values)) {
                            $values[$target] = $values[$alias];
                            break;
                        }
                    }
                }
            }
            $nikRaw = $values['nik_anak'] ?? null;
            $nikString = trim((string) ($nikRaw ?? ''));

            Log::debug('Pemeriksaan pembacaan NIK Excel', [
                'row_index' => $rowIndex,
                'kolom_tersedia' => array_keys($values),
                'kolom_nik_ditemukan' => array_key_exists('nik_anak', $values),
                'tipe_nik' => get_debug_type($nikRaw),
                'panjang_nik' => strlen($nikString),
                'nik_valid' => preg_match('/^\d{16}$/', $nikString) === 1,
                'nik_tersamarkan' => strlen($nikString) >= 4
                    ? substr($nikString, 0, 2) . '************' . substr($nikString, -2)
                    : $nikString,
            ]);
            $hasValue = collect($values)->contains(
                fn($value) => $this->hasImportValue($value)
            );

            if (!$hasValue) {
                continue;
            }

            $nik = trim((string) ($values['nik_anak'] ?? ''));
            $nama = mb_strtoupper(
                trim((string) ($values['nama_anak'] ?? ''))
            );

            // Lewati data contoh.
            if (
                $nik === '0000000000000000' ||
                $nama === 'CONTOH ANAK'
            ) {
                continue;
            }

            $rowData[$rowIndex] = $values;
        }

        $idPosyandu = $request->user()->id_posyandu;

        // Ambil NIK anak yang sudah terdaftar di Posyandu ini.
        $existingAnakSamePosyandu = Anak::where('id_posyandu', $idPosyandu)
            ->pluck('nik_anak', 'nik_anak')
            ->toArray();

        // Ambil NIK anak yang terdaftar di Posyandu lain.
        $existingAnakOtherPosyandu = Anak::where(
            'id_posyandu',
            '<>',
            $idPosyandu
        )
            ->pluck('nik_anak', 'nik_anak')
            ->toArray();

        // Jadwal dibuat dengan tanggal sebagai key.
        $jadwalPosyandu = JadwalPosyandu::where('id_posyandu', $idPosyandu)
            ->get()
            ->mapWithKeys(function ($jadwal) {
                $tanggal = $jadwal->tgl_kegiatan instanceof DateTimeInterface
                    ? $jadwal->tgl_kegiatan->format('Y-m-d')
                    : date(
                        'Y-m-d',
                        strtotime((string) $jadwal->tgl_kegiatan)
                    );

                return [$tanggal => true];
            })
            ->all();

        // Validasi dan susun baris yang boleh dieksekusi.
        $processed = $this->validateAndPlanImportRows(
            $rowData,
            $allowExcelDateSerial,
            $idPosyandu,
            $existingAnakSamePosyandu,
            $existingAnakOtherPosyandu,
            $jadwalPosyandu
        );

        if (isset($processed['error'])) {
            return redirect()
                ->route('posyandu.anak.index')
                ->withErrors(['import' => $processed['error']]);
        }

        $totalValid = ($processed['created'] ?? 0)
            + ($processed['pemeriksaanCreated'] ?? 0)
            + ($processed['skipped'] ?? 0);

        if ($totalValid === 0) {
            $pesan = !empty($processed['errorMessages'])
                ? implode(' ', $processed['errorMessages'])
                : 'File tidak berisi data anak yang dapat diproses.';

            return redirect()
                ->route('posyandu.anak.index')
                ->withErrors(['import' => $pesan]);
        }

        try {
            $counts = DB::transaction(function () use ($processed, $idPosyandu, $allowExcelDateSerial) {
                return $this->executeImportInTransaction(
                    $processed,
                    $idPosyandu,
                    $allowExcelDateSerial
                );
            });
        } catch (ValidationException $exception) {
            return redirect()
                ->route('posyandu.anak.index')
                ->withErrors($exception->errors());
        }

        $created = $counts['created'] ?? 0;
        $pemeriksaanCreated = $counts['pemeriksaanCreated'] ?? 0;
        $skipped = $counts['skipped'] ?? 0;
        $rejected = $counts['rejected'] ?? 0;

        $successMessage = "Import berhasil: {$created} anak ditambahkan, {$pemeriksaanCreated} penimbangan disimpan";

        if ($skipped > 0) {
            $successMessage .= ", {$skipped} baris dilewati";
        }

        if ($rejected > 0) {
            $successMessage .= ", {$rejected} baris ditolak";
        }

        return redirect()
            ->route('posyandu.anak.index')
            ->with('success', $successMessage);
    }

    /**
     * Memvalidasi data dan menyusun daftar baris yang boleh dieksekusi.
     * Method ini tidak melakukan penyimpanan database.
     */
    private function validateAndPlanImportRows(
        array $rowData,
        bool $allowExcelDateSerial,
        int $idPosyandu,
        array $existingAnakSamePosyandu,
        array $existingAnakOtherPosyandu,
        array $jadwalPosyandu
    ): array {
        $created = 0;
        $pemeriksaanCreated = 0;
        $skipped = 0;
        $rejected = 0;

        $errorMessages = [];
        $problemRows = [];
        $nikCounts = [];
        $nikToRows = [];

        // Hanya baris yang lolos validasi dimasukkan ke daftar ini.
        $validRowData = [];

        /*
         * STEP 1.
         * Validasi format NIK dan deteksi NIK ganda.
         */
        foreach ($rowData as $rowIndex => $values) {
            $rowNumber = $rowIndex + 3;

            $nikRaw = $values['nik_anak'] ?? '';
            $nikNormalized = trim((string) $nikRaw);

            if (!preg_match('/^\d{16}$/', $nikNormalized)) {
                $rejected++;

                $errorMessages[] = "Baris {$rowNumber}: NIK anak harus terdiri dari 16 digit angka.";
                $problemRows[] = [$rowNumber, 'NIK tidak valid'];

                $nikCounts[$nikNormalized] = ($nikCounts[$nikNormalized] ?? 0) + 1;

                continue;
            }

            $nikCounts[$nikNormalized] = ($nikCounts[$nikNormalized] ?? 0) + 1;
            $nikToRows[$nikNormalized][] = $rowNumber;
        }

        /*
         * STEP 2.
         * Tolak semua baris yang memiliki NIK ganda.
         */
        $niksToReject = [];

        foreach ($nikCounts as $nik => $count) {
            if ($count > 1) {
                foreach ($nikToRows[$nik] ?? [] as $rowNum) {
                    $rejected++;

                    $errorMessages[] = "Baris {$rowNum}: NIK {$nik} muncul lebih dari sekali dalam file Excel.";
                    $problemRows[] = [$rowNum, 'NIK ganda dalam file'];

                    $niksToReject[$nik] = true;
                }
            }
        }

        /*
         * STEP 3.
         * Validasi setiap baris.
         */
        foreach ($rowData as $rowIndex => $values) {
            $rowNumber = $rowIndex + 3;

            $nik = trim((string) ($values['nik_anak'] ?? ''));

            if (
                !preg_match('/^\d{16}$/', $nik) ||
                isset($niksToReject[$nik])
            ) {
                continue;
            }

            $nikNormalized = $nik;

            // Data identitas.
            $nama_anak = trim((string) ($values['nama_anak'] ?? ''));

            $tgl_lahir = $this->parseExcelDate(
                $values['tgl_lahir'] ?? null,
                $allowExcelDateSerial
            );

            $jenis_kelamin = strtoupper(
                trim((string) ($values['jenis_kelamin'] ?? ''))
            );

            $nama_ayah = trim((string) ($values['nama_ayah'] ?? ''));
            $nama_ibu = trim((string) ($values['nama_ibu'] ?? ''));
            $alamat = trim((string) ($values['alamat'] ?? ''));

            // Data pemeriksaan.
            $tgl_periksa = $this->parseExcelDate(
                $values['tgl_periksa'] ?? null,
                $allowExcelDateSerial
            );

            $berat_badan = $this->parseNullableFloat(
                $values['berat_badan'] ?? null
            );

            $tinggi_badan = $this->parseNullableFloat(
                $values['tinggi_badan'] ?? null
            );

            $lingkar_kepala = $this->parseNullableFloat(
                $values['lingkar_kepala'] ?? null
            );

            $keluhan = trim((string) ($values['keluhan'] ?? ''));

            $hasPemeriksaan = (
                !is_null($tgl_periksa) ||
                !is_null($berat_badan) ||
                !is_null($tinggi_badan) ||
                !is_null($lingkar_kepala) ||
                $keluhan !== ''
            );

            /*
             * KASUS 1.
             * Anak sudah terdaftar di Posyandu ini.
             */
            if (isset($existingAnakSamePosyandu[$nikNormalized])) {
                $anak = Anak::where('nik_anak', $nikNormalized)
                    ->where('id_posyandu', $idPosyandu)
                    ->first();

                if (!$anak) {
                    $rejected++;
                    $errorMessages[] = "Baris {$rowNumber}: Data anak tidak ditemukan pada Posyandu ini.";
                    $problemRows[] = [$rowNumber, 'Data anak tidak ditemukan'];
                    continue;
                }

                // Identitas anak lama tidak diubah.
                // Nama ayah boleh tetap kosong.

                if (!$hasPemeriksaan) {
                    $skipped++;
                    continue;
                }

                // Validasi kelengkapan pemeriksaan.
                $validationResult = $this->validatePemeriksaanColumns(
                    $tgl_periksa,
                    $berat_badan,
                    $tinggi_badan,
                    $lingkar_kepala,
                    $keluhan
                );

                if ($validationResult['fails']) {
                    $rejected++;

                    $errorMessages[] = "Baris {$rowNumber}: " . $validationResult['message'];
                    $problemRows[] = [$rowNumber, $validationResult['message']];

                    continue;
                }

                // Tanggal sudah berupa string Y-m-d.
                $jadwalKey = $tgl_periksa;

                if (!isset($jadwalPosyandu[$jadwalKey])) {
                    $rejected++;

                    $errorMessages[] = "Baris {$rowNumber}: Tanggal pemeriksaan {$jadwalKey} tidak sesuai jadwal Posyandu.";
                    $problemRows[] = [$rowNumber, 'Tanggal tidak sesuai jadwal'];

                    continue;
                }

                // Periksa pemeriksaan yang sudah tercatat.
                $existingPeriksa = Pemeriksaan::where('nik_anak', $nikNormalized)
                    ->where('id_posyandu', $idPosyandu)
                    ->whereDate('tgl_periksa', $jadwalKey)
                    ->exists();

                if ($existingPeriksa) {
                    $skipped++;
                    continue;
                }

                // Baris valid. Penyimpanan dilakukan saat eksekusi.
                $validRowData[$rowIndex] = $values;
                $pemeriksaanCreated++;

                continue;
            }

            /*
             * KASUS 2.
             * NIK sudah terdaftar di Posyandu lain.
             */
            if (isset($existingAnakOtherPosyandu[$nikNormalized])) {
                $rejected++;

                $errorMessages[] = "Baris {$rowNumber}: NIK {$nik} sudah terdaftar pada Posyandu lain.";
                $problemRows[] = [$rowNumber, 'NIK terdaftar di Posyandu lain'];

                continue;
            }

            /*
             * KASUS 3.
             * Anak baru. Seluruh identitas wajib lengkap.
             */
            if ($nama_anak === '') {
                $rejected++;

                $errorMessages[] = "Baris {$rowNumber}: Nama anak wajib diisi.";
                $problemRows[] = [$rowNumber, 'Nama anak kosong'];

                continue;
            }

            if ($tgl_lahir === null) {
                $rejected++;

                $errorMessages[] = "Baris {$rowNumber}: Tanggal lahir wajib diisi.";
                $problemRows[] = [$rowNumber, 'Tanggal lahir tidak valid'];

                continue;
            }

            if (!in_array($jenis_kelamin, ['L', 'P'], true)) {
                $rejected++;

                $errorMessages[] = "Baris {$rowNumber}: Jenis kelamin wajib diisi dengan L atau P.";
                $problemRows[] = [$rowNumber, 'Jenis kelamin salah'];

                continue;
            }

            if ($nama_ayah === '') {
                $rejected++;

                $errorMessages[] = "Baris {$rowNumber}: Nama ayah wajib diisi.";
                $problemRows[] = [$rowNumber, 'Nama ayah kosong'];

                continue;
            }

            if ($nama_ibu === '') {
                $rejected++;

                $errorMessages[] = "Baris {$rowNumber}: Nama ibu wajib diisi.";
                $problemRows[] = [$rowNumber, 'Nama ibu kosong'];

                continue;
            }

            if ($alamat === '') {
                $rejected++;

                $errorMessages[] = "Baris {$rowNumber}: Alamat wajib diisi.";
                $problemRows[] = [$rowNumber, 'Alamat kosong'];

                continue;
            }

            /*
             * Validasi pemeriksaan anak baru.
             */
            if ($hasPemeriksaan) {
                $validationResult = $this->validatePemeriksaanColumns(
                    $tgl_periksa,
                    $berat_badan,
                    $tinggi_badan,
                    $lingkar_kepala,
                    $keluhan
                );

                if ($validationResult['fails']) {
                    $rejected++;

                    $errorMessages[] = "Baris {$rowNumber}: " . $validationResult['message'];
                    $problemRows[] = [$rowNumber, $validationResult['message']];

                    continue;
                }

                $jadwalKey = $tgl_periksa;

                if (!isset($jadwalPosyandu[$jadwalKey])) {
                    $rejected++;

                    $errorMessages[] = "Baris {$rowNumber}: Tanggal pemeriksaan {$jadwalKey} tidak sesuai jadwal Posyandu.";
                    $problemRows[] = [$rowNumber, 'Tanggal tidak sesuai jadwal'];

                    continue;
                }
            }

            // Baris anak baru valid.
            $validRowData[$rowIndex] = $values;
            $created++;
        }

        return [
            'created' => $created,
            'pemeriksaanCreated' => $pemeriksaanCreated,
            'skipped' => $skipped,
            'rejected' => $rejected,
            'errorMessages' => $errorMessages,
            'problemRows' => $problemRows,
            'rowData' => $validRowData,
        ];
    }

    /**
     * Menjalankan import dalam transaksi database.
     */
    private function executeImportInTransaction(
        array $processed,
        int $idPosyandu,
        bool $allowExcelDateSerial
    ): array {
        // Penghitung eksekusi dimulai dari nol.
        $created = 0;
        $pemeriksaanCreated = 0;

        $skipped = $processed['skipped'] ?? 0;
        $rejected = $processed['rejected'] ?? 0;
        $rowData = $processed['rowData'] ?? [];

        DB::beginTransaction();

        try {
            foreach ($rowData as $rowIndex => $values) {
                $nik = trim((string) ($values['nik_anak'] ?? ''));

                $spName = 'sp_before_row_' . $rowIndex;

                DB::statement("SAVEPOINT {$spName}");

                $existing = Anak::where('nik_anak', $nik)
                    ->where('id_posyandu', $idPosyandu)
                    ->first();

                $tgl_periksa = $this->parseExcelDate(
                    $values['tgl_periksa'] ?? null,
                    $allowExcelDateSerial
                );

                $berat_badan = $this->parseNullableFloat(
                    $values['berat_badan'] ?? null
                );

                $tinggi_badan = $this->parseNullableFloat(
                    $values['tinggi_badan'] ?? null
                );

                $lingkar_kepala = $this->parseNullableFloat(
                    $values['lingkar_kepala'] ?? null
                );

                $keluhan = trim((string) ($values['keluhan'] ?? ''));

                $hasPemeriksaan = (
                    !is_null($tgl_periksa) ||
                    !is_null($berat_badan) ||
                    !is_null($tinggi_badan) ||
                    !is_null($lingkar_kepala) ||
                    $keluhan !== ''
                );

                /*
                 * Anak sudah terdaftar.
                 * Jangan mengubah identitasnya.
                 */
                if ($existing) {
                    if (!$hasPemeriksaan) {
                        DB::statement("RELEASE SAVEPOINT {$spName}");
                        continue;
                    }

                    // Pemeriksaan ulang untuk mencegah duplikasi.
                    $existingPeriksa = Pemeriksaan::where('nik_anak', $nik)
                        ->where('id_posyandu', $idPosyandu)
                        ->whereDate('tgl_periksa', $tgl_periksa)
                        ->exists();

                    if ($existingPeriksa) {
                        $skipped++;

                        DB::statement("RELEASE SAVEPOINT {$spName}");
                        continue;
                    }

                    try {
                        $existing->pemeriksaan()->create([
                            'tgl_periksa' => $tgl_periksa,
                            'berat_badan' => $berat_badan,
                            'tinggi_badan' => $tinggi_badan,
                            'lingkar_kepala' => $lingkar_kepala,
                            'keluhan' => $keluhan,
                            'id_posyandu' => $idPosyandu,
                        ]);

                        $pemeriksaanCreated++;

                        DB::statement("RELEASE SAVEPOINT {$spName}");
                    } catch (\Exception $e) {
                        Log::error('Gagal menyimpan pemeriksaan saat impor Excel.', [
                            'row_index' => $rowIndex,
                            'exception' => get_class($e),
                            'message' => $e->getMessage(),
                        ]);

                        DB::statement("ROLLBACK TO SAVEPOINT {$spName}");
                        DB::statement("RELEASE SAVEPOINT {$spName}");

                        $rejected++;
                    }

                    continue;
                }

                /*
                 * Anak baru.
                 */
                $nama_anak = trim(
                    (string) ($values['nama_anak'] ?? '')
                );

                $tgl_lahir = $this->parseExcelDate(
                    $values['tgl_lahir'] ?? null,
                    $allowExcelDateSerial
                );

                $jenis_kelamin = strtoupper(
                    trim((string) ($values['jenis_kelamin'] ?? ''))
                );

                $nama_ayah = trim(
                    (string) ($values['nama_ayah'] ?? '')
                );

                $nama_ibu = trim(
                    (string) ($values['nama_ibu'] ?? '')
                );

                $alamat = trim(
                    (string) ($values['alamat'] ?? '')
                );

                try {
                    $anakBaru = Anak::create([
                        'nik_anak' => $nik,
                        'id_posyandu' => $idPosyandu,
                        'nama_anak' => $nama_anak,
                        'tgl_lahir' => $tgl_lahir,
                        'jenis_kelamin' => $jenis_kelamin,
                        'nama_ayah' => $nama_ayah,
                        'nama_ibu' => $nama_ibu,
                        'alamat' => $alamat,
                    ]);

                    if ($hasPemeriksaan) {
                        $anakBaru->pemeriksaan()->create([
                            'tgl_periksa' => $tgl_periksa,
                            'berat_badan' => $berat_badan,
                            'tinggi_badan' => $tinggi_badan,
                            'lingkar_kepala' => $lingkar_kepala,
                            'keluhan' => $keluhan,
                            'id_posyandu' => $idPosyandu,
                        ]);

                        $pemeriksaanCreated++;
                    }

                    $created++;

                    DB::statement("RELEASE SAVEPOINT {$spName}");
                } catch (\Exception $e) {
                    Log::error('Gagal menyimpan anak baru saat impor Excel.', [
                        'row_index' => $rowIndex,
                        'exception' => get_class($e),
                        'message' => $e->getMessage(),
                    ]);

                    DB::statement("ROLLBACK TO SAVEPOINT {$spName}");
                    DB::statement("RELEASE SAVEPOINT {$spName}");

                    $rejected++;
                }
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }

        return [
            'created' => $created,
            'pemeriksaanCreated' => $pemeriksaanCreated,
            'skipped' => $skipped,
            'rejected' => $rejected,
        ];
    }

    /**
     * Mengubah tanggal Excel menjadi format Y-m-d.
     */
    private function parseExcelDate(
        $value,
        bool $allowExcelDateSerial
    ): ?string {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if (
            $allowExcelDateSerial &&
            is_numeric($value) &&
            (float) $value >= 1 &&
            (float) $value <= 2958465
        ) {
            return ExcelDate::excelToDateTimeObject(
                (float) $value
            )->format('Y-m-d');
        }

        if (is_string($value)) {
            $value = trim($value);

            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
                $date = \DateTime::createFromFormat('!Y-m-d', $value);

                if (
                    $date !== false &&
                    $date->format('Y-m-d') === $value
                ) {
                    return $value;
                }
            }
        }

        return null;
    }

    /**
     * Mengubah nilai Excel menjadi float atau null.
     */
    private function parseNullableFloat($value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_numeric($value)) {
            return (float) $value;
        }

        if (is_string($value)) {
            $trimmed = trim($value);

            if ($trimmed === '') {
                return null;
            }

            if (is_numeric($trimmed)) {
                return (float) $trimmed;
            }
        }

        return null;
    }

    /**
     * Memvalidasi kolom pemeriksaan.
     */
    private function validatePemeriksaanColumns(
        ?string $tgl_periksa,
        ?float $berat_badan,
        ?float $tinggi_badan,
        ?float $lingkar_kepala,
        string $keluhan
    ): array {
        if (
            $tgl_periksa === null &&
            $berat_badan === null &&
            $tinggi_badan === null &&
            $lingkar_kepala === null &&
            $keluhan === ''
        ) {
            return ['fails' => false, 'message' => ''];
        }

        if ($tgl_periksa === null) {
            return [
                'fails' => true,
                'message' => 'Tanggal pemeriksaan wajib diisi jika data penimbangan diisi.',
            ];
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl_periksa)) {
            return [
                'fails' => true,
                'message' => 'Tanggal pemeriksaan harus berformat YYYY-MM-DD.',
            ];
        }

        if ($berat_badan === null) {
            return [
                'fails' => true,
                'message' => 'Berat badan wajib diisi.',
            ];
        }

        if ($tinggi_badan === null) {
            return [
                'fails' => true,
                'message' => 'Tinggi badan wajib diisi.',
            ];
        }

        if ($berat_badan < 0 || $berat_badan > 200) {
            return [
                'fails' => true,
                'message' => 'Berat badan harus antara 0-200 kg.',
            ];
        }

        if ($tinggi_badan < 0 || $tinggi_badan > 300) {
            return [
                'fails' => true,
                'message' => 'Tinggi badan harus antara 0-300 cm.',
            ];
        }

        if (
            $lingkar_kepala !== null &&
            ($lingkar_kepala < 0 || $lingkar_kepala > 100)
        ) {
            return [
                'fails' => true,
                'message' => 'Lingkar kepala harus antara 0-100 cm.',
            ];
        }

        if ($keluhan !== '' && !is_string($keluhan)) {
            return [
                'fails' => true,
                'message' => 'Keluhan harus berupa teks.',
            ];
        }

        return ['fails' => false, 'message' => ''];
    }

    /**
     * Menyimpan data anak baru.
     */
    public function store(Request $request)
    {
        $user = Auth::user();

        if (!$user->id_posyandu) {
            abort(403, 'Akun belum terhubung dengan Posyandu.');
        }

        $validated = $request->validate([
            'nik_anak' => [
                'required',
                'digits:16',
                Rule::unique('anak', 'nik_anak'),
            ],
            'nama_anak' => ['required', 'string', 'max:100'],
            'tgl_lahir' => ['required', 'date', 'before_or_equal:today'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'nama_ayah' => ['required', 'string', 'max:100'],
            'nama_ibu' => ['required', 'string', 'max:100'],
            'alamat' => ['required', 'string', 'max:255'],
        ], [
            'nik_anak.required' => 'NIK anak wajib diisi.',
            'nik_anak.digits' => 'NIK anak harus terdiri dari 16 digit angka.',
            'nik_anak.unique' => 'NIK anak sudah terdaftar.',
            'nama_anak.required' => 'Nama anak wajib diisi.',
            'tgl_lahir.required' => 'Tanggal lahir wajib diisi.',
            'tgl_lahir.before_or_equal' => 'Tanggal lahir tidak valid.',
            'jenis_kelamin.required' => 'Pilih jenis kelamin anak.',
            'nama_ayah.required' => 'Nama ayah wajib diisi.',
            'nama_ibu.required' => 'Nama ibu wajib diisi.',
            'jenis_kelamin.in' => 'Jenis kelamin hanya boleh L atau P.',
            'nama_ayah.required' => 'Nama ayah wajib diisi.',
            'nama_ibu.required' => 'Nama ibu wajib diisi.',
            'alamat.required' => 'Alamat wajib diisi.',
        ]);

        DB::transaction(function () use ($validated, $user) {
            Anak::create([
                'nik_anak' => $validated['nik_anak'],
                'id_posyandu' => $user->id_posyandu,
                'nama_anak' => $validated['nama_anak'],
                'tgl_lahir' => $validated['tgl_lahir'],
                'jenis_kelamin' => $validated['jenis_kelamin'],
                'nama_ayah' => $validated['nama_ayah'],
                'nama_ibu' => $validated['nama_ibu'],
                'alamat' => $validated['alamat'],
            ]);
        });

        return redirect()
            ->route('posyandu.anak.index')
            ->with('success', 'Data anak berhasil didaftarkan.');
    }

    /**
     * Memperbarui data anak tanpa mengubah NIK.
     */
    public function update(Request $request, string $nik)
    {
        $anak = $this->anakMilikPosyandu($nik);

        $validated = $request->validate([
            'nama_anak' => ['required', 'string', 'max:100'],
            'tgl_lahir' => ['required', 'date', 'before_or_equal:today'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'nama_ayah' => ['required', 'string', 'max:100'],
            'nama_ibu' => ['required', 'string', 'max:100'],
            'alamat' => ['required', 'string', 'max:255'],
            'return_to' => ['nullable', 'string', 'max:2048'],
        ], [
            'nama_anak.required' => 'Nama anak wajib diisi.',
            'alamat.required' => 'Periksa kembali data yang belum lengkap.',
            'tgl_lahir.required' => 'Tanggal lahir wajib diisi.',
            'tgl_lahir.before_or_equal' => 'Tanggal lahir tidak valid.',
            'jenis_kelamin.required' => 'Pilih jenis kelamin anak.',
            'nama_ayah.required' => 'Nama ayah wajib diisi.',
            'nama_ibu.required' => 'Nama ibu wajib diisi.',
            'alamat.required' => 'Alamat wajib diisi.',
        ]);

        DB::transaction(function () use ($anak, $validated) {
            $anak->update([
                'nama_anak' => $validated['nama_anak'],
                'tgl_lahir' => $validated['tgl_lahir'],
                'jenis_kelamin' => $validated['jenis_kelamin'],
                'nama_ayah' => $validated['nama_ayah'] ?? $anak->nama_ayah,
                'nama_ibu' => $validated['nama_ibu'] ?? $anak->nama_ibu,
                'alamat' => $validated['alamat'],
            ]);
        });

        $returnUrl = $validated['return_to'] ?? null;
        $returnHost = $returnUrl
            ? parse_url($returnUrl, PHP_URL_HOST)
            : null;

        if (!$returnUrl || !$returnHost || $returnHost !== $request->getHost()) {
            $returnUrl = route('posyandu.anak.show', $anak->nik_anak);
        }

        return redirect()
            ->to($returnUrl)
            ->with('success', 'Data anak berhasil diperbarui.');
    }

    /**
     * Menghapus data anak.
     */
    public function destroy(string $nik)
    {
        $anak = $this->anakMilikPosyandu($nik);
        $anak->delete();

        return redirect()
            ->route('posyandu.anak.index')
            ->with('success', 'Data anak dan riwayat terkait berhasil dihapus.');
    }

    /**
     * Mengambil data anak berdasarkan Posyandu yang sedang login.
     */
    private function anakMilikPosyandu(string $nik): Anak
    {
        $user = Auth::user();

        abort_unless(
            $user->id_posyandu,
            403,
            'Akun belum terhubung dengan Posyandu.'
        );

        return Anak::where('id_posyandu', $user->id_posyandu)
            ->where('nik_anak', $nik)
            ->firstOrFail();
    }

    /**
     * Memeriksa apakah nilai Excel berisi data.
     */
    private function hasImportValue(mixed $value): bool
    {
        if ($value === null) {
            return false;
        }

        if ($value instanceof DateTimeInterface) {
            return true;
        }

        return trim((string) $value) !== '';
    }
}
