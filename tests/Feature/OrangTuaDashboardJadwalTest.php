<?php

namespace Tests\Feature;

use Illuminate\Support\Collection;
use Tests\TestCase;

class OrangTuaDashboardJadwalTest extends TestCase
{
    /**
     * Render dashboard Orang Tua dengan data jadwal tertentu.
     */
    private function renderDashboard(Collection $jadwalTerdekat): string
    {
        $this->withoutVite();

        return view('orang_tua.dashboard.index', [
            'anak' => (object) [
                'nik_anak' => '3201010101010001',
                'nama_anak' => 'Aisyah',
                'tgl_lahir' => '2023-01-15',
                'id_posyandu' => 1,
            ],
            'pemeriksaanTerakhir' => null,
            'jadwalPosyanduBulanIni' => collect(),
            'jadwalTerdekat' => $jadwalTerdekat,
            'jadwalImunisasiBulanIni' => collect(),
            'jadwalImunisasiTerdekat' => collect(),
            'prediksiStunting' => [
                'status' => 'disabled',
                'reason' => 'simulation_disabled',
                'message' => 'Prediksi risiko stunting belum tersedia saat ini.',
            ],
            'hasilAnalisisPertumbuhan' => null,
        ])->render();
    }

    public function test_jadwal_terdekat_menampilkan_data_jadwal(): void
    {
        $jadwal = (object) [
            'id_jadwal' => 1,
            'tgl_kegiatan' => '2026-11-17',
            'agenda' => 'Penimbangan dan Pemeriksaan Balita',
            'lokasi' => 'Posyandu Mawar Desa Sukamaju',
            'waktu' => '09:00:00',
        ];

        $html = $this->renderDashboard(collect([$jadwal]));

        $this->assertStringContainsString('Kegiatan Mendatang', $html);
        $this->assertStringContainsString('Jadwal Posyandu Mendatang', $html);
        $this->assertStringContainsString('17 November 2026', $html);
        $this->assertStringContainsString('Penimbangan dan Pemeriksaan Balita', $html);
        $this->assertStringContainsString('Posyandu Mawar Desa Sukamaju', $html);
        $this->assertStringContainsString('09:00', $html);
        $this->assertStringNotContainsString('Belum ada jadwal kegiatan mendatang', $html);
    }

    public function test_jadwal_terdekat_menampilkan_lokasi_panjang_tanpa_terpotong(): void
    {
        $lokasi = 'Posyandu Mawar Wilayah Kerja Puskesmas Sukamaju Kecamatan '
            .'Indramayu Kabupaten Indramayu Provinsi Jawa Barat';

        $jadwal = (object) [
            'id_jadwal' => 2,
            'tgl_kegiatan' => '2026-12-05',
            'agenda' => 'Imunisasi dan Konsultasi Gizi Balita',
            'lokasi' => $lokasi,
            'waktu' => null,
        ];

        $html = $this->renderDashboard(collect([$jadwal]));

        $this->assertStringContainsString($lokasi, $html);
        $this->assertStringContainsString('dashboard-schedule-detail-value--wrap', $html);
    }

    public function test_jadwal_terdekat_menampilkan_empty_state(): void
    {
        $html = $this->renderDashboard(collect());

        $this->assertStringContainsString('Belum ada jadwal kegiatan mendatang', $html);
        $this->assertStringContainsString('Jadwal kegiatan Posyandu akan ditampilkan di sini', $html);
        $this->assertStringNotContainsString('Tanggal kegiatan', $html);
    }
}
