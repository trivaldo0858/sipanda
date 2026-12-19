<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Sinkronkan kolom warisan (legacy) pada database lama/produksi.
     *
     * Kolom-kolom berikut pernah dibuat NOT NULL pada versi lama, tetapi
     * sudah tidak diisi oleh kode aplikasi terbaru sehingga insert gagal.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        if (Schema::hasTable('notifikasi') && Schema::hasColumn('notifikasi', 'id_user')) {
            DB::statement('ALTER TABLE notifikasi MODIFY id_user BIGINT UNSIGNED NULL');
        }

        if (Schema::hasTable('jadwal_posyandu') && Schema::hasColumn('jadwal_posyandu', 'id_kader')) {
            DB::statement('ALTER TABLE jadwal_posyandu MODIFY id_kader BIGINT UNSIGNED NULL');
        }

        if (Schema::hasTable('anak')) {
            if (!Schema::hasColumn('anak', 'nama_ayah')) {
                Schema::table('anak', function (Blueprint $table) {
                    $table->string('nama_ayah', 100)->nullable();
                });
            }

            if (!Schema::hasColumn('anak', 'nama_ibu')) {
                Schema::table('anak', function (Blueprint $table) {
                    $table->string('nama_ibu', 100)->nullable();
                });
            }

            if (Schema::hasColumn('anak', 'id_user')) {
                DB::statement('ALTER TABLE anak MODIFY id_user BIGINT UNSIGNED NULL');
            }
        }
    }

    public function down(): void
    {
        // Sengaja tidak dikembalikan menjadi NOT NULL agar data lama tetap aman.
    }
};
