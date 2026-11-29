<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Simulation Prediction Mode
    |--------------------------------------------------------------------------
    |
    | Aktifkan hanya untuk pengembangan dan demonstrasi prototype.
    | Hasil prediksi berasal dari model yang dilatih menggunakan data sintetis.
    |
    */

    'simulation_mode' => env('ML_SIMULATION_MODE', false),
];
