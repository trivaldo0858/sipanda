<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration {
    public function up(): void
    {
        // Kolom id_user tidak digunakan dalam struktur notifikasi SIPANDA.
        // Penerima notifikasi menggunakan nik_anak.
    }

    public function down(): void
    {
        // Tidak ada perubahan skema yang perlu dibatalkan.
    }
};
