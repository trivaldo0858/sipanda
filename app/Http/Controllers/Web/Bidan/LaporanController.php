<?php

namespace App\Http\Controllers\Web\Bidan;

use App\Http\Controllers\Controller;
use App\Models\Anak;
use App\Models\Imunisasi;
use App\Models\JadwalPosyandu;
use App\Models\Pemeriksaan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;

class LaporanController extends Controller
{
    private function getBidan(Request $request)
    {
        $pengguna = $request->user();

        abort_unless($pengguna && $pengguna->isBidan(), 403);

        $bidan = $pengguna->bidan;

        abort_unless(
            $bidan,
            403,
            'Profil Bidan belum terhubung dengan akun.'
        );

        return $bidan;
    }

    private function selectedPeriod(Request $request): array|RedirectResponse
    {
        if (!$request->hasAny(['tanggal_mulai', 'tanggal_akhir'])) {
            $now = now();

            return [
                $now->copy()->startOfMonth()->startOfDay(),
                $now->copy()->endOfMonth()->startOfDay(),
            ];
        }

        $validator = Validator::make($request->query(), [
            'tanggal_mulai' => ['required', 'date_format:Y-m-d'],
            'tanggal_akhir' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:tanggal_mulai',
            ],
        ], [
            'tanggal_mulai.required' => 'Tanggal mulai wajib dipilih.',
            'tanggal_akhir.required' => 'Tanggal akhir wajib dipilih.',
            'tanggal_akhir.after_or_equal' => 'Tanggal akhir harus sama dengan atau setelah tanggal mulai.',
        ]);

        if ($validator->fails()) {
            return redirect()
                ->route('bidan.laporan.index')
                ->withErrors($validator)
                ->withInput();
        }

        $validated = $validator->validated();

        return [
            Carbon::createFromFormat('!Y-m-d', $validated['tanggal_mulai']),
            Carbon::createFromFormat('!Y-m-d', $validated['tanggal_akhir']),
        ];
    }

    private function getCakupan(Request $request, array $posyanduIds): array|RedirectResponse
    {
        $selectedId = $request->query('posyandu_id');

        if ($selectedId === null || $selectedId === '') {
            return $posyanduIds;
        }

        if (!in_array((string) $selectedId, array_map('strval', $posyanduIds), true)) {
            return redirect()
                ->route('bidan.laporan.index')
                ->withErrors([
                    'posyandu_id' => 'Posyandu yang dipilih tidak termasuk wilayah binaan Anda.',
                ]);
        }

        return [(int) $selectedId];
    }

    public function index(Request $request)
    {
        $bidan = $this->getBidan($request);

        $posyandu = $bidan->posyandu()
            ->orderBy('nama_posyandu')
            ->get(['id_posyandu', 'nama_posyandu']);

        $posyanduIds = $posyandu->pluck('id_posyandu')->all();

        $period = $this->selectedPeriod($request);

        if ($period instanceof RedirectResponse) {
            return $period;
        }

        [$periodeAwal, $periodeAkhir] = $period;

        $cakupan = $this->getCakupan($request, $posyanduIds);

        if ($cakupan instanceof RedirectResponse) {
            return $cakupan;
        }

        $tanggalAwal = $periodeAwal->toDateString();
        $tanggalAkhir = $periodeAkhir->toDateString();

        $pemeriksaan = Pemeriksaan::with(['anak', 'posyandu'])
            ->whereIn('id_posyandu', $cakupan)
            ->whereBetween('tgl_periksa', [$tanggalAwal, $tanggalAkhir])
            ->orderBy('tgl_periksa')
            ->orderBy('id_periksa')
            ->get();

        $imunisasi = Imunisasi::with(['anak.posyandu', 'jenisVaksin'])
            ->whereBetween('tgl_pemberian', [$tanggalAwal, $tanggalAkhir])
            ->whereHas('anak', fn($query) => $query->whereIn('id_posyandu', $cakupan))
            ->orderBy('tgl_pemberian')
            ->orderBy('id_imunisasi')
            ->get();

        $jadwal = JadwalPosyandu::with('posyandu')
            ->whereIn('id_posyandu', $cakupan)
            ->whereBetween('tgl_kegiatan', [$tanggalAwal, $tanggalAkhir])
            ->orderBy('tgl_kegiatan')
            ->orderBy('id_jadwal')
            ->get();

        $ringkasan = [
            'balita_terdaftar' => Anak::whereIn('id_posyandu', $cakupan)->count(),
            'pemeriksaan' => $pemeriksaan->count(),
            'balita_diperiksa' => $pemeriksaan->pluck('nik_anak')->unique()->count(),
            'imunisasi' => $imunisasi->count(),
            'jadwal' => $jadwal->count(),
        ];

        $namaCakupan = count($cakupan) === count($posyanduIds)
            ? 'Semua Posyandu Binaan'
            : ($posyandu->firstWhere('id_posyandu', $cakupan[0] ?? null)?->nama_posyandu ?? 'Posyandu');

        $idPosyanduTerpilih = count($cakupan) === count($posyanduIds)
            ? ''
            : ($cakupan[0] ?? '');

        return view('bidan.laporan.index', compact(
            'posyandu',
            'idPosyanduTerpilih',
            'namaCakupan',
            'periodeAwal',
            'periodeAkhir',
            'pemeriksaan',
            'imunisasi',
            'jadwal',
            'ringkasan'
        ));
    }
}