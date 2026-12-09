<?php

namespace App\Http\Controllers\Web\Posyandu;

use App\Exports\AnakTemplateExport;
use App\Http\Controllers\Controller;
use App\Imports\AnakImport;
use App\Models\Anak;
use App\Models\JadwalPosyandu;
use DateTimeInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use App\Models\OrangTua;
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

        $query = Anak::with(['posyandu', 'orangTua'])
            ->where('id_posyandu', $idPosyandu);

        $search = trim((string) $request->input('q', ''));

        if ($search !== '') {
            $query->where(function ($query) use ($search) {
                $query->where('nama_anak', 'like', '%' . $search . '%')
                    ->orWhere('nik_anak', 'like', '%' . $search . '%')
                    ->orWhereHas('orangTua', function ($parentQuery) use ($search) {
                        $parentQuery->where('nama_ibu', 'like', '%' . $search . '%')
                            ->orWhere('nama_ayah', 'like', '%' . $search . '%');
                    });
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
        $anak = Anak::with(['posyandu', 'orangTua'])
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
     */
    public function downloadTemplate()
    {
        return Excel::download(new AnakTemplateExport, 'template-data-anak-posyandu.xlsx');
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

        $sheets = Excel::toCollection(new AnakImport, $request->file('file'));
        $rows = $sheets->first() ?? collect();
        $validatedRows = [];
        $messages = [];
        $allowExcelDateSerial = in_array(
            strtolower($request->file('file')->getClientOriginalExtension()),
            ['xlsx', 'xls'],
            true
        );

        foreach ($rows as $index => $row) {
            $values = $row->toArray();
            if (!collect($values)->contains(fn($value) => $this->hasImportValue($value))) {
                continue;
            }

            $rowNumber = is_numeric($index) ? (int) $index + 2 : $index;
            $data = [
                'nik_anak' => $this->importText($values['nik_anak'] ?? null),
                'nama_anak' => $this->importText($values['nama_anak'] ?? null),
                'tgl_lahir' => $this->importDate($values['tgl_lahir'] ?? null, $allowExcelDateSerial),
                'jenis_kelamin' => strtoupper($this->importText($values['jenis_kelamin'] ?? null)),
                'nama_ayah' => $this->importText($values['nama_ayah'] ?? null),
                'nama_ibu' => $this->importText($values['nama_ibu'] ?? null),
                'alamat' => $this->importText($values['alamat'] ?? null),
            ];
            $pemeriksaan = [
                'tgl_periksa' => $this->importDate($values['tgl_periksa'] ?? null, $allowExcelDateSerial),
                'berat_badan' => $this->importNullableText($values['berat_badan'] ?? null),
                'tinggi_badan' => $this->importNullableText($values['tinggi_badan'] ?? null),
                'lingkar_kepala' => $this->importNullableText($values['lingkar_kepala'] ?? null),
                'keluhan' => $this->importNullableText($values['keluhan'] ?? null),
            ];
            $hasPemeriksaan = collect($pemeriksaan)
                ->contains(fn($value) => $this->hasImportValue($value));

            $rules = [
                'nik_anak' => ['required', 'digits:16'],
                'nama_anak' => ['required', 'string', 'max:100'],
                'tgl_lahir' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
                'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
                'nama_ayah' => ['required', 'string', 'max:100'],
                'nama_ibu' => ['required', 'string', 'max:100'],
                'alamat' => [
                    'required',
                    'string',
                    'max:255',
                ],
            ];
            $attributes = [
                'nik_anak' => 'NIK anak',
                'nama_anak' => 'nama anak',
                'tgl_lahir' => 'tanggal lahir',
                'jenis_kelamin' => 'jenis kelamin',
                'nama_ibu' => 'nama ibu',
            ];
            $customMessages = [
                'nik_anak.required' => 'NIK anak wajib diisi.',
                'nik_anak.digits' => 'NIK anak harus terdiri dari 16 digit angka.',
                'nama_anak.required' => 'Nama anak wajib diisi.',
                'tgl_lahir.required' => 'Tanggal lahir wajib diisi.',
                'tgl_lahir.date_format' => 'Tanggal lahir harus berformat YYYY-MM-DD.',
                'tgl_lahir.before_or_equal' => 'Tanggal lahir tidak boleh melebihi hari ini.',
                'jenis_kelamin.required' => 'Jenis kelamin wajib diisi dengan L atau P.',
                'jenis_kelamin.in' => 'Jenis kelamin hanya boleh L atau P.',
                'nama_ayah.required' => 'Nama ayah wajib diisi.',
                'nama_ibu.required' => 'Nama ibu wajib diisi.',
                'alamat.required' => 'Alamat wajib diisi.',
            ];

            if ($hasPemeriksaan) {
                $rules += [
                    'tgl_periksa' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
                    'berat_badan' => ['required_without:tinggi_badan', 'nullable', 'numeric', 'min:0', 'max:200'],
                    'tinggi_badan' => ['required_without:berat_badan', 'nullable', 'numeric', 'min:0', 'max:300'],
                    'lingkar_kepala' => ['nullable', 'numeric', 'min:0', 'max:100'],
                    'keluhan' => ['nullable', 'string', 'max:2000'],
                ];
                $attributes += [
                    'tgl_periksa' => 'tanggal pemeriksaan',
                    'berat_badan' => 'berat badan',
                    'tinggi_badan' => 'tinggi badan',
                    'lingkar_kepala' => 'lingkar kepala',
                ];
                $customMessages += [
                    'tgl_periksa.required' => 'Tanggal pemeriksaan wajib diisi jika data penimbangan diisi.',
                    'tgl_periksa.date_format' => 'Tanggal pemeriksaan harus berformat YYYY-MM-DD.',
                    'tgl_periksa.before_or_equal' => 'Tanggal pemeriksaan tidak boleh melebihi hari ini.',
                    'berat_badan.required_without' => 'Isi minimal berat badan atau tinggi badan.',
                    'berat_badan.numeric' => 'Berat badan harus berupa angka.',
                    'berat_badan.min' => 'Berat badan minimal 0 kg.',
                    'berat_badan.max' => 'Berat badan maksimal 200 kg.',
                    'tinggi_badan.required_without' => 'Isi minimal berat badan atau tinggi badan.',
                    'tinggi_badan.numeric' => 'Tinggi badan harus berupa angka.',
                    'tinggi_badan.min' => 'Tinggi badan minimal 0 cm.',
                    'tinggi_badan.max' => 'Tinggi badan maksimal 300 cm.',
                    'lingkar_kepala.numeric' => 'Lingkar kepala harus berupa angka.',
                    'lingkar_kepala.min' => 'Lingkar kepala minimal 0 cm.',
                    'lingkar_kepala.max' => 'Lingkar kepala maksimal 100 cm.',
                ];
            }

            $validator = Validator::make(
                [...$data, ...$pemeriksaan],
                $rules,
                $customMessages,
                $attributes,
            );

            if ($validator->fails()) {
                foreach ($validator->errors()->all() as $error) {
                    $messages[] = "Baris {$rowNumber}: {$error}";
                }

                continue;
            }

            $validatedRows[] = [
                'row' => $rowNumber,
                'data' => $data,
                'pemeriksaan' => $hasPemeriksaan ? $pemeriksaan : null,
            ];
        }

        if ($messages !== []) {
            return redirect()
                ->route('posyandu.anak.index')
                ->withErrors(['import' => $messages]);
        }

        if ($validatedRows === []) {
            return redirect()
                ->route('posyandu.anak.index')
                ->withErrors([
                    'import' => 'File tidak berisi data anak. Pastikan baris pertama berisi header template.',
                ]);
        }

        $idPosyandu = Auth::user()->id_posyandu;
        abort_unless($idPosyandu, 403, 'Akun belum terhubung dengan Posyandu.');
        try {
            $counts = DB::transaction(function () use ($validatedRows, $idPosyandu) {

                $nikList = array_column(
                    array_column($validatedRows, 'data'),
                    'nik_anak'
                );

                $existingChildren = Anak::with('orangTua')
                    ->whereIn('nik_anak', $nikList)
                    ->get()
                    ->keyBy('nik_anak');

                $ownershipErrors = [];

                foreach ($validatedRows as $row) {
                    $data = $row['data'];
                    $existing = $existingChildren->get($data['nik_anak']);

                    if (
                        $existing &&
                        (string) $existing->id_posyandu !== (string) $idPosyandu
                    ) {
                        $ownershipErrors[] = 'Baris ' . $row['row']
                            . ': NIK sudah terdaftar pada Posyandu lain.';
                    }
                }

                if ($ownershipErrors !== []) {
                    throw ValidationException::withMessages([
                        'import' => $ownershipErrors,
                    ]);
                }

                $created = 0;
                $updated = 0;
                $pemeriksaanCreated = 0;

                $countedCreated = [];
                $countedUpdated = [];

                foreach ($validatedRows as $row) {
                    $data = $row['data'];
                    $existing = $existingChildren->get($data['nik_anak']);

                    if ($existing) {
                        $anak = $existing;

                        if (!$anak->orangTua) {
                            throw ValidationException::withMessages([
                                'import' => [
                                    'Data orang tua untuk NIK '
                                    . $data['nik_anak']
                                    . ' belum terhubung. Periksa data tersebut terlebih dahulu.',
                                ],
                            ]);
                        }

                        $anak->update([
                            'nama_anak' => $data['nama_anak'],
                            'tgl_lahir' => $data['tgl_lahir'],
                            'jenis_kelamin' => $data['jenis_kelamin'],
                        ]);

                        $anak->orangTua->update([
                            'nama_ayah' => $data['nama_ayah'],
                            'nama_ibu' => $data['nama_ibu'],
                            'alamat' => $data['alamat'],
                        ]);

                        if (!isset($countedUpdated[$data['nik_anak']])) {
                            $updated++;
                            $countedUpdated[$data['nik_anak']] = true;
                        }
                    } else {
                        $penggunaOrtu = Pengguna::create([
                            'username' => null,
                            'password' => null,
                            'role' => 'OrangTua',
                        ]);

                        $orangTua = OrangTua::create([
                            'id_user' => $penggunaOrtu->id_user,
                            'nama_ayah' => $data['nama_ayah'],
                            'nama_ibu' => $data['nama_ibu'],
                            'alamat' => $data['alamat'],
                        ]);

                        $anak = Anak::create([
                            'nik_anak' => $data['nik_anak'],
                            'id_user' => $orangTua->id_user,
                            'id_posyandu' => $idPosyandu,
                            'nama_anak' => $data['nama_anak'],
                            'tgl_lahir' => $data['tgl_lahir'],
                            'jenis_kelamin' => $data['jenis_kelamin'],
                        ]);
                        $anak->setRelation('orangTua', $orangTua);
                        $existingChildren->put($data['nik_anak'], $anak);

                        if (!isset($countedCreated[$data['nik_anak']])) {
                            $created++;
                            $countedCreated[$data['nik_anak']] = true;
                        }
                    }

                    if ($row['pemeriksaan'] !== null) {
                        $anak->pemeriksaan()->create([
                            ...$row['pemeriksaan'],
                            'id_posyandu' => $idPosyandu,
                            'nip_bidan' => null,
                        ]);

                        $pemeriksaanCreated++;
                    }
                }

                return compact(
                    'created',
                    'updated',
                    'pemeriksaanCreated'
                );
            });
        } catch (ValidationException $exception) {
            return redirect()
                ->route('posyandu.anak.index')
                ->withErrors($exception->errors());
        }

        return redirect()
            ->route('posyandu.anak.index')
            ->with('success', "Import berhasil: {$counts['created']} anak ditambahkan, {$counts['updated']} data anak diperbarui, {$counts['pemeriksaanCreated']} penimbangan disimpan.");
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
            'nik_anak.digits' => 'NIK anak harus terdiri dari 16 digit.',
            'nik_anak.unique' => 'NIK anak sudah terdaftar.',
            'nama_anak.required' => 'Nama anak wajib diisi.',
            'tgl_lahir.required' => 'Tanggal lahir wajib diisi.',
            'tgl_lahir.before_or_equal' => 'Tanggal lahir tidak boleh melebihi hari ini.',
            'jenis_kelamin.required' => 'Jenis kelamin wajib dipilih.',
            'nama_ayah.required' => 'Nama ayah wajib diisi.',
            'nama_ibu.required' => 'Nama ibu wajib diisi.',
            'alamat.required' => 'Alamat wajib diisi.',
        ]);

        DB::transaction(function () use ($validated, $user) {

            $penggunaOrtu = Pengguna::create([
                'username' => null,
                'password' => null,
                'role' => 'OrangTua',
            ]);

            $orangTua = OrangTua::create([
                'id_user' => $penggunaOrtu->id_user,
                'nama_ibu' => $validated['nama_ibu'],
                'nama_ayah' => $validated['nama_ayah'],
                'alamat' => $validated['alamat'],
            ]);

            Anak::create([
                'nik_anak' => $validated['nik_anak'],
                'id_user' => $orangTua->id_user,
                'id_posyandu' => $user->id_posyandu,
                'nama_anak' => $validated['nama_anak'],
                'tgl_lahir' => $validated['tgl_lahir'],
                'jenis_kelamin' => $validated['jenis_kelamin'],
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
            ]);

            $anak->orangTua->update([
                'nama_ibu' => $validated['nama_ibu'],
                'nama_ayah' => $validated['nama_ayah'],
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
