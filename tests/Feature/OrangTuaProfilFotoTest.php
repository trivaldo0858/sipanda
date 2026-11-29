<?php

namespace Tests\Feature;

use App\Models\Anak;
use App\Models\OrangTua;
use App\Models\Pengguna;
use App\Models\Posyandu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OrangTuaProfilFotoTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Konten gambar PNG valid sebagai fixture upload foto.
     */
    private const TINY_PNG =
        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::disk('local')->deleteDirectory('foto-anak');
    }

    protected function tearDown(): void
    {
        Storage::disk('local')->deleteDirectory('foto-anak');

        parent::tearDown();
    }

    private function buatAnak(string $nik, string $nama = 'Aisyah'): Anak
    {
        $posyandu = Posyandu::first() ?? Posyandu::create([
            'nama_posyandu' => 'Posyandu Mawar',
            'kecamatan' => 'Indramayu',
            'desa_kelurahan' => 'Karanganyar',
            'alamat' => 'Jl. Mawar',
            'kabupaten_kota' => 'Indramayu',
        ]);

        $nikOrtu = '3200'.substr($nik, 4, 12);

        $userOrtu = Pengguna::create([
            'username' => 'ortu_'.substr($nik, -4),
            'password' => Hash::make('password'),
            'role' => 'OrangTua',
            'id_posyandu' => $posyandu->id_posyandu,
            'id_posyandu_aktif' => $posyandu->id_posyandu,
        ]);

        $ortu = OrangTua::create([
            'nik_orang_tua' => $nikOrtu,
            'id_user' => $userOrtu->id_user,
            'nama_ibu' => 'ibu_'.substr($nik, -4),
            'alamat' => 'Jl. Keluarga',
        ]);

        return Anak::create([
            'nik_anak' => $nik,
            'nik_orang_tua' => $ortu->nik_orang_tua,
            'id_posyandu' => $posyandu->id_posyandu,
            'nama_anak' => $nama,
            'tgl_lahir' => '2026-11-15',
            'jenis_kelamin' => 'P',
            'nama_ayah' => 'Budi',
        ]);
    }

    private function fotoUpload(): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'foto_profil_').'.png';
        file_put_contents($path, base64_decode(self::TINY_PNG));

        return new UploadedFile($path, 'foto.png', 'image/png', null, true);
    }

    public function test_profil_anak_tampil_data_anak_tanpa_foto(): void
    {
        $anak = $this->buatAnak('3201010101010001');
        Session::put('orang_tua_nik_anak', $anak->nik_anak);

        $response = $this->get('/orang-tua/profil-anak');

        $response->assertOk();
        $html = $response->getContent();

        $this->assertStringContainsString('Aisyah', $html);
        $this->assertStringContainsString($anak->nik_anak, $html);
        $this->assertStringContainsString('Budi', $html);
        $this->assertStringContainsString('avatarInitial', $html);
        $this->assertStringNotContainsString('profileAvatarImg', $html);
    }

    public function test_profil_anak_tanpa_session_login_redirect_ke_login(): void
    {
        $this->get('/orang-tua/profil-anak')
            ->assertRedirect('/login');
    }

    public function test_upload_foto_valid_disimpan_dan_tetap_tampil(): void
    {
        $anak = $this->buatAnak('3201010101010001');
        Session::put('orang_tua_nik_anak', $anak->nik_anak);

        $this->postJson(route('orang-tua.profil.foto.store'), [
            'foto' => $this->fotoUpload(),
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('foto_url', route('orang-tua.profil.foto.show', ['nik' => $anak->nik_anak]));

        $files = Storage::disk('local')->files('foto-anak');
        $this->assertCount(1, $files);
        $this->assertStringStartsWith($anak->nik_anak, basename($files[0]));

        // Halaman profil menampilkan foto yang tersimpan.
        $this->get('/orang-tua/profil-anak')
            ->assertOk()
            ->assertSee('profileAvatarImg', false);

        // Foto tetap tampil setelah halaman dimuat ulang.
        $this->get('/orang-tua/profil-anak')
            ->assertOk()
            ->assertSee('/orang-tua/profil-anak/foto/'.$anak->nik_anak, false);

        // Foto dapat diakses melalui rute penyajian.
        $this->get(route('orang-tua.profil.foto.show', ['nik' => $anak->nik_anak]))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');
    }

    public function test_upload_foto_format_tidak_valid_diblokir(): void
    {
        $anak = $this->buatAnak('3201010101010001');
        Session::put('orang_tua_nik_anak', $anak->nik_anak);

        $this->postJson(route('orang-tua.profil.foto.store'), [
            'foto' => UploadedFile::fake()->create('foto.txt'),
        ])->assertStatus(422);

        $this->assertEmpty(Storage::disk('local')->files('foto-anak'));
    }

    public function test_upload_foto_ukuran_melebihi_batas_diblokir(): void
    {
        $anak = $this->buatAnak('3201010101010001');
        Session::put('orang_tua_nik_anak', $anak->nik_anak);

        $this->postJson(route('orang-tua.profil.foto.store'), [
            'foto' => UploadedFile::fake()->create('foto.jpg', 3000),
        ])->assertStatus(422);

        $this->assertEmpty(Storage::disk('local')->files('foto-anak'));
    }

    public function test_ganti_foto_tidak_menumpuk(): void
    {
        $anak = $this->buatAnak('3201010101010001');
        Session::put('orang_tua_nik_anak', $anak->nik_anak);

        $this->postJson(route('orang-tua.profil.foto.store'), [
            'foto' => $this->fotoUpload(),
        ])->assertOk();

        $this->postJson(route('orang-tua.profil.foto.store'), [
            'foto' => $this->fotoUpload(),
        ])->assertOk();

        $files = Storage::disk('local')->files('foto-anak');
        $this->assertCount(1, $files);
        $this->assertStringStartsWith($anak->nik_anak, basename($files[0]));
    }

    public function test_hapus_foto_hanya_berlaku_untuk_anak_pada_session(): void
    {
        $anakA = $this->buatAnak('3201010101010001', 'Aisyah');
        $anakB = $this->buatAnak('3201010101010002', 'Rina');

        Session::put('orang_tua_nik_anak', $anakA->nik_anak);
        $this->postJson(route('orang-tua.profil.foto.store'), [
            'foto' => $this->fotoUpload(),
        ])->assertOk();
        $this->assertCount(1, Storage::disk('local')->files('foto-anak'));

        // Session Orang Tua lain tidak menghapus foto anak.
        Session::put('orang_tua_nik_anak', $anakB->nik_anak);
        $this->postJson(route('orang-tua.profil.foto.destroy'), [])->assertOk();
        $this->assertCount(1, Storage::disk('local')->files('foto-anak'));
    }

    public function test_hapus_foto_berhasil(): void
    {
        $anak = $this->buatAnak('3201010101010001');
        Session::put('orang_tua_nik_anak', $anak->nik_anak);

        $this->postJson(route('orang-tua.profil.foto.store'), [
            'foto' => $this->fotoUpload(),
        ])->assertOk();
        $this->assertCount(1, Storage::disk('local')->files('foto-anak'));

        $this->postJson(route('orang-tua.profil.foto.destroy'), [])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertEmpty(Storage::disk('local')->files('foto-anak'));
    }

    public function test_akses_foto_tanpa_session_login(): void
    {
        $anak = $this->buatAnak('3201010101010001');

        $this->get(route('orang-tua.profil.foto.show', ['nik' => $anak->nik_anak]))
            ->assertNotFound();

        $this->postJson(route('orang-tua.profil.foto.store'), [
            'foto' => $this->fotoUpload(),
        ])->assertStatus(401);

        $this->postJson(route('orang-tua.profil.foto.destroy'), [])
            ->assertStatus(401);
    }

    public function test_akses_foto_dengan_nik_yang_berbeda_diblokir(): void
    {
        $anak = $this->buatAnak('3201010101010001');
        Session::put('orang_tua_nik_anak', $anak->nik_anak);

        $this->get(route('orang-tua.profil.foto.show', ['nik' => '3201010101019999']))
            ->assertNotFound();
    }
}
