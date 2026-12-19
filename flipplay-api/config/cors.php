<?php

// Origin frontend yang boleh memanggil API dari browser.
// Diatur lewat .env supaya tidak perlu mengubah kode saat pindah ke production:
//   CORS_ALLOWED_ORIGINS=http://127.0.0.1:5500,https://flipplay.vercel.app
$allowedOrigins = array_values(array_filter(array_map(
    'trim',
    explode(',', (string) env(
        'CORS_ALLOWED_ORIGINS',
        'http://127.0.0.1:5500,http://localhost:5500,http://127.0.0.1:5501,http://localhost:5501,http://127.0.0.1:5173,http://localhost:5173'
    ))
)));

return [

    // Hanya endpoint API yang perlu CORS
    'paths' => ['api/*'],

    'allowed_methods' => ['*'],

    'allowed_origins' => $allowedOrigins,

    'allowed_origins_patterns' => [],

    // Authorization (Bearer token) dan Content-Type harus boleh lewat
    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    // false karena token dikirim lewat header Authorization, bukan cookie
    'supports_credentials' => false,

];
