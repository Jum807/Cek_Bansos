<?php

return [
    // nama project config yang dipakai (biarkan 'app')
    'default' => env('FIREBASE_PROJECT', 'app'),

    'projects' => [
        'app' => [
            'credentials' => [
                // lebih fleksibel pakai ENV; isi path file JSON di .env
                'file' => env('FIREBASE_CREDENTIALS'),
                // Atau bisa juga pakai GOOGLE_APPLICATION_CREDENTIALS
                // 'auto_discovery' => true,
            ],

            'database' => [
                'url' => env('FIREBASE_DATABASE_URL'),
            ],
        ],
    ],
];
