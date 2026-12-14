<?php

return [
    // Nilai bawaan hanya dipakai bila stok awal inisiasi tidak diisi (PRD 9.1).
    'default_opening' => (float) env('DEFAULT_OPENING_STOCK', 100),

    'max_export_days' => 31,
    'per_page' => 25,

    'max_login_attempts' => 5,
    'lock_minutes' => 15,
];
