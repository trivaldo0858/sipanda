<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class JadwalApiAuthenticationTest extends TestCase
{
    public function test_protected_mobile_data_routes_require_authentication(): void
    {
        foreach ([
            '/api/v1/dashboard',
            '/api/v1/anak',
            '/api/v1/pemeriksaan',
            '/api/v1/imunisasi',
            '/api/v1/jadwal',
        ] as $uri) {
            $this->getJson($uri)
                ->assertUnauthorized()
                ->assertJsonStructure(['message']);
        }

        $this->postJson('/api/v1/jadwal', [])
            ->assertUnauthorized()
            ->assertJsonStructure(['message']);

        $this->postJson('/api/v1/imunisasi', [])
            ->assertUnauthorized()
            ->assertJsonStructure(['message']);
    }

    public function test_posyandu_login_bearer_token_can_list_and_create_jadwal(): void
    {
        $this->createApiTables();

        DB::table('posyandu')->insert([
            'id_posyandu' => 7,
            'nama_posyandu' => 'Posyandu Melati',
        ]);

        Pengguna::create([
            'username' => 'posyandu-test',
            'password' => Hash::make('secret123'),
            'role' => 'Posyandu',
            'id_posyandu' => 7,
        ]);
        $orangTua = Pengguna::create([
            'username' => 'orang-tua-test',
            'password' => Hash::make('secret123'),
            'role' => 'OrangTua',
        ]);
        DB::table('orang_tua')->insert([
            'nik_orang_tua' => 'PARENT-1',
            'id_user' => $orangTua->id_user,
        ]);
        DB::table('anak')->insert([
            'nik_anak' => 'CHILD-1',
            'nik_orang_tua' => 'PARENT-1',
            'id_posyandu' => 7,
        ]);

        $loginResponse = $this->postJson('/api/v1/auth/login/posyandu', [
            'id_posyandu' => 7,
            'password' => 'secret123',
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['token']]);

        $token = $loginResponse->json('data.token');

        $this->withToken($token)
            ->getJson('/api/v1/jadwal')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['data', 'current_page']]);

        $this->withToken($token)
            ->getJson('/api/v1/imunisasi')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['data', 'current_page']]);

        $this->withToken($token)
            ->postJson('/api/v1/jadwal', [
                'tgl_kegiatan' => now()->addDay()->toDateString(),
                'lokasi' => 'Balai RW',
                'agenda' => 'Penimbangan balita',
            ])
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id_posyandu', 7)
            ->assertJsonPath('data.posyandu.nama_posyandu', 'Posyandu Melati');

        $this->assertDatabaseHas('jadwal_posyandu', [
            'id_posyandu' => 7,
            'lokasi' => 'Balai RW',
            'agenda' => 'Penimbangan balita',
        ]);
        $this->assertDatabaseHas('notifikasi', [
            'id_user' => $orangTua->id_user,
            'nik_anak' => null,
            'jenis_notif' => 'Posyandu',
        ]);

        DB::table('pengguna')->where('id_user', 1)->update([
            'id_posyandu' => null,
        ]);

        $this->withToken($token)
            ->postJson('/api/v1/jadwal', [
                'id_posyandu' => 7,
                'tgl_kegiatan' => now()->addDays(2)->toDateString(),
                'lokasi' => 'Balai RW',
                'agenda' => 'Imunisasi',
            ])
            ->assertCreated()
            ->assertJsonPath('data.id_posyandu', 7);

        $this->assertDatabaseCount('jadwal_posyandu', 2);
    }

    public function test_jadwal_populates_required_kader_column_when_present(): void
    {
        $this->createApiTables(true);

        DB::table('posyandu')->insert([
            'id_posyandu' => 7,
            'nama_posyandu' => 'Posyandu Melati',
        ]);
        DB::table('kader')->insert([
            'id_kader' => 19,
            'id_user' => 8,
            'id_posyandu' => 7,
        ]);

        $user = new Pengguna([
            'role' => 'Posyandu',
            'id_posyandu' => 7,
        ]);
        $user->id_user = 42;
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/jadwal', [
            'tgl_kegiatan' => now()->addDay()->toDateString(),
            'lokasi' => 'Balai RW',
            'agenda' => 'Penimbangan balita',
        ])
            ->assertCreated()
            ->assertJsonPath('data.id_posyandu', 7);

        $this->assertDatabaseHas('jadwal_posyandu', [
            'id_posyandu' => 7,
            'id_kader' => 19,
        ]);
    }

    private function createApiTables(bool $scheduleRequiresKader = false): void
    {
        Schema::create('posyandu', function (Blueprint $table) {
            $table->unsignedBigInteger('id_posyandu')->primary();
            $table->string('nama_posyandu');
            $table->string('kecamatan')->nullable();
            $table->string('desa_kelurahan')->nullable();
            $table->string('kabupaten_kota')->nullable();
            $table->string('alamat')->nullable();
            $table->timestamps();
        });

        Schema::create('pengguna', function (Blueprint $table) {
            $table->id('id_user');
            $table->string('username')->nullable();
            $table->string('password')->nullable();
            $table->string('role');
            $table->unsignedBigInteger('id_posyandu')->nullable();
            $table->unsignedBigInteger('id_posyandu_aktif')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('personal_access_tokens', function (Blueprint $table) {
            $table->id();
            $table->morphs('tokenable');
            $table->string('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        if ($scheduleRequiresKader) {
            Schema::create('kader', function (Blueprint $table) {
                $table->unsignedBigInteger('id_kader')->primary();
                $table->unsignedBigInteger('id_user')->nullable();
                $table->unsignedBigInteger('id_posyandu')->nullable();
            });
        }

        Schema::create('jadwal_posyandu', function (Blueprint $table) use ($scheduleRequiresKader) {
            $table->id('id_jadwal');
            $table->unsignedBigInteger('id_posyandu');
            if ($scheduleRequiresKader) {
                $table->unsignedBigInteger('id_kader');
            }
            $table->date('tgl_kegiatan');
            $table->string('lokasi');
            $table->text('agenda')->nullable();
            $table->timestamps();
        });

        Schema::create('anak', function (Blueprint $table) {
            $table->string('nik_anak')->primary();
            $table->string('nik_orang_tua');
            $table->unsignedBigInteger('id_posyandu');
        });

        Schema::create('orang_tua', function (Blueprint $table) {
            $table->string('nik_orang_tua')->primary();
            $table->unsignedBigInteger('id_user');
        });

        Schema::create('notifikasi', function (Blueprint $table) {
            $table->id('id_notifikasi');
            $table->unsignedBigInteger('id_user');
            $table->string('nik_anak')->nullable();
            $table->text('pesan');
            $table->dateTime('tgl_kirim');
            $table->string('status');
            $table->string('jenis_notif');
            $table->timestamps();
        });

        Schema::create('imunisasi', function (Blueprint $table) {
            $table->id('id_imunisasi');
            $table->string('nik_anak');
            $table->string('nip_bidan')->nullable();
            $table->unsignedBigInteger('id_vaksin');
            $table->date('tgl_pemberian');
            $table->timestamps();
        });
    }
}
