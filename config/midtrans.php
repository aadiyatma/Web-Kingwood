<?php

/**
 * Kunci API Midtrans: Dashboard Midtrans -> Settings -> Access Keys.
 * Sandbox (uji coba) kunci diawali "SB-Mid-server-" / "SB-Mid-client-".
 * Jika MIDTRANS_SERVER_KEY / MIDTRANS_CLIENT_KEY kosong, pembayaran online nonaktif
 * dan halaman bayar memakai mode simulasi lama.
 */
return [
    'server_key'    => env('MIDTRANS_SERVER_KEY'),   // RAHASIA: hanya di server, jangan masuk Git
    'client_key'    => env('MIDTRANS_CLIENT_KEY'),
    'is_production' => (bool) env('MIDTRANS_IS_PRODUCTION', false),
];
