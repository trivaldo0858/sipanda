<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('ringkasan_konteks_percakapan', function (Blueprint $table) {
            $table->foreign('pesan_terakhir_id', 'ringkasan_pesan_terakhir_id_foreign')
                ->references('id')
                ->on('pesan_percakapan')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('ringkasan_konteks_percakapan', function (Blueprint $table) {
            $table->dropForeign('ringkasan_pesan_terakhir_id_foreign');
        });
    }
};
