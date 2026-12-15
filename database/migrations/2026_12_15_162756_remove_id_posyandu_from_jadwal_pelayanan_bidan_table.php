<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('jadwal_pelayanan_bidan', function (Blueprint $table) {
            $table->dropForeign(['id_posyandu']);
            $table->dropIndex(['id_posyandu', 'hari']);
            $table->dropColumn('id_posyandu');
        });
    }

    public function down(): void
    {
        Schema::table('jadwal_pelayanan_bidan', function (Blueprint $table) {
            $table->unsignedBigInteger('id_posyandu')->nullable();

            $table->foreign('id_posyandu')
                ->references('id_posyandu')
                ->on('posyandu')
                ->cascadeOnDelete();

            $table->index(['id_posyandu', 'hari']);
        });
    }
};
