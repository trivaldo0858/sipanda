<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration {
    public function up(): void
    {
        // Tidak diperlukan. Struktur baru sudah ditangani
        // oleh migration create_orang_tua dan create_anak.
    }

    public function down(): void
    {
        // Tidak ada perubahan yang perlu dibatalkan.
    }
};