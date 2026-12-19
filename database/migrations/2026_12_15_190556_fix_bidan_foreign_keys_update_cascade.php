<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        // SQLite tidak mendukung penghapusan foreign key berdasarkan nama.
        // Aturan foreign key awal tetap digunakan untuk pengujian SQLite.
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('jadwal_pelayanan_bidan', function (Blueprint $table) {
            $table->dropForeign('jadwal_pelayanan_bidan_nip_bidan_foreign');
        });

        Schema::table('konsultasi_bidan', function (Blueprint $table) {
            $table->dropForeign('konsultasi_bidan_nip_bidan_foreign');
        });

        Schema::table('laporan', function (Blueprint $table) {
            $table->dropForeign('laporan_nip_bidan_foreign');
        });

        Schema::table('jadwal_pelayanan_bidan', function (Blueprint $table) {
            $table->foreign('nip_bidan')
                ->references('nip')
                ->on('bidan')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        });

        Schema::table('konsultasi_bidan', function (Blueprint $table) {
            $table->foreign('nip_bidan')
                ->references('nip')
                ->on('bidan')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        });

        Schema::table('laporan', function (Blueprint $table) {
            $table->foreign('nip_bidan')
                ->references('nip')
                ->on('bidan')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        // Tidak mengembalikan aturan foreign key lama.
    }
};
