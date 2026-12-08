
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /*
         * 1. Pemeriksaan data lama sebelum mengubah struktur.
         */

        $dataTidakLengkap = DB::table('anak as a')
            ->leftJoin('orang_tua as ot', 'ot.nik_orang_tua', '=', 'a.nik_orang_tua')
            ->leftJoin('pengguna as p', 'p.id_user', '=', 'ot.id_user')
            ->where(function ($query) {
                $query->whereNull('ot.id_user')
                    ->orWhereNull('p.id_user')
                    ->orWhereNull('p.id_posyandu')
                    ->orWhereNull('ot.nama_ibu');
            })
            ->count();

        if ($dataTidakLengkap > 0) {
            throw new RuntimeException(
                'Migration dibatalkan: ditemukan data anak yang belum memiliki relasi lengkap.'
            );
        }

        $orangTuaDuplikat = DB::table('orang_tua')
            ->select('id_user')
            ->groupBy('id_user')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($orangTuaDuplikat) {
            throw new RuntimeException(
                'Migration dibatalkan: terdapat id_user orang tua yang duplikat.'
            );
        }

        $anakDuplikat = DB::table('anak as a')
            ->join('orang_tua as ot', 'ot.nik_orang_tua', '=', 'a.nik_orang_tua')
            ->select('ot.id_user')
            ->groupBy('ot.id_user')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($anakDuplikat) {
            throw new RuntimeException(
                'Migration dibatalkan: terdapat lebih dari satu anak untuk id_user yang sama.'
            );
        }

        /*
         * 2. Tambahkan kolom hanya jika belum tersedia.
         * Ini membantu jika migration sebelumnya gagal sebagian.
         */

        $tambahIdUser = !Schema::hasColumn('anak', 'id_user');
        $tambahIdPosyandu = !Schema::hasColumn('anak', 'id_posyandu');
        $tambahNamaIbu = !Schema::hasColumn('anak', 'nama_ibu');
        $tambahNamaAyah = !Schema::hasColumn('anak', 'nama_ayah');

        if ($tambahIdUser || $tambahIdPosyandu || $tambahNamaIbu || $tambahNamaAyah) {
            Schema::table('anak', function (Blueprint $table) use (
                $tambahIdUser,
                $tambahIdPosyandu,
                $tambahNamaIbu,
                $tambahNamaAyah
            ) {
                if ($tambahIdUser) {
                    $table->unsignedBigInteger('id_user')->nullable();
                }

                if ($tambahIdPosyandu) {
                    $table->unsignedBigInteger('id_posyandu')->nullable();
                }

                if ($tambahNamaIbu) {
                    $table->string('nama_ibu')->nullable();
                }

                if ($tambahNamaAyah) {
                    $table->string('nama_ayah')->nullable();
                }
            });
        }

        /*
         * 3. Pindahkan data dari struktur lama.
         */

        DB::statement("
            UPDATE anak AS a
            INNER JOIN orang_tua AS ot
                ON ot.nik_orang_tua = a.nik_orang_tua
            INNER JOIN pengguna AS p
                ON p.id_user = ot.id_user
            SET
                a.id_user = ot.id_user,
                a.id_posyandu = p.id_posyandu,
                a.nama_ibu = ot.nama_ibu,
                a.nama_ayah = ot.nama_ayah
        ");

        $dataBelumLengkap = DB::table('anak')
            ->whereNull('id_user')
            ->orWhereNull('id_posyandu')
            ->orWhereNull('nama_ibu')
            ->count();

        if ($dataBelumLengkap > 0) {
            throw new RuntimeException(
                'Migration dibatalkan: pemindahan data anak belum lengkap.'
            );
        }

        /*
         * 4. Periksa keberadaan index dan foreign key.
         */

        $database = Schema::getConnection()->getDatabaseName();

        $indexAda = function (string $table, string $index) use ($database): bool {
            return DB::table('information_schema.statistics')
                ->where('table_schema', $database)
                ->where('table_name', $table)
                ->where('index_name', $index)
                ->exists();
        };

        $foreignKeyAda = function (string $table, string $foreignKey) use ($database): bool {
            return DB::table('information_schema.table_constraints')
                ->where('constraint_schema', $database)
                ->where('table_name', $table)
                ->where('constraint_name', $foreignKey)
                ->where('constraint_type', 'FOREIGN KEY')
                ->exists();
        };

        /*
         * 5. Pastikan id_user orang tua unik.
         */

        if (!$indexAda('orang_tua', 'orang_tua_id_user_unique')) {
            Schema::table('orang_tua', function (Blueprint $table) {
                $table->unique('id_user', 'orang_tua_id_user_unique');
            });
        }

        /*
         * 6. Sesuaikan kolom dengan struktur aplikasi.
         */

        DB::statement("
            ALTER TABLE anak
                MODIFY id_user BIGINT UNSIGNED NOT NULL,
                MODIFY id_posyandu BIGINT UNSIGNED NOT NULL,
                MODIFY nama_ibu VARCHAR(255) NOT NULL
        ");

        /*
         * 7. Tambahkan unique index anak.
         */

        if (!$indexAda('anak', 'anak_id_user_unique')) {
            Schema::table('anak', function (Blueprint $table) {
                $table->unique('id_user', 'anak_id_user_unique');
            });
        }

        /*
         * 8. Tambahkan foreign key jika belum tersedia.
         */

        if (!$foreignKeyAda('anak', 'anak_id_user_foreign')) {
            Schema::table('anak', function (Blueprint $table) {
                $table->foreign('id_user', 'anak_id_user_foreign')
                    ->references('id_user')
                    ->on('orang_tua')
                    ->onDelete('cascade');
            });
        }

        if (!$foreignKeyAda('anak', 'anak_id_posyandu_foreign')) {
            Schema::table('anak', function (Blueprint $table) {
                $table->foreign('id_posyandu', 'anak_id_posyandu_foreign')
                    ->references('id_posyandu')
                    ->on('posyandu')
                    ->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        throw new RuntimeException(
            'Rollback migration ini memerlukan prosedur manual untuk melindungi data produksi.'
        );
    }
};
