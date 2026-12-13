<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration {
    public function up(): void
    {
        // Username dan password wajib diisi.
        // Struktur NOT NULL sudah ditetapkan pada migration awal pengguna.
    }

    public function down(): void
    {
        // Tidak ada perubahan skema yang perlu dibatalkan.
    }
};
