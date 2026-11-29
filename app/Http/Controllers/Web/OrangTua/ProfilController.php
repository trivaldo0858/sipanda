<?php

namespace App\Http\Controllers\Web\OrangTua;

use App\Http\Controllers\Controller;
use App\Models\Anak;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProfilController extends Controller
{
    /**
     * Folder penyimpanan foto profil anak di dalam disk local.
     */
    private const PHOTO_FOLDER = 'foto-anak';

    public function index(Request $request)
    {
        // Ambil identitas anak dari session login Orang Tua.
        $nikAnak = $request->session()->get('orang_tua_nik_anak');

        if (!$nikAnak) {
            return redirect('/login')
                ->withErrors([
                    'login' => 'Silakan login terlebih dahulu.',
                ]);
        }

        // Ambil data anak beserta informasi Posyandu.
        $anak = Anak::with('posyandu')
            ->where('nik_anak', $nikAnak)
            ->first();

        if (!$anak) {
            $request->session()->forget('orang_tua_nik_anak');

            return redirect('/login')
                ->withErrors([
                    'login' => 'Data anak tidak ditemukan.',
                ]);
        }

        // Foto profil anak (jika sudah disimpan).
        $keyFoto = $this->photoKey($anak->nik_anak);
        $fotoPath = $this->resolvePhotoPath($keyFoto);

        if ($fotoPath && Storage::disk('local')->exists($fotoPath)) {
            $fotoUrl = route('orang-tua.profil.foto.show', ['nik' => $keyFoto]);
        } else {
            $fotoUrl = null;
        }

        return view('orang_tua.profil.index', compact('anak', 'fotoUrl'));
    }

    /**
     * Menyimpan foto profil anak.
     */
    public function storePhoto(Request $request)
    {
        $anak = $this->orangTuaAnak($request);

        if (!$anak) {
            return response()->json([
                'success' => false,
                'message' => 'Silakan login terlebih dahulu.',
            ], 401);
        }

        $request->validate([
            'foto' => ['required', 'file', 'mimes:jpg,jpeg,png', 'max:2048'],
        ]);

        $keyFoto = $this->photoKey($anak->nik_anak);
        $file = $request->file('foto');

        // Ganti foto lama agar tidak menumpuk.
        $this->destroyExistingPhoto($keyFoto);

        Storage::disk('local')->put(
            self::PHOTO_FOLDER . '/' . $keyFoto . '.' . $file->extension(),
            $file->getContent()
        );

        return response()->json([
            'success' => true,
            'message' => 'Foto anak berhasil disimpan.',
            'foto_url' => route('orang-tua.profil.foto.show', ['nik' => $keyFoto]),
        ]);
    }

    /**
     * Menghapus foto profil anak.
     */
    public function destroyPhoto(Request $request)
    {
        $anak = $this->orangTuaAnak($request);

        if (!$anak) {
            return response()->json([
                'success' => false,
                'message' => 'Silakan login terlebih dahulu.',
            ], 401);
        }

        $keyFoto = $this->photoKey($anak->nik_anak);
        $terhapus = $this->destroyExistingPhoto($keyFoto);

        return response()->json([
            'success' => true,
            'message' => $terhapus
                ? 'Foto anak berhasil dihapus.'
                : 'Belum ada foto profil yang terhapus.',
        ]);
    }

    /**
     * Menampilkan foto profil anak yang tersimpan.
     */
    public function showPhoto(Request $request, string $nik)
    {
        $anak = $this->orangTuaAnak($request);

        // Identitas foto hanya berlaku untuk anak pada session ini.
        if (!$anak || $this->photoKey($anak->nik_anak) !== $nik) {
            abort(404);
        }

        $fotoPath = $this->resolvePhotoPath($nik);

        if (!$fotoPath || !Storage::disk('local')->exists($fotoPath)) {
            abort(404);
        }

        return Storage::disk('local')->response($fotoPath);
    }

    /**
     * Mengambil data anak berdasarkan identitas session Orang Tua.
     */
    private function orangTuaAnak(Request $request): ?Anak
    {
        $nikAnak = $request->session()->get('orang_tua_nik_anak');

        if (!$nikAnak) {
            return null;
        }

        return Anak::query()
            ->where('nik_anak', $nikAnak)
            ->first();
    }

    /**
     * Mencari path file foto berdasarkan kunci NIK anak.
     */
    private function resolvePhotoPath(string $key): ?string
    {
        $disk = Storage::disk('local');

        foreach ($disk->files(self::PHOTO_FOLDER) as $path) {
            $basename = basename($path);
            $stem = substr($basename, 0, (int) strpos($basename, '.'));

            if ($stem !== '' && $stem === $key) {
                return $path;
            }
        }

        return null;
    }

    /**
     * Menghapus file foto terdaftar pada NIK anak.
     */
    private function destroyExistingPhoto(string $key): bool
    {
        $fotoPath = $this->resolvePhotoPath($key);

        if (!$fotoPath) {
            return false;
        }

        return Storage::disk('local')->delete($fotoPath);
    }

    /**
     * Membuat kunci file yang aman dari NIK anak.
     */
    private function photoKey(string $nikAnak): string
    {
        $key = preg_replace('/[^A-Za-z0-9_-]/', '_', $nikAnak);

        return is_string($key) && $key !== '' ? $key : md5($nikAnak);
    }
}
