<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ringkasan_konteks_percakapan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('percakapan_id')->unique()->constrained('percakapan')->cascadeOnDelete();
            $table->longText('ringkasan')->nullable();
            $table->unsignedBigInteger('pesan_terakhir_id')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ringkasan_konteks_percakapan');
    }
};
