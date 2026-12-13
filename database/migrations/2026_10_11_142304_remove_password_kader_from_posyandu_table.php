<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration {
    public function up(): void
    {
        // Kolom password_kader tidak digunakan dalam struktur SIPANDA.
        // Password akun Posyandu disimpan pada tabel pengguna.
    }

    public function down(): void
    {
        // Tidak ada perubahan skema yang perlu dibatalkan.
    }
};
