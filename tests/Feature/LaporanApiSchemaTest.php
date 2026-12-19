<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LaporanApiSchemaTest extends TestCase
{
    public function test_laporan_uses_pengguna_and_posyandu_relations(): void
    {
        $this->createLaporanTables();

        DB::table('posyandu')->insert([
            'id_posyandu' => 7,
            'nama_posyandu' => 'Posyandu Melati',
        ]);

        DB::table('pengguna')->insert([
            [
                'id_user' => 1,
                'role' => 'Posyandu',
                'id_posyandu' => 7,
            ],
            [
                'id_user' => 2,
                'role' => 'Bidan',
                'id_posyandu' => 7,
            ],
        ]);

        DB::table('bidan')->insert([
            'nip' => 'BIDAN-7',
            'id_user' => 2,
            'nama_bidan' => 'Bidan Melati',
        ]);

        $user = new Pengguna([
            'role' => 'Posyandu',
            'id_posyandu' => 7,
        ]);
        $user->id_user = 1;

        Sanctum::actingAs($user);

        $this->postJson('/api/v1/laporan', [
            'jenis_laporan' => 'Gabungan',
            'periode_awal' => now()->toDateString(),
            'periode_akhir' => now()->toDateString(),
        ])
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.jenis_laporan', 'Bulanan')
            ->assertJsonPath('data.pengguna.id_user', 1)
            ->assertJsonPath('data.bidan', null)
            ->assertJsonPath('data.posyandu.id_posyandu', 7);

        $this->assertTrue(Schema::hasColumn('laporan', 'id_user'));
        $this->assertTrue(Schema::hasColumn('laporan', 'id_posyandu'));
        $this->assertFalse(Schema::hasColumn('laporan', 'nip_bidan'));

        $this->assertDatabaseHas('laporan', [
            'id_user' => 1,
            'id_posyandu' => 7,
            'jenis_laporan' => 'Bulanan',
        ]);

        $this->getJson('/api/v1/laporan')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.data.0.pengguna.id_user', 1)
            ->assertJsonPath('data.data.0.posyandu.id_posyandu', 7);
    }

    private function createLaporanTables(): void
    {
        Schema::create('posyandu', function (Blueprint $table) {
            $table->unsignedBigInteger('id_posyandu')->primary();
            $table->string('nama_posyandu');
            $table->timestamps();
        });

        Schema::create('pengguna', function (Blueprint $table) {
            $table->unsignedBigInteger('id_user')->primary();
            $table->string('role');
            $table->unsignedBigInteger('id_posyandu')->nullable();
            $table->unsignedBigInteger('id_posyandu_aktif')->nullable();
        });

        Schema::create('bidan', function (Blueprint $table) {
            $table->string('nip')->primary();
            $table->unsignedBigInteger('id_user');
            $table->string('nama_bidan');
        });

        Schema::create('laporan', function (Blueprint $table) {
            $table->id('id_laporan');
            $table->unsignedBigInteger('id_user');
            $table->unsignedBigInteger('id_posyandu')->nullable();
            $table->enum('jenis_laporan', ['Bulanan', 'Tahunan']);
            $table->date('periode_awal');
            $table->date('periode_akhir');
            $table->date('tgl_cetak');
            $table->timestamps();
        });

        Schema::create('anak', function (Blueprint $table) {
            $table->string('nik_anak')->primary();
            $table->unsignedBigInteger('id_user')->nullable();
            $table->unsignedBigInteger('id_posyandu')->nullable();
        });

        Schema::create('pemeriksaan', function (Blueprint $table) {
            $table->id('id_pemeriksaan');
            $table->string('nik_anak')->nullable();
            $table->unsignedBigInteger('id_posyandu')->nullable();
            $table->date('tgl_periksa');
            $table->decimal('berat_badan', 5, 2)->nullable();
            $table->decimal('tinggi_badan', 5, 2)->nullable();
        });

        Schema::create('imunisasi', function (Blueprint $table) {
            $table->id('id_imunisasi');
            $table->string('nik_anak');
            $table->string('nip_bidan')->nullable();
            $table->unsignedBigInteger('id_vaksin');
            $table->date('tgl_pemberian');
        });
    }
}
