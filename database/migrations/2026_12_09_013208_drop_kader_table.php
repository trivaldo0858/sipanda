<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration {
    public function up(): void
    {
        // Tabel kader tidak digunakan dalam struktur SIPANDA.
        // Pengelolaan akun menggunakan role Posyandu.
    }

    public function down(): void
    {
        // Tidak ada perubahan skema yang perlu dibatalkan.
    }
};
