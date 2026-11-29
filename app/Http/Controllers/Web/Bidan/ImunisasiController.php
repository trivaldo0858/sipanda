<?php

namespace App\Http\Controllers\Web\Bidan;

use App\Http\Controllers\Controller;
use App\Models\Anak;
use App\Models\Imunisasi;
use App\Models\JenisVaksin;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ImunisasiController extends Controller
{
    /**
     * Mengambil data Bidan yang sedang login.
     */
    private function getBidan(Request $request)
    {
        $pengguna = $request->user();
        $bidan = $pengguna->bidan;

        abort_unless(
            $bidan && $bidan->id_posyandu,
            403,
            'Profil atau wilayah tugas Bidan tidak valid.'
        );

        return $bidan;
    }

    /**
     * Daftar imunisasi pada Posyandu tempat Bidan bertugas.
     */
    public function index(Request $request)
    {
        $bidan = $this->getBidan($request);

        $query = Imunisasi::with([
            'anak',
            'jenisVaksin',
        ])->whereHas('anak', function ($q) use ($bidan) {
            $q->where('id_posyandu', $bidan->id_posyandu);
        });

        if ($request->filled('search')) {
            $search = $request->search;

            $query->whereHas('anak', function ($q) use ($search) {
                $q->where('nama_anak', 'like', "%{$search}%")
                  ->orWhere('nik_anak', 'like', "%{$search}%");
            });
        }

        $imunisasi = $query
            ->orderByDesc('tgl_pemberian')
            ->paginate(10)
            ->withQueryString();

        $totalImunisasi = Imunisasi::whereHas(
            'anak',
            fn ($q) => $q->where('id_posyandu', $bidan->id_posyandu)
        )->count();

        return view('bidan.imunisasi.index', compact(
            'imunisasi',
            'totalImunisasi'
        ));
    }

    /**
     * Form tambah imunisasi.
     */
    public function create(Request $request)
    {
        $bidan = $this->getBidan($request);

        $anak = Anak::where('id_posyandu', $bidan->id_posyandu)
            ->orderBy('nama_anak')
            ->get();

        $jenisVaksin = JenisVaksin::orderBy('nama_vaksin')->get();

        return view('bidan.imunisasi.create', compact(
            'anak',
            'jenisVaksin'
        ));
    }

    /**
     * Menyimpan data imunisasi.
     */
    public function store(Request $request)
    {
        $bidan = $this->getBidan($request);

        $validated = $request->validate([
            'nik_anak' => [
                'required',
                Rule::exists('anak', 'nik_anak')
                    ->where('id_posyandu', $bidan->id_posyandu),
            ],
            'id_vaksin' => [
                'required',
                'exists:jenis_vaksin,id_vaksin',
            ],
            'urutan_dosis' => 'nullable|integer|min:1|max:255',
            'tgl_pemberian' => 'required|date|before_or_equal:today',
        ], [
            'nik_anak.required' => 'Balita wajib dipilih.',
            'nik_anak.exists' => 'Balita tidak ditemukan pada Posyandu Anda.',
            'id_vaksin.required' => 'Jenis vaksin wajib dipilih.',
            'id_vaksin.exists' => 'Jenis vaksin tidak valid.',
            'urutan_dosis.integer' => 'Urutan dosis harus berupa angka.',
            'tgl_pemberian.required' => 'Tanggal pemberian wajib diisi.',
            'tgl_pemberian.before_or_equal' => 'Tanggal pemberian tidak boleh melebihi hari ini.',
        ]);

        $validated['nip_bidan'] = $bidan->nip;

        Imunisasi::create($validated);

        return redirect()
            ->route('bidan.imunisasi.index')
            ->with('success', 'Data imunisasi berhasil ditambahkan.');
    }

    /**
     * Detail imunisasi.
     */
    public function show(Request $request, $id)
    {
        $bidan = $this->getBidan($request);

        $imunisasi = $this->getImunisasiQuery($bidan->id_posyandu)
            ->with(['anak', 'jenisVaksin', 'bidan'])
            ->findOrFail($id);

        return view('bidan.imunisasi.show', compact('imunisasi'));
    }

    /**
     * Form edit imunisasi.
     */
    public function edit(Request $request, $id)
    {
        $bidan = $this->getBidan($request);

        $imunisasi = $this->getImunisasiQuery($bidan->id_posyandu)
            ->findOrFail($id);

        $anak = Anak::where('id_posyandu', $bidan->id_posyandu)
            ->orderBy('nama_anak')
            ->get();

        $jenisVaksin = JenisVaksin::orderBy('nama_vaksin')->get();

        return view('bidan.imunisasi.edit', compact(
            'imunisasi',
            'anak',
            'jenisVaksin'
        ));
    }

    /**
     * Memperbarui data imunisasi.
     */
    public function update(Request $request, $id)
    {
        $bidan = $this->getBidan($request);

        $imunisasi = $this->getImunisasiQuery($bidan->id_posyandu)
            ->findOrFail($id);

        $validated = $request->validate([
            'nik_anak' => [
                'required',
                Rule::exists('anak', 'nik_anak')
                    ->where('id_posyandu', $bidan->id_posyandu),
            ],
            'id_vaksin' => [
                'required',
                'exists:jenis_vaksin,id_vaksin',
            ],
            'urutan_dosis' => 'nullable|integer|min:1|max:255',
            'tgl_pemberian' => 'required|date|before_or_equal:today',
        ]);

        // NIP tetap berasal dari akun Bidan yang sedang login.
        $validated['nip_bidan'] = $bidan->nip;

        $imunisasi->update($validated);

        return redirect()
            ->route('bidan.imunisasi.index')
            ->with('success', 'Data imunisasi berhasil diperbarui.');
    }

    /**
     * Menghapus data imunisasi.
     */
    public function destroy(Request $request, $id)
    {
        $bidan = $this->getBidan($request);

        $imunisasi = $this->getImunisasiQuery($bidan->id_posyandu)
            ->findOrFail($id);

        $imunisasi->delete();

        return redirect()
            ->route('bidan.imunisasi.index')
            ->with('success', 'Data imunisasi berhasil dihapus.');
    }

    /**
     * Query imunisasi yang dibatasi berdasarkan Posyandu.
     */
    private function getImunisasiQuery($idPosyandu)
    {
        return Imunisasi::whereHas('anak', function ($q) use ($idPosyandu) {
            $q->where('id_posyandu', $idPosyandu);
        });
    }
}
