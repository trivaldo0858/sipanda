<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        /*
         * 1. Lepaskan seluruh foreign key dari tabel anak
         *    yang mengarah ke tabel orang_tua.
         */
        $foreignKeys = DB::select("
            SELECT CONSTRAINT_NAME
            FROM information_schema.KEY_COLUMN_USAGE
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'anak'
              AND REFERENCED_TABLE_NAME = 'orang_tua'
        ");

        foreach ($foreignKeys as $foreignKey) {
            DB::statement(
                'ALTER TABLE anak DROP FOREIGN KEY '
                . '`' . $foreignKey->CONSTRAINT_NAME . '`'
            );
        }

        /*
         * 2. Hapus kolom nik_orang_tua dari tabel anak.
         */
        if (Schema::hasColumn('anak', 'nik_orang_tua')) {
            if ($this->indexExists('anak', 'anak_nik_orang_tua_foreign')) {
                DB::statement(
                    'ALTER TABLE anak DROP INDEX anak_nik_orang_tua_foreign'
                );
            }

            DB::statement(
                'ALTER TABLE anak DROP COLUMN nik_orang_tua'
            );
        }

        /*
         * 3. Normalisasi primary key tabel orang_tua.
         *    Bagian ini hanya dijalankan jika masih ada
         *    kolom nik_orang_tua dari struktur lama.
         */

        if (Schema::hasColumn('orang_tua', 'nik_orang_tua')) {
            DB::statement("
        ALTER TABLE orang_tua
        DROP PRIMARY KEY,
        DROP INDEX orang_tua_id_user_unique,
        DROP COLUMN nik_orang_tua,
        ADD PRIMARY KEY (id_user)
    ");
        }


        /*
         * 4. Pastikan anak.id_user memiliki UNIQUE.
         *    Hapus index non-unique lama jika masih ada.
         */
        if ($this->indexExists('anak', 'anak_id_user_foreign')) {
            DB::statement(
                'ALTER TABLE anak DROP INDEX anak_id_user_foreign'
            );
        }

        if (!$this->uniqueIndexExists('anak', 'id_user')) {
            DB::statement("
                ALTER TABLE anak
                ADD UNIQUE KEY anak_id_user_unique (id_user)
            ");
        }

        /*
         * 5. Hubungkan kembali anak dengan orang_tua.
         */
        DB::statement("
            ALTER TABLE anak
            ADD CONSTRAINT anak_id_user_foreign
            FOREIGN KEY (id_user)
            REFERENCES orang_tua (id_user)
            ON DELETE CASCADE
        ");
    }

    private function indexExists(string $table, string $index): bool
    {
        return DB::table('information_schema.statistics')
            ->where('table_schema', DB::raw('DATABASE()'))
            ->where('table_name', $table)
            ->where('index_name', $index)
            ->exists();
    }

    private function uniqueIndexExists(string $table, string $column): bool
    {
        return DB::table('information_schema.statistics')
            ->where('table_schema', DB::raw('DATABASE()'))
            ->where('table_name', $table)
            ->where('column_name', $column)
            ->where('non_unique', 0)
            ->exists();
    }

    public function down(): void
    {
        throw new RuntimeException(
            'Rollback otomatis dibatalkan. Perubahan struktur perlu diperiksa manual.'
        );
    }
};
