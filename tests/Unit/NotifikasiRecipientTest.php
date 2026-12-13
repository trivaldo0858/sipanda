<?php

namespace Tests\Unit;

use App\Models\Notifikasi;
use App\Models\Pengguna;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class NotifikasiRecipientTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('anak', function (Blueprint $table) {
            $table->string('nik_anak')->primary();
        });

        Schema::create('notifikasi', function (Blueprint $table) {
            $table->id('id_notifikasi');
            $table->unsignedBigInteger('id_user');
            $table->string('nik_anak');
            $table->text('pesan');
            $table->dateTime('tgl_kirim');
            $table->string('status');
            $table->string('jenis_notif');
            $table->timestamps();
        });

        DB::table('anak')->insert(['nik_anak' => 'CHILD-1']);

        $user = new Pengguna;
        $user->forceFill(['id_user' => 42]);
        Auth::setUser($user);
    }

    public function test_missing_user_id_falls_back_to_authenticated_user(): void
    {
        $notifikasi = Notifikasi::create([
            'nik_anak' => 'CHILD-1',
            'pesan' => 'Pemeriksaan dicatat.',
            'tgl_kirim' => now(),
            'status' => 'Belum Dibaca',
            'jenis_notif' => 'Posyandu',
        ]);

        $this->assertSame(42, (int) $notifikasi->id_user);
        $this->assertDatabaseHas('notifikasi', [
            'id_notifikasi' => $notifikasi->id_notifikasi,
            'id_user' => 42,
        ]);
    }

    public function test_explicit_user_id_is_preserved(): void
    {
        $notifikasi = Notifikasi::create([
            'id_user' => 84,
            'nik_anak' => 'CHILD-1',
            'pesan' => 'Pemeriksaan dicatat.',
            'tgl_kirim' => now(),
            'status' => 'Belum Dibaca',
            'jenis_notif' => 'Posyandu',
        ]);

        $this->assertSame(84, (int) $notifikasi->id_user);
    }

    public function test_null_user_id_falls_back_to_authenticated_user(): void
    {
        $notifikasi = Notifikasi::create([
            'id_user' => null,
            'nik_anak' => 'CHILD-1',
            'pesan' => 'Pemeriksaan dicatat.',
            'tgl_kirim' => now(),
            'status' => 'Belum Dibaca',
            'jenis_notif' => 'Posyandu',
        ]);

        $this->assertSame(42, (int) $notifikasi->id_user);
    }
}
