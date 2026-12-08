
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'sqlite') {
            return;
        }

        // Tahap 1: Izinkan kedua role sementara.
        DB::statement("
            ALTER TABLE pengguna
            MODIFY role ENUM(
                'SuperAdmin',
                'Bidan',
                'Kader',
                'Posyandu',
                'OrangTua'
            ) NOT NULL DEFAULT 'OrangTua'
        ");

        // Tahap 2: Konversi akun Kader menjadi Posyandu.
        DB::table('pengguna')
            ->where('role', 'Kader')
            ->update(['role' => 'Posyandu']);

        // Tahap 3: Hapus Kader dari enum.
        DB::statement("
            ALTER TABLE pengguna
            MODIFY role ENUM(
                'SuperAdmin',
                'Bidan',
                'Posyandu',
                'OrangTua'
            ) NOT NULL DEFAULT 'OrangTua'
        ");
    }

    public function down(): void
    {
        throw new RuntimeException(
            'Migration perubahan role tidak dapat di-rollback otomatis karena dapat mengubah role akun Posyandu.'
        );
    }
};
