<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Anak;
use App\Models\Imunisasi;
use App\Models\JadwalImunisasi;
use App\Models\JadwalPosyandu;
use App\Models\Pemeriksaan;
use App\Services\PredictionService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{


    public function index(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
            ], 401);
        }

        // Akun Anak dikenali sebagai OrangTua.
        if ($user instanceof Anak) {
            return $this->dashboardOrangTua($user);
        }

        return match ($user->role) {
            'SuperAdmin' => $this->dashboardSuperAdmin(),
            'Posyandu' => $this->dashboardPosyandu($user),
            'Bidan' => $this->dashboardBidan($user),
            default => response()->json([
                'success' => false,
                'message' => 'Role tidak dikenal.',
            ], 403),
        };
    }

    // ── Dashboard SuperAdmin ────────────────────────────────────────
    private function dashboardSuperAdmin()
    {
        $totalAnak = Anak::count();

        return response()->json([
            'success' => true,
            'data' => [
                'role' => 'SuperAdmin',
                'total_anak' => $totalAnak,
            ],
        ]);
    }

    // ── Dashboard Posyandu ───────────────────────────────────────────────
    private function dashboardPosyandu($user)
    {
        $idPosyandu = $user->getPosyanduAktifId();

        if (!$idPosyandu) {
            abort(403, 'Akun Posyandu belum memiliki Posyandu aktif.');
        }

        // Hitung balita unik berdasarkan pemeriksaan di posyandu ini
        $totalAnak = Pemeriksaan::where('id_posyandu', $idPosyandu)
            ->distinct('nik_anak')
            ->count('nik_anak');

        $pemeriksaanBulanIni = Pemeriksaan::where('id_posyandu', $idPosyandu)
            ->whereMonth('tgl_periksa', now()->month)
            ->whereYear('tgl_periksa', now()->year)
            ->count();

        $jadwalTerdekat = JadwalPosyandu::where('id_posyandu', $idPosyandu)
            ->where('tgl_kegiatan', '>=', today())
            ->orderBy('tgl_kegiatan')
            ->first();

        $aktivitasTerbaru = Pemeriksaan::where('id_posyandu', $idPosyandu)
            ->with(['anak'])
            ->orderBy('tgl_periksa', 'desc')
            ->take(5)
            ->get()
            ->map(fn($p) => [
                'nik_anak' => $p->nik_anak,
                'nama_anak' => $p->anak->nama_anak ?? '-',
                'tgl_periksa' => $p->tgl_periksa->format('Y-m-d H:i:s'),
                'berat_badan' => $p->berat_badan,
                'tinggi_badan' => $p->tinggi_badan,
            ]);

        return response()->json([
            'success' => true,
            'data' => [
                'role' => 'Posyandu',
                'nama_posyandu' => $user->posyandu?->nama_posyandu,
                'total_balita' => $totalAnak,
                'pemeriksaan_bulan_ini' => $pemeriksaanBulanIni,
                'jadwal_terdekat' => $jadwalTerdekat ? [
                    'id_jadwal' => $jadwalTerdekat->id_jadwal,
                    'tgl_kegiatan' => $jadwalTerdekat->tgl_kegiatan->format('Y-m-d'),
                    'lokasi' => $jadwalTerdekat->lokasi,
                    'agenda' => $jadwalTerdekat->agenda,
                ] : null,
                'aktivitas_terbaru' => $aktivitasTerbaru,
            ],
        ]);
    }

    // ── Dashboard Bidan ───────────────────────────────────────────────
    private function dashboardBidan($user)
    {
        $bidan = $user->bidan;

        abort_unless($bidan, 403, 'Profil Bidan belum terhubung dengan akun.');

        // Bidan bisa memiliki beberapa Posyandu binaan (web: semua binaan).
        // Jangan bergantung pada "posyandu aktif" akun, karena penugasan Bidan
        // ada pada relasi posyandu->id_bidan.
        $idPosyanduBinaan = $bidan->posyandu()->pluck('id_posyandu');

        $idPosyandu = $user->getPosyanduAktifId()
            ?? $idPosyanduBinaan->first();

        if ($idPosyanduBinaan->isEmpty() && !$idPosyandu) {
            abort(403, 'Akun Bidan belum memiliki Posyandu binaan.');
        }

        if ($idPosyanduBinaan->isEmpty() && $idPosyandu) {
            $idPosyanduBinaan = collect([$idPosyandu]);
        }

        $nip = $bidan->nip;

        // Ringkasan bulan ini (berdasarkan Posyandu aktif/pertama binaan).
        $totalAnak = Pemeriksaan::where('id_posyandu', $idPosyandu)
            ->distinct('nik_anak')
            ->count('nik_anak');

        $totalPemeriksaan = Pemeriksaan::where('id_posyandu', $idPosyandu)
            ->whereMonth('tgl_periksa', now()->month)
            ->whereYear('tgl_periksa', now()->year)
            ->count();

        $totalImunisasi = $nip
            ? Imunisasi::where('nip_bidan', $nip)
                ->whereMonth('tgl_pemberian', now()->month)
                ->whereYear('tgl_pemberian', now()->year)
                ->count()
            : 0;
        $balitaPerluImunisasi = $idPosyandu
            ? $this->hitungAnakPerluImunisasi((int) $idPosyandu)
            : 0;
        $jadwalTerdekat = $idPosyandu
            ? JadwalPosyandu::where('id_posyandu', $idPosyandu)
                ->where('tgl_kegiatan', '>=', today())
                ->orderBy('tgl_kegiatan')
                ->first()
            : null;

        $aktivitasImunisasi = $nip
            ? Imunisasi::where('nip_bidan', $nip)
                ->with(['anak:nik_anak,nama_anak', 'jenisVaksin:id_vaksin,nama_vaksin'])
                ->orderBy('tgl_pemberian', 'desc')
                ->take(5)
                ->get()
                ->map(fn($i) => [
                    'nik_anak' => $i->nik_anak,
                    'nama_anak' => $i->anak?->nama_anak ?? '-',
                    'nama_vaksin' => $i->jenisVaksin?->nama_vaksin ?? '-',
                    'tgl_pemberian' => $i->tgl_pemberian->format('Y-m-d H:i:s'),
                ])
            : [];

        // ── Ringkasan seluruh Posyandu binaan (selaras web Bidan) ─────

        $totalPosyanduBinaan = $idPosyanduBinaan->count();
        $totalAnakBinaan = Anak::whereIn('id_posyandu', $idPosyanduBinaan)
            ->count();
        $totalPemeriksaanBinaan = Pemeriksaan::whereIn(
            'id_posyandu',
            $idPosyanduBinaan
        )->count();
        $totalImunisasiBinaan = Imunisasi::whereHas(
            'anak',
            fn($query) => $query->whereIn('id_posyandu', $idPosyanduBinaan)
        )->count();

        // Kolom status_validasi tidak ada pada tabel pemeriksaan di skema ini.
        $pemeriksaanMenungguValidasi = 0;

        // Gabungan aktivitas pemeriksaan & imunisasi terbaru.
        $aktivitasPemeriksaan = Pemeriksaan::with(['anak', 'posyandu'])
            ->whereIn('id_posyandu', $idPosyanduBinaan)
            ->get()
            ->map(fn($pemeriksaan) => [
                'jenis' => 'Pemeriksaan',
                'nik_anak' => $pemeriksaan->nik_anak,
                'nama_anak' => $pemeriksaan->anak?->nama_anak ?? '-',
                'keterangan' => 'Pemeriksaan kesehatan',
                'lokasi' => $pemeriksaan->posyandu?->nama_posyandu ?? '-',
                'tanggal' => optional($pemeriksaan->tgl_periksa)
                    ->toIso8601String(),
            ]);

        $aktivitasImunisasiBinaan = Imunisasi::with([
            'anak.posyandu',
            'jenisVaksin',
        ])
            ->whereHas(
                'anak',
                fn($query) => $query->whereIn('id_posyandu', $idPosyanduBinaan)
            )
            ->get()
            ->map(fn($imunisasi) => [
                'jenis' => 'Imunisasi',
                'nik_anak' => $imunisasi->nik_anak,
                'nama_anak' => $imunisasi->anak?->nama_anak ?? '-',
                'keterangan' => ($imunisasi->jenisVaksin?->nama_vaksin
                    ?? 'Imunisasi')
                    . ($imunisasi->urutan_dosis
                        ? ' - Dosis ' . $imunisasi->urutan_dosis
                        : ''),
                'lokasi' => $imunisasi->anak?->posyandu?->nama_posyandu ?? '-',
                'tanggal' => optional($imunisasi->tgl_pemberian)
                    ->toIso8601String(),
            ]);

        $aktivitasTerbaru = $aktivitasPemeriksaan
            ->concat($aktivitasImunisasiBinaan)
            ->sortByDesc('tanggal')
            ->take(5)
            ->values();

        return response()->json([
            'success' => true,
            'data' => [
                'role' => 'Bidan',
                'nama_posyandu' => $user->posyandu?->nama_posyandu,
                'profil_bidan' => $user->bidan ? [
                    'nip' => $user->bidan->nip,
                    'nama_bidan' => $user->bidan->nama_bidan,
                ] : null,
                'total_anak' => $totalAnak,
                'total_pemeriksaan_bulan' => $totalPemeriksaan,
                'balita_perlu_imunisasi' => $balitaPerluImunisasi,
                'imunisasi_bulan_ini' => $totalImunisasi,
                'pemeriksaan_menunggu_validasi' => $pemeriksaanMenungguValidasi,
                'jadwal_terdekat' => $jadwalTerdekat ? [
                    'id_jadwal' => $jadwalTerdekat->id_jadwal,
                    'tgl_kegiatan' => $jadwalTerdekat->tgl_kegiatan->format('Y-m-d'),
                    'lokasi' => $jadwalTerdekat->lokasi,
                ] : null,
                'aktivitas_imunisasi' => $aktivitasImunisasi,
                // Ringkasan seluruh Posyandu binaan.
                'total_posyandu' => $totalPosyanduBinaan,
                'total_anak_binaan' => $totalAnakBinaan,
                'total_pemeriksaan_binaan' => $totalPemeriksaanBinaan,
                'total_imunisasi_binaan' => $totalImunisasiBinaan,
                'aktivitas_terbaru' => $aktivitasTerbaru,
            ],
        ]);
    }



    /**
     * Menghitung anak yang memiliki imunisasi jatuh tempo
     * atau terlewat berdasarkan jadwal dan riwayat imunisasi.
     */
    private function hitungAnakPerluImunisasi(int $idPosyandu): int
    {
        $anakList = Anak::where('id_posyandu', $idPosyandu)->get();

        if ($anakList->isEmpty()) {
            return 0;
        }

        $jadwalAcuan = JadwalImunisasi::all();

        $riwayatPerAnak = Imunisasi::whereIn(
            'nik_anak',
            $anakList->pluck('nik_anak')
        )->get()->groupBy('nik_anak');

        $hariIni = Carbon::today();
        $totalAnakPerluImunisasi = 0;

        foreach ($anakList as $anak) {
            $tanggalLahir = Carbon::parse($anak->tgl_lahir);
            $riwayatAnak = $riwayatPerAnak->get(
                $anak->nik_anak,
                collect()
            );

            foreach ($jadwalAcuan as $jadwal) {
                if ($jadwal->usia_hari !== null) {
                    $tanggalJadwal = $tanggalLahir
                        ->copy()
                        ->addDays((int) $jadwal->usia_hari);
                } elseif ($jadwal->usia_bulan !== null) {
                    $tanggalJadwal = $tanggalLahir
                        ->copy()
                        ->addMonthsNoOverflow((int) $jadwal->usia_bulan);
                } else {
                    continue;
                }

                // Abaikan jadwal yang belum jatuh tempo.
                if ($tanggalJadwal->gt($hariIni)) {
                    continue;
                }

                $idVaksin = (int) $jadwal->id_vaksin;
                $dosis = (int) $jadwal->urutan_dosis;

                $sudahDiberikan = $riwayatAnak->contains(
                    fn($riwayat) =>
                        $riwayat->urutan_dosis !== null
                        && (int) $riwayat->id_vaksin === $idVaksin
                        && (int) $riwayat->urutan_dosis === $dosis
                );

                $perluVerifikasi = $riwayatAnak->contains(
                    fn($riwayat) =>
                        $riwayat->urutan_dosis === null
                        && (int) $riwayat->id_vaksin === $idVaksin
                );

                if (!$sudahDiberikan && !$perluVerifikasi) {
                    $totalAnakPerluImunisasi++;
                    break;
                }
            }
        }

        return $totalAnakPerluImunisasi;
    }

    // ── Dashboard Orang Tua ───────────────────────────────────────────

    private function dashboardOrangTua(Anak $anak)
    {
        // Ambil pemeriksaan terakhir milik anak yang sedang login.
        $anak->load([
            'pemeriksaan' => fn($q) => $q
                ->latest('tgl_periksa')
                ->take(1),
        ]);

        // Pertahankan struktur collection agar helper kalender tetap digunakan.
        $anakModels = collect([$anak]);

        $anakList = $anakModels
            ->map(fn($a) => [
                'nik_anak' => $a->nik_anak,
                'nama_anak' => $a->nama_anak,
                'tgl_lahir' => $a->tgl_lahir->format('Y-m-d'),
                'jenis_kelamin' => $a->jenis_kelamin,
                'umur_bulan' => $a->umur_bulan,
                'umur_format' => $a->umur_format,
                'berat_terakhir' => $a->pemeriksaan->first()?->berat_badan,
                'tinggi_terakhir' => $a->pemeriksaan->first()?->tinggi_badan,
                'lingkar_terakhir' => $a->pemeriksaan->first()?->lingkar_kepala,
            ]);

        $idPosyandu = $anak->id_posyandu;
        $hariIni = Carbon::today();
        $waktuSekarang = Carbon::now()->format('H:i:s');

        $jadwalTerdekat = $idPosyandu
            ? JadwalPosyandu::where('id_posyandu', $idPosyandu)
                ->where(function ($query) use ($hariIni, $waktuSekarang) {
                    $query->whereDate(
                        'tgl_kegiatan',
                        '>',
                        $hariIni->toDateString()
                    )->orWhere(function ($query) use ($hariIni, $waktuSekarang) {
                        $query->whereDate(
                            'tgl_kegiatan',
                            $hariIni->toDateString()
                        )->where(function ($query) use ($waktuSekarang) {
                            $query->whereNull('waktu')
                                ->orWhereTime('waktu', '>=', $waktuSekarang);
                        });
                    });
                })
                ->orderBy('tgl_kegiatan')
                ->orderBy('waktu')
                ->orderBy('id_jadwal')
                ->first()
            : null;

        $notifBelumBaca = $anak->notifikasi()
            ->where('status', 'Belum Dibaca')
            ->count();

        $prediksiStunting = app(PredictionService::class)
            ->predictForAnak($anak);

        $kalenderKegiatan = $this->kalenderKegiatanOrangTua($anakModels);

        return response()->json([
            'success' => true,
            'data' => [
                'role' => 'OrangTua',
                'nama_ibu' => $anak->nama_ibu,
                'daftar_anak' => $anakList,
                'jadwal_terdekat' => $jadwalTerdekat ? [
                    'id_jadwal' => $jadwalTerdekat->id_jadwal,
                    'tgl_kegiatan' => $jadwalTerdekat->tgl_kegiatan->format('d-m-Y'),
                    'lokasi' => $jadwalTerdekat->lokasi,
                    'agenda' => $jadwalTerdekat->agenda,
                ] : null,
                'notifikasi_unread' => $notifBelumBaca,
                'prediksi_stunting' => $prediksiStunting,
                'kalender_kegiatan' => $kalenderKegiatan,
            ],
        ]);
    }


    /**
     * Jadwal kalender mengikuti Posyandu tempat anak Orang Tua terdaftar.
     */
    private function kalenderKegiatanOrangTua($anakModels): array
    {
        $idPosyandu = $anakModels
            ->pluck('id_posyandu')
            ->filter()
            ->unique()
            ->values();

        $kegiatanPosyandu = [];

        if ($idPosyandu->isNotEmpty()) {
            $kegiatanPosyandu = JadwalPosyandu::query()
                ->whereIn('id_posyandu', $idPosyandu)
                ->orderBy('tgl_kegiatan')
                ->orderBy('waktu')
                ->orderBy('id_jadwal')
                ->get()
                ->map(fn($jadwal) => [
                    'tanggal' => $jadwal->tgl_kegiatan->format('Y-m-d'),
                    'jenis' => 'Posyandu',
                    'nama' => $jadwal->agenda ?: 'Kegiatan Posyandu',
                    'waktu' => $jadwal->waktu
                        ? substr((string) $jadwal->waktu, 0, 5)
                        : null,
                    'lokasi' => $jadwal->lokasi,
                    'keterangan' => null,
                ])
                ->values()
                ->all();
        }

        $anak = $anakModels->first();

        if (!$anak) {
            return $kegiatanPosyandu;
        }

        return array_merge(
            $kegiatanPosyandu,
            $this->kalenderImunisasiAnak($anak)
        );
    }

    /**
     * Target imunisasi memakai jadwal dan riwayat yang sama dengan website.
     */
    private function kalenderImunisasiAnak(Anak $anak): array
    {
        $hariIni = Carbon::today();
        $jadwalAcuan = JadwalImunisasi::with('jenisVaksin')
            ->orderByRaw(
                'COALESCE(usia_hari, 0) + COALESCE(usia_bulan, 0) * 30'
            )
            ->get();
        $riwayat = Imunisasi::where('nik_anak', $anak->nik_anak)->get();
        $riwayatDenganDosis = $riwayat->filter(
            fn($item) => $item->urutan_dosis !== null
        );
        $riwayatTanpaDosis = $riwayat->filter(
            fn($item) => $item->urutan_dosis === null
        );
        $tanggalLahir = Carbon::parse($anak->tgl_lahir);

        return $jadwalAcuan
            ->map(function ($jadwal) use ($anak, $hariIni, $tanggalLahir, $riwayatDenganDosis, $riwayatTanpaDosis) {
                if ($jadwal->usia_hari !== null) {
                    $tanggalJadwal = $tanggalLahir
                        ->copy()
                        ->addDays((int) $jadwal->usia_hari);
                } elseif ($jadwal->usia_bulan !== null) {
                    $tanggalJadwal = $tanggalLahir
                        ->copy()
                        ->addMonthsNoOverflow((int) $jadwal->usia_bulan);
                } else {
                    return null;
                }

                $dosis = (int) $jadwal->urutan_dosis;
                $idVaksin = (int) $jadwal->id_vaksin;
                $sudahDiberikan = $riwayatDenganDosis->contains(
                    fn($riwayat) => (int) $riwayat->id_vaksin === $idVaksin
                        && (int) $riwayat->urutan_dosis === $dosis
                );
                $perluVerifikasi = $riwayatTanpaDosis->contains(
                    fn($riwayat) => (int) $riwayat->id_vaksin === $idVaksin
                );

                if ($sudahDiberikan) {
                    $status = 'Sudah tercatat diberikan';
                } elseif ($perluVerifikasi) {
                    $status = 'Perlu verifikasi riwayat';
                } elseif ($tanggalJadwal->lt($hariIni)) {
                    $status = 'Perlu tindak lanjut';
                } elseif ($tanggalJadwal->isSameDay($hariIni)) {
                    $status = 'Target hari ini';
                } else {
                    $status = 'Belum jatuh tempo';
                }

                return [
                    'tanggal' => $tanggalJadwal->toDateString(),
                    'jenis' => 'Imunisasi',
                    'nama' => 'Imunisasi ' . ($jadwal->jenisVaksin?->nama_vaksin ?? ''),
                    'waktu' => null,
                    'lokasi' => null,
                    'keterangan' => 'Dosis ' . $dosis . ' · ' . $status,
                ];
            })
            ->filter()
            ->values()
            ->all();
    }
}
