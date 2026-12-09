<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('jadwal_posyandu', 'id_kader')) {
            return;
        }

        Schema::table('jadwal_posyandu', function (Blueprint $table) {
            $table->dropForeign(['id_kader']);
            $table->dropColumn('id_kader');
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('jadwal_posyandu', 'id_kader')) {
            return;
        }

        Schema::table('jadwal_posyandu', function (Blueprint $table) {
            $table->unsignedBigInteger('id_kader')->nullable();

            $table->foreign('id_kader')
                ->references('id_kader')
                ->on('kader')
                ->onDelete('cascade');
        });
    }
};
