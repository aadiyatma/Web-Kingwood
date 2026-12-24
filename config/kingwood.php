<?php

/**
 * Pengaturan Kingwood PMS (pengganti config/config.php versi PHP native).
 * Nilai sensitif bisa dioverride lewat file .env (lihat README_LARAVEL.md).
 */
return [
    'timezone'           => 'Asia/Jakarta',

    // Harga disimpan & ditampilkan dalam RINGGIT (disimpan sebagai sen). Pembayaran Midtrans hanya menerima RUPIAH,
    // jadi total dikonversi dengan kurs ini saat tamu membayar. Isi dengan kurs terbaru di .env: MYR_TO_IDR=...
    'myr_to_idr'         => (float) env('MYR_TO_IDR', 3800),
    'hotel_phone'        => '+62 274 555 010',
    'hotel_name'         => 'Kingwood Hotel and Resort',
    'tax_rate'           => 0.10,   // Pajak & layanan 10%
    'pay_deadline_hours' => 2,      // Batas waktu pembayaran VA (jam)

    'bank_name'  => 'BCA',
    'bank_no'    => '123 456 7890',
    'bank_owner' => 'PT Kingwood Hospitality',

    // Kode rahasia pendaftaran akun staf (ubah di .env sebelum dipakai sungguhan!)
    'staff_code' => env('KINGWOOD_STAFF_CODE', 'KINGWOOD-STAF'),   // role Resepsionis
    'admin_code' => env('KINGWOOD_ADMIN_CODE', 'KINGWOOD-ADMIN'),  // role Manajer

    // Simulator bank (/simulasi-va) untuk demo. Matikan di produksi/pembayaran sungguhan: KINGWOOD_VA_SIMULATOR=false
    'va_simulator' => (bool) env('KINGWOOD_VA_SIMULATOR', true),

    // Kode diskon / referal. Format: 'KODE' => persen diskon
    'vouchers' => ['AMIKOM10' => 10],
];
