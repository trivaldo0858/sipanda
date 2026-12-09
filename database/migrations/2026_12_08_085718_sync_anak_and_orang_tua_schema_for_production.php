<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        /*
         * Pastikan struktur tabel sesuai dengan skema lokal.
         */
        if (!Schema::hasColumn('orang_tua', 'nama_ayah')) {
            Schema::table('orang_tua', function (Blueprint $table) {
                $table->string('nama_ayah')->nullable();
            });
        }

        /*
         * Struktur lokal sudah menggunakan id_user
         * sebagai relasi antara anak dan orang tua.
         */
        if (
            Schema::hasColumn('anak', 'id_user') &&
            !Schema::hasColumn('orang_tua', 'nik_orang_tua')
        ) {
            $dataTidakLengkap = DB::table('anak as a')
                ->leftJoin('orang_tua as ot', 'ot.id_user', '=', 'a.id_user')
                ->whereNull('ot.id_user')
                ->count();

            if ($dataTidakLengkap > 0) {
                throw new RuntimeException(
                    'Migration dibatalkan: ditemukan anak tanpa data orang tua.'
                );
            }

            /*
             * Pindahkan nama orang tua dari anak
             * ke tabel orang_tua.
             */
            DB::statement("
    UPDATE orang_tua AS ot
    INNER JOIN anak AS a
        ON a.id_user = ot.id_user
    SET
        ot.nama_ibu = a.nama_ibu,
        ot.nama_ayah = COALESCE(a.nama_ayah, ot.nama_ayah)
");

            return;
        }

        /*
         * Jika database masih menggunakan struktur lama,
         * hentikan migration agar tidak mengubah data
         * tanpa prosedur migrasi khusus.
         */
        throw new RuntimeException(
            'Struktur database masih menggunakan skema lama. '
            . 'Diperlukan migration khusus untuk normalisasi struktur lama.'
        );
    }

    public function down(): void
    {
        throw new RuntimeException(
            'Rollback memerlukan pemeriksaan manual untuk menjaga data orang tua.'
        );
    }
};
