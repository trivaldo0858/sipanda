<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('jadwal_posyandu', 'id_kader')) {
            return;
        }

        $foreignKeys = DB::select("
            SELECT CONSTRAINT_NAME
            FROM information_schema.KEY_COLUMN_USAGE
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'jadwal_posyandu'
              AND COLUMN_NAME = 'id_kader'
              AND REFERENCED_TABLE_NAME IS NOT NULL
        ");

        foreach ($foreignKeys as $foreignKey) {
            DB::statement(
                'ALTER TABLE jadwal_posyandu DROP FOREIGN KEY `' .
                $foreignKey->CONSTRAINT_NAME . '`'
            );
        }

        Schema::table('jadwal_posyandu', function (Blueprint $table) {
            $table->dropColumn('id_kader');
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('jadwal_posyandu', 'id_kader')) {
            return;
        }

        Schema::table('jadwal_posyandu', function (Blueprint $table) {
            $table->unsignedBigInteger('id_kader')->nullable();
        });
    }
};
