<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('posyandu', function (Blueprint $table) {
            $table->string('id_bidan')->nullable()->after('id_posyandu');

            $table->foreign('id_bidan')
                ->references('nip')
                ->on('bidan')
                ->nullOnDelete();
        });

        // Memindahkan relasi Bidan dari pengguna ke Posyandu.
        $relasiBidan = DB::table('posyandu')
            ->join(
                'pengguna',
                'pengguna.id_posyandu',
                '=',
                'posyandu.id_posyandu'
            )
            ->join(
                'bidan',
                'bidan.id_user',
                '=',
                'pengguna.id_user'
            )
            ->where('pengguna.role', 'Bidan')
            ->select([
                'posyandu.id_posyandu',
                'bidan.nip',
            ])
            ->get();

        foreach ($relasiBidan as $relasi) {
            DB::table('posyandu')
                ->where('id_posyandu', $relasi->id_posyandu)
                ->update([
                    'id_bidan' => $relasi->nip,
                ]);
        }
    }

    public function down(): void
    {
        Schema::table('posyandu', function (Blueprint $table) {
            $table->dropForeign(['id_bidan']);
            $table->dropColumn('id_bidan');
        });
    }
};
