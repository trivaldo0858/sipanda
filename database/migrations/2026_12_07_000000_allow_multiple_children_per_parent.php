<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration {
    public function up(): void
    {
        // UNIQUE anak.id_user tetap dipertahankan.
        // Satu akun Orang Tua hanya memiliki satu Anak.
    }

    public function down(): void
    {
        // Tidak ada perubahan struktur database.
    }
};
