<?php

namespace App\Http\Controllers\Web\OrangTua;

use App\Http\Controllers\Controller;
use App\Models\Anak;
use App\Models\Imunisasi;
use App\Models\JadwalImunisasi;
use App\Models\Pemeriksaan;
use App\Services\AnthropometricService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use RuntimeException;

class PerkembanganController extends Controller
{
    public function index(Request $request)
    {
        $nikSession = $request->session()->get('orang_tua_nik_anak');

        if (! $nikSession) {
            return redirect()->route('login')->withErrors([
                'login' => 'Silakan login terlebih dahulu.',
            ]);
        }

        $anakLogin = Anak::query()
            ->where('nik_anak', $nikSession)
            ->first();

        if (! $anakLogin) {
            $request->session()->forget('orang_tua_nik_anak');

            return redirect()->route('login')->withErrors([
                'login' => 'Data anak tidak ditemukan. Silakan login kembali.',
            ]);
        }

        $anakLogin->load('posyandu');
        $idUserOrangTua = $anakLogin->getAttribute('id_user');
        $nikOrangTua = $anakLogin->getAttribute('nik_orang_tua');

        if ($idUserOrangTua !== null) {
            $anakList = Anak::query()
                ->with('posyandu')
                ->where('id_user', $idUserOrangTua)
                ->orderBy('nama_anak')
                ->get();
        } elseif ($nikOrangTua !== null) {
            $anakList = Anak::query()
                ->with('posyandu')
                ->where('nik_orang_tua', $nikOrangTua)
                ->orderBy('nama_anak')
                ->get();
        } else {
            $anakList = collect([$anakLogin]);
        }

        $selectedNik = $request->validate([
            'nik_anak' => ['sometimes', 'string', 'max:32'],
        ])['nik_anak'] ?? $nikSession;

        $anak = $anakList->firstWhere('nik_anak', $selectedNik);
        abort_unless($anak, 404);

        $riwayatAsc = Pemeriksaan::query()
            ->with(['bidan', 'posyandu'])
            ->where('nik_anak', $anak->nik_anak)
            ->orderBy('tgl_periksa')
            ->orderBy('id_periksa')
            ->get();
        $riwayatDesc = $riwayatAsc->sort(function (Pemeriksaan $left, Pemeriksaan $right) {
            $leftDate = $left->tgl_periksa?->format('Y-m-d') ?? '';
            $rightDate = $right->tgl_periksa?->format('Y-m-d') ?? '';

            return [$rightDate, (int) $right->id_periksa]
                <=> [$leftDate, (int) $left->id_periksa];
        })->values();
        $pemeriksaanTerakhir = $riwayatAsc->last();

        $umurSaatIni = $anak->tgl_lahir
            ? Carbon::parse($anak->tgl_lahir)->diff(now())
            : null;
        $usiaAnak = $umurSaatIni
            ? "{$umurSaatIni->y} tahun {$umurSaatIni->m} bulan"
            : 'Belum tersedia';

        $statusGiziPeriksa = $this->statusGiziPerPemeriksaan($anak, $riwayatAsc);
        $statusGiziTerbaru = $pemeriksaanTerakhir
            ? ($statusGiziPeriksa[$pemeriksaanTerakhir->id_periksa] ?? 'Belum tersedia')
            : 'Belum tersedia';

        $chartRows = $riwayatAsc->map(function (Pemeriksaan $pemeriksaan) use ($anak) {
            $umurBulan = null;
            if ($anak->tgl_lahir && $pemeriksaan->tgl_periksa) {
                $interval = Carbon::parse($anak->tgl_lahir)->diff(
                    Carbon::parse($pemeriksaan->tgl_periksa)
                );
                $umurBulan = ($interval->y * 12) + $interval->m;
            }

            return [
                'label' => $pemeriksaan->tgl_periksa?->format('d/m/Y') ?? 'Tanggal tidak tersedia',
                'usia' => $umurBulan !== null ? "{$umurBulan} bln" : '—',
                'berat' => $pemeriksaan->berat_badan,
                'tinggi' => $pemeriksaan->tinggi_badan,
                'lingkarKepala' => $pemeriksaan->lingkar_kepala,
            ];
        });

        $chartData = [
            'labels' => $chartRows->pluck('label')->all(),
            'usia' => $chartRows->pluck('usia')->all(),
            'berat' => $chartRows->pluck('berat')->all(),
            'tinggi' => $chartRows->pluck('tinggi')->all(),
            'lingkarKepala' => $chartRows->pluck('lingkarKepala')->all(),
        ];
        $usiaPemeriksaan = $riwayatAsc->mapWithKeys(function (Pemeriksaan $pemeriksaan) use ($anak) {
            if (! $anak->tgl_lahir || ! $pemeriksaan->tgl_periksa) {
                return [$pemeriksaan->id_periksa => null];
            }

            $interval = Carbon::parse($anak->tgl_lahir)->diff(
                Carbon::parse($pemeriksaan->tgl_periksa)
            );

            return [$pemeriksaan->id_periksa => ($interval->y * 12) + $interval->m];
        });

        $imunisasiTercatat = Imunisasi::query()
            ->with(['jenisVaksin', 'bidan'])
            ->where('nik_anak', $anak->nik_anak)
            ->orderBy('tgl_pemberian')
            ->orderBy('id_imunisasi')
            ->get();
        $imunisasiTerjadwal = $this->jadwalImunisasi($anak, $imunisasiTercatat);
        $riwayatImunisasi = $imunisasiTercatat
            ->map(fn (Imunisasi $imunisasi) => [
                'nama_vaksin' => $imunisasi->jenisVaksin?->nama_vaksin ?? 'Jenis vaksin tidak tersedia',
                'tanggal' => $imunisasi->tgl_pemberian,
                'dosis' => $imunisasi->urutan_dosis,
                'status' => 'Sudah diberikan',
                'status_selesai' => true,
                'keterangan' => $imunisasi->bidan?->nama_bidan
                    ?: ($anak->posyandu?->nama_posyandu ?? 'Keterangan petugas tidak tersedia'),
            ])
            ->concat($imunisasiTerjadwal)
            ->sortBy(fn (array $item) => $item['tanggal']?->timestamp ?? PHP_INT_MAX)
            ->values();

        return view('orang_tua.perkembangan.index', compact(
            'anak',
            'anakList',
            'usiaAnak',
            'pemeriksaanTerakhir',
            'riwayatAsc',
            'riwayatDesc',
            'usiaPemeriksaan',
            'statusGiziTerbaru',
            'statusGiziPeriksa',
            'chartData',
            'riwayatImunisasi'
        ));
    }

