<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration {
    public function up(): void
    {
        // Struktur role sudah ditetapkan pada migration awal pengguna.
        // Role yang digunakan: SuperAdmin, Posyandu, dan Bidan.
    }

    public function down(): void
    {
        // Tidak ada perubahan skema yang perlu dibatalkan.
    }
};
