<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (
            !Schema::hasColumn('orang_tua', 'nama_ibu') ||
            !Schema::hasColumn('orang_tua', 'nama_ayah')
        ) {
            throw new RuntimeException(
                'Kolom nama orang tua belum tersedia di tabel orang_tua.'
            );
        }

        $anakTanpaOrangTua = DB::table('anak as a')
            ->leftJoin('orang_tua as ot', 'ot.id_user', '=', 'a.id_user')
            ->whereNull('ot.id_user')
            ->count();

        if ($anakTanpaOrangTua > 0) {
            throw new RuntimeException(
                'Migration dibatalkan: terdapat anak tanpa data orang tua.'
            );
        }

        DB::statement("
            UPDATE orang_tua AS ot
            INNER JOIN anak AS a
                ON a.id_user = ot.id_user
            SET
                ot.nama_ibu = a.nama_ibu,
                ot.nama_ayah = COALESCE(a.nama_ayah, ot.nama_ayah)
        ");

        $namaIbuKosong = DB::table('orang_tua')
            ->whereNull('nama_ibu')
            ->orWhere('nama_ibu', '')
            ->exists();

        $namaAyahKosong = DB::table('orang_tua')
            ->whereNull('nama_ayah')
            ->orWhere('nama_ayah', '')
            ->exists();

        if ($namaIbuKosong || $namaAyahKosong) {
            throw new RuntimeException(
                'Migration dibatalkan: nama ibu atau ayah masih kosong.'
            );
        }

        Schema::table('orang_tua', function (Blueprint $table) {
            $table->string('nama_ayah')->nullable(false)->change();
        });

        $kolomAnak = [];

        if (Schema::hasColumn('anak', 'nama_ibu')) {
            $kolomAnak[] = 'nama_ibu';
        }

        if (Schema::hasColumn('anak', 'nama_ayah')) {
            $kolomAnak[] = 'nama_ayah';
        }

        if (!empty($kolomAnak)) {
            Schema::table('anak', function (Blueprint $table) use ($kolomAnak) {
                $table->dropColumn($kolomAnak);
            });
        }
    }

    public function down(): void
    {
        throw new RuntimeException(
            'Rollback migration ini memerlukan pemulihan data secara manual.'
        );
    }
};
