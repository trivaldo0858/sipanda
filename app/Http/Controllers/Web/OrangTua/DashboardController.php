<?php

namespace App\Http\Controllers\Web\OrangTua;

use App\Http\Controllers\Controller;
use App\Models\Anak;
use App\Models\Pemeriksaan;
use App\Services\AnthropometricService;
use App\Services\PredictionService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        // Identitas anak dari session login Orang Tua.
        $nikAnak = $request->session()->get('orang_tua_nik_anak');

        if (! $nikAnak) {
            return redirect('/login')->withErrors([
                'login' => 'Silakan login terlebih dahulu.',
            ]);
        }

        // Profil anak dan Posyandu tempat anak terdaftar.
        $anak = Anak::with('posyandu')
            ->where('nik_anak', $nikAnak)
            ->first();

        if (! $anak) {
            $request->session()->forget('orang_tua_nik_anak');

            return redirect('/login')->withErrors([
                'login' => 'Data anak tidak ditemukan. Silakan login kembali.',
            ]);
        }

        $hariIni = Carbon::today();

        // Pemeriksaan terakhir anak.
        // Pemeriksaan terakhir anak.
        // Mengambil dua pemeriksaan terakhir anak.
        $duaPemeriksaan = Pemeriksaan::query()
            ->where('nik_anak', $anak->nik_anak)
            ->orderByDesc('tgl_periksa')
            ->orderByDesc('id_periksa')
            ->limit(2)
            ->get();

        // Pemeriksaan terbaru.
        $pemeriksaanTerakhir = $duaPemeriksaan->get(0);

        // Pemeriksaan sebelumnya.
        $pemeriksaanSebelumnya = $duaPemeriksaan->get(1);
        // Kalender kegiatan Posyandu bulan berjalan.
        $awalBulan = $hariIni->copy()->startOfMonth();
        $akhirBulan = $hariIni->copy()->endOfMonth();

        $jadwalPosyanduBulanIni = DB::table('jadwal_posyandu')
            ->where('id_posyandu', $anak->id_posyandu)
            ->whereBetween('tgl_kegiatan', [
                $awalBulan->toDateString(),
                $akhirBulan->toDateString(),
            ])
            ->orderBy('tgl_kegiatan')
            ->orderBy('waktu')
            ->get();

        // Seluruh jadwal Posyandu untuk kebutuhan navigasi kalender.
        $jadwalPosyanduKalender = DB::table('jadwal_posyandu')
            ->where('id_posyandu', $anak->id_posyandu)
            ->orderBy('tgl_kegiatan')
            ->orderBy('waktu')
            ->orderBy('id_jadwal')
            ->get();

        // Jadwal Posyandu terdekat mulai hari ini.
        $waktuSekarang = Carbon::now()->format('H:i:s');

        $jadwalTerdekat = DB::table('jadwal_posyandu')
            ->where('id_posyandu', $anak->id_posyandu)
            ->where(function ($query) use ($hariIni, $waktuSekarang) {
                $query->whereDate('tgl_kegiatan', '>', $hariIni->toDateString())
                    ->orWhere(function ($query) use ($hariIni, $waktuSekarang) {
                        $query->whereDate('tgl_kegiatan', $hariIni->toDateString())
                            ->where(function ($query) use ($waktuSekarang) {
                                $query->whereNull('waktu')
                                    ->orWhereTime('waktu', '>=', $waktuSekarang);
                            });
                    });
            })
            ->orderBy('tgl_kegiatan')
            ->orderBy('waktu')
            ->orderBy('id_jadwal')
            ->limit(1)
            ->get();

        /*
         * Jadwal imunisasi otomatis.
         * Tanggal target dihitung dari tanggal lahir anak dan
         * usia pemberian yang tersimpan di jadwal_imunisasi.
         */

        $jadwalAcuan = DB::table('jadwal_imunisasi')
            ->join(
                'jenis_vaksin',
                'jadwal_imunisasi.id_vaksin',
                '=',
                'jenis_vaksin.id_vaksin'
            )
            ->select(
                'jadwal_imunisasi.id_jadwal_imunisasi',
                'jadwal_imunisasi.id_vaksin',
                'jadwal_imunisasi.urutan_dosis',
                'jadwal_imunisasi.usia_hari',
                'jadwal_imunisasi.usia_bulan',
                'jadwal_imunisasi.khusus_wilayah_endemis',
                'jadwal_imunisasi.catatan',
                'jenis_vaksin.nama_vaksin'
            )
            ->orderByRaw(
                'COALESCE(jadwal_imunisasi.usia_hari, 0) +
                COALESCE(jadwal_imunisasi.usia_bulan, 0) * 30'
            )
            ->get();

        // Riwayat imunisasi yang benar-benar tercatat.
        $riwayatImunisasi = DB::table('imunisasi')
            ->where('nik_anak', $anak->nik_anak)
            ->orderBy('tgl_pemberian')
            ->get();

        $riwayatDenganDosis = $riwayatImunisasi
            ->filter(fn ($item) => $item->urutan_dosis !== null);

        $riwayatTanpaDosis = $riwayatImunisasi
            ->filter(fn ($item) => $item->urutan_dosis === null);

        // Hitung target dan status setiap dosis.
        $semuaJadwalImunisasi = $jadwalAcuan
            ->map(function ($jadwal) use ($anak, $hariIni, $riwayatDenganDosis, $riwayatTanpaDosis) {
                $tanggalLahir = Carbon::parse($anak->tgl_lahir);

                if ($jadwal->usia_hari !== null) {
                    $tanggalJadwal = $tanggalLahir
                        ->copy()
                        ->addDays((int) $jadwal->usia_hari);
                } elseif ($jadwal->usia_bulan !== null) {
                    $tanggalJadwal = $tanggalLahir
                        ->copy()
                        ->addMonthsNoOverflow(
                            (int) $jadwal->usia_bulan
                        );
                } else {
                    // Acuan tanpa target usia tidak dapat dijadwalkan.
                    return null;
                }

                $dosis = (int) $jadwal->urutan_dosis;
                $idVaksin = (int) $jadwal->id_vaksin;

                // Cari riwayat yang cocok dengan jenis dan nomor dosis.
                $sudahDiberikan = $riwayatDenganDosis->contains(
                    fn ($riwayat) => (int) $riwayat->id_vaksin === $idVaksin
                        && (int) $riwayat->urutan_dosis === $dosis
                );

                // Riwayat tanpa nomor dosis perlu diverifikasi.
                $perluVerifikasi = $riwayatTanpaDosis->contains(
                    fn ($riwayat) => (int) $riwayat->id_vaksin === $idVaksin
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

                return (object) [
                    'id_jadwal_imunisasi' => $jadwal->id_jadwal_imunisasi,
                    'id_vaksin' => $idVaksin,
                    'nama_vaksin' => $jadwal->nama_vaksin,
                    'urutan_dosis' => $dosis,
                    'tanggal_jadwal' => $tanggalJadwal,
                    'khusus_wilayah_endemis' => (bool) $jadwal->khusus_wilayah_endemis,
                    'catatan' => $jadwal->catatan,
                    'status' => $status,
                ];
            })
            ->filter()
            ->values();

        /*
         * Jadwal bulan berjalan ditambah semua target yang terlewat.
         * Dengan demikian, jadwal yang terlewat tidak menghilang
         * hanya karena tanggal targetnya berada di bulan sebelumnya.
         */
        $jadwalImunisasiBulanIni = $semuaJadwalImunisasi
            ->filter(function ($jadwal) use ($awalBulan, $akhirBulan) {
                $tanggal = $jadwal->tanggal_jadwal;

                $dalamBulanIni = $tanggal->between(
                    $awalBulan,
                    $akhirBulan,
                    true
                );

                $terlewat = $jadwal->status === 'Perlu tindak lanjut'
                    || $jadwal->status === 'Perlu verifikasi riwayat';

                return $dalamBulanIni || $terlewat;
            })
            ->sortBy('tanggal_jadwal')
            ->values();

        // Target berikutnya yang belum jatuh tempo atau target hari ini.
        $jadwalImunisasiTerdekat = $semuaJadwalImunisasi
            ->filter(
                fn ($jadwal) => in_array($jadwal->status, [
                    'Target hari ini',
                    'Belum jatuh tempo',
                ], true)
            )
            ->sortBy('tanggal_jadwal')
            ->take(1)
            ->values();

        // Analisis pertumbuhan berdasarkan pemeriksaan anak.
        $hasilAnalisisPertumbuhan = null;

        if ($pemeriksaanTerakhir) {
            try {
                $hasilAnalisisPertumbuhan = app(
                    AnthropometricService::class
                )->analyzeAll(
                    $anak,
                    $pemeriksaanTerakhir
                );
            } catch (\InvalidArgumentException|\RuntimeException $exception) {
                report($exception);

                $hasilAnalisisPertumbuhan = [
                    'tersedia' => false,
                    'alasan' => 'Data pemeriksaan belum dapat dianalisis.',
                ];
            }
        }

        /*
         * Prediksi risiko stunting.
         *
         * Model tetap dijalankan dari dua pemeriksaan terakhir anak
         * yang sedang login. Tidak ada data demonstrasi atau angka
         * probabilitas yang dibuat manual di controller.
         */
        $prediksiStunting = [
            'status' => 'disabled',
            'reason' => 'simulation_disabled',
            'mode' => 'simulation',
            'message' => 'Prediksi risiko stunting belum tersedia saat ini.',
        ];

        if (config('ml.simulation_mode')) {
            if (! $pemeriksaanTerakhir) {
                $prediksiStunting = [
                    'status' => 'unavailable',
                    'reason' => 'no_exam',
                    'mode' => 'simulation',
                    'message' => 'Belum ada data pemeriksaan pertumbuhan '
                        .'anak. Hasil prediksi akan tersedia setelah '
                        .'pemeriksaan di Posyandu.',
                ];
            } elseif (($hasilAnalisisPertumbuhan['tersedia'] ?? false) !== true) {
                $prediksiStunting = [
                    'status' => 'unavailable',
                    'reason' => 'anthropometry_unavailable',
                    'mode' => 'simulation',
                    'message' => 'Data pertumbuhan dari pemeriksaan terakhir '
                        .'belum lengkap sehingga hasil prediksi belum '
                        .'dapat ditampilkan.',
                ];
            } elseif (! $pemeriksaanSebelumnya) {
                $prediksiStunting = [
                    'status' => 'unavailable',
                    'reason' => 'insufficient_exams',
                    'mode' => 'simulation',
                    'message' => 'Hasil prediksi memerlukan data dari dua '
                        .'pemeriksaan pertumbuhan. Saat ini baru tersedia '
                        .'satu pemeriksaan untuk anak ini.',
                ];
            } else {
                // Analisis antropometri pemeriksaan sebelumnya.
                $analisisPemeriksaanSebelumnya = null;

                try {
                    $analisisPemeriksaanSebelumnya = app(
                        AnthropometricService::class
                    )->analyzeAll(
                        $anak,
                        $pemeriksaanSebelumnya
                    );
                } catch (\InvalidArgumentException|\RuntimeException $exception) {
                    report($exception);
                }

                if (
                    ! is_array($analisisPemeriksaanSebelumnya) ||
                    ($analisisPemeriksaanSebelumnya['tersedia'] ?? false) !== true
                ) {
                    $prediksiStunting = [
                        'status' => 'unavailable',
                        'reason' => 'anthropometry_unavailable',
                        'mode' => 'simulation',
                        'message' => 'Data pertumbuhan dari pemeriksaan '
                            .'sebelumnya belum lengkap sehingga hasil '
                            .'prediksi belum dapat ditampilkan.',
                    ];
                } else {
                    $predictionService = app(PredictionService::class);
                    $fitur = null;

                    try {
                        // Membentuk 12 fitur dari data database.
                        $fitur = $predictionService->buildFeatures(
                            $anak,
                            $pemeriksaanTerakhir,
                            $pemeriksaanSebelumnya,
                            $hasilAnalisisPertumbuhan,
                            $analisisPemeriksaanSebelumnya
                        );
                    } catch (\InvalidArgumentException|\RuntimeException $exception) {
                        report($exception);

                        $prediksiStunting = [
                            'status' => 'unavailable',
                            'reason' => 'invalid_data',
                            'mode' => 'simulation',
                            'message' => 'Data pertumbuhan anak belum lengkap '
                                .'untuk menghitung hasil prediksi. '
                                .'Periksa kembali hasil pengukuran '
                                .'di Posyandu.',
                        ];
                    }

                    if (is_array($fitur)) {
                        try {
                            // Menjalankan model Decision Tree V2.
                            $prediksiStunting = $predictionService->predict(
                                $fitur
                            );

                            $prediksiStunting['mode'] = 'simulation';
                            $prediksiStunting['is_demo'] = true;
                            $prediksiStunting['message'] =
                                'Hasil prediksi diperbarui berdasarkan '
                                .'pemeriksaan pertumbuhan anak.';
                        } catch (\UnexpectedValueException $exception) {
                            report($exception);

                            $prediksiStunting = [
                                'status' => 'unavailable',
                                'reason' => 'invalid_probability',
                                'mode' => 'simulation',
                                'message' => 'Hasil prediksi belum dapat '
                                    .'ditampilkan karena data perhitungan '
                                    .'belum lengkap.',
                            ];
                        } catch (\Throwable $exception) {
                            report($exception);

                            $prediksiStunting = [
                                'status' => 'unavailable',
                                'reason' => 'prediction_failed',
                                'mode' => 'simulation',
                                'message' => 'Hasil prediksi belum dapat '
                                    .'ditampilkan saat ini. Silakan coba '
                                    .'kembali beberapa saat lagi.',
                            ];
                        }
                    }
                }
            }
        }

        return view('orang_tua.dashboard.index', compact(
            'anak',
            'pemeriksaanTerakhir',
            'jadwalPosyanduBulanIni',
            'jadwalPosyanduKalender',
            'jadwalTerdekat',
            'jadwalImunisasiBulanIni',
            'jadwalImunisasiTerdekat',
            'semuaJadwalImunisasi',
            'prediksiStunting',
            'hasilAnalisisPertumbuhan'
        ));
    }
}
