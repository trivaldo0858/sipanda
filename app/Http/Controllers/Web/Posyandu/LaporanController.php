<?php

namespace App\Http\Controllers\Web\Posyandu;

use App\Exports\LaporanBulananExport;
use App\Http\Controllers\Controller;
use App\Models\Anak;
use App\Models\Imunisasi;
use App\Models\JadwalPosyandu;
use App\Models\Pemeriksaan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;

class LaporanController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        abort_unless($user->id_posyandu, 403, 'Akun belum terhubung dengan Posyandu.');

        $period = $this->selectedPeriod($request);
        if ($period instanceof RedirectResponse) {
            return $period;
        }
        [$periodeAwal, $periodeAkhir] = $period;

        $pemeriksaan = Pemeriksaan::with('anak')
            ->where('id_posyandu', $user->id_posyandu)
            ->whereBetween('tgl_periksa', [$periodeAwal->toDateString(), $periodeAkhir->toDateString()])
            ->orderBy('tgl_periksa')
            ->orderBy('id_periksa')
            ->get();

        $imunisasi = Imunisasi::with(['anak', 'jenisVaksin'])
            ->whereBetween('tgl_pemberian', [$periodeAwal->toDateString(), $periodeAkhir->toDateString()])
            ->whereHas('anak', fn ($query) => $query->where('id_posyandu', $user->id_posyandu))
            ->orderBy('tgl_pemberian')
            ->orderBy('id_imunisasi')
            ->get();

        $jadwal = JadwalPosyandu::where('id_posyandu', $user->id_posyandu)
            ->whereBetween('tgl_kegiatan', [$periodeAwal->toDateString(), $periodeAkhir->toDateString()])
            ->orderBy('tgl_kegiatan')
            ->orderBy('id_jadwal')
            ->get();

        $ringkasan = [
            'balita_terdaftar' => Anak::where('id_posyandu', $user->id_posyandu)->count(),
            'pemeriksaan' => $pemeriksaan->count(),
            'balita_diperiksa' => $pemeriksaan->pluck('nik_anak')->unique()->count(),
            'imunisasi' => $imunisasi->count(),
            'jadwal' => $jadwal->count(),
        ];
        $unitName = $user->posyandu?->nama_posyandu ?? 'Posyandu';

        return view('posyandu.laporan.index', compact(
            'imunisasi',
            'jadwal',
            'periodeAwal',
            'periodeAkhir',
            'pemeriksaan',
            'ringkasan',
            'unitName'
        ));
    }

    public function exportExcel(Request $request)
    {
        $user = Auth::user();
        abort_unless($user->id_posyandu, 403, 'Akun belum terhubung dengan Posyandu.');

        $period = $this->selectedPeriod($request);
        if ($period instanceof RedirectResponse) {
            return $period;
        }
        [$periodeAwal, $periodeAkhir] = $period;
        $unitName = $user->posyandu?->nama_posyandu ?? 'Posyandu';

        return Excel::download(
            new LaporanBulananExport($user->id_posyandu, $periodeAwal, $periodeAkhir, $unitName),
            'laporan-posyandu-'.$periodeAwal->format('Y-m-d').'-'.$periodeAkhir->format('Y-m-d').'.xlsx'
        );
    }

    /**
     * Resolve the requested date range, defaulting to the current month.
     *
     * @return array{Carbon, Carbon}
     */
    private function selectedPeriod(Request $request): array|RedirectResponse
    {
        if (! $request->hasAny(['tanggal_mulai', 'tanggal_akhir'])) {
            $now = now();

            return [
                $now->copy()->startOfMonth()->startOfDay(),
                $now->copy()->endOfMonth()->startOfDay(),
            ];
        }

        $validator = Validator::make($request->query(), [
            'tanggal_mulai' => ['required', 'date_format:Y-m-d'],
            'tanggal_akhir' => ['required', 'date_format:Y-m-d', 'after_or_equal:tanggal_mulai'],
        ], [
            'tanggal_mulai.required' => 'Tanggal mulai wajib dipilih.',
            'tanggal_akhir.required' => 'Tanggal akhir wajib dipilih.',
            'tanggal_akhir.after_or_equal' => 'Tanggal akhir harus sama dengan atau setelah tanggal mulai.',
        ]);

        if ($validator->fails()) {
            return redirect()
                ->route('posyandu.laporan.index')
                ->withErrors($validator);
        }

        $validated = $validator->validated();

        return [
            Carbon::createFromFormat('!Y-m-d', $validated['tanggal_mulai']),
            Carbon::createFromFormat('!Y-m-d', $validated['tanggal_akhir']),
        ];
    }
}
