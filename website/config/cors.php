<?php

/*
| CORS: APK (Ionic/Capacitor) memanggil API dari origin yang berbeda dengan server Laravel.
| Memakai token Bearer (bukan cookie), jadi supports_credentials = false.
*/

return [
    'paths' => ['api/*'],
    'allowed_methods' => ['*'],
    'allowed_origins' => ['*'],
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['*'],
    'exposed_headers' => [],
    'max_age' => 0,
    'supports_credentials' => false,
];
