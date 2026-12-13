<?php

namespace Database\Seeders;

use App\Models\Pengguna;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        Pengguna::firstOrCreate(
            ['username' => 'superadmin'],
            [
                'password' => Hash::make('admin123'),
                'role' => 'SuperAdmin',
                'id_posyandu' => null,
                'id_posyandu_aktif' => null,
            ]
        );

        $this->call([
            JenisVaksinSeeder::class,
            JadwalImunisasiSeeder::class,
            ReferensiAntropometriWhoSeeder::class,
        ]);
    }
}