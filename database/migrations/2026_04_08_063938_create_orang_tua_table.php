<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration {
    public function up(): void
    {
        // Tabel orang_tua tidak digunakan dalam struktur SIPANDA.
        // Data orang tua disimpan langsung pada tabel anak.
    }

    public function down(): void
    {
        // Tidak ada perubahan skema yang perlu dibatalkan.
    }
};
