<?php
require 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

// Test bidan_rina
$user = App\Models\Pengguna::where('username', 'bidan_rina')->first();
echo "=== bidan_rina ===\n";
echo "User: " . $user->username . "\n";
echo "Role: " . $user->role . "\n";
echo "id_posyandu: " . $user->id_posyandu . "\n";
echo "id_posyandu_aktif: " . $user->id_posyandu_aktif . "\n";

$bidan = $user->bidan;
echo "Bidan: " . ($bidan ? $bidan->nip : 'null') . "\n";
echo "Bidan id_user: " . ($bidan ? $bidan->id_user : 'null') . "\n";

$posyandu = $bidan?->posyandu;
echo "Posyandu exists via bidan: " . ($posyandu ? 'yes' : 'no') . "\n";

// Test using pengguna directly
echo "\nPosyandu exists via pengguna: " . ($user->posyandu ? 'yes' : 'no') . "\n";
if ($user->posyandu) {
    echo "Posyandu name: " . $user->posyandu->nama_posyandu . "\n";
}