<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('anak', 'nama_ayah')) {
            Schema::table('anak', function (Blueprint $table) {
                $table->string('nama_ayah', 100)->nullable();
            });
        }
    }

    public function down(): void
    {
        // Tidak menghapus kolom agar data nama ayah yang sudah tersimpan aman.
    }
};
