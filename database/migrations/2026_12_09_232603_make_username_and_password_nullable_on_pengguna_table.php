<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('pengguna', function (Blueprint $table) {
            $table->string('username')->nullable()->change();
            $table->string('password')->nullable()->change();
        });
    }

    public function down(): void
    {
        $hasNullCredentials = DB::table('pengguna')
            ->whereNull('username')
            ->orWhereNull('password')
            ->exists();

        if ($hasNullCredentials) {
            throw new RuntimeException(
                'Rollback dibatalkan karena masih ada akun dengan username atau password NULL.'
            );
        }

        Schema::table('pengguna', function (Blueprint $table) {
            $table->string('username')->nullable(false)->change();
            $table->string('password')->nullable(false)->change();
        });
    }
};
