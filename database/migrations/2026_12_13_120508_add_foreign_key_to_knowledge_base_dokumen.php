<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('knowledge_base_dokumen', function (Blueprint $table) {
            $table->foreign('versi_id', 'kb_dokumen_versi_id_foreign')
                ->references('id')
                ->on('knowledge_base_versi')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('knowledge_base_dokumen', function (Blueprint $table) {
            $table->dropForeign('kb_dokumen_versi_id_foreign');
        });
    }
};
