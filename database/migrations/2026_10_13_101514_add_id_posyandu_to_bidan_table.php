<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration {
    public function up(): void
    {
        // Kolom id_posyandu dan foreign key sudah tersedia di database produksi.
    }

    public function down(): void
    {
        // Tidak menghapus kolom dan relasi yang sudah ada.
    }
};