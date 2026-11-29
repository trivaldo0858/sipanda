<?php

namespace Tests\Feature;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Tests\TestCase;

class OrangTuaDashboardKalenderTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-11-15 10:00:00'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * Render dashboard Orang Tua dengan data kalender tertentu.
     */
    private function renderDashboard(
        Collection $jadwalPosyanduBulanIni = new Collection,
        ?Collection $jadwalPosyanduKalender = null,
        Collection $jadwalImunisasiBulanIni = new Collection,
        ?Collection $semuaJadwalImunisasi = null
    ): string {
        $this->withoutVite();

        return view('orang_tua.dashboard.index', [
            'anak' => (object) [
                'nik_anak' => '3201010101010001',
                'nama_anak' => 'Aisyah',
                'tgl_lahir' => '2023-01-15',
                'id_posyandu' => 1,
            ],
            'pemeriksaanTerakhir' => null,
            'jadwalPosyanduBulanIni' => $jadwalPosyanduBulanIni,
            'jadwalPosyanduKalender' => $jadwalPosyanduKalender ?? $jadwalPosyanduBulanIni,
            'jadwalTerdekat' => collect(),
            'jadwalImunisasiBulanIni' => $jadwalImunisasiBulanIni,
            'jadwalImunisasiTerdekat' => collect(),
            'semuaJadwalImunisasi' => $semuaJadwalImunisasi ?? $jadwalImunisasiBulanIni,
            'prediksiStunting' => [
                'status' => 'disabled',
                'reason' => 'simulation_disabled',
                'message' => 'Prediksi risiko stunting belum tersedia saat ini.',
            ],
            'hasilAnalisisPertumbuhan' => null,
        ])->render();
    }

    private function jadwalPosyandu(
        string $tanggal,
        ?string $agenda = 'Penimbangan Balita',
        ?string $lokasi = 'RT.21',
        ?string $waktu = '09:00:00'
    ): object {
        return (object) [
            'id_jadwal' => 1,
            'id_posyandu' => 1,
            'tgl_kegiatan' => $tanggal,
            'agenda' => $agenda,
            'lokasi' => $lokasi,
            'waktu' => $waktu,
        ];
    }

    private function jadwalImunisasi(string $tanggal, string $vaksin = 'Campak'): object
    {
        return (object) [
            'id_jadwal_imunisasi' => 1,
            'id_vaksin' => 1,
            'nama_vaksin' => $vaksin,
            'urutan_dosis' => 1,
            'tanggal_jadwal' => Carbon::parse($tanggal),
            'status' => 'Belum jatuh tempo',
            'catatan' => null,
        ];
    }

    /**
     * Ambil markup tombol satu tanggal dari kalender.
     */
    private function tombolTanggal(string $html, string $tanggal): string
    {
        $pola = '/<button[^>]*data-date="'.preg_quote($tanggal, '/').'"[^>]*>.*?<\/button>/s';

        preg_match($pola, $html, $cocok);

        $this->assertNotEmpty(
            $cocok,
            "Tombol kalender untuk tanggal {$tanggal} tidak ditemukan."
        );

        return $cocok[0];
    }

    public function test_tanggal_dengan_satu_jadwal_menampilkan_satu_penanda(): void
    {
        $jadwal = $this->jadwalPosyandu('2026-11-17');

        $html = $this->renderDashboard(collect([$jadwal]));

        $tombol = $this->tombolTanggal($html, '2026-11-17');

        $this->assertStringContainsString('dashboard-calendar-dot', $tombol);
        $this->assertSame(1, substr_count($tombol, 'dashboard-calendar-dot'));
        $this->assertSame(1, substr_count($html, 'class="dashboard-calendar-dot"'));
    }

    public function test_tanggal_dengan_beberapa_jadwal_tetap_menampilkan_satu_penanda(): void
    {
        $jadwalPertama = $this->jadwalPosyandu('2026-11-17');
        $jadwalKedua = $this->jadwalPosyandu(
            '2026-11-17',
            'Imunisasi dan Konsultasi Gizi',
            'Aula Desa',
            '10:30:00'
        );

        $html = $this->renderDashboard(collect([$jadwalPertama, $jadwalKedua]));

        $tombol = $this->tombolTanggal($html, '2026-11-17');

        $this->assertSame(1, substr_count($tombol, 'dashboard-calendar-dot'));
        $this->assertSame(1, substr_count($html, 'class="dashboard-calendar-dot"'));
    }

    public function test_tanggal_tanpa_jadwal_tidak_menampilkan_penanda(): void
    {
        $jadwal = $this->jadwalPosyandu('2026-11-17');

        $html = $this->renderDashboard(collect([$jadwal]));

        $tombolTanpaJadwal = $this->tombolTanggal($html, '2026-11-20');

        $this->assertStringNotContainsString('dashboard-calendar-dot', $tombolTanpaJadwal);
    }

    public function test_kalender_tanpa_jadwal_sama_sekali_tidak_menampilkan_penanda(): void
    {
        $html = $this->renderDashboard();

        $this->assertSame(0, substr_count($html, 'class="dashboard-calendar-dot"'));
        $this->assertStringContainsString('dashboard-calendar-day--empty', $html);
    }

    public function test_hari_ini_tetap_memiliki_indikator_saat_ada_jadwal(): void
    {
        $jadwalHariIni = $this->jadwalPosyandu('2026-11-15');

        $html = $this->renderDashboard(collect([$jadwalHariIni]));

        $tombol = $this->tombolTanggal($html, '2026-11-15');

        $this->assertStringContainsString('is-today', $tombol);
        $this->assertStringContainsString('aria-current="date"', $tombol);
        $this->assertStringContainsString('dashboard-calendar-dot', $tombol);
    }

    public function test_hari_ini_tanpa_jadwal_tetap_memiliki_indikator(): void
    {
        $html = $this->renderDashboard();

        $tombol = $this->tombolTanggal($html, '2026-11-15');

        $this->assertStringContainsString('is-today', $tombol);
        $this->assertStringContainsString('aria-current="date"', $tombol);
        $this->assertStringNotContainsString('dashboard-calendar-dot', $tombol);
    }

    public function test_belum_ada_tanggal_yang_dipilih_saat_halaman_dimuat(): void
    {
        $html = $this->renderDashboard();

        $this->assertStringNotContainsString('dashboard-calendar-day is-selected', $html);
        $this->assertStringNotContainsString('aria-pressed="true"', $html);
        $this->assertStringContainsString('aria-pressed="false"', $html);
    }

    public function test_legenda_kalender_tersedia(): void
    {
        $html = $this->renderDashboard();

        $this->assertStringContainsString('Hari ini', $html);
        $this->assertStringContainsString('Terdapat jadwal kegiatan', $html);
        $this->assertStringContainsString('Tanggal yang dipilih', $html);

        $this->assertStringContainsString('dashboard-calendar-legend-marker is-today', $html);
        $this->assertStringContainsString('dashboard-calendar-legend-marker is-event', $html);
        $this->assertStringContainsString('dashboard-calendar-legend-marker is-selected', $html);
    }

    public function test_kontrol_navigasi_bulan_tersedia(): void
    {
        $html = $this->renderDashboard();

        $this->assertStringContainsString('data-calendar-prev', $html);
        $this->assertStringContainsString('data-calendar-next', $html);
        $this->assertStringContainsString('data-calendar-month', $html);
        $this->assertStringContainsString('data-calendar-view-year="2026"', $html);
        $this->assertStringContainsString('data-calendar-view-month="10"', $html);
        $this->assertStringContainsString('data-calendar-today="2026-11-15"', $html);
        $this->assertStringContainsString('November 2026', $html);
    }

    public function test_panel_detail_menampilkan_prompt_awal(): void
    {
        $html = $this->renderDashboard();

        $this->assertStringContainsString('id="dashboard-calendar-detail"', $html);
        $this->assertStringContainsString('aria-live="polite"', $html);
        $this->assertStringContainsString('Pilih tanggal pada kalender', $html);
        $this->assertStringContainsString(
            'Klik tanggal untuk melihat kegiatan Posyandu dan',
            $html
        );
    }

    public function test_data_kegiatan_diserialkan_untuk_javascript(): void
    {
        $jadwal = $this->jadwalPosyandu(
            '2026-11-17',
            'Penimbangan Balita',
            'RT.21',
            '09:00:00'
        );

        $html = $this->renderDashboard(collect([$jadwal]));

        $this->assertStringContainsString('"tanggal":"2026-11-17"', $html);
        $this->assertStringContainsString('"jenis":"Posyandu"', $html);
        $this->assertStringContainsString('"nama":"Penimbangan Balita"', $html);
        $this->assertStringContainsString('"waktu":"09:00"', $html);
        $this->assertStringContainsString('"lokasi":"RT.21"', $html);
    }

    public function test_jadwal_imunisasi_ikut_ditandai_dan_diserialkan(): void
    {
        $imunisasi = $this->jadwalImunisasi('2026-11-20');

        $html = $this->renderDashboard(
            collect(),
            null,
            collect([$imunisasi]),
            collect([$imunisasi])
        );

        $tombol = $this->tombolTanggal($html, '2026-11-20');

        $this->assertStringContainsString('dashboard-calendar-dot', $tombol);
        $this->assertStringContainsString('"jenis":"Imunisasi"', $html);
        $this->assertStringContainsString('"nama":"Imunisasi Campak"', $html);
        $this->assertStringContainsString('Dosis 1', $html);
        $this->assertStringContainsString('Belum jatuh tempo', $html);
    }

    public function test_tanggal_kegiatan_mengikuti_data_bulan_berjalan(): void
    {
        $jadwalBulanIni = $this->jadwalPosyandu('2026-11-25');
        $jadwalBulanLain = $this->jadwalPosyandu('2026-12-02');

        $html = $this->renderDashboard(
            collect([$jadwalBulanIni]),
            collect([$jadwalBulanIni, $jadwalBulanLain])
        );

        $this->assertStringContainsString('data-date="2026-11-25"', $html);
        $this->assertStringNotContainsString('data-date="2026-12-02"', $html);
        $this->assertStringContainsString('"tanggal":"2026-12-02"', $html);
    }
}
