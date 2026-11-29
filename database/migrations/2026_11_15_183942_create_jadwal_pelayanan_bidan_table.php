<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal_pelayanan_bidan', function (Blueprint $table) {
            $table->id();
            $table->string('nip_bidan');
            $table->unsignedBigInteger('id_posyandu');
            $table->unsignedTinyInteger('hari'); // 1=Senin ... 7=Minggu
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->timestamps();

            $table->foreign('nip_bidan')->references('nip')->on('bidan')->cascadeOnDelete();
            $table->foreign('id_posyandu')->references('id_posyandu')->on('posyandu')->cascadeOnDelete();
            $table->index(['nip_bidan', 'hari']);
            $table->index(['id_posyandu', 'hari']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_pelayanan_bidan');
    }
};
