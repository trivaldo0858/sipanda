<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration {
    public function up(): void
    {
        // Kolom id_posyandu tidak diperlukan pada tabel bidan.
        // Relasi Posyandu disimpan pada tabel pengguna.
    }

    public function down(): void
    {
        // Tidak ada perubahan skema yang perlu dibatalkan.
    }
};
