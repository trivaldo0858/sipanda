<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('knowledge_base_dokumen', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('versi_id')->nullable();
            $table->string('topik');
            $table->string('judul');
            $table->string('institusi');
            $table->date('tanggal_publikasi')->nullable();
            $table->string('url_sumber');
            $table->longText('konten')->nullable();
            $table->text('ringkasan')->nullable();
            $table->boolean('terverifikasi')->default(true);
            $table->timestamps();

            $table->index(['topik', 'versi_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('knowledge_base_dokumen');
    }
};
