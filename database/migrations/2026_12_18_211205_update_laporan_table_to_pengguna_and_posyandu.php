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
            throw new RuntimeException(
                'Migrasi dibatalkan. Tabel laporan tidak ditemukan.'
            );
        }

        // Pastikan struktur awal sesuai hasil audit database produksi.
        if (
            !Schema::hasColumn('laporan', 'nip_bidan') ||
            !Schema::hasColumn('laporan', 'id_posyandu') ||
            Schema::hasColumn('laporan', 'id_user')
        ) {
            throw new RuntimeException(
                'Migrasi dibatalkan. Struktur tabel laporan tidak sesuai dengan hasil audit.'
            );
        }

        // Pastikan tidak ada laporan baru yang belum memiliki id_user.
        if (DB::table('laporan')->exists()) {
            throw new RuntimeException(
                'Migrasi dibatalkan. Tabel laporan harus kosong sebelum perubahan struktur.'
            );
        }

        if (
            !Schema::hasTable('pengguna') ||
            !Schema::hasTable('posyandu')
        ) {
            throw new RuntimeException(
                'Migrasi dibatalkan. Tabel pengguna atau posyandu tidak ditemukan.'
            );
        }

        // Tambahkan id_user sebagai pemilik laporan.
        Schema::table('laporan', function (Blueprint $table) {
            $table->unsignedBigInteger('id_user');
        });

        // Samakan tipe id_posyandu dengan database lokal.
        DB::statement(
            'ALTER TABLE laporan MODIFY id_posyandu BIGINT UNSIGNED NULL'
        );

        // Samakan enum jenis_laporan dengan database lokal.
        DB::statement(
            "ALTER TABLE laporan
             MODIFY jenis_laporan ENUM('Bulanan', 'Tahunan') NOT NULL"
        );

        // Hapus relasi lama ke Bidan.
        Schema::table('laporan', function (Blueprint $table) {
            $table->dropForeign('laporan_nip_bidan_foreign');
            $table->dropColumn('nip_bidan');
        });

        // Tambahkan relasi sesuai struktur database lokal.
        Schema::table('laporan', function (Blueprint $table) {
            $table->foreign('id_user')
                ->references('id_user')
                ->on('pengguna')
                ->cascadeOnDelete();

            $table->foreign('id_posyandu')
                ->references('id_posyandu')
                ->on('posyandu')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        throw new RuntimeException(
            'Migrasi laporan tidak dapat dibatalkan otomatis karena struktur pemilik laporan sudah berubah.'
        );
    }
};