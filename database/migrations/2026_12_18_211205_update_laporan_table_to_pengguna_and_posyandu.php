<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        if (!Schema::hasTable('laporan')) {
            return;
        }

        // Tambahkan kolom kepemilikan laporan bila belum tersedia.
        if (!Schema::hasColumn('laporan', 'id_user')) {
            Schema::table('laporan', function (Blueprint $table) {
                $table->unsignedBigInteger('id_user')->nullable();
            });
        }

        if (!Schema::hasColumn('laporan', 'id_posyandu')) {
            Schema::table('laporan', function (Blueprint $table) {
                $table->unsignedBigInteger('id_posyandu')->nullable();
            });
        }

        // Pindahkan data laporan lama (berdasarkan NIP bidan) ke id_user.
        if (
            Schema::hasColumn('laporan', 'nip_bidan') &&
            Schema::hasTable('bidan') &&
            Schema::hasColumn('bidan', 'id_user')
        ) {
            DB::statement(
                'UPDATE laporan l
                 JOIN bidan b ON b.nip = l.nip_bidan
                 SET l.id_user = b.id_user
                 WHERE l.id_user IS NULL'
            );
        }

        // Hapus foreign key lama dan kolom nip_bidan bila masih ada.
        if (Schema::hasColumn('laporan', 'nip_bidan')) {
            try {
                Schema::table('laporan', function (Blueprint $table) {
                    $table->dropForeign('laporan_nip_bidan_foreign');
                });
            } catch (\Throwable $exception) {
                // Foreign key mungkin sudah tidak ada.
            }

            Schema::table('laporan', function (Blueprint $table) {
                $table->dropColumn('nip_bidan');
            });
        }

        // Samakan tipe kolom dengan database baru.
        if (Schema::hasColumn('laporan', 'jenis_laporan')) {
            DB::statement(
                "ALTER TABLE laporan
                 MODIFY jenis_laporan ENUM('Bulanan', 'Tahunan') NOT NULL"
            );
        } else {
            DB::statement(
                "ALTER TABLE laporan
                 ADD jenis_laporan ENUM('Bulanan', 'Tahunan') NOT NULL"
            );
        }

        if (Schema::hasColumn('laporan', 'id_posyandu')) {
            DB::statement(
                'ALTER TABLE laporan MODIFY id_posyandu BIGINT UNSIGNED NULL'
            );
        }

        if (Schema::hasColumn('laporan', 'id_user')) {
            DB::statement(
                'ALTER TABLE laporan MODIFY id_user BIGINT UNSIGNED NULL'
            );
        }

        // Tambahkan foreign key baru bila belum tersedia.
        if (
            Schema::hasTable('pengguna') &&
            Schema::hasColumn('laporan', 'id_user')
        ) {
            try {
                Schema::table('laporan', function (Blueprint $table) {
                    $table->foreign('id_user')
                        ->references('id_user')
                        ->on('pengguna')
                        ->cascadeOnDelete();
                });
            } catch (\Throwable $exception) {
                // Foreign key sudah tersedia.
            }
        }

        if (
            Schema::hasTable('posyandu') &&
            Schema::hasColumn('laporan', 'id_posyandu')
        ) {
            try {
                Schema::table('laporan', function (Blueprint $table) {
                    $table->foreign('id_posyandu')
                        ->references('id_posyandu')
                        ->on('posyandu')
                        ->nullOnDelete();
                });
            } catch (\Throwable $exception) {
                // Foreign key sudah tersedia.
            }
        }
    }

    public function down(): void
    {
        // Perubahan struktur laporan tidak dibatalkan otomatis agar data aman.
    }
};
