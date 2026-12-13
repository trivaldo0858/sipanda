<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration {
    public function up(): void
    {
        // Tabel users tidak digunakan.
        // Autentikasi menggunakan tabel pengguna.
        // Reset password tidak digunakan.
        // Session disimpan menggunakan file.
    }

    public function down(): void
    {
        // Tidak ada perubahan skema yang perlu dibatalkan.
    }
};
