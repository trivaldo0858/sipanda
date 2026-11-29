<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $driver = Schema::getConnection()->getDriverName();
        if ($driver === 'sqlite') {
            return;
        }

        DB::statement("
            ALTER TABLE pengguna
            MODIFY role ENUM('SuperAdmin', 'Bidan', 'Posyandu', 'OrangTua')
            NOT NULL
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $driver = Schema::getConnection()->getDriverName();
        if ($driver === 'sqlite') {
            return;
        }

        DB::statement("
            ALTER TABLE pengguna
            MODIFY role ENUM('SuperAdmin', 'Bidan', 'Kader', 'OrangTua')
            NOT NULL
        ");
    }
};
