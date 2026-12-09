<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::dropIfExists('pengguna_posyandu');
    }

    public function down(): void
    {
        Schema::create('pengguna_posyandu', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_user');
            $table->unsignedBigInteger('id_posyandu');
            $table->timestamps();

            $table->unique(['id_user', 'id_posyandu']);

            $table->foreign('id_user')
                ->references('id_user')
                ->on('pengguna')
                ->onDelete('cascade');

            $table->foreign('id_posyandu')
                ->references('id_posyandu')
                ->on('posyandu')
                ->onDelete('cascade');
        });
    }
};