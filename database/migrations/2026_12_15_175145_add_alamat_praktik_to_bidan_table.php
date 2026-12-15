<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('bidan', function (Blueprint $table) {
            $table->text('alamat_praktik')->nullable()->after('no_telp');
        });
    }

    public function down(): void
    {
        Schema::table('bidan', function (Blueprint $table) {
            $table->dropColumn('alamat_praktik');
        });
    }
};