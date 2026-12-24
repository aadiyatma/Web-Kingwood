<?php

namespace App\Services;

/** Voucher (kode referal), perhitungan total (dalam sen ringgit), dan konversi ke rupiah untuk Midtrans. */
class Pricing
{
    public static function findVoucher(?string $code): ?array
    {
        $code = strtoupper(trim((string) $code));
        $v = config('kingwood.vouchers', []);
        return ($code !== '' && isset($v[$code])) ? ['code' => $code, 'percent' => (int) $v[$code]] : null;
    }

    public static function calcTotals(int $subtotal, ?array $v): array
    {
        $disc = $v ? (int) round($subtotal * $v['percent'] / 100) : 0;
        $base = $subtotal - $disc;
        $tax  = (int) round($base * config('kingwood.tax_rate'));
        return ['subtotal' => $subtotal, 'discount' => $disc, 'tax' => $tax, 'total' => $base + $tax];
    }

    /** Sen ringgit -> rupiah (Midtrans hanya menerima IDR). Kurs dari config('kingwood.myr_to_idr'). */
    public static function toIdr(int $sen, ?float $rate = null): int
    {
        $rate = $rate ?? (float) config('kingwood.myr_to_idr');
        return (int) round($sen / 100 * $rate);
    }
}
