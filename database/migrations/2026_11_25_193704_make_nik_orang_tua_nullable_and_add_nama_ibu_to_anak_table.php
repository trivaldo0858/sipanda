<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('anak', function (Blueprint $table) {
            $table->string('nik_orang_tua')
                ->nullable()
                ->change();

            $table->string('nama_ibu')
                ->nullable()
                ->after('nama_ayah');
        });
    }

    public function down(): void
    {
        if (DB::table('anak')->whereNull('nik_orang_tua')->exists()) {
            throw new RuntimeException(
                'Migration tidak dapat dibatalkan karena masih ada anak tanpa nik_orang_tua.'
            );
        }

        Schema::table('anak', function (Blueprint $table) {
            $table->dropColumn('nama_ibu');

            $table->string('nik_orang_tua')
                ->nullable(false)
                ->change();
        });
    }
};