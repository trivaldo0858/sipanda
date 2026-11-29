<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lampiran_pesan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pesan_id')->constrained('pesan_percakapan')->cascadeOnDelete();
            $table->string('disk')->default('local');
            $table->string('path');
            $table->string('nama_asli');
            $table->string('mime_type');
            $table->unsignedBigInteger('ukuran');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lampiran_pesan');
    }
};
