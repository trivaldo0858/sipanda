<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class JenisVaksinSeeder extends Seeder
{
    public function run(): void
    {
        $vaksinList = [
            ['nama_vaksin' => 'BCG', 'deskripsi' => 'Vaksin tuberkulosis'],
            ['nama_vaksin' => 'Hepatitis B', 'deskripsi' => 'Vaksin Hepatitis B'],
            ['nama_vaksin' => 'DPT-HB-Hib', 'deskripsi' => 'Vaksin kombinasi'],
            ['nama_vaksin' => 'Polio', 'deskripsi' => 'Vaksin polio'],
            ['nama_vaksin' => 'Campak', 'deskripsi' => 'Vaksin campak rubela'],
            ['nama_vaksin' => 'IPV', 'deskripsi' => 'Vaksin polio suntik'],
            ['nama_vaksin' => 'PCV', 'deskripsi' => 'Vaksin pneumokokus'],
            ['nama_vaksin' => 'Rotavirus', 'deskripsi' => 'Vaksin rotavirus'],
            ['nama_vaksin' => 'JE', 'deskripsi' => 'Vaksin Japanese Encephalitis'],
        ];

        foreach ($vaksinList as $vaksin) {
            DB::table('jenis_vaksin')->updateOrInsert(
                ['nama_vaksin' => $vaksin['nama_vaksin']],
                [
                    'deskripsi' => $vaksin['deskripsi'],
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }
    }
}