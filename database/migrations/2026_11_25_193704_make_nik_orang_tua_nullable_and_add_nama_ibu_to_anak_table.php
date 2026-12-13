<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration {
    public function up(): void
    {
        // Perubahan tidak diperlukan.
        // nama_ibu sudah tersedia pada migration awal tabel anak.
        // Tabel orang_tua tidak digunakan dalam SIPANDA.
    }

    public function down(): void
    {
        // Tidak ada perubahan skema yang perlu dibatalkan.
    }
};
