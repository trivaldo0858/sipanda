<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration {
    public function up(): void
    {
        // Relasi akun Orang Tua dan Anak tidak digunakan.
        // Setiap Anak memiliki akun mandiri tanpa kolom id_user.
    }

    public function down(): void
    {
        // Tidak ada perubahan skema yang perlu dibatalkan.
    }
};
