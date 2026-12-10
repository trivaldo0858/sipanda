<?php
require 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "=== Testing Bidan Login Flow Logic ===\n\n";

// Test the fixed middleware logic directly

// Test bidan_sari
$user = App\Models\Pengguna::where('username', 'bidan_sari')->first();

echo "--- bidan_sari ---\n";
echo "Username: " . $user->username . "\n";
echo "Role: " . $user->role . "\n";
echo "isBidan: " . ($user->isBidan() ? 'true' : 'false') . "\n";

// This is the fixed middleware check
$idPosyandu = $user->id_posyandu;
$posyanduExists = $user->posyandu()->exists();

echo "id_posyandu: " . $idPosyandu . "\n";
echo "posyandu()->exists(): " . ($posyanduExists ? 'true' : 'false') . "\n";
echo "Combined check result: " . ($idPosyandu && $posyanduExists ? 'PASS' : 'FAIL') . "\n";

if ($idPosyandu && $posyanduExists) {
    $posyandu = $user->posyandu;
    echo "Wilayah tugas: " . $posyandu->nama_posyandu . " (id: " . $posyandu->id_posyandu . ")\n";
} else {
    echo "Wilayah tugas: FAIL - tidak valid\n";
}

echo "\n--- bidan_rina ---\n";
// Test biden_rina
$user2 = App\Models\Pengguna::where('username', 'bidan_rina')->first();

echo "Username: " . $user2->username . "\n";
echo "Role: " . $user2->role . "\n";
echo "isBidan: " . ($user2->isBidan() ? 'true' : 'false') . "\n";

$idPosyandu2 = $user2->id_posyandu;
$posyanduExists2 = $user2->posyandu()->exists();

echo "id_posyandu: " . $idPosyandu2 . "\n";
echo "posyandu()->exists(): " . ($posyanduExists2 ? 'true' : 'false') . "\n";
echo "Combined check result: " . ($idPosyandu2 && $posyanduExists2 ? 'PASS' : 'FAIL') . "\n";

if ($idPosyandu2 && $posyanduExists2) {
    $posyandu2 = $user2->posyandu;
    echo "Wilayah tugas: " . $posyandu2->nama_posyandu . " (id: " . $posyandu2->id_posyandu . ")\n";
} else {
    echo "Wilayah tugas: FAIL - tidak valid\n";
}

echo "\n=== All Bidan login tests completed ===\n";