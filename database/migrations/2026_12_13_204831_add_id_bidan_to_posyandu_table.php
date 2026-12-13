<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('posyandu', function (Blueprint $table) {
            $table->string('id_bidan')->nullable()->after('id_posyandu');

            $table->foreign('id_bidan')
                ->references('nip')
                ->on('bidan')
                ->nullOnDelete();
        });

        // Memindahkan relasi Bidan dari pengguna ke posyandu.
        DB::statement("
            UPDATE posyandu
            INNER JOIN pengguna ON pengguna.id_posyandu = posyandu.id_posyandu
            INNER JOIN bidan ON bidan.id_user = pengguna.id_user
            SET posyandu.id_bidan = bidan.nip
            WHERE pengguna.role = 'Bidan'
        ");
    }

    public function down(): void
    {
        Schema::table('posyandu', function (Blueprint $table) {
            $table->dropForeign(['id_bidan']);
            $table->dropColumn('id_bidan');
        });
    }
};
