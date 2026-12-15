<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('pemeriksaan')) {
            return;
        }

        Schema::create('pemeriksaan', function (Blueprint $table) {
            $table->id('id_periksa');

            $table->string('nik_anak');
            $table->foreign('nik_anak')
                ->references('nik_anak')
                ->on('anak')
                ->cascadeOnDelete();

            $table->foreignId('id_posyandu')
                ->constrained('posyandu', 'id_posyandu')
                ->cascadeOnDelete();

            $table->date('tgl_periksa');
            $table->float('berat_badan')->nullable();
            $table->float('tinggi_badan')->nullable();
            $table->float('lingkar_kepala')->nullable();
            $table->text('keluhan')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pemeriksaan');
    }
};
