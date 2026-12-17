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

        abort_unless(
            $pengguna && $pengguna->isBidan(),
            403
        );

        $bidan = $pengguna->bidan;

        abort_unless(
            $bidan,
            403,
            'Profil Bidan belum terhubung dengan akun.'
        );

        return $bidan;
    }

    /**
     * Daftar imunisasi pada Posyandu tempat Bidan bertugas.
     */
    public function index(Request $request)
    {
        $bidan = $this->getBidan($request);
        $idPosyandu = $bidan->posyandu()->pluck('posyandu.id_posyandu');

        $query = Imunisasi::with([
            'anak',
            'jenisVaksin',
        ])->whereHas('anak', function ($q) use ($idPosyandu) {
            $q->whereIn('id_posyandu', $idPosyandu);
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
            fn($q) => $q->whereIn('id_posyandu', $idPosyandu)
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

        $posyandu = $bidan->posyandu()
            ->orderBy('nama_posyandu')
            ->get();

        $anak = collect();

        $jenisVaksin = JenisVaksin::orderBy('nama_vaksin')->get();

        return view('bidan.imunisasi.create', compact(
            'posyandu',
            'anak',
            'jenisVaksin'
        ));
    }
    public function getAnakByPosyandu(Request $request, $idPosyandu)
    {
        $bidan = $this->getBidan($request);

        $posyanduValid = $bidan->posyandu()
            ->where('posyandu.id_posyandu', $idPosyandu)
            ->exists();

        abort_unless($posyanduValid, 403, 'Posyandu tidak termasuk wilayah tugas Anda.');

        $anak = Anak::where('id_posyandu', $idPosyandu)
            ->orderBy('nama_anak')
            ->get(['nik_anak', 'nama_anak']);

        return response()->json($anak);
    }
    /**
     * Menyimpan data imunisasi.
     */
    /**
     * Menyimpan data imunisasi.
     */
    public function store(Request $request)
    {
        $bidan = $this->getBidan($request);

        $idPosyanduBinaan = $bidan->posyandu()
            ->pluck('id_posyandu')
            ->all();

        $validated = $request->validate([
            'id_posyandu' => [
                'required',
                'integer',
                Rule::in($idPosyanduBinaan),
            ],
            'nik_anak' => [
                'required',
                Rule::exists('anak', 'nik_anak')
                    ->where('id_posyandu', $request->input('id_posyandu')),
            ],
            'id_vaksin' => [
                'required',
                'exists:jenis_vaksin,id_vaksin',
            ],
            'urutan_dosis' => 'nullable|integer|min:1|max:255',
            'tgl_pemberian' => 'required|date|before_or_equal:today',
        ], [
            'id_posyandu.required' => 'Posyandu wajib dipilih.',
            'id_posyandu.in' => 'Posyandu tidak termasuk wilayah tugas Anda.',
            'nik_anak.required' => 'Anak wajib dipilih.',
            'nik_anak.exists' => 'Anak tidak terdaftar pada Posyandu yang dipilih.',
            'id_vaksin.required' => 'Jenis vaksin wajib dipilih.',
            'id_vaksin.exists' => 'Jenis vaksin tidak valid.',
            'urutan_dosis.integer' => 'Urutan dosis harus berupa angka.',
            'tgl_pemberian.required' => 'Tanggal pemberian wajib diisi.',
            'tgl_pemberian.before_or_equal' => 'Tanggal pemberian tidak boleh melebihi hari ini.',
        ]);

        unset($validated['id_posyandu']);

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
        $idPosyandu = $bidan->posyandu()->pluck('posyandu.id_posyandu');

        $imunisasi = $this->getImunisasiQuery($idPosyandu)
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
        $idPosyandu = $bidan->posyandu()->pluck('posyandu.id_posyandu');

        $imunisasi = $this->getImunisasiQuery($idPosyandu)
            ->findOrFail($id);

        $anak = Anak::whereIn('id_posyandu', $idPosyandu)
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
        $idPosyandu = $bidan->posyandu()->pluck('posyandu.id_posyandu');

        $imunisasi = $this->getImunisasiQuery($idPosyandu)
            ->findOrFail($id);

        $validated = $request->validate([
            'nik_anak' => [
                'required',
                Rule::exists('anak', 'nik_anak')
                    ->whereIn('id_posyandu', $idPosyandu),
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
        $idPosyandu = $bidan->posyandu()->pluck('posyandu.id_posyandu');

        $imunisasi = $this->getImunisasiQuery($idPosyandu)
            ->findOrFail($id);

        $imunisasi->delete();

        return redirect()
            ->route('bidan.imunisasi.index')
            ->with('success', 'Data imunisasi berhasil dihapus.');
    }

    /**
     * Query imunisasi yang dibatasi berdasarkan Posyandu binaan Bidan.
     */
    private function getImunisasiQuery($idPosyandu)
    {
        return Imunisasi::whereHas('anak', function ($q) use ($idPosyandu) {
            $q->whereIn('id_posyandu', $idPosyandu);
        });
    }
}
