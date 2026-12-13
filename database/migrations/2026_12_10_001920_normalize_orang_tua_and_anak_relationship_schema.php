<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration {
    public function up(): void
    {
        // Relasi anak dengan tabel orang_tua tidak digunakan.
        // Anak memiliki akun mandiri menggunakan NIK dan tanggal lahir.
    }

    public function down(): void
    {
        // Tidak ada perubahan skema yang perlu dibatalkan.
    }
};
