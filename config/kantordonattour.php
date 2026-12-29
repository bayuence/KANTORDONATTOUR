<?php

return [
    'company_name' => env('COMPANY_NAME', 'PT Donattour Indonesia'),
    'app_domain' => env('APP_DOMAIN', 'kantor.donattour.com'),
    'main_website_url' => env('MAIN_WEBSITE_URL', 'https://donattour.com'),

    'presensi' => [
        'base_url' => rtrim(env('PRESENSI_API_URL', 'https://presensidonattour.vercel.app'), '/'),
        'timeout' => (int) env('PRESENSI_API_TIMEOUT', 5),
        'cache_ttl' => (int) env('PRESENSI_CACHE_TTL', 1800),
    ],

    'presensi_db_connection' => env('PRESENSI_DB_CONNECTION', 'pgsql'),
    'presensi_bridge_secret' => env('PRESENSI_BRIDGE_SECRET', ''),
    'deploy_hook_token' => env('DEPLOY_HOOK_TOKEN', env('PRESENSI_BRIDGE_SECRET', '')),

    'supabase' => [
        'direct_login' => (bool) env('SUPABASE_DIRECT_LOGIN', true),
        'user_table' => env('SUPABASE_USER_TABLE', 'public."User"'),
    ],

    'kasir' => [
        'base_url' => rtrim((string) env('KASIR_API_URL', ''), '/'),
        'token' => env('KASIR_API_TOKEN', ''),
        'timeout' => (int) env('KASIR_API_TIMEOUT', 12),
    ],

    'ayam_bridge' => [
        'url' => env('AYAM_BRIDGE_URL', 'https://ayamgoreng.donattour.com/api/kasir-bridge/query.php'),
        'token' => env('AYAM_BRIDGE_TOKEN', 'donattour-kasir-2026-rahasia'),
        'timeout' => (int) env('AYAM_BRIDGE_TIMEOUT', 15),
    ],

    'default_admin' => [
        'name' => env('DEFAULT_ADMIN_NAME', 'ence'),
        'dob' => env('DEFAULT_ADMIN_DOB', '1995-01-01'),
        'division' => env('DEFAULT_ADMIN_DIVISION', 'IT'),
    ],

    'file_manager' => [
        'storage_folder' => 'kantor_files',
        'max_upload_kb' => (int) env('KANTOR_MAX_UPLOAD_KB', 20480), // 20 MB
        'divisions' => [
            'SOP',
            'Keuangan',
            'HRD',
            'Legal',
            'Aset Desain',
            'Umum',
        ],
    ],
];
