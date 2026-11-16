<?php

// Pengaturan API Pusat Wilayah. Dibaca dari .env.
// Nama lama (LAYANAN_URL, LAYANAN_API_KEY) tetap diterima agar .env lama tidak rusak.
return [
    'url' => env('WILAYAH_API_URL', env('LAYANAN_URL')),
    'key' => env('WILAYAH_API_KEY', env('LAYANAN_API_KEY')),
];
