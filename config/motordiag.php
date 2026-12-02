<?php

return [
    'expert_system' => [
        'url' => rtrim((string) env('EXPERT_SYSTEM_URL', 'http://127.0.0.1:8001'), '/'),
        'token' => (string) env('EXPERT_SYSTEM_TOKEN', ''),
        'timeout' => (int) env('EXPERT_SYSTEM_TIMEOUT', 8),
        'retry_times' => (int) env('EXPERT_SYSTEM_RETRY_TIMES', 1),
        'retry_sleep_ms' => (int) env('EXPERT_SYSTEM_RETRY_SLEEP_MS', 200),
    ],

    'uploads' => [
        'disk' => 'local',
        'base_path' => 'uploads',
        'max_size_kb' => 5120, // 5 MB
        'allowed_mimes' => ['jpg', 'jpeg', 'png', 'webp'],
    ],

    'disclaimer' => 'Hasil diagnosis MotoDiag merupakan indikasi awal berbasis Sistem Pakar, bukan kepastian kerusakan dan bukan pengganti pemeriksaan fisik oleh mekanik kompeten.',

    'high_risk_categories' => [
        'pengereman',
        'rem',
        'abs',
        'kemudi',
        'steering',
        'ban',
        'bahan bakar',
        'fuel',
        'overheating',
        'pendinginan',
    ],

    'high_risk_warning' => 'PERINGATAN KESELAMATAN: Gejala atau indikasi kerusakan ini melibatkan komponen kritis keselamatan (rem/ABS/kemudi/ban/bahan bakar/overheating). Hentikan penggunaan kendaraan segera, jangan lakukan uji jalan, dan minta pemeriksaan langsung oleh mekanik kompeten atau gunakan transportasi aman ke bengkel.',
];
