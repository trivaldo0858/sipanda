<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('anak', 'id_user')) {
            return;
        }

        $hasUniqueOwnerIndex = collect(Schema::getIndexes('anak'))
            ->contains(fn (array $index) => ($index['unique'] ?? false)
                && ($index['columns'] ?? []) === ['id_user']);

        if (! $hasUniqueOwnerIndex) {
            return;
        }

        Schema::table('anak', function (Blueprint $table) {
            $table->dropUnique(['id_user']);
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('anak', 'id_user')) {
            return;
        }

        $hasUniqueOwnerIndex = collect(Schema::getIndexes('anak'))
            ->contains(fn (array $index) => ($index['unique'] ?? false)
                && ($index['columns'] ?? []) === ['id_user']);

        if ($hasUniqueOwnerIndex) {
            return;
        }

        $hasSiblingRecords = DB::table('anak')
            ->select('id_user')
            ->groupBy('id_user')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($hasSiblingRecords) {
            throw new \RuntimeException(
                'Tidak dapat memulihkan batas satu anak per Orang Tua selama data anak memiliki id_user yang sama.'
            );
        }

        Schema::table('anak', function (Blueprint $table) {
            $table->unique(['id_user']);
        });
    }
};
