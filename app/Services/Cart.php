<?php

namespace App\Services;

/** Keranjang reservasi (disimpan di session). */
class Cart
{
    public function __construct(private RoomCatalog $catalog)
    {
    }

    private function raw(): array
    {
        return session('cart', []);
    }

    public function items(): array
    {
        $out = [];
        foreach (array_values($this->raw()) as $i => $c) {
            $t = $this->catalog->byId($c['room_type_id']);
            if (!$t) continue;
            $n = jml_malam($c['check_in'], $c['check_out']);
            $out[] = [
                'idx' => $i, 'type' => $t, 'name' => $t['name'], 'check_in' => $c['check_in'], 'check_out' => $c['check_out'],
                'guests' => $c['guests'], 'qty' => $c['qty'], 'nights' => $n, 'price' => (int) $t['price'],
                'sub' => (int) $t['price'] * $n * $c['qty'],
            ];
        }
        return $out;
    }

    public function count(): int
    {
        return count($this->raw());
    }

    public static function subtotal(array $items): int
    {
        return (int) array_sum(array_column($items, 'sub'));
    }

    public function qtyFor($typeId, string $in, string $out): int
    {
        foreach ($this->raw() as $c) {
            if ($c['room_type_id'] === (string) $typeId && $c['check_in'] === $in && $c['check_out'] === $out) {
                return (int) $c['qty'];
            }
        }
        return 0;
    }

    public function add($typeId, string $in, string $out, int $guests): void
    {
        $typeId = (string) $typeId;
        $cart = $this->raw();
        foreach ($cart as $k => $c) {
            if ($c['room_type_id'] === $typeId && $c['check_in'] === $in && $c['check_out'] === $out) {
                $cart[$k]['qty']++;
                $cart[$k]['guests'] += $guests;
                session(['cart' => $cart]);
                return;
            }
        }
        $cart[] = ['room_type_id' => $typeId, 'check_in' => $in, 'check_out' => $out, 'guests' => $guests, 'qty' => 1];
        session(['cart' => $cart]);
    }

    public function remove(int $i): void
    {
        $c = array_values($this->raw());
        unset($c[$i]);
        session(['cart' => array_values($c)]);
    }

    public function voucher(): ?array
    {
        return Pricing::findVoucher(session('voucher'));
    }

    public function clear(): void
    {
        session()->forget(['cart', 'voucher']);
    }
}
