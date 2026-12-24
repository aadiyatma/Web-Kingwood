<?php

namespace Tests\Feature;

use App\Mail\ETicketMail;
use App\Models\Pembayaran;
use Database\Seeders\KamarSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Alur tamu tanpa keranjang: detail kamar -> data pemesan -> pembayaran -> konfirmasi. Jumlah tamu diisi manual, maksimal sesuai kamar. */
class BookingFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(KamarSeeder::class);
        config(['kingwood.myr_to_idr' => 3800.0, 'midtrans.server_key' => null, 'midtrans.client_key' => null]);
    }

    private function pilih(string $slug, int $guests): \Illuminate\Testing\TestResponse
    {
        return $this->post('/pesan', [
            'room_type_id' => $slug, 'check_in' => date('Y-m-d', strtotime('+3 day')),
            'check_out' => date('Y-m-d', strtotime('+5 day')), 'guests' => $guests,
        ]);
    }

    public function test_halaman_publik_tampil_dan_menu_keranjang_serta_cek_reservasi_sudah_tidak_ada(): void
    {
        foreach (['/', '/kamar', '/kamar/deluxe-king', '/admin/login', '/admin/register'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/')->assertDontSee('Keranjang')->assertDontSee('Cek reservasi');
        $this->get('/keranjang')->assertNotFound();
        $this->get('/cek-reservasi')->assertNotFound();
        $this->get('/admin')->assertRedirect(route('admin.login'));
    }

    public function test_jumlah_tamu_diisi_manual_dengan_batas_maksimal_kamar(): void
    {
        $this->get('/kamar/standard-single')->assertOk()
            ->assertSee('type="number"', false)->assertSee('max="1"', false)->assertSee('Maksimal 1 tamu untuk kamar ini.');
        $this->get('/kamar/family-suite')->assertOk()->assertSee('max="4"', false)->assertSee('Maksimal 4 tamu untuk kamar ini.');
        $this->get('/kamar')->assertOk()->assertSee('Maksimal 1 tamu')->assertSee('Maksimal 4 tamu');
        $this->get('/')->assertOk()->assertSee('name="tamu"', false)->assertSee('type="number"', false)->assertSee('max="4"', false);
    }

    public function test_tamu_melebihi_kapasitas_ditolak(): void
    {
        $this->pilih('standard-single', 2)->assertRedirect(route('kamar.detail', 'standard-single'))
            ->assertSessionHas('err', fn ($m) => str_contains($m, 'maksimal 1 tamu'));
        $this->pilih('standard-single', 0)->assertSessionHas('err');
        $this->get('/pemesan')->assertRedirect(route('katalog'));   // belum ada pilihan -> kembali ke katalog
    }

    public function test_alur_dari_detail_kamar_sampai_lunas_dan_etiket(): void
    {
        Mail::fake();

        $this->pilih('deluxe-king', 2)->assertRedirect(route('pemesan'));
        $this->get('/pemesan')->assertOk()->assertSee('Lengkapi data pemesan')->assertSee('RM 550,00')->assertSee('Rp 2.090.000')
            ->assertSee('Ubah pilihan kamar');

        $res = $this->post('/pemesan', ['nama' => 'Budi Santoso', 'hp' => '+62 812 3456 7890', 'email' => 'budi@mail.com', 'setuju' => '1']);
        $res->assertRedirect();
        $this->assertSame(1, preg_match('#/pembayaran/(\d+)#', $res->headers->get('Location'), $m));
        $va = $m[1];

        $this->get("/pembayaran/$va")->assertOk()->assertSee('Selesaikan pembayaran')->assertSee('Rp 2.090.000');
        $this->post('/simulasi-va', ['va' => $va, 'nominal' => 1])->assertSee('Nominal tidak sesuai');
        $this->post('/simulasi-va', ['va' => $va, 'nominal' => 2090000])->assertSee('berhasil');
        $this->get("/konfirmasi/$va")->assertOk()->assertSee('LUNAS');
        Mail::assertSent(ETicketMail::class, fn ($mail) => $mail->hasTo('budi@mail.com'));

        $this->get('/pemesan')->assertRedirect(route('katalog'));   // pilihan sementara sudah dibersihkan setelah dipesan
        $this->assertSame(55000, (int) Pembayaran::first()->total_bayar);   // RM 550,00 (sudah termasuk pajak)
    }
}
