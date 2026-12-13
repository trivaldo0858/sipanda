<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration {
    public function up(): void
    {
        // Sinkronisasi dengan tabel orang_tua tidak diperlukan.
        // Data nama ayah dan nama ibu tetap berada pada tabel anak.
    }

    public function down(): void
    {
        // Tidak ada perubahan skema yang perlu dibatalkan.
    }
};
