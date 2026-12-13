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
        $query = Pengguna::with(['bidan', 'posyandu'])
            ->where('role', 'Bidan');

        // Filter berdasarkan Posyandu.
        if ($request->filled('id_posyandu')) {
            $query->where('id_posyandu', $request->id_posyandu);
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
            'nip' => 'nullable|string|max:50|unique:bidan,nip',
            'id_posyandu' => 'required|exists:posyandu,id_posyandu',
            'no_telp' => 'nullable|string|max:20',
            'jadwal' => ['required', 'array', 'min:1'],
            'jadwal.*.hari' => ['required', 'integer', 'between:1,7'],
            'jadwal.*.jam_mulai' => ['required', 'date_format:H:i'],
            'jadwal.*.jam_selesai' => ['required', 'date_format:H:i'],
        ], [
            'username.regex' => 'Username hanya boleh menggunakan huruf kecil, angka, titik, dan garis bawah tanpa spasi.',
            'jadwal.required' => 'Jadwal pelayanan Bidan wajib diisi.',
            'jadwal.min' => 'Minimal satu jadwal pelayanan harus diisi.',
            'password.min' => 'Password harus terdiri dari minimal 8 karakter.',
            'password.regex' => 'Password harus mengandung kombinasi huruf dan angka.',
            'password.confirmed' => 'Konfirmasi password tidak sesuai.',
        ]);

        // validasi jam selesai > mulai
        foreach ($data['jadwal'] as $idx => $row) {
            if (($row['jam_selesai'] ?? '') <= ($row['jam_mulai'] ?? '')) {
                return back()->withErrors(['jadwal' => 'Jam selesai harus lebih besar dari jam mulai.'])->withInput();
            }
        }

        DB::transaction(function () use ($data) {
            $user = Pengguna::create([
                'username' => $data['username'],
                'password' => Hash::make($data['password']),
                'role' => 'Bidan',
                'id_posyandu' => $data['id_posyandu'],
                'id_posyandu_aktif' => $data['id_posyandu'],
            ]);

            $nip = $data['nip'] ?: ('NIP-' . uniqid());
            Bidan::create([
                'nip' => $nip,
                'id_user' => $user->id_user,
                'id_posyandu' => $data['id_posyandu'],
                'nama_bidan' => $data['nama'],
                'no_telp' => $data['no_telp'] ?? null,
            ]);

            foreach ($data['jadwal'] as $row) {
                JadwalPelayananBidan::create([
                    'nip_bidan' => $nip,
                    'id_posyandu' => $data['id_posyandu'],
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
        $pengguna_single = Pengguna::with(['bidan', 'posyandu'])
            ->where('role', 'Bidan')
            ->findOrFail($id);

        return view('superadmin.pengguna.show', compact('pengguna_single'));
    }

    public function edit($id)
    {
        $pengguna_single = Pengguna::with(['bidan', 'posyandu'])
            ->where('role', 'Bidan')
            ->findOrFail($id);

        $posyanduList = Posyandu::orderBy('nama_posyandu')->get();
        $jadwalBidan = $pengguna_single->bidan
            ? JadwalPelayananBidan::where('nip_bidan', $pengguna_single->bidan->nip)->get()
            : collect();

        return view('superadmin.pengguna.form', compact(
            'pengguna_single',
            'posyanduList',
            'jadwalBidan'
        ));
    }

    public function update(Request $request, $id)
    {
        $pengguna = Pengguna::with('bidan')
            ->where('role', 'Bidan')
            ->findOrFail($id);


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
            'id_posyandu' => 'required|exists:posyandu,id_posyandu',
            'no_telp' => 'nullable|string|max:20',
            'jadwal' => ['nullable', 'array'],
            'jadwal.*.hari' => ['required_with:jadwal', 'integer', 'between:1,7'],
            'jadwal.*.jam_mulai' => ['required_with:jadwal', 'date_format:H:i'],
            'jadwal.*.jam_selesai' => ['required_with:jadwal', 'date_format:H:i'],
        ], [
            'username.regex' => 'Username hanya boleh menggunakan huruf kecil, angka, titik, dan garis bawah tanpa spasi.',
            'password.min' => 'Password harus terdiri dari minimal 8 karakter.',
            'password.regex' => 'Password harus mengandung kombinasi huruf dan angka.',
            'password.confirmed' => 'Konfirmasi password tidak sesuai.',
        ]);


        $jadwalRows = array_values(array_filter($data['jadwal'] ?? [], function ($row) {
            return !empty($row['jam_mulai']) && !empty($row['jam_selesai']) && !empty($row['hari']);
        }));
        foreach ($jadwalRows as $row) {
            if (($row['jam_selesai'] ?? '') <= ($row['jam_mulai'] ?? '')) {
                return back()->withErrors(['jadwal' => 'Jam selesai harus lebih besar dari jam mulai.'])->withInput();
            }
        }

        DB::transaction(function () use ($data, $pengguna, $jadwalRows) {
            $userData = [
                'username' => $data['username'],
                'id_posyandu' => $data['id_posyandu'],
                'id_posyandu_aktif' => $data['id_posyandu'],
            ];

            if (!empty($data['password'])) {
                $userData['password'] = Hash::make($data['password']);
            }

            $pengguna->update($userData);

            if ($pengguna->bidan) {
                $pengguna->bidan->update([
                    'nama_bidan' => $data['nama'],
                    'id_posyandu' => $data['id_posyandu'],
                    'no_telp' => $data['no_telp'] ?? null,
                ]);

                if (!empty($jadwalRows)) {
                    JadwalPelayananBidan::where('nip_bidan', $pengguna->bidan->nip)->delete();
                    foreach ($jadwalRows as $row) {
                        JadwalPelayananBidan::create([
                            'nip_bidan' => $pengguna->bidan->nip,
                            'id_posyandu' => $data['id_posyandu'],
                            'hari' => (int) $row['hari'],
                            'jam_mulai' => $row['jam_mulai'],
                            'jam_selesai' => $row['jam_selesai'],
                        ]);
                    }
                }
            }
        });

        return redirect()
            ->route('superadmin.pengguna.index')
            ->with('success', 'Akun Bidan berhasil diperbarui.');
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
