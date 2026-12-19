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

    'process_timeout_seconds' => (float) env('ML_PROCESS_TIMEOUT_SECONDS', 10),

    'risk_map_budget_seconds' => (float) env('RISK_MAP_PREDICTION_BUDGET_SECONDS', 15),
];
