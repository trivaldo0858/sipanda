<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(): void
    {
        Schema::dropIfExists('kader');
    }

    public function down(): void
    {
        Schema::create('kader', function (Blueprint $table) {
            $table->id('id_kader');
            $table->unsignedBigInteger('id_user');
            $table->string('nama_kader');
            $table->string('wilayah')->nullable();
            $table->unsignedBigInteger('id_posyandu')->nullable();
            $table->timestamps();

            $table->foreign('id_user')
                ->references('id_user')
                ->on('pengguna')
                ->onDelete('cascade');

            $table->foreign('id_posyandu')
                ->references('id_posyandu')
                ->on('posyandu')
                ->onDelete('set null');
        });
    }
};