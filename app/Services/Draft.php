<?php

namespace App\Services;

/**
 * Pilihan kamar yang sedang dipesan tamu (satu kamar per pemesanan), disimpan di session
 * dari halaman detail kamar sampai pesanan dibuat. Pengganti fitur keranjang.
 */
class Draft
{
    public function __construct(private RoomCatalog $catalog)
    {
    }

    public function set(string $typeId, string $in, string $out, int $guests): void
    {
        session(['draft' => ['room_type_id' => $typeId, 'check_in' => $in, 'check_out' => $out, 'guests' => $guests]]);
    }

    /** Satu item pesanan (format yang sama dengan yang diterima BookingService::createOrder) atau null. */
    public function item(): ?array
    {
        $c = session('draft');
        $t = $c ? $this->catalog->byId($c['room_type_id']) : null;
        if (!$t) return null;

        $n = jml_malam($c['check_in'], $c['check_out']);
        return [
            'idx' => 0, 'type' => $t, 'name' => $t['name'], 'check_in' => $c['check_in'], 'check_out' => $c['check_out'],
            'guests' => (int) $c['guests'], 'qty' => 1, 'nights' => $n, 'price' => (int) $t['price'],
            'sub' => (int) $t['price'] * $n,
        ];
    }

    public function items(): array
    {
        $i = $this->item();
        return $i ? [$i] : [];
    }

    public static function subtotal(array $items): int
    {
        return (int) array_sum(array_column($items, 'sub'));
    }

    public function clear(): void
    {
        session()->forget('draft');
    }
}
