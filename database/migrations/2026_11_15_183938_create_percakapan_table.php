<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('percakapan', function (Blueprint $table) {
            $table->id();
            $table->string('nik_anak');
            $table->unsignedBigInteger('id_posyandu')->nullable();
            $table->string('judul')->nullable();
            $table->string('kategori_awal')->nullable();
            $table->timestamp('last_activity_at')->nullable();
            $table->timestamps();

            $table->unique('nik_anak');
            $table->foreign('nik_anak')->references('nik_anak')->on('anak')->onDelete('cascade');
            $table->foreign('id_posyandu')->references('id_posyandu')->on('posyandu')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('percakapan');
    }
};
