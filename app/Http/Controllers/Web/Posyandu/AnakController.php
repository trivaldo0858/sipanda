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
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use App\Models\Pengguna;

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

        return view('posyandu.anak.show', compact('anak', 'riwayatPemeriksaan', 'riwayatImunisasi'));
    }

    /**
     * Menampilkan formulir perubahan data anak pada Posyandu yang aktif.
     */
    public function edit(string $nik)
    {
        return view('posyandu.anak.edit', [
            'anak' => $this->anakMilikPosyandu($nik),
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
     * Mengunduh template Excel untuk data anak dan pemeriksaan.
     * Template diisi dengan identitas anak dari Posyandu kader yang login.
     * Kolom pemeriksaan (H-L) dikosongkan untuk diisi setelah pemeriksaan.
     */
    public function downloadTemplate()
    {
        $user = Auth::user();

        abort_unless(
            $user->id_posyandu,
            403,
            'Akun belum terhubung dengan Posyandu.'
        );

        $anakData = Anak::where('id_posyandu', $user->id_posyandu)
            ->orderBy('nama_anak')
            ->get()
            ->map(function ($anak) {
                return [
                    'nik_anak' => $anak->nik_anak,
                    'nama_anak' => $anak->nama_anak,
                    'tgl_lahir' => $anak->tgl_lahir instanceof DateTimeInterface
                        ? $anak->tgl_lahir->format('Y-m-d')
                        : (string) ($anak->tgl_lahir ?? ''),
                    'jenis_kelamin' => $anak->jenis_kelamin,
                    'nama_ayah' => $anak->nama_ayah,
                    'nama_ibu' => $anak->nama_ibu,
                    'alamat' => $anak->alamat,
                ];
            })
            ->all();

        return Excel::download(
            new AnakTemplateExport($anakData),
            'template-data-anak-posyandu.xlsx'
        );
    }

    /**
     * Mengimpor data anak dan pemeriksaan untuk Posyandu yang sedang login.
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

        $sheets = Excel::toCollection(new AnakImport, $request->file('file'));
        $rows = $sheets->first() ?? collect();

        // Konversi rows ke array of arrays for processing
        $rowData = [];
        foreach ($rows as $rowIndex => $row) {
            // Lewita baris contoh pada Excel baris 3 (Collection index 0)
            // dengan headingRow(2), Collection index 0 adalah Excel baris 3 (contoh),
            // mulai proses data sebenarnya dari index 1 (Excel baris 4)
            if ($rowIndex === 0) {
                continue;
            }
            $values = $row->toArray();
            $rowData[$rowIndex] = $values;
        }

        $idPosyandu = $request->user()->id_posyandu;

        // Ambil data pendukung dari database
        $existingAnakSamePosyandu = Anak::where('id_posyandu', $idPosyandu)
            ->pluck('nik_anak', 'nik_anak')
            ->toArray();

        $existingAnakOtherPosyandu = Anak::whereNotIn('id_posyandu', [$idPosyandu])
            ->pluck('nik_anak', 'nik_anak')
            ->toArray();

        $jadwalPosyandu = JadwalPosyandu::where('id_posyandu', $idPosyandu)
            ->get()
            ->keyBy('id_jadwal')
            ->tgl_kegiatan
            ->toArray();

        // Validasi dan proses baris sebelum transaksi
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

        if (($processed['created'] ?? 0) + ($processed['updated'] ?? 0) === 0 && !isset($processed['skip_message'])) {
            return redirect()
                ->route('posyandu.anak.index')
                ->withErrors([
                    'import' => 'File tidak berisi data anak. Pastikan baris pertama berisi header template.',
                ]);
        }

        try {
            $counts = DB::transaction(function () use ($processed, $idPosyandu) {
                return $this->executeImportInTransaction($processed, $idPosyandu);
            });
        } catch (ValidationException $exception) {
            return redirect()
                ->route('posyandu.anak.index')
                ->withErrors($exception->errors());
        }

        $created = $counts['created'] ?? 0;
        // $updated dihapus - identitas anak tidak diperbarui dari Excel
        $pemeriksaanCreated = $counts['pemeriksaanCreated'] ?? 0;
        $skipped = $counts['skipped'] ?? 0;
        $rejected = $counts['rejected'] ?? 0;

        $successMessage = "Import berhasil: {$created} anak ditambahkan, {$pemeriksaanCreated} penimbangan disimpan";

        if ($skipped > 0) {
            $successMessage .= ", {$skipped} baris dilewati (pemeriksaan sudah tercatat)";
        }

        if ($rejected > 0) {
            $successMessage .= ", {$rejected} baris ditolak";
        }

        return redirect()
            ->route('posyandu.anak.index')
            ->with('success', $successMessage);
    }

    /**
     * Validasi dan rencanakan import rows.
     * Returns structured data for execution in transaction.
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
        // $updated dihapus - identitas anak tidak diperbarui dari Excel
        $pemeriksaanCreated = 0;
        $skipped = 0;
        $rejected = 0;
        $errorMessages = [];
        $problemRows = [];
        $nikCounts = []; // Untuk mendeteksi NIK ganda dalam file
        $nikToRows = []; // Mapping NIK ke daftar baris

        // Step 1: Validasi setiap baris dan hitung NIK ganda dalam file
        foreach ($rowData as $rowIndex => $values) {
            $rowNumber = $rowIndex + 3;
            $nikRaw = $values['nik_anak'] ?? '';
            $nikNormalized = trim((string) $nikRaw);

            // Validasi NIK 16 digit
            if (!preg_match('/^\d{16}$/', $nikNormalized)) {
                $rejected++;
                $errorMessages[] = "Baris {$rowNumber}: NIK anak harus terdiri dari 16 digit angka.";
                $problemRows[] = [$rowNumber, 'NIK tidak valid'];
                // Track NIK untuk deteksi ganda meskipun baris ini ditolak
                if (!isset($nikCounts[$nikNormalized])) {
                    $nikCounts[$nikNormalized] = 0;
                }
                $nikCounts[$nikNormalized]++;
                continue;
            }

            // Track NIK untuk deteksi ganda
            if (!isset($nikCounts[$nikNormalized])) {
                $nikCounts[$nikNormalized] = 0;
            }
            $nikCounts[$nikNormalized]++;
            $nikToRows[$nikNormalized][] = $rowNumber;
        }

        // Step 2: Jika NIK ada lebih dari 1 kali dalam file, tolak baris-baris tersebut
        $niksToReject = [];
        foreach ($nikCounts as $nik => $count) {
            if ($count > 1) {
                foreach ($nikToRows[$nik] as $rowNum) {
                    $rejected++;
                    $errorMessages[] = "Baris {$rowNum}: NIK {$nik} muncul lebih dari sekali dalam file Excel.";
                    $problemRows[] = [$rowNum, 'NIK ganda dalam file'];
                    $niksToReject[$nik] = true;
                }
            }
        }

        // Step 3: Proses setiap baris yang valid
        foreach ($rowData as $rowIndex => $values) {
            $rowNumber = $rowIndex + 3;
            $nik = trim((string) ($values['nik_anak'] ?? ''));

            // Lewati baris jika NIK ganda dalam file
            if (isset($niksToReject[$nik])) {
                continue; // Sudah tercount di atas
            }

            $nikNormalized = $nik; // sudah diverifikasi 16 digit

            // Ekstraksi data identitas
            $nama_anak = trim((string) ($values['nama_anak'] ?? ''));
            $tgl_lahir = $this->parseExcelDate($values['tgl_lahir'] ?? null, $allowExcelDateSerial);
            $jenis_kelamin = strtoupper(trim((string) ($values['jenis_kelamin'] ?? '')));
            $nama_ayah = trim((string) ($values['nama_ayah'] ?? ''));
            $nama_ibu = trim((string) ($values['nama_ibu'] ?? ''));
            $alamat = trim((string) ($values['alamat'] ?? ''));

            // Ekstraksi data pemeriksaan
            $tgl_periksa = $this->parseExcelDate($values['tgl_periksa'] ?? null, $allowExcelDateSerial);
            $berat_badan = $this->parseNullableFloat($values['berat_badan'] ?? null);
            $tinggi_badan = $this->parseNullableFloat($values['tinggi_badan'] ?? null);
            $lingkar_kepala = $this->parseNullableFloat($values['lingkar_kepala'] ?? null);
            $keluhan = trim((string) ($values['keluhan'] ?? ''));

            $hasPemeriksaan = !is_null($tgl_periksa) || !is_null($berat_badan) || !is_null($tinggi_badan) || !is_null($lingkar_kepala) || $keluhan !== '';

            // ===== CEK KEMENADANAN =====

            // Kasus 1: NIK sudah terdaftar di database untuk Posyandu INI
            if (isset($existingAnakSamePosyandu[$nikNormalized])) {
                $anak = Anak::where('nik_anak', $nikNormalized)
                    ->where('id_posyandu', $idPosyandu)
                    ->first();

                // Jika NIK terdaftar di Posyandu LAIN
                if ($anak && (string) $anak->id_posyandu !== (string) $idPosyandu) {
                    $rejected++;
                    $errorMessages[] = "Baris {$rowNumber}: NIK {$nik} sudah terdaftar pada Posyandu lain.";
                    $problemRows[] = [$rowNumber, 'NIK terdaftar di Posyandu lain'];
                    continue;
                }

                // Jika seluruh kolom pemeriksaan kosong -> lewati baris (tidak ada perubahan identitas)
                if (!$hasPemeriksaan) {
                    $skipped++;
                    continue;
                }

                // Jika ada data pemeriksaan -> validasi dan buat pemeriksaan baru
                // Validasi kolom pemeriksaan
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

                // Validasi jadwal posyandu
                $jadwalKey = $tgl_periksa->format('Y-m-d');
                if (!isset($jadwalPosyandu[$jadwalKey])) {
                    $rejected++;
                    $errorMessages[] = "Baris {$rowNumber}: Tanggal pemeriksaan {$jadwalKey} tidak sesuai jadwal Posyandu.";
                    $problemRows[] = [$rowNumber, 'Tanggal tidak sesuai jadwal'];
                    continue;
                }

                // Cek pemeriksaan ganda: sama anak, sama tanggal, sama posyandu
                $existingPeriksa = Pemeriksaan::where('nik_anak', $nikNormalized)
                    ->where('id_posyandu', $idPosyandu)
                    ->where('tgl_periksa', $jadwalKey)
                    ->exists();

                if ($existingPeriksa) {
                    $skipped++;
                    continue;
                }

                // Buat pemeriksaan baru
                $anak->pemeriksaan()->create([
                    'tgl_periksa' => $tgl_periksa,
                    'berat_badan' => $berat_badan,
                    'tinggi_badan' => $tinggi_badan,
                    'lingkar_kepala' => $lingkar_kepala,
                    'keluhan' => $keluhan,
                    'id_posyandu' => $idPosyandu,
                    'nip_bidan' => null,
                ]);

                $pemeriksaanCreated++;
                continue;
            }

            // Kasus 2: NIK BARU (belum terdaftar di database sama saja)

            // Cek apakah NIK sudah terdaftar di Posyandu LAIN
            if (isset($existingAnakOtherPosyandu[$nikNormalized])) {
                $rejected++;
                $errorMessages[] = "Baris {$rowNumber}: NIK {$nik} sudah terdaftar pada Posyandu lain.";
                $problemRows[] = [$rowNumber, 'NIK terdaftar di Posyandu lain'];
                continue;
            }

            // Validasi identitas anak wajib lengkap
            if (trim($nama_anak) === '') {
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

            if (!in_array($jenis_kelamin, ['L', 'P'])) {
                $rejected++;
                $errorMessages[] = "Baris {$rowNumber}: Jenis kelamin wajib diisi dengan L atau P.";
                $problemRows[] = [$rowNumber, 'Jenis kelamin salah'];
                continue;
            }

            if (trim($nama_ayah) === '') {
                $rejected++;
                $errorMessages[] = "Baris {$rowNumber}: Nama ayah wajib diisi.";
                $problemRows[] = [$rowNumber, 'Nama ayah kosong'];
                continue;
            }

            if (trim($nama_ibu) === '') {
                $rejected++;
                $errorMessages[] = "Baris {$rowNumber}: Nama ibu wajib diisi.";
                $problemRows[] = [$rowNumber, 'Nama ibu kosong'];
                continue;
            }

            if (trim($alamat) === '') {
                $rejected++;
                $errorMessages[] = "Baris {$rowNumber}: Alamat wajib diisi.";
                $problemRows[] = [$rowNumber, 'Alamat kosong'];
                continue;
            }

            // Validasi jadwal posyandu (hanya jika ada data pemeriksaan)
            if ($hasPemeriksaan) {
                $jadwalKey = $tgl_periksa->format('Y-m-d');
                if (!isset($jadwalPosyandu[$jadwalKey])) {
                    $rejected++;
                    $errorMessages[] = "Baris {$rowNumber}: Tanggal pemeriksaan {$jadwalKey} tidak sesuai jadwal Posyandu.";
                    $problemRows[] = [$rowNumber, 'Tanggal tidak sesuai jadwal'];
                    continue;
                }
            }

            // Validasi kolom pemeriksaan jika ada yang diisi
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
            }

            // Baris ini akan dibuat anak baru dan pemeriksaan
            $created++;
        }

        return [
            'created' => $created,
            'pemeriksaanCreated' => $pemeriksaanCreated,
            'skipped' => $skipped,
            'rejected' => $rejected,
            'errorMessages' => $errorMessages,
            'problemRows' => $problemRows,
            'rowData' => $rowData,
        ];
    }

    /**
     * Execute import in database transaction with savepoints.
     * Sets with savepoints allow partial rollback: if one row fails,
     * other valid rows are still saved.
     */
    private function executeImportInTransaction(array $processed, int $idPosyandu): array
    {
        $created = $processed['created'] ?? 0;
        // $updated dihapus - identitas anak tidak diperbarui dari Excel
        $pemeriksaanCreated = $processed['pemeriksaanCreated'] ?? 0;
        $skipped = $processed['skipped'] ?? 0;
        $rejected = $processed['rejected'] ?? 0;
        $rowData = $processed['rowData'] ?? [];

        // Tracking NIK yang sudah dibuat di dalam transaction
        $nikCreated = [];

        // Start main transaction
        DB::beginTransaction();

        try {
            foreach ($rowData as $rowIndex => $values) {
                $rowNumber = $rowIndex + 3;
                $nik = trim((string) ($values['nik_anak'] ?? ''));
                $nikNormalized = $nik;

                // Set savepoint sebelum proses setiap baris
                $spName = 'sp_before_row_' . $rowIndex;
                DB::statement("SAVEPOINT {$spName}");

                // Cek apakah NIK sudah ada di Posyandu ini
                $existing = Anak::where('nik_anak', $nikNormalized)
                    ->where('id_posyandu', $idPosyandu)
                    ->first();

                $hasPemeriksaan = !is_null($this->parseExcelDate($values['tgl_periksa'] ?? null, true))
                    || !is_null($this->parseNullableFloat($values['berat_badan'] ?? null))
                    || !is_null($this->parseNullableFloat($values['tinggi_badan'] ?? null))
                    || !is_null($this->parseNullableFloat($values['lingkar_kepala'] ?? null))
                    || trim($values['keluhan'] ?? '') !== '';

                if ($existing) {
                    // NIK sudah ada di Posyandu ini - identity tidak diubah
                    // Hanya create pemeriksaan jika ada dan belum ada
                    if ($hasPemeriksaan && empty($nikCreated[$nikNormalized])) {
                        $tgl_periksa = $this->parseExcelDate($values['tgl_periksa'] ?? null, true);
                        $berat_badan = $this->parseNullableFloat($values['berat_badan'] ?? null);
                        $tinggi_badan = $this->parseNullableFloat($values['tinggi_badan'] ?? null);
                        $lingkar_kepala = $this->parseNullableFloat($values['lingkar_kepala'] ?? null);
                        $keluhan = trim((string) ($values['keluhan'] ?? ''));

                        try {
                            $existing->pemeriksaan()->create([
                                'tgl_periksa' => $tgl_periksa,
                                'berat_badan' => $berat_badan,
                                'tinggi_badan' => $tinggi_badan,
                                'lingkar_kepala' => $lingkar_kepala,
                                'keluhan' => $keluhan,
                                'id_posyandu' => $idPosyandu,
                                'nip_bidan' => null,
                            ]);
                            $pemeriksaanCreated++;
                            $nikCreated[$nikNormalized] = true;
                        } catch (\Exception $e) {
                            // Gagal create pemeriksaan, rollback ke savepoint
                            DB::statement("ROLLBACK TO SAVEPOINT {$spName}");
                            $rejected++;
                        }
                    } else {
                        // Already has pemeriksaan or skipping - go to next row
                        DB::release('sp_before_row_' . $rowIndex);
                    }
                    continue;
                }

                // NIK BARU - buat anak dan pemeriksaan
                $nama_anak = trim((string) ($values['nama_anak'] ?? ''));
                $tgl_lahir = $this->parseExcelDate($values['tgl_lahir'] ?? null, true);
                $jenis_kelamin = strtoupper(trim((string) ($values['jenis_kelamin'] ?? '')));
                $nama_ayah = trim((string) ($values['nama_ayah'] ?? ''));
                $nama_ibu = trim((string) ($values['nama_ibu'] ?? ''));
                $alamat = trim((string) ($values['alamat'] ?? ''));

                $tgl_periksa = $this->parseExcelDate($values['tgl_periksa'] ?? null, true);
                $berat_badan = $this->parseNullableFloat($values['berat_badan'] ?? null);
                $tinggi_badan = $this->parseNullableFloat($values['tinggi_badan'] ?? null);
                $lingkar_kepala = $this->parseNullableFloat($values['lingkar_kepala'] ?? null);
                $keluhan = trim((string) ($values['keluhan'] ?? ''));

                try {
                    $anakBaru = Anak::create([
                        'nik_anak' => $nikNormalized,
                        'id_posyandu' => $idPosyandu,
                        'nama_anak' => $nama_anak,
                        'tgl_lahir' => $tgl_lahir,
                        'jenis_kelamin' => $jenis_kelamin,
                        'nama_ayah' => $nama_ayah,
                        'nama_ibu' => $nama_ibu,
                        'alamat' => $alamat,
                    ]);

                    // Buat pemeriksaan jika ada
                    if ($hasPemeriksaan) {
                        $anakBaru->pemeriksaan()->create([
                            'tgl_periksa' => $tgl_periksa,
                            'berat_badan' => $berat_badan,
                            'tinggi_badan' => $tinggi_badan,
                            'lingkar_kepala' => $lingkar_kepala,
                            'keluhan' => $keluhan,
                            'id_posyandu' => $idPosyandu,
                            'nip_bidan' => null,
                        ]);
                        $pemeriksaanCreated++;
                    }

                    $created++;
                } catch (\Exception $e) {
                    // Gagal membuat anak, rollback ke savepoint
                    DB::statement("ROLLBACK TO SAVEPOINT {$spName}");
                    $rejected++;
                }

                // Release savepoint setelah selesai
                DB::release('sp_before_row_' . $rowIndex);
            }

            // Commit transaksi jika semua proses berhasil
            DB::commit();
        } catch (\Exception $e) {
            // Jika error kritis, rollback penuh
            DB::rollback();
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
     * Parse Excel date to PHP date or return as-is.
     */
    private function parseExcelDate($value, bool $allowExcelDateSerial): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if ($allowExcelDateSerial && is_numeric($value) && (float) $value >= 1 && (float) $value <= 2958465) {
            return ExcelDate::excelToDateTimeObject((float) $value)->format('Y-m-d');
        }

        if (is_string($value)) {
            // Coba parse format Y-m-d
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
                return $value;
            }
            // Coba parse dari string
            $parsed = \DateTime::createFromFormat('Y-m-d', $value);
            if ($parsed !== false) {
                return $parsed->format('Y-m-d');
            }
        }

        return null;
    }

    /**
     * Parse nullable float from Excel value.
     */
    private function parseNullableFloat($value): ?float
    {
        if ($value === null || $value === '' || $value === '') {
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
     * Validate pemeriksaan columns.
     */
    private function validatePemeriksaanColumns(?string $tgl_periksa, ?float $berat_badan, ?float $tinggi_badan, ?float $lingkar_kepala, string $keluhan): array
    {
        // Jika tgl_periksa tidak ada tapi ada data lain, cek
        if ($tgl_periksa === null && $berat_badan === null && $tinggi_badan === null && $lingkar_kepala === null && $keluhan === '') {
            return ['fails' => false, 'message' => ''];
        }

        // Tanggal pemeriksaan wajib jika ada data penimbangan
        if ($tgl_periksa === null) {
            return ['fails' => true, 'message' => 'Tanggal pemeriksaan wajib diisi jika data penimbangan diisi.'];
        }

        // Tanggal harus berformat Y-m-d
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl_periksa)) {
            return ['fails' => true, 'message' => 'Tanggal pemeriksaan harus berformat YYYY-MM-DD.'];
        }

        // Berat badan wajib diisi jika ada data pemeriksaan
        if ($berat_badan === null) {
            return ['fails' => true, 'message' => 'Berat badan wajib diisi.'];
        }

        // Tinggi badan wajib diisi jika ada data pemeriksaan
        if ($tinggi_badan === null) {
            return ['fails' => true, 'message' => 'Tinggi badan wajib diisi.'];
        }

        // Validasi rentang berat badan
        if ($berat_badan < 0 || $berat_badan > 200) {
            return ['fails' => true, 'message' => 'Berat badan harus antara 0-200 kg.'];
        }

        // Validasi rentang tinggi badan
        if ($tinggi_badan < 0 || $tinggi_badan > 300) {
            return ['fails' => true, 'message' => 'Tinggi badan harus antara 0-300 cm.'];
        }

        // Lingkar kepala boleh kosong, tapi jika diisi harus angka
        if ($lingkar_kepala !== null && ($lingkar_kepala < 0 || $lingkar_kepala > 100)) {
            return ['fails' => true, 'message' => 'Lingkar kepala harus antara 0-100 cm.'];
        }

        // Keluhan boleh kosong, tapi jika diisi harus string
        if ($keluhan !== '' && !is_string($keluhan)) {
            return ['fails' => true, 'message' => 'Keluhan harus berupa teks.'];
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
                Rule::unique('anak', 'nik_anon'),
            ],
            'nama_anak' => ['required', 'string', 'max:100'],
            'tgl_lahir' => ['required', 'date', 'before_or_equal:today'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'nama_ayah' => ['required', 'string', 'max:100'],
            'nama_ibu' => ['required', 'string', 'max:100'],
            'alamat' => ['required', 'string', 'max:255'],
        ], [
            'nik_anak.required' => 'NIK anak wajib diisi.',
            'nik_anak.digits' => 'NIK anak harus terdiri dari 16 digit.',
            'nik_anak.unique' => 'NIK anak sudah terdaftar.',
            'nama_anak.required' => 'Nama anak wajib diisi.',
            'tgl_lahir.required' => 'Tanggal lahir wajib diisi.',
            'tgl_lahir.before_or_equal' => 'Tanggal lahir tidak boleh melebihi hari ini.',
            'jenis_kelamin.required' => 'Jenis kelamin wajib dipilih.',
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
     * Memperbarui data anak tanpa mengubah NIK sebagai identitas rekam medis.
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
        ], [
            'nama_anak.required' => 'Nama anak wajib diisi.',
            'tgl_lahir.required' => 'Tanggal lahir wajib diisi.',
            'tgl_lahir.before_or_equal' => 'Tanggal lahir tidak boleh melebihi hari ini.',
            'jenis_kelamin.required' => 'Jenis kelamin wajib dipilih.',
            'nama_ayah.required' => 'Nama ayah wajib diisi.',
            'nama_ibu.required' => 'Nama ibu wajib diisi.',
            'alamat.required' => 'Alamat wajib diisi.',
        ]);

        DB::transaction(function () use ($anak, $validated) {
            $anak->update([
                'nama_anak' => $validated['nama_anak'],
                'tgl_lahir' => $validated['tgl_lahir'],
                'jenis_kelamin' => $validated['jenis_kelamin'],
                'nama_ayah' => $validated['nama_ayah'],
                'nama_ibu' => $validated['nama_ibu'],
                'alamat' => $validated['alamat'],
            ]);
        });

        return redirect()
            ->route('posyandu.anak.show', $anak->nik_anak)
            ->with('success', 'Data anak berhasil diperbarui.');
    }

    /**
     * Menghapus data anak dan riwayat yang terhubung sesuai aturan foreign key.
     */
    public function destroy(string $nik)
    {
        $anak = $this->anakMilikPosyandu($nik);
        $anak->delete();

        return redirect()
            ->route('posyandu.anak.index')
            ->with('success', 'Data anak dan riwayat terkait berhasil dihapus.');
    }

    private function anakMilikPosyandu(string $nik): Anak
    {
        $user = Auth::user();
        abort_unless($user->id_posyandu, 403, 'Akun belum terhubung dengan Posyandu.');

        return Anak::where('id_posyandu', $user->id_posyandu)
            ->where('nik_anak', $nik)
            ->firstOrFail();
    }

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

    private function importText(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        return trim((string) $value);
    }

    private function importNullableText(mixed $value): ?string
    {
        $text = $this->importText($value);

        return $text === '' ? null : $text;
    }

    private function importDate(mixed $value, bool $allowExcelSerial): mixed
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if ($allowExcelSerial && is_numeric($value) && (float) $value >= 1 && (float) $value <= 2958465) {
            return ExcelDate::excelToDateTimeObject((float) $value)->format('Y-m-d');
        }

        return is_string($value) ? trim($value) : $value;
    }
}