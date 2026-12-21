<?php

namespace App\Http\Controllers\Web\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Bidan;
use App\Models\JadwalPelayananBidan;
use App\Models\Posyandu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class JadwalPelayananBidanController extends Controller
{
    public function index(Request $request)
    {
        $query = Bidan::with('posyandu');

        if ($request->filled('id_posyandu')) {
            $query->whereHas('posyandu', function ($q) use ($request) {
                $q->where('posyandu.id_posyandu', $request->id_posyandu);
            });
        }
        $bidan = $query->orderBy('nama_bidan')->get();
        $jadwal = JadwalPelayananBidan::whereIn('nip_bidan', $bidan->pluck('nip'))->get()->groupBy('nip_bidan');
        $posyanduList = Posyandu::orderBy('nama_posyandu')->get();

        return view('superadmin.jadwal_pelayanan.index', compact('bidan', 'jadwal', 'posyanduList'));
    }

    public function edit(string $nip)
    {
        $bidan = Bidan::with('posyandu')
            ->where('nip', $nip)
            ->firstOrFail();
        $jadwal = JadwalPelayananBidan::where('nip_bidan', $nip)->get()->keyBy('hari');

        return view('superadmin.jadwal_pelayanan.form', compact('bidan', 'jadwal'));
    }

    public function update(Request $request, string $nip)
    {
        $bidan = Bidan::with('posyandu')
            ->where('nip', $nip)
            ->firstOrFail();
        abort_unless(
            $bidan->posyandu->isNotEmpty(),
            403,
            'Wilayah tugas Bidan belum ditentukan atau tidak valid.'
        );
        $data = $request->validate([
            'jadwal' => ['required', 'array', 'min:1'],
            'jadwal.*.hari' => ['required', 'integer', 'between:1,7'],
            'jadwal.*.jam_mulai' => ['required', 'date_format:H:i'],
            'jadwal.*.jam_selesai' => ['required', 'date_format:H:i'],
        ], [
            'jadwal.*.hari.required' => 'Pilih hari pelayanan.',
            'jadwal.*.hari.integer' => 'Pilih hari pelayanan.',
            'jadwal.*.hari.between' => 'Pilih hari pelayanan.',
            'jadwal.*.jam_mulai.required' => 'Jam mulai wajib diisi.',
            'jadwal.*.jam_selesai.required' => 'Jam selesai wajib diisi.',
        ]);

        $hariDipakai = [];
        foreach ($data['jadwal'] as $row) {
            $hari = (int) $row['hari'];
            if (in_array($hari, $hariDipakai, true)) {
                return back()
                    ->withErrors(['jadwal' => 'Jadwal pelayanan bertabrakan.'])
                    ->withInput();
            }
            $hariDipakai[] = $hari;

            if ($row['jam_selesai'] <= $row['jam_mulai']) {
                return back()
                    ->withErrors(['jadwal' => 'Jam selesai harus setelah jam mulai.'])
                    ->withInput();
            }
        }

        DB::transaction(function () use ($bidan, $data) {
            JadwalPelayananBidan::where('nip_bidan', $bidan->nip)->delete();

            foreach ($data['jadwal'] as $row) {
                JadwalPelayananBidan::create([
                    'nip_bidan' => $bidan->nip,
                    'hari' => (int) $row['hari'],
                    'jam_mulai' => $row['jam_mulai'],
                    'jam_selesai' => $row['jam_selesai'],
                ]);
            }
        });

        return redirect()->route('superadmin.jadwal-pelayanan.index')->with('success', 'Jadwal pelayanan Bidan berhasil diperbarui.');
    }
}
