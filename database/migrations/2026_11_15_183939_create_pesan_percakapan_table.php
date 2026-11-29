<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pesan_percakapan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('percakapan_id')->constrained('percakapan')->cascadeOnDelete();
            $table->enum('pengirim', ['orang_tua', 'ai', 'bidan', 'sistem']);
            $table->unsignedBigInteger('id_user_bidan')->nullable();
            $table->text('isi')->nullable();
            $table->json('sumber')->nullable();
            $table->string('tipe_pesan')->default('text');
            $table->json('meta')->nullable();
            $table->timestamp('dibaca_orang_tua_at')->nullable();
            $table->timestamp('dibaca_bidan_at')->nullable();
            $table->timestamps();

            $table->foreign('id_user_bidan')->references('id_user')->on('pengguna')->nullOnDelete();
            $table->index(['percakapan_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesan_percakapan');
    }
};
