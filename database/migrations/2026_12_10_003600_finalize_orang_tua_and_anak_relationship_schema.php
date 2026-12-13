<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration {
    public function up(): void
    {
        // Finalisasi relasi dengan tabel orang_tua tidak diperlukan.
        // Tabel anak tidak memiliki id_user atau nik_orang_tua.
    }

    public function down(): void
    {
        // Tidak ada perubahan skema yang perlu dibatalkan.
    }
};
