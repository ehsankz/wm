<?php
return [
    'db_host' => '127.0.0.1',
    'db_name' => 'women_elite_system',
    'db_user' => 'root',
    'db_pass' => '',
    'app_name' => 'سامانه ثبت‌نام و ارزیابی زنان نخبه در حوزه علم و فناوری',
    'base_url' => '',
    'upload_dir' => __DIR__ . '/uploads',
    'max_upload_size' => 5 * 1024 * 1024,
    'allowed_mime' => [
        'application/pdf',
        'image/jpeg',
        'image/png'
    ],
    'score_threshold_total' => 35,
    'score_threshold_tech' => 10,
];
