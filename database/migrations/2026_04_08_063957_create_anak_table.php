<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('anak', function (Blueprint $table) {
            $table->string('nik_anak')->primary();
            $table->unsignedBigInteger('id_user');
            $table->unsignedBigInteger('id_posyandu');

            $table->string('nama_anak');
            $table->date('tgl_lahir');
            $table->enum('jenis_kelamin', ['L', 'P']);
            $table->string('nama_ayah')->nullable();
            $table->string('nama_ibu');

            $table->timestamps();

            $table->unique('id_user');

            $table->foreign('id_user')
                ->references('id_user')
                ->on('orang_tua')
                ->onDelete('cascade');

            $table->foreign('id_posyandu')
                ->references('id_posyandu')
                ->on('posyandu')
                ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('anak');
    }
};