<?php

namespace App\Http\Controllers\Web\Posyandu;

use App\Exports\LaporanBulananExport;
use App\Http\Controllers\Controller;
use App\Models\Anak;
use App\Models\Imunisasi;
use App\Models\JadwalPosyandu;
use App\Models\Pemeriksaan;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;

class LaporanController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        abort_unless($user->id_posyandu, 403, 'Akun belum terhubung dengan Posyandu.');

        $month = $this->selectedMonth($request);
        $monthStart = $month->copy()->startOfMonth();
        $monthEnd = $month->copy()->endOfMonth();

        $pemeriksaan = Pemeriksaan::with('anak')
            ->where('id_posyandu', $user->id_posyandu)
            ->whereBetween('tgl_periksa', [$monthStart, $monthEnd])
            ->orderBy('tgl_periksa')
            ->orderBy('id_periksa')
            ->get();

        $imunisasi = Imunisasi::with(['anak', 'jenisVaksin'])
            ->whereBetween('tgl_pemberian', [$monthStart, $monthEnd])
            ->whereHas('anak', fn ($query) => $query->where('id_posyandu', $user->id_posyandu))
            ->orderBy('tgl_pemberian')
            ->orderBy('id_imunisasi')
            ->get();

        $jadwal = JadwalPosyandu::where('id_posyandu', $user->id_posyandu)
            ->whereBetween('tgl_kegiatan', [$monthStart, $monthEnd])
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
            'month',
            'pemeriksaan',
            'ringkasan',
            'unitName'
        ));
    }

    public function exportExcel(Request $request)
    {
        $user = Auth::user();
        abort_unless($user->id_posyandu, 403, 'Akun belum terhubung dengan Posyandu.');

        $month = $this->selectedMonth($request);
        $monthStart = $month->copy()->startOfMonth();
        $monthEnd = $month->copy()->endOfMonth();
        $unitName = $user->posyandu?->nama_posyandu ?? 'Posyandu';

        return Excel::download(
            new LaporanBulananExport($user->id_posyandu, $monthStart, $monthEnd, $unitName),
            'laporan-posyandu-'.$month->format('Y-m').'.xlsx'
        );
    }

    private function selectedMonth(Request $request): Carbon
    {
        $value = $request->query('bulan', now()->format('Y-m'));
        abort_unless(
            is_string($value) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $value),
            404
        );

        return Carbon::createFromFormat('!Y-m', $value);
    }
}
