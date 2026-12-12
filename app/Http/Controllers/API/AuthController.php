<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\TurnstileService;
use App\Models\Anak;
use App\Models\OrangTua;
use App\Models\Pengguna;
use App\Models\Posyandu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    // ================================================================
// LOGIN POSYANDU
// ================================================================
    public function loginPosyandu(Request $request)
    {
        $request->validate([
            'id_posyandu' => 'required|integer|exists:posyandu,id_posyandu',
            'password' => 'required|string',
        ]);

        $pengguna = Pengguna::where('id_posyandu', $request->id_posyandu)
            ->where('role', 'Posyandu')
            ->first();

        if (!$pengguna || !Hash::check($request->password, $pengguna->password)) {
            throw ValidationException::withMessages([
                'password' => ['Password Posyandu salah.'],
            ]);
        }

        $posyandu = $pengguna->posyandu;

        $pengguna->tokens()->delete();

        $token = $pengguna
            ->createToken('posyandu-token')
            ->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil.',
            'data' => [
                'token' => $token,
                'role' => 'Posyandu',
                'id_user' => $pengguna->id_user,
                'posyandu' => $posyandu ? [
                    'id_posyandu' => $posyandu->id_posyandu,
                    'nama_posyandu' => $posyandu->nama_posyandu,
                    'kecamatan' => $posyandu->kecamatan,
                    'desa_kelurahan' => $posyandu->desa_kelurahan,
                    'alamat' => $posyandu->alamat,
                ] : null,
            ],
        ]);
    }

    // ================================================================
    // LOGIN BIDAN
    // ================================================================
    public function loginBidan(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $pengguna = Pengguna::where('username', $request->username)
            ->where('role', 'Bidan')
            ->first();

        if (!$pengguna || !Hash::check($request->password, $pengguna->password)) {
            throw ValidationException::withMessages([
                'username' => ['Username atau password salah.'],
            ]);
        }

        $pengguna->tokens()->delete();
        $token = $pengguna->createToken('bidan-token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil.',
            'data' => [
                'token' => $token,
                'role' => 'Bidan',
                'id_user' => $pengguna->id_user,
                'profil' => $pengguna->bidan ? [
                    'nip' => $pengguna->bidan->nip,
                    'nama_bidan' => $pengguna->bidan->nama_bidan,
                    'no_telp' => $pengguna->bidan->no_telp,
                ] : null,
                'posyandu' => $pengguna->posyandu ? [
                    'id_posyandu' => $pengguna->posyandu->id_posyandu,
                    'nama_posyandu' => $pengguna->posyandu->nama_posyandu,
                ] : null,
            ],
        ]);
    }

    // ================================================================
    // LOGIN ORANG TUA
    // ================================================================

    public function loginOrangTua(Request $request)
    {
        $request->validate([
            'nik_anak' => 'required|string',
            'tgl_lahir' => 'required|date_format:Y-m-d',
        ]);

        $anak = Anak::where('nik_anak', $request->nik_anak)
            ->whereDate('tgl_lahir', $request->tgl_lahir)
            ->first();

        if (!$anak) {
            throw ValidationException::withMessages([
                'nik_anak' => ['NIK Anak atau Tanggal Lahir tidak sesuai.'],
            ]);
        }

        // Hapus token lama milik anak ini
        $anak->tokens()->delete();

        // Buat token Sanctum untuk akun anak
        $token = $anak->createToken('anak-token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil.',
            'data' => [
                'token' => $token,
                'role' => 'OrangTua',
                'nik_anak' => $anak->nik_anak,
                'profil' => [
                    'nama_ayah' => $anak->nama_ayah,
                    'nama_ibu' => $anak->nama_ibu,
                    'alamat' => $anak->alamat,
                ],
                'anak_login' => [
                    'nik_anak' => $anak->nik_anak,
                    'nama_anak' => $anak->nama_anak,
                    'tgl_lahir' => $anak->tgl_lahir->format('d-m-Y'),
                    'jenis_kelamin' => $anak->jenis_kelamin,
                    'nama_ayah' => $anak->nama_ayah,
                    'nama_ibu' => $anak->nama_ibu,
                    'umur_bulan' => $anak->umur_bulan,
                    'umur_format' => $anak->umur_format,
                ],
            ],
        ]);
    }


    // ================================================================
    // LIST POSYANDU (dropdown login Kader)
    // ================================================================
    public function getPosyanduList()
    {
        $list = Posyandu::select(
            'id_posyandu',
            'nama_posyandu',
            'desa_kelurahan',
            'kecamatan',
            'kabupaten_kota'
        )->orderBy('nama_posyandu')->get();

        return response()->json([
            'success' => true,
            'data' => $list,
        ]);
    }

    // ================================================================
    // LOGOUT
    // ================================================================
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logout berhasil.',
        ]);
    }

    // ================================================================
    // ME
    // ================================================================

    public function me(Request $request)
    {
        $user = $request->user();

        // Jika token berasal dari akun Anak
        if ($user instanceof Anak) {
            return response()->json([
                'success' => true,
                'data' => [
                    'role' => 'OrangTua',
                    'nik_anak' => $user->nik_anak,
                    'profil' => [
                        'nama_ayah' => $user->nama_ayah,
                        'nama_ibu' => $user->nama_ibu,
                        'alamat' => $user->alamat,
                    ],
                    'anak_login' => [
                        'nik_anak' => $user->nik_anak,
                        'nama_anak' => $user->nama_anak,
                        'tgl_lahir' => $user->tgl_lahir?->format('d-m-Y'),
                        'jenis_kelamin' => $user->jenis_kelamin,
                        'nama_ayah' => $user->nama_ayah,
                        'nama_ibu' => $user->nama_ibu,
                        'umur_bulan' => $user->umur_bulan,
                        'umur_format' => $user->umur_format,
                    ],
                ],
            ]);
        }

        // Jika token berasal dari akun staf
        $data = [
            'id_user' => $user->id_user,
            'role' => $user->role,
        ];

        if ($user->isBidan() && $user->bidan) {
            $data['profil'] = [
                'nip' => $user->bidan->nip,
                'nama_bidan' => $user->bidan->nama_bidan,
                'no_telp' => $user->bidan->no_telp,
            ];

            $data['posyandu'] = $user->posyandu ? [
                'id_posyandu' => $user->posyandu->id_posyandu,
                'nama_posyandu' => $user->posyandu->nama_posyandu,
            ] : null;
        }

        if ($user->isPosyandu()) {
            $data['posyandu'] = $user->posyandu ? [
                'id_posyandu' => $user->posyandu->id_posyandu,
                'nama_posyandu' => $user->posyandu->nama_posyandu,
                'desa_kelurahan' => $user->posyandu->desa_kelurahan,
                'kecamatan' => $user->posyandu->kecamatan,
            ] : null;
        }

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }


    // ================================================================
    // UBAH PASSWORD (Bidan)
    // ================================================================
    public function ubahPassword(Request $request)
    {
        $request->validate([
            'password_lama' => 'required|string',
            'password_baru' => 'required|string|min:6|confirmed',
        ]);

        $user = $request->user();

        if (!Hash::check($request->password_lama, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Password lama tidak sesuai.',
            ], 422);
        }

        $user->update(['password' => Hash::make($request->password_baru)]);

        return response()->json([
            'success' => true,
            'message' => 'Password berhasil diubah.',
        ]);
    }

    // ================================================================
// UBAH PASSWORD POSYANDU
// ================================================================
    public function ubahPasswordPosyandu(Request $request)
    {
        $request->validate([
            'password_lama' => 'required|string',
            'password_baru' => 'required|string|min:6|confirmed',
        ]);

        $user = $request->user();

        if (!$user->isPosyandu()) {
            return response()->json([
                'success' => false,
                'message' => 'Akses hanya untuk akun Posyandu.',
            ], 403);
        }

        if (!$user->id_posyandu) {
            return response()->json([
                'success' => false,
                'message' => 'Posyandu tidak ditemukan.',
            ], 404);
        }

        if (!Hash::check($request->password_lama, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Password lama tidak sesuai.',
            ], 422);
        }

        $user->update([
            'password' => Hash::make($request->password_baru),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Password Posyandu berhasil diubah.',
        ]);
    }
}