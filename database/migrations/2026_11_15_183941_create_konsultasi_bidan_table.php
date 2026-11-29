<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('konsultasi_bidan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('percakapan_id')->constrained('percakapan')->cascadeOnDelete();
            $table->string('nik_anak');
            $table->unsignedBigInteger('id_posyandu');
            $table->string('nip_bidan')->nullable();
            $table->enum('status', ['menunggu', 'sedang_dilayani', 'selesai', 'dibatalkan'])->default('menunggu');
            $table->timestamp('diminta_at')->nullable();
            $table->timestamp('diterima_at')->nullable();
            $table->timestamp('selesai_at')->nullable();
            $table->timestamp('dibatalkan_otomatis_at')->nullable();
            $table->timestamp('last_activity_at')->nullable();
            $table->timestamps();

            $table->foreign('nik_anak')->references('nik_anak')->on('anak')->cascadeOnDelete();
            $table->foreign('id_posyandu')->references('id_posyandu')->on('posyandu')->cascadeOnDelete();
            $table->foreign('nip_bidan')->references('nip')->on('bidan')->nullOnDelete();
            $table->index(['nip_bidan', 'status']);
            $table->index(['id_posyandu', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('konsultasi_bidan');
    }
};
