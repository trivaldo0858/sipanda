<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // 1. Ubah tokenable_id dari BIGINT UNSIGNED menjadi VARCHAR(255) NOT NULL
        Schema::table('personal_access_tokens', function (Blueprint $table) {
            // Mengubah kolom: BIGINT UNSIGNED(20) -> VARCHAR(255) NOT NULL
            // Data lama (integer 5, 6) akan diubah menjadi string "5" dan "6" secara implisit MySQL
            $table->string('tokenable_id', 255)->change();
        });

        // 2. Index gabungan tokenable_type + tokenable_id tetap bekerja
        // Tidak perlu drop/create index karena struktur (tokenable_type, tokenable_id)
        // tetap valid untuk VARCHAR(255) di MariaDB 10.4.32 dengan innodb_large_prefix
    }

    public function down(): void
    {
        // 1. Cek apakah ada token milik model Anak sebelum izinkan rollback
        $anakTokenCount = DB::table('personal_access_tokens')
            ->where('tokenable_type', 'App\Models\Anak')
            ->count();

        if ($anakTokenCount > 0) {
            throw new \Exception(
                'Rollback tidak dapat dilakukan: Masih ada token Anak di tabel personal_access_tokens. '
                . 'Hapus token Anak terlebih dahulu sebelum melakukan rollback.'
            );
        }

        // 2. Cek setiap tokenable_id untuk pastikan bisa dikonversi kembali ke BIGINT UNSIGNED
        $tokens = DB::table('personal_access_tokens')->get();
        
        foreach ($tokens as $token) {
            $idStr = (string) $token->tokenable_id;
            
            // Cek 1: Apakah berisi karakter selain angka?
            if (!ctype_digit($idStr)) {
                throw new \Exception(
                    'Rollback tidak dapat dilakukan: Token memiliki tokenable_id "' . $idStr . '" yang berisi karakter non-angka.'
                );
            }
            
            // Cek 2: Periksa kapasitas menggunakan perbandingan string (BIGINT UNSIGNED maksimal 18446744073709551615)
            if (strlen($idStr) > 20) {
                throw new \Exception(
                    'Rollback tidak dapat dilakukan: Tokenable ID "' . $idStr . '" melebihi kapasitas BIGINT UNSIGNED Maksimal (18446744073709551615, 20 digit).'
                );
            }
            
            // Cek 3: Jika panjang sama dengan 20 digit, lakukan perbandingan leksikografis
            if (strlen($idStr) == 20) {
                $maxBigInt = '18446744073709551615';
                if ($idStr > $maxBigInt) {
                    throw new \Exception(
                        'Rollback tidak dapat dilakukan: Tokenable ID "' . $idStr . '" melebihi kapasitas BIGINT UNSIGNED Maksimal (18446744073709551615).'
                    );
                }
            }
            
            // Cek 3: Apakah memiliki leading zero yang mengubah nilai aslinya?
            // Jika panjang > 1 dan diawali '0', maka nilai akan berubah saat dikonversi ke BIGINT UNSIGNED
            if (strlen($idStr) > 1 && $idStr[0] === '0') {
                throw new \Exception(
                    'Rollback tidak dapat dilakukan: Tokenable ID "' . $idStr . '" memiliki leading zero, yang akan mengubah nilai aslinya saat dikonversi ke BIGINT UNSIGNED.'
                );
            }
        }

        // 3. Jika seluruh pemeriksaan aman, rollback tokenable_id ke BIGINT UNSIGNED
        Schema::table('personal_access_tokens', function (Blueprint $table) {
            $table->unsignedBigInteger('tokenable_id')->change();
        });
    }
};