<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Menambahkan kolom nama_ayah jika belum tersedia.
     * Kolom tetap nullable untuk menjaga data anak lama.
     */
    public function up(): void
    {
        if (!Schema::hasColumn('anak', 'nama_ayah')) {
            Schema::table('anak', function (Blueprint $table) {
                $table->string('nama_ayah', 100)->nullable();
            });
        }
    }

    /**
     * Tidak menghapus kolom saat rollback.
     * Kolom mungkin sudah digunakan oleh data aplikasi.
     */
    public function down(): void
    {
        // Sengaja tidak menghapus kolom nama_ayah.
    }
};
