<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Lepaskan relasi anak ke orang tua sementara.
        DB::statement(
            'ALTER TABLE anak DROP FOREIGN KEY anak_id_user_foreign'
        );

        // Jika database masih memiliki kolom NIK orang tua,
        // lepaskan foreign key lama yang menggunakan kolom tersebut.
        if (Schema::hasColumn('anak', 'nik_orang_tua')) {
            DB::statement(
                'ALTER TABLE anak DROP FOREIGN KEY anak_nik_orang_tua_foreign'
            );
        }

        // Hapus batasan satu orang tua hanya boleh memiliki satu anak.
        DB::statement(
            'ALTER TABLE anak DROP INDEX anak_id_user_unique'
        );

        // Normalisasi tabel orang_tua jika masih menggunakan struktur lama.
        if (Schema::hasColumn('orang_tua', 'nik_orang_tua')) {
            DB::statement("
                ALTER TABLE orang_tua
                DROP PRIMARY KEY,
                DROP INDEX orang_tua_id_user_unique,
                MODIFY nik_orang_tua VARCHAR(255) NULL,
                ADD PRIMARY KEY (id_user),
                ADD UNIQUE KEY orang_tua_nik_orang_tua_unique (nik_orang_tua)
            ");

            DB::statement("
                ALTER TABLE anak
                MODIFY nik_orang_tua VARCHAR(255) NULL
            ");
        }

        // Hubungkan kembali anak dengan orang tua melalui id_user.
        DB::statement("
            ALTER TABLE anak
            ADD CONSTRAINT anak_id_user_foreign
            FOREIGN KEY (id_user)
            REFERENCES orang_tua (id_user)
            ON DELETE CASCADE
        ");
    }

    public function down(): void
    {
        throw new RuntimeException(
            'Rollback otomatis dibatalkan. Perubahan relasi perlu diperiksa manual.'
        );
    }
};
