<?php

namespace Tests\Feature;

use App\Models\Anak;
use App\Models\Imunisasi;
use App\Models\JenisVaksin;
use App\Models\OrangTua;
use App\Models\Pemeriksaan;
use App\Models\Pengguna;
use App\Models\Posyandu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OrangTuaPerkembanganTest extends TestCase
{
    use RefreshDatabase;

    private Posyandu $posyandu;

    protected function setUp(): void
    {
        parent::setUp();

        $this->posyandu = Posyandu::create([
            'nama_posyandu' => 'Posyandu Mawar',
            'kecamatan' => 'Sliyeg',
            'desa_kelurahan' => 'Mekargading',
            'alamat' => 'Jl. Mawar',
            'kabupaten_kota' => 'Indramayu',
        ]);
    }

    private function buatAnak(string $nik, string $nama, int $idUser): Anak
    {
        return Anak::create([
            'nik_anak' => $nik,
            'id_user' => $idUser,
            'id_posyandu' => $this->posyandu->id_posyandu,
            'nama_anak' => $nama,
            'tgl_lahir' => '2023-01-15',
            'jenis_kelamin' => 'P',
            'nama_ibu' => 'Ibu '.$idUser,
        ]);
    }

    private function buatOrangTua(string $username): array
    {
        $pengguna = Pengguna::create([
            'username' => $username,
            'password' => Hash::make('password'),
            'role' => 'OrangTua',
        ]);
        $orangTua = OrangTua::create([
            'id_user' => $pengguna->id_user,
            'nama_ibu' => 'Ibu '.$username,
            'alamat' => 'Indramayu',
        ]);

        return [$pengguna, $orangTua];
    }

    public function test_parent_can_view_and_switch_between_only_their_children(): void
    {
        [, $orangTua] = $this->buatOrangTua('ortu-saudara');
        $anakA = $this->buatAnak('3201010101010001', 'Alya', $orangTua->id_user);
        $anakB = $this->buatAnak('3201010101010002', 'Bima', $orangTua->id_user);
        foreach ([
            ['2026-01-12', 12.0, 88.0, 46.5],
            ['2026-02-12', 12.3, 88.8, 46.6],
            ['2026-03-12', 12.1, 89.2, 46.8],
            ['2026-04-12', 12.6, 89.8, 46.9],
        ] as [$tanggal, $berat, $tinggi, $lingkarKepala]) {
            Pemeriksaan::create([
                'nik_anak' => $anakA->nik_anak,
                'id_posyandu' => $this->posyandu->id_posyandu,
                'tgl_periksa' => $tanggal,
                'berat_badan' => $berat,
                'tinggi_badan' => $tinggi,
                'lingkar_kepala' => $lingkarKepala,
            ]);
        }
        Pemeriksaan::create([
            'nik_anak' => $anakA->nik_anak,
            'id_posyandu' => $this->posyandu->id_posyandu,
            'tgl_periksa' => '2026-05-12',
            'berat_badan' => 12.5,
            'tinggi_badan' => 90,
            'lingkar_kepala' => 47,
            'keluhan' => 'Pertumbuhan tercatat',
        ]);
        $jenisVaksin = JenisVaksin::create(['nama_vaksin' => 'BCG']);
        Imunisasi::create([
            'nik_anak' => $anakA->nik_anak,
            'id_vaksin' => $jenisVaksin->id_vaksin,
            'urutan_dosis' => 1,
            'tgl_pemberian' => '2023-01-20',
        ]);

        $this->withSession(['orang_tua_nik_anak' => $anakA->nik_anak])
            ->get(route('orang-tua.perkembangan'))
            ->assertOk()
            ->assertSee('Alya')
            ->assertSee('Bima')
            ->assertDontSee('id="profil-anak-heading"', false)
            ->assertDontSee('Berat Badan Terakhir')
            ->assertDontSee('Status Gizi Terbaru')
            ->assertDontSee('Status gizi*')
            ->assertDontSee('Status dihitung dari layanan antropometri WHO')
            ->assertDontSee('Petugas tidak tercatat')
            ->assertDontSee('· Posyandu')
            ->assertSee('Pertumbuhan tercatat')
            ->assertSee('Berat badan (kg)', false)
            ->assertSee('Tinggi badan (cm)', false)
            ->assertSee('Lingkar kepala (cm)', false)
            ->assertSee('dataset.tension = 0;', false)
            ->assertSee('dataset.pointRadius = 0;', false)
            ->assertSee('dataset.pointHoverRadius = 5;', false)
            ->assertSee('dataset.borderWidth = 3.5;', false)
            ->assertSee('dataset.fill = false;', false)
            ->assertSee('dataset.spanGaps = true;', false)
            ->assertSee('beginAtZero: true', false)
            ->assertSee('min-w-0 w-full max-w-full overflow-hidden', false)
            ->assertSee('class="relative w-full max-w-full overflow-hidden" style="height: 380px;"', false)
            ->assertSee('class="w-full h-full block"', false)
            ->assertSee('growth-chart-card', false)
            ->assertSee('padding: { left: 4, right: 8, top: 4, bottom: 4 }', false)
            ->assertSee('stepSize: 10', false)
            ->assertSee('offset: true', false)
            ->assertSee("borderColor: '#FF0000'", false)
            ->assertSee("borderColor: '#765898'", false)
            ->assertSee("borderColor: '#8DB646'", false)
            ->assertSee("font: { size: 20, weight: 'bold' }", false)
            ->assertSee("position: 'top'", false)
            ->assertSee("align: 'center'", false)
            ->assertSee('usePointStyle: false', false)
            ->assertSee('boxWidth: 28', false)
            ->assertSee('boxHeight: 3', false)
            ->assertSee('padding: 12', false)
            ->assertSee("yAxisID: 'y'", false)
            ->assertSee("yAxisID: 'y1'", false)
            ->assertSee('grid: { display: true, color: \'#BFBFBF\', lineWidth: 1 }', false)
            ->assertSee('border: { display: true, color: \'#9CA3AF\', width: 1.5 }', false)
            ->assertSee("text: 'Tren Pertumbuhan Anak'", false)
            ->assertSee('BCG')
            ->assertSee('Lingkar kepala (cm)');

        $this->withSession(['orang_tua_nik_anak' => $anakA->nik_anak])
            ->get(route('orang-tua.perkembangan', ['nik_anak' => $anakB->nik_anak]))
            ->assertOk()
            ->assertSee('Bima')
            ->assertDontSee('Pertumbuhan tercatat');

        [$penggunaLain, $orangTuaLain] = $this->buatOrangTua('ortu-lain');
        $anakLain = $this->buatAnak('3201010101010003', 'Anak Lain', $orangTuaLain->id_user);

        $this->withSession(['orang_tua_nik_anak' => $anakA->nik_anak])
            ->get(route('orang-tua.perkembangan', ['nik_anak' => $anakLain->nik_anak]))
            ->assertNotFound();

        $this->assertCount(2, $orangTua->anak);
        $this->assertNotNull($penggunaLain);
    }

    public function test_page_shows_empty_states_when_examinations_and_immunizations_are_missing(): void
    {
        [, $orangTua] = $this->buatOrangTua('ortu-kosong');
        $anak = $this->buatAnak('3201010101010004', 'Anak Kosong', $orangTua->id_user);

        $this->withSession(['orang_tua_nik_anak' => $anak->nik_anak])
            ->get(route('orang-tua.perkembangan'))
            ->assertOk()
            ->assertSee('Belum ada data pertumbuhan')
            ->assertSee('Belum ada riwayat pemeriksaan')
            ->assertSee('Belum ada riwayat atau jadwal imunisasi')
            ->assertDontSee('chart.umd.min.js');
    }

    public function test_page_requires_the_parent_child_session(): void
    {
        $this->get(route('orang-tua.perkembangan'))
            ->assertRedirect(route('login'));
    }
}
