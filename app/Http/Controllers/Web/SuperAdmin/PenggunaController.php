<?php

namespace App\Http\Controllers\Web\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Bidan;
use App\Models\JadwalPelayananBidan;
use App\Models\Pengguna;
use App\Models\Posyandu;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class PenggunaController extends Controller
{
    public function index(Request $request)
    {
        $query = Pengguna::with([
            'bidan.posyandu',
            'posyanduAktif',
        ])->where('role', 'Bidan');

        // Filter berdasarkan seluruh wilayah tugas Bidan.
        if ($request->filled('id_posyandu')) {
            $query->whereHas('bidan.posyandu', function ($q) use ($request) {
                $q->where('posyandu.id_posyandu', $request->id_posyandu);
            });
        }

        // Pencarian berdasarkan username atau nama Bidan.
        if ($request->filled('search')) {
            $search = '%' . $request->search . '%';

            $query->where(function ($q) use ($search) {
                $q->where('username', 'like', $search)
                    ->orWhereHas('bidan', function ($bidanQuery) use ($search) {
                        $bidanQuery->where('nama_bidan', 'like', $search);
                    });
            });
        }

        // Total data sesuai pencarian dan filter, sebelum pagination.
        $totalAkun = (clone $query)->count();

        // Data yang ditampilkan pada halaman saat ini.
        $pengguna = $query
            ->orderBy('username')
            ->paginate(15)
            ->withQueryString();

        // Jumlah baris yang benar-benar ditampilkan pada halaman ini.
        $jumlahMuncul = $pengguna->count();

        $posyanduList = Posyandu::orderBy('nama_posyandu')->get();

        return view('superadmin.pengguna.index', compact(
            'pengguna',
            'posyanduList',
            'totalAkun',
            'jumlahMuncul'
        ));
    }

    public function create()
    {
        $posyanduList = Posyandu::orderBy('nama_posyandu')->get();

        return view('superadmin.pengguna.form', [
            'posyanduList' => $posyanduList,
            'wilayahTugasBidan' => [],
            'pengguna_single' => null,
        ]);
    }



    public function store(Request $request)
    {
        $data = $request->validate([
            'username' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-z0-9._]+$/',
                'unique:pengguna,username',
            ],
            'password' => [
                'required',
                'string',
                'min:8',
                'regex:/^(?=.*[A-Za-z])(?=.*[0-9]).+$/',
                'confirmed',
            ],
            'nama' => 'required|string|max:255',
            'nip' => [
                'nullable',
                'regex:/^[0-9]{18}$/',
                'unique:bidan,nip',
            ],
            'id_posyandu' => ['required', 'array', 'min:1'],
            'id_posyandu.*' => [
                'required',
                'integer',
                'distinct',
                'exists:posyandu,id_posyandu',
            ],
            'no_telp' => 'nullable|string|max:20',
            'alamat_praktik' => 'required|string|max:2000',
            'jadwal' => ['required', 'array', 'min:1'],
            'jadwal.*.hari' => ['required', 'integer', 'between:1,7'],
            'jadwal.*.jam_mulai' => ['required', 'date_format:H:i'],
            'jadwal.*.jam_selesai' => ['required', 'date_format:H:i'],
        ], [
            'username.regex' => 'Username hanya boleh menggunakan huruf kecil, angka, titik, dan garis bawah tanpa spasi.',
            'id_posyandu.required' => 'Pilih minimal satu wilayah tugas.',
            'id_posyandu.min' => 'Pilih minimal satu wilayah tugas.',
            'jadwal.required' => 'Jadwal pelayanan Bidan wajib diisi.',
            'jadwal.min' => 'Minimal satu jadwal pelayanan harus diisi.',
            'password.min' => 'Password harus terdiri dari minimal 8 karakter.',
            'password.regex' => 'Password harus mengandung kombinasi huruf dan angka.',
            'password.confirmed' => 'Konfirmasi password tidak sesuai.',
            'nip.regex' => 'NIP harus terdiri dari tepat 18 digit angka.',
            'username.unique' => 'Nama pengguna sudah digunakan. Silakan gunakan nama pengguna lain.',
            'alamat_praktik.required' => 'Alamat praktik Bidan wajib diisi.',
            'alamat_praktik.max' => 'Alamat praktik maksimal 2000 karakter.',
        ]);

        $posyanduIds = array_map('intval', $data['id_posyandu']);

        foreach ($data['jadwal'] as $row) {
            if ($row['jam_selesai'] <= $row['jam_mulai']) {
                return back()
                    ->withErrors([
                        'jadwal' => 'Jam selesai harus lebih besar dari jam mulai.',
                    ])
                    ->withInput();
            }
        }

        DB::transaction(function () use ($data, $posyanduIds) {
            $posyanduList = Posyandu::whereIn('id_posyandu', $posyanduIds)
                ->lockForUpdate()
                ->get();

            if ($posyanduList->count() !== count($posyanduIds)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'id_posyandu' => 'Sebagian Posyandu tidak ditemukan.',
                ]);
            }

            $posyanduTerpakai = $posyanduList
                ->whereNotNull('id_bidan');

            if ($posyanduTerpakai->isNotEmpty()) {
                $namaPosyandu = $posyanduTerpakai
                    ->pluck('nama_posyandu')
                    ->implode(', ');

                throw \Illuminate\Validation\ValidationException::withMessages([
                    'id_posyandu' => "Posyandu berikut sudah memiliki Bidan: {$namaPosyandu}.",
                ]);
            }

            $user = Pengguna::create([
                'username' => $data['username'],
                'password' => Hash::make($data['password']),
                'role' => 'Bidan',
                'id_posyandu' => null,
                'id_posyandu_aktif' => null,
            ]);

            $nip = $data['nip'] ?: ('NIP-' . uniqid());

            Bidan::create([
                'nip' => $nip,
                'id_user' => $user->id_user,
                'nama_bidan' => $data['nama'],
                'no_telp' => $data['no_telp'] ?? null,
                'alamat_praktik' => $data['alamat_praktik'] ?? null,
            ]);

            Posyandu::whereIn('id_posyandu', $posyanduIds)
                ->update([
                    'id_bidan' => $nip,
                ]);

            foreach ($data['jadwal'] as $row) {
                JadwalPelayananBidan::create([
                    'nip_bidan' => $nip,
                    'hari' => (int) $row['hari'],
                    'jam_mulai' => $row['jam_mulai'],
                    'jam_selesai' => $row['jam_selesai'],
                ]);
            }
        });

        return redirect()
            ->route('superadmin.pengguna.index')
            ->with('success', 'Akun Bidan berhasil dibuat.');
    }



    public function show($id)
    {
        $pengguna_single = Pengguna::with([
            'bidan.posyandu',
            'posyanduAktif',
        ])
            ->where('role', 'Bidan')
            ->findOrFail($id);

        return view('superadmin.pengguna.show', compact('pengguna_single'));
    }

    public function edit($id)
    {
        $pengguna_single = Pengguna::with(['bidan.posyandu'])
            ->where('role', 'Bidan')
            ->findOrFail($id);

        $posyanduList = Posyandu::orderBy('nama_posyandu')->get();

        $wilayahTugasBidan = $pengguna_single->bidan?->posyandu
            ->pluck('id_posyandu')
            ->all() ?? [];

        $jadwalBidan = $pengguna_single->bidan
            ? JadwalPelayananBidan::where('nip_bidan', $pengguna_single->bidan->nip)->get()
            : collect();

        return view('superadmin.pengguna.form', compact(
            'pengguna_single',
            'posyanduList',
            'wilayahTugasBidan',
            'jadwalBidan'
        ));
    }



    public function update(Request $request, $id)
    {
        $pengguna = Pengguna::with('bidan')
            ->where('role', 'Bidan')
            ->findOrFail($id);

        $bidan = $pengguna->bidan;

        abort_unless($bidan, 404, 'Data Bidan tidak ditemukan.');

        $data = $request->validate([
            'username' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-z0-9._]+$/',
                Rule::unique('pengguna', 'username')
                    ->ignore($pengguna->id_user, 'id_user'),
            ],
            'password' => [
                'nullable',
                'string',
                'min:8',
                'regex:/^(?=.*[A-Za-z])(?=.*[0-9]).+$/',
                'confirmed',
            ],
            'nama' => 'required|string|max:255',
            'nip' => [
                'nullable',
                'regex:/^[0-9]{18}$/',
                Rule::unique('bidan', 'nip')->ignore($bidan->nip, 'nip'),
            ],
            'id_posyandu' => ['required', 'array', 'min:1'],
            'id_posyandu.*' => [
                'required',
                'integer',
                'distinct',
                'exists:posyandu,id_posyandu',
            ],
            'no_telp' => 'nullable|string|max:20',
            'alamat_praktik' => 'required|string|max:2000',
            'jadwal' => ['nullable', 'array'],
            'jadwal.*.hari' => ['required_with:jadwal', 'integer', 'between:1,7'],
            'jadwal.*.jam_mulai' => ['required_with:jadwal', 'date_format:H:i'],
            'jadwal.*.jam_selesai' => ['required_with:jadwal', 'date_format:H:i'],
        ], [
            'username.regex' => 'Username hanya boleh menggunakan huruf kecil, angka, titik, dan garis bawah tanpa spasi.',
            'id_posyandu.required' => 'Pilih minimal satu wilayah tugas.',
            'id_posyandu.min' => 'Pilih minimal satu wilayah tugas.',
            'password.min' => 'Password harus terdiri dari minimal 8 karakter.',
            'password.regex' => 'Password harus mengandung kombinasi huruf dan angka.',
            'password.confirmed' => 'Konfirmasi password tidak sesuai.',
            'nip.regex' => 'NIP harus terdiri dari tepat 18 digit angka.',
            'nip.unique' => 'NIP tersebut sudah digunakan oleh Bidan lain.',
            'alamat_praktik.required' => 'Alamat praktik Bidan wajib diisi.',
            'alamat_praktik.max' => 'Alamat praktik maksimal 2000 karakter.',
        ]);

        $posyanduIds = array_map('intval', $data['id_posyandu']);
        $nipBaru = $data['nip'] ?: (
            str_starts_with($bidan->nip, 'NIP-')
            ? $bidan->nip
            : 'NIP-' . uniqid()
        );

        $jadwalRows = array_values(array_filter($data['jadwal'] ?? [], function ($row) {
            return !empty($row['jam_mulai'])
                && !empty($row['jam_selesai'])
                && !empty($row['hari']);
        }));

        foreach ($jadwalRows as $row) {
            if ($row['jam_selesai'] <= $row['jam_mulai']) {
                return back()
                    ->withErrors([
                        'jadwal' => 'Jam selesai harus lebih besar dari jam mulai.',
                    ])
                    ->withInput();
            }
        }

        DB::transaction(function () use ($data, $pengguna, $bidan, $posyanduIds, $jadwalRows, $nipBaru) {
            $posyanduList = Posyandu::whereIn('id_posyandu', $posyanduIds)
                ->lockForUpdate()
                ->get();

            if ($posyanduList->count() !== count($posyanduIds)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'id_posyandu' => 'Sebagian Posyandu tidak ditemukan.',
                ]);
            }

            $posyanduTerpakai = $posyanduList->filter(function ($posyandu) use ($bidan) {
                return $posyandu->id_bidan !== null
                    && $posyandu->id_bidan !== $bidan->nip;
            });

            if ($posyanduTerpakai->isNotEmpty()) {
                $namaPosyandu = $posyanduTerpakai
                    ->pluck('nama_posyandu')
                    ->implode(', ');

                throw \Illuminate\Validation\ValidationException::withMessages([
                    'id_posyandu' => "Posyandu berikut sudah dimiliki Bidan lain: {$namaPosyandu}.",
                ]);
            }

            $userData = [
                'username' => $data['username'],
                'id_posyandu' => null,
                'id_posyandu_aktif' => null,
            ];

            if (!empty($data['password'])) {
                $userData['password'] = Hash::make($data['password']);
            }

            $pengguna->update($userData);

            $bidan->update([
                'nip' => $nipBaru,
                'nama_bidan' => $data['nama'],
                'no_telp' => $data['no_telp'] ?? null,
                'alamat_praktik' => $data['alamat_praktik'] ?? null,
            ]);

            // Lepaskan Posyandu yang tidak lagi menjadi wilayah tugas Bidan.
            Posyandu::where('id_bidan', $nipBaru)
                ->whereNotIn('id_posyandu', $posyanduIds)
                ->update(['id_bidan' => null]);

            // Tetapkan seluruh wilayah tugas yang dipilih kepada Bidan.
            Posyandu::whereIn('id_posyandu', $posyanduIds)
                ->update(['id_bidan' => $nipBaru]);

            if (!empty($jadwalRows)) {
                JadwalPelayananBidan::where('nip_bidan', $nipBaru)->delete();

                foreach ($jadwalRows as $row) {
                    JadwalPelayananBidan::create([
                        'nip_bidan' => $nipBaru,
                        'hari' => (int) $row['hari'],
                        'jam_mulai' => $row['jam_mulai'],
                        'jam_selesai' => $row['jam_selesai'],
                    ]);
                }
            }
        });

        return redirect()
            ->route('superadmin.pengguna.index')
            ->with('success', 'Data Bidan berhasil diperbarui.');
    }


    public function destroy($id)
    {
        // Cari akun yang akan dihapus.
        // Hanya akun dengan role Bidan yang boleh diproses.
        $pengguna = Pengguna::where('role', 'Bidan')
            ->findOrFail($id);

        try {
            DB::transaction(function () use ($pengguna) {

                // Cari profil Bidan berdasarkan ID pengguna.
                $bidan = Bidan::where('id_user', $pengguna->id_user)
                    ->first();

                // Hapus profil Bidan terlebih dahulu jika tersedia.
                if ($bidan) {
                    Posyandu::where('id_bidan', $bidan->nip)
                        ->update(['id_bidan' => null]);

                    $bidan->delete();
                }

                // Setelah itu, hapus akun pengguna.
                $pengguna->delete();
            });

            return redirect()
                ->route('superadmin.pengguna.index')
                ->with('success', 'Akun Bidan berhasil dihapus.');

        } catch (QueryException $e) {

            // Catat detail error untuk diperiksa jika diperlukan.
            report($e);

            return redirect()
                ->route('superadmin.pengguna.index')
                ->with(
                    'error',
                    'Akun Bidan tidak dapat dihapus karena masih terhubung dengan data lain. Periksa relasi database terlebih dahulu.'
                );
        }
    }
}
