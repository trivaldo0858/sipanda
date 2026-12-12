<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // 1. Menambah kolom alamat bertipe TEXT NULL ke tabel anak
        // Letakkan setelah nama_ibu untuk urutan yang logis
        Schema::table('anak', function (Blueprint $table) {
            $table->text('alamat')->nullable()->after('nama_ibu');
        });
    }

    public function down(): void
    {
        // 2. Menghapus kolom alamat (hanya kolom baru, tidak akan merusak yang lain)
        Schema::table('anak', function (Blueprint $table) {
            $table->dropColumn('alamat');
        });
    }
};