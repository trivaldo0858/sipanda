<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Migration ini khusus untuk MySQL.
        // SQLite tidak mendukung dropForeign berdasarkan nama.
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        $laporanMemilikiData = DB::table('laporan')->exists();
        $bidanMemilikiIdUser = Schema::hasColumn('bidan', 'id_user');

        if ($laporanMemilikiData) {
            if (!$bidanMemilikiIdUser) {
                throw new \RuntimeException(
                    'Migrasi dibatalkan. Kolom bidan.id_user tidak tersedia untuk memindahkan pemilik laporan.'
                );
            }

            $laporanTanpaPengguna = DB::table('laporan')
                ->leftJoin('bidan', 'laporan.nip_bidan', '=', 'bidan.nip')
                ->whereNull('bidan.id_user')
                ->exists();

            if ($laporanTanpaPengguna) {
                throw new \RuntimeException(
                    'Migrasi dibatalkan. Ada laporan yang tidak memiliki akun Pengguna terkait.'
                );
            }
        }

        Schema::table('laporan', function (Blueprint $table) {
            $table->unsignedBigInteger('id_user')->nullable();
            $table->unsignedBigInteger('id_posyandu')->nullable();
        });

        if ($laporanMemilikiData) {
            DB::table('laporan')
                ->join('bidan', 'laporan.nip_bidan', '=', 'bidan.nip')
                ->update([
                    'laporan.id_user' => DB::raw('bidan.id_user'),
                ]);
        }

        Schema::table('laporan', function (Blueprint $table) {
            $table->unsignedBigInteger('id_user')
                ->nullable(false)
                ->change();

            $table->dropForeign('laporan_nip_bidan_foreign');
            $table->dropColumn('nip_bidan');
        });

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
        throw new \RuntimeException(
            'Migrasi laporan tidak dapat dibatalkan otomatis karena struktur pemilik laporan sudah berubah.'
        );
    }
};
