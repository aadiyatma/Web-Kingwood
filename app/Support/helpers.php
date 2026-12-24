<?php

use Illuminate\Support\HtmlString;

/* Helper format tampilan (dimuat dari AppServiceProvider). */

if (!function_exists('money')) {
    /** Jumlah dalam SEN (1/100 ringgit) -> "RM 1.234,50". Semua harga di aplikasi disimpan dalam sen. */
    function money($sen): string { return 'RM ' . number_format(((float) $sen) / 100, 2, ',', '.'); }
}
if (!function_exists('idr')) {
    /** Rupiah (hanya untuk pembayaran Midtrans / simulator bank). */
    function idr($amount): string { return 'Rp ' . number_format((float) $amount, 0, ',', '.'); }
}
if (!function_exists('parse_money')) {
    /** Input ringgit dari form ("250", "12,50", "1.234,50", "12.50") -> sen. */
    function parse_money($s): int
    {
        $s = preg_replace('/[^0-9.,]/', '', (string) $s);
        if ($s === '') return 0;
        if (str_contains($s, '.') && str_contains($s, ',')) {            // pemisah yang paling akhir = desimal
            $dec = strrpos($s, ',') > strrpos($s, '.') ? ',' : '.';
            $th = $dec === ',' ? '.' : ',';
            $s = str_replace($dec, '.', str_replace($th, '', $s));
        } elseif (str_contains($s, ',')) {
            $s = str_replace(',', '.', $s);
        } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $s)) {           // "1.234" = ribuan
            $s = str_replace('.', '', $s);
        }
        return (int) round((float) $s * 100);
    }
}
if (!function_exists('tgl')) {
    function tgl(?string $d): string
    {
        if (!$d) return '-';
        $bln = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $t = strtotime($d);
        return date('j', $t) . ' ' . $bln[(int) date('n', $t)] . ' ' . date('Y', $t);
    }
}
if (!function_exists('tgl_jam')) {
    /** Waktu setempat hotel (Yogyakarta, WIB). */
    function tgl_jam(?string $d): string
    {
        return $d ? tgl($d) . ', ' . date('H.i', strtotime($d)) . ' WIB' : '-';
    }
}
if (!function_exists('jml_malam')) {
    function jml_malam(string $in, string $out): int
    {
        return (int) (new DateTime($in))->diff(new DateTime($out))->days;
    }
}
if (!function_exists('nights_label')) {
    function nights_label(int $n): string { return $n === 1 ? __('1 malam') : __(':n malam', ['n' => $n]); }
}
if (!function_exists('guests_label')) {
    function guests_label(int $n): string { return $n === 1 ? __('1 tamu') : __(':n tamu', ['n' => $n]); }
}
if (!function_exists('kode_booking')) {
    function kode_booking(int $idReservasi): string
    {
        return 'KWD-' . str_pad((string) $idReservasi, 5, '0', STR_PAD_LEFT);
    }
}
if (!function_exists('va_format')) {
    function va_format(string $va): string { return trim(chunk_split($va, 4, ' ')); }
}
if (!function_exists('status_label')) {
    /** Nilai status di database (bahasa Indonesia) -> label tampilan (diterjemahkan). */
    function status_label(string $s): string
    {
        $map = [
            'Pending' => 'Menunggu bayar', 'Sukses' => 'Sukses', 'Batal' => 'Batal',
            'Lunas' => 'Lunas', 'Belum Lunas' => 'Belum lunas',
            'Tersedia' => 'Tersedia', 'Dipesan' => 'Dipesan',
        ];
        return $map[$s] ?? $s;
    }
}
if (!function_exists('role_label')) {
    function role_label(string $r): string
    {
        return $r;   // 'Resepsionis' / 'Manajer'
    }
}
if (!function_exists('badge_status')) {
    function badge_status(string $s): HtmlString
    {
        $cls = [
            'Pending' => 'menunggu', 'Sukses' => 'lunas', 'Batal' => 'dibatalkan',
            'Lunas' => 'lunas', 'Belum Lunas' => 'menunggu',
            'Tersedia' => 'tersedia', 'Dipesan' => 'terisi',
        ][$s] ?? 'x';
        return new HtmlString('<span class="badge b-' . $cls . '">' . e(status_label($s)) . '</span>');
    }
}
if (!function_exists('facility_label')) {
    function facility_label(string $tag): string { return \App\Services\RoomCatalog::facilityLabel($tag); }
}
if (!function_exists('room_img')) {
    /** URL gambar tipe kamar (public/img/rooms). */
    function room_img(array $t): string
    {
        return app(\App\Services\RoomCatalog::class)->image($t);
    }
}