    private function statusGiziPerPemeriksaan(Anak $anak, Collection $pemeriksaan): array
    {
        $statuses = [];
        $service = app(AnthropometricService::class);

        foreach ($pemeriksaan as $item) {
            try {
                $analysis = $service->analyzeAll($anak, $item);
                $indicators = $analysis['indikator'] ?? [];
                $status = [];

                foreach ([
                    'BB_PB_TB' => 'BB/PB-TB',
                    'TB_U' => 'TB/U',
                ] as $key => $label) {
                    if (
                        ($indicators[$key]['tersedia'] ?? false) === true
                        && is_string($indicators[$key]['kategori'] ?? null)
                    ) {
                        $status[] = $label.': '.$indicators[$key]['kategori'];
                    }
                }

                $statuses[$item->id_periksa] = $status
                    ? implode(' · ', $status)
                    : 'Belum tersedia';
            } catch (InvalidArgumentException|RuntimeException $exception) {
                report($exception);
                $statuses[$item->id_periksa] = 'Belum tersedia';
            }
        }

        return $statuses;
    }

    private function jadwalImunisasi(Anak $anak, Collection $imunisasiTercatat): Collection
    {
        $tanggalLahir = $anak->tgl_lahir
            ? Carbon::parse($anak->tgl_lahir)
            : null;

        if (! $tanggalLahir) {
            return collect();
        }

        $dosisTercatat = $imunisasiTercatat
            ->filter(fn (Imunisasi $item) => $item->urutan_dosis !== null)
            ->map(fn (Imunisasi $item) => $item->id_vaksin.':'.$item->urutan_dosis)
            ->flip();
        $hariIni = Carbon::today();

        return JadwalImunisasi::query()
            ->with('jenisVaksin')
            ->orderByRaw('COALESCE(usia_hari, 0) + COALESCE(usia_bulan, 0) * 30')
            ->get()
            ->map(function (JadwalImunisasi $jadwal) use ($tanggalLahir, $dosisTercatat, $hariIni, $anak) {
                if ($jadwal->usia_hari !== null) {
                    $tanggalJadwal = $tanggalLahir->copy()->addDays($jadwal->usia_hari);
                } elseif ($jadwal->usia_bulan !== null) {
                    $tanggalJadwal = $tanggalLahir->copy()->addMonthsNoOverflow($jadwal->usia_bulan);
                } else {
                    return null;
                }

                $doseKey = $jadwal->id_vaksin.':'.$jadwal->urutan_dosis;
                if ($dosisTercatat->has($doseKey)) {
                    return null;
                }

                $status = $tanggalJadwal->isBefore($hariIni)
                    ? 'Perlu tindak lanjut'
                    : ($tanggalJadwal->isSameDay($hariIni) ? 'Jadwal hari ini' : 'Terjadwal');

                return [
                    'nama_vaksin' => $jadwal->jenisVaksin?->nama_vaksin ?? 'Jenis vaksin tidak tersedia',
                    'tanggal' => $tanggalJadwal,
                    'dosis' => $jadwal->urutan_dosis,
                    'status' => $status,
                    'status_selesai' => false,
                    'keterangan' => $jadwal->catatan ?: ($anak->posyandu?->nama_posyandu ?? 'Jadwal imunisasi'),
                ];
            })
            ->filter()
            ->values();
    }
}
