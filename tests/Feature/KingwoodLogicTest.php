<?php

namespace Tests\Feature;

use App\Models\Kamar;
use App\Models\Pembayaran;
use App\Models\Reservasi;
use App\Services\BookingService;
use App\Services\Draft;
use App\Services\Pricing;
use App\Services\Recommender;
use App\Services\RoomCatalog;
use Database\Seeders\KamarSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

/**
 * Logika inti: stok, voucher, pembayaran VA, check-out, rekomendasi, dan alur pemesanan tamu (tanpa keranjang).
 * Pakai RefreshDatabase + SQLite in-memory (diatur phpunit.xml bawaan Laravel), jadi database MySQL-mu tidak tersentuh.
 * Semua uang dalam SEN ringgit: 25000 = RM 250,00.
 */
class KingwoodLogicTest extends TestCase
{
    use RefreshDatabase;

    private BookingService $b;
    private RoomCatalog $catalog;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(KamarSeeder::class);
        config(['kingwood.myr_to_idr' => 3800.0]);

        $this->b = app(BookingService::class);
        $this->catalog = app(RoomCatalog::class);
    }

    private function guest(string $nama = 'Arif Rahman'): array
    {
        return ['nama' => $nama, 'hp' => '+628123456789', 'email' => 'arif@mail.com', 'special_request' => 'Lantai atas'];
    }

    private function item(string $slug, string $in, string $out, int $qty = 1, int $guests = 1): array
    {
        $t = $this->catalog->bySlug($slug);
        $n = jml_malam($in, $out);
        return [
            'type' => $t, 'name' => $t['name'], 'check_in' => $in, 'check_out' => $out, 'guests' => $guests,
            'qty' => $qty, 'nights' => $n, 'price' => $t['price'], 'sub' => $t['price'] * $n * $qty,
        ];
    }

    public function test_alur_booking_voucher_pembayaran_dan_stok(): void
    {
        $in = date('Y-m-d', strtotime('+3 day'));
        $out = date('Y-m-d', strtotime('+5 day'));
        $t = $this->catalog->bySlug('deluxe-king');

        $this->assertSame(5, $this->b->availableUnits($t['id'], $in, $out), 'stok awal Deluxe King = 5');
        [$vec, $fas] = RoomCatalog::parseTags('solo:5,hemat:3,wifi,kolam');
        $this->assertSame([5, 0, 0, 3, 0, 0, 0], $vec);
        $this->assertSame(['wifi', 'kolam'], $fas);

        $items = [$this->item('deluxe-king', $in, $out, 2, 2)];   // 2 kamar x 2 malam x RM 250,00
        $this->assertSame(100000, Draft::subtotal($items));

        $this->assertNotNull(Pricing::findVoucher('amikom10'));
        $this->assertNull(Pricing::findVoucher('SALAH'));
        $tot = Pricing::calcTotals(50000, Pricing::findVoucher('AMIKOM10'));
        $this->assertSame(5000, $tot['discount']);
        $this->assertSame(49500, $tot['total']);   // RM 495,00

        [$va] = $this->b->createOrder($this->guest(), $items, 'AMIKOM10');
        $this->assertSame(16, strlen($va));
        $rows = Pembayaran::where('kode_va', $va)->get();
        $this->assertCount(2, $rows);
        $this->assertSame('AMIKOM10', $rows[0]->kode_referal);
        $this->assertSame(49500, (int) $rows[0]->total_bayar);
        $this->assertSame(2, Reservasi::distinct()->count('id_kamar'));

        $o = $this->b->orderByVa($va);
        $this->assertSame('menunggu', $o['status']);
        $this->assertSame(99000, $o['totals']['total']);
        $this->assertSame(3762000, $o['idr_total'], 'padanan rupiah @3800');
        $this->assertSame(3, $this->b->availableUnits($t['id'], $in, $out), '2 kamar ditahan Pending');

        $idKamar = Reservasi::pluck('id_kamar');
        $this->assertSame(['Tersedia'], Kamar::whereIn('id_kamar', $idKamar)->pluck('status_kamar')->unique()->values()->all());

        $this->assertTrue($this->b->markPaidVa($va));
        $this->assertSame(['Sukses'], Reservasi::pluck('status_reservasi')->unique()->values()->all());
        $this->assertSame(['Dipesan'], Kamar::whereIn('id_kamar', $idKamar)->pluck('status_kamar')->unique()->values()->all());
        $this->assertSame('lunas', $this->b->orderByVa($va)['status']);
        $this->assertFalse($this->b->markPaidVa($va), 'bayar ganda ditolak');
        $this->assertSame(5, $this->b->availableUnits($t['id'], date('Y-m-d'), date('Y-m-d', strtotime('+1 day'))),
            'kamar Dipesan karena booking mendatang tetap bisa dijual untuk hari ini');

        // VA kedaluwarsa
        [$va2] = $this->b->createOrder($this->guest('B'), [$this->item('deluxe-king', $in, $out, 1, 2)], null);
        $this->assertSame(2, $this->b->availableUnits($t['id'], $in, $out));
        Pembayaran::where('kode_va', $va2)->update(['batas_bayar' => date('Y-m-d H:i:s', strtotime('-1 minute'))]);
        $this->assertSame(3, $this->b->availableUnits($t['id'], $in, $out), 'kedaluwarsa -> stok kembali');
        $this->assertSame('batal', $this->b->orderByVa($va2)['status']);

        // overbooking ditolak + rollback
        try {
            $this->b->createOrder($this->guest('C'), [$this->item('deluxe-king', $in, $out, 4, 4)], null);
            $this->fail('overbooking harus ditolak');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('baru saja terisi', $e->getMessage());
        }
        $this->assertSame(3, $this->b->availableUnits($t['id'], $in, $out), 'transaksi gagal di-rollback');
    }

    public function test_pilihan_kamar_tersimpan_sebagai_draft_tanpa_keranjang(): void
    {
        $in = date('Y-m-d', strtotime('+3 day'));
        $out = date('Y-m-d', strtotime('+5 day'));
        $draft = app(Draft::class);

        $this->assertNull($draft->item());
        $draft->set('deluxe-king', $in, $out, 2);
        $it = $draft->item();
        $this->assertSame(50000, $it['sub']);
        $this->assertSame(1, $it['qty']);
        $this->assertCount(1, $draft->items());
        $draft->set('standard-single', $in, $out, 1);   // memilih lagi = mengganti, bukan menambah
        $this->assertCount(1, $draft->items());
        $this->assertSame('Standard Single', $draft->item()['name']);
        $draft->clear();
        $this->assertNull($draft->item());
    }

    public function test_walkin_dan_blokir_manual(): void
    {
        $today = date('Y-m-d');
        $tom = date('Y-m-d', strtotime('+1 day'));
        $t2 = $this->catalog->bySlug('presidential-suite');

        [$va] = $this->b->createOrder($this->guest('Walk In'), [$this->item('presidential-suite', $today, $tom, 1, 2)], null, ['status' => 'lunas', 'source' => 'walkin']);
        $this->assertNull($va, 'walk-in tanpa VA');
        $this->assertSame('Dipesan', Kamar::where('nomor_kamar', 401)->value('status_kamar'));
        $this->assertSame(0, $this->b->availableUnits($t2['id'], $today, $tom));

        // blokir manual (housekeeping) pada kamar tanpa booking
        $t = $this->catalog->bySlug('deluxe-king');
        Kamar::where('nomor_kamar', 205)->update(['status_kamar' => 'Dipesan']);
        $this->assertSame(4, $this->b->availableUnits($t['id'], $today, $tom), 'diblokir untuk hari ini');
        $in = date('Y-m-d', strtotime('+3 day'));
        $out = date('Y-m-d', strtotime('+5 day'));
        $this->assertSame(5, $this->b->availableUnits($t['id'], $in, $out), 'tetap bisa dijual untuk tanggal mendatang');
    }

    public function test_checkout_tepat_waktu_dan_validasi(): void
    {
        $today = date('Y-m-d');
        $this->b->createOrder($this->guest('Walk In'), [$this->item('presidential-suite', $today, date('Y-m-d', strtotime('+1 day')), 1, 2)], null, ['status' => 'lunas']);

        foreach ([[999, $today], [101, $today], [401, date('Y-m-d', strtotime('+2 day'))]] as [$no, $tgl]) {
            try {
                $this->b->checkoutPreview($no, $tgl);
                $this->fail("check-out kamar $no / $tgl harus ditolak");
            } catch (RuntimeException $e) {
                $this->assertNotSame('', $e->getMessage());
            }
        }

        $this->assertSame(0, $this->b->checkoutPreview(401, $today, 0)['total']);
        $this->b->checkoutConfirm(401, $today, 0);
        $this->assertSame('Tersedia', Kamar::where('nomor_kamar', 401)->value('status_kamar'));

        try {
            $this->b->checkoutConfirm(401, $today, 0);
            $this->fail('check-out ganda harus ditolak');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Tersedia', $e->getMessage());
        }
    }

    public function test_checkout_terlambat_dengan_denda(): void
    {
        $in = date('Y-m-d', strtotime('-3 day'));
        $out = date('Y-m-d', strtotime('-1 day'));
        [, $rid] = $this->b->createOrder($this->guest(), [$this->item('standard-single', $in, $out)], null, ['status' => 'lunas']);
        $nomor = (int) Reservasi::with('kamar')->find($rid)->kamar->nomor_kamar;
        $today = date('Y-m-d');

        $fine = parse_money('50');   // RM 50,00 dari form admin
        $pv = $this->b->checkoutPreview($nomor, $today, $fine);
        $this->assertSame(1, $pv['extra_nights']);
        $this->assertSame(17600, $pv['extra_charge'], '1 malam tambahan RM 160 + pajak 10%');
        $this->assertSame(22600, $pv['total']);

        $this->b->checkoutConfirm($nomor, $today, $fine);
        $extra = Pembayaran::where('id_reservasi', $rid)->whereNull('kode_va')->orderByDesc('id_pembayaran')->first();
        $this->assertSame(22600, (int) $extra->total_bayar);
        $this->assertSame('Lunas', $extra->status_bayar);
        $this->assertSame($today, Reservasi::find($rid)->tgl_checkout);
        $this->assertSame('Tersedia', Kamar::where('nomor_kamar', $nomor)->value('status_kamar'));
    }

    public function test_rekomendasi_content_based_filtering(): void
    {
        $types = $this->catalog->types();

        $p = Recommender::profileFromGoals(['keluarga']);
        $r = Recommender::recommend($types, $p, 0, 4);
        $this->assertSame('family-suite', $r[0]['type']['slug']);
        $this->assertSame(87, $r[0]['score']);

        $p = Recommender::profileFromGoals(['hemat', 'solo']);
        $r = Recommender::recommend($types, $p, 10000, 1);   // anggaran RM 100
        $this->assertSame('backpacker-dorm', $r[0]['type']['slug']);
        $this->assertSame(100, $r[0]['score']);
        $this->assertSame('standard-single', $r[1]['type']['slug']);
        $this->assertSame(82, $r[1]['score']);
    }

    public function test_format_ringgit_dan_input(): void
    {
        $this->assertSame('RM 250,00', money(25000));
        $this->assertSame('RM 1.234,56', money(123456));
        $this->assertSame('Rp 2.090.000', idr(2090000));
        $this->assertSame(25000, parse_money('250'));
        $this->assertSame(1250, parse_money('12,50'));
        $this->assertSame(1250, parse_money('12.50'));
        $this->assertSame(123450, parse_money('1.234,50'));
        $this->assertSame(0, parse_money(''));
        $this->assertSame(2090000, Pricing::toIdr(55000));
        $this->assertSame('5 Agu 2027', tgl('2027-08-05'));
    }

    public function test_admin_wajib_login_dan_role(): void
    {
        $this->get('/admin/reservasi')->assertRedirect(route('admin.login'));

        $this->withSession(['staff' => ['id' => 1, 'nama' => 'Tes', 'role' => 'Manajer']])->get('/admin')->assertOk()->assertSee('Dashboard utama');
        $this->withSession(['staff' => ['id' => 2, 'nama' => 'Tes', 'role' => 'Resepsionis']])->get('/admin/housekeeping')->assertOk();
    }

    public function test_admin_kirim_ulang_etiket(): void
    {
        \Illuminate\Support\Facades\Mail::fake();
        [, $rid] = $this->b->createOrder($this->guest(),
            [$this->item('standard-single', date('Y-m-d', strtotime('+2 day')), date('Y-m-d', strtotime('+3 day')))], null, ['status' => 'lunas']);
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\ETicketMail::class, 1);
        $this->assertNotNull(Pembayaran::where('id_reservasi', $rid)->value('eticket_sent_at'));

        $staff = ['staff' => ['id' => 1, 'nama' => 'Tes', 'role' => 'Resepsionis']];
        $this->withSession($staff)->post("/admin/reservasi/$rid/tiket")->assertRedirect();
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\ETicketMail::class, 2);
    }
}
