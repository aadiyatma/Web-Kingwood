<?php

namespace Tests\Feature;

use App\Mail\ETicketMail;
use App\Models\Pembayaran;
use App\Models\Reservasi;
use App\Services\BookingService;
use App\Services\MidtransService;
use App\Services\RoomCatalog;
use Database\Seeders\KamarSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Integrasi Midtrans (semua panggilan HTTP ke Midtrans di-fake; tidak butuh akun Midtrans). */
class MidtransTest extends TestCase
{
    use RefreshDatabase;

    private string $serverKey = 'SB-Mid-server-test';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(KamarSeeder::class);
        config([
            'midtrans.server_key' => $this->serverKey, 'midtrans.client_key' => 'SB-Mid-client-test',
            'midtrans.is_production' => false, 'kingwood.va_simulator' => false, 'kingwood.myr_to_idr' => 3800.0,
        ]);
    }

    /**
     * Pesanan 1 kamar Deluxe King, 2 malam: RM 500 + pajak 10% = RM 550.00 (55.000 sen) = IDR 2.090.000 @3800.
     * $withToken: simulasikan tamu sudah membuka pembayaran (menyimpan token + nominal rupiah).
     */
    private function order(bool $withToken = true): string
    {
        $t = app(RoomCatalog::class)->bySlug('deluxe-king');
        $in = date('Y-m-d', strtotime('+3 day'));
        $out = date('Y-m-d', strtotime('+5 day'));
        $items = [[
            'type' => $t, 'name' => $t['name'], 'check_in' => $in, 'check_out' => $out,
            'guests' => 2, 'qty' => 1, 'nights' => 2, 'price' => 25000, 'sub' => 50000,
        ]];
        [$va] = app(BookingService::class)->createOrder(
            ['nama' => 'Budi Santoso', 'hp' => '+60123456789', 'email' => 'budi@mail.com', 'special_request' => null], $items, null);
        if ($withToken) app(MidtransService::class)->rememberToken($va, 'tok-123', 3800.0);
        return $va;
    }

    private function notif(string $va, string $status, string $gross = '2090000.00', array $extra = []): array
    {
        $code = $status === 'pending' ? '201' : '200';
        return array_merge([
            'order_id' => $va, 'status_code' => $code, 'gross_amount' => $gross, 'transaction_status' => $status,
            'fraud_status' => 'accept', 'payment_type' => 'bank_transfer', 'va_numbers' => [['bank' => 'bca', 'va_number' => '123']],
            'signature_key' => hash('sha512', $va . $code . $gross . $this->serverKey),
        ], $extra);
    }

    public function test_token_snap_dalam_rupiah_dibuat_sekali(): void
    {
        Http::fake(['app.sandbox.midtrans.com/*' => Http::response(['token' => 'tok-abc', 'redirect_url' => 'https://x'], 201)]);
        $va = $this->order(false);

        $this->post("/pembayaran/$va/snap-token")->assertOk()->assertJson(['token' => 'tok-abc']);
        $this->post("/pembayaran/$va/snap-token")->assertOk()->assertJson(['token' => 'tok-abc']);

        Http::assertSentCount(1);   // panggilan kedua memakai token yang tersimpan
        Http::assertSent(function ($request) use ($va) {
            $d = $request->data();
            $sum = array_sum(array_map(fn ($i) => $i['price'] * $i['quantity'], $d['item_details']));
            return $request->url() === 'https://app.sandbox.midtrans.com/snap/v1/transactions'
                && $d['transaction_details']['order_id'] === $va
                && $d['transaction_details']['gross_amount'] === 2090000   // RM 550 x 3800
                && $sum === 2090000
                && $d['expiry']['unit'] === 'minute' && $d['expiry']['duration'] >= 100
                && $request->hasHeader('Authorization');
        });
        $row = Pembayaran::where('kode_va', $va)->first();
        $this->assertSame('tok-abc', $row->snap_token);
        $this->assertSame(2090000, (int) $row->total_idr);
        $this->assertEquals(3800, (float) $row->kurs_idr);
    }

    public function test_halaman_bayar_menampilkan_ringgit_dan_padanan_rupiah(): void
    {
        $va = $this->order(false);
        $this->get("/pembayaran/$va")->assertOk()
            ->assertSee('Bayar sekarang')->assertSee('snap.js', false)
            ->assertSee('RM 550,00')->assertSee('Rp 2.090.000')
            ->assertDontSee('Nomor Virtual Account');
    }

    public function test_webhook_signature_salah_ditolak(): void
    {
        $va = $this->order();
        $n = $this->notif($va, 'settlement');
        $n['signature_key'] = str_repeat('0', 128);

        $this->postJson('/midtrans/notification', $n)->assertStatus(403);
        $this->assertSame('Pending', Reservasi::first()->status_reservasi);
    }

    public function test_webhook_settlement_melunasi_dan_mengirim_etiket_sekali(): void
    {
        Mail::fake();
        $va = $this->order();
        $n = $this->notif($va, 'settlement');

        $this->postJson('/midtrans/notification', $n)->assertOk();
        $this->postJson('/midtrans/notification', $n)->assertOk();   // kirim ulang tidak masalah

        $this->assertSame('Sukses', Reservasi::first()->status_reservasi);
        $this->assertSame('Lunas', Pembayaran::first()->status_bayar);
        $this->assertSame('bank_transfer bca', Pembayaran::first()->metode_bayar);
        Mail::assertSent(ETicketMail::class, 1);   // hanya sekali, walau webhook dikirim dua kali
        Mail::assertSent(ETicketMail::class, fn ($m) => $m->hasTo('budi@mail.com') && $m->ticket['idr'] === 2090000);
        $this->get("/konfirmasi/$va")->assertOk()->assertSee('LUNAS')->assertSee('Bank Transfer Bca');
    }

    public function test_webhook_nominal_salah_atau_pending_tidak_melunasi(): void
    {
        Mail::fake();
        $va = $this->order();
        $this->postJson('/midtrans/notification', $this->notif($va, 'settlement', '1000.00'))->assertOk();
        $this->postJson('/midtrans/notification', $this->notif($va, 'pending'))->assertOk();
        $this->postJson('/midtrans/notification', $this->notif($va, 'capture', '2090000.00', ['fraud_status' => 'challenge']))->assertOk();
        $this->assertSame('Pending', Reservasi::first()->status_reservasi);
        Mail::assertNothingSent();
    }

    public function test_webhook_expire_membatalkan_pesanan(): void
    {
        $va = $this->order();
        $this->postJson('/midtrans/notification', $this->notif($va, 'expire'))->assertOk();
        $this->assertSame('Batal', Reservasi::first()->status_reservasi);
    }

    public function test_polling_status_menyelaraskan_dengan_api_midtrans(): void
    {
        Mail::fake();
        $va = $this->order();
        Http::fake(['api.sandbox.midtrans.com/*' => Http::response([
            'status_code' => '200', 'order_id' => $va, 'transaction_status' => 'settlement', 'fraud_status' => 'accept',
            'gross_amount' => '2090000.00', 'payment_type' => 'qris',
        ])]);

        $this->getJson("/pembayaran/$va/status")->assertOk()->assertJson(['status' => 'lunas']);
        $this->assertSame('Sukses', Reservasi::first()->status_reservasi);
        Mail::assertSent(ETicketMail::class, 1);
    }
}
