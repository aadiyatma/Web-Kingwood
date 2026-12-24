<?php

namespace Tests\Feature;

use App\Mail\ETicketMail;
use Database\Seeders\KamarSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Dua bahasa (English / Bahasa Melayu), harga dalam ringgit, dan isi email e-ticket. */
class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(KamarSeeder::class);
    }

    public function test_bahasa_bawaan_english(): void
    {
        $this->get('/')->assertOk()->assertSee('Stay in comfort, without the rush.')->assertSee('<html lang="en">', false);
    }

    public function test_ganti_bahasa_ke_melayu(): void
    {
        $this->get('/lang/ms')->assertRedirect();
        $this->withSession(['locale' => 'ms'])->get('/')->assertOk()
            ->assertSee('Menginap dengan selesa, tanpa tergesa-gesa.')->assertSee('<html lang="ms">', false)->assertSee('Tempah sekarang');
        $this->get('/lang/xx')->assertNotFound();
    }

    public function test_pilihan_bahasa_tersimpan_di_session(): void
    {
        $this->get('/lang/ms');
        $this->assertSame('ms', session('locale'));
    }

    public function test_harga_tampil_dalam_ringgit(): void
    {
        $this->get('/kamar')->assertOk()->assertSee('RM 250.00')->assertSee('RM 160.00')->assertDontSee('Rp ');
        $this->get('/kamar/deluxe-king')->assertOk()->assertSee('RM 250.00')->assertSee('King bed');
    }

    public function test_katalog_dan_detail_diterjemahkan(): void
    {
        $this->withSession(['locale' => 'ms'])->get('/kamar/deluxe-king')->assertOk()
            ->assertSee('Lebih banyak ruang untuk berehat dan bersantai.')->assertSee('Katil king')->assertSee('Harga semalam');
    }

    public function test_halaman_admin_dua_bahasa(): void
    {
        $staff = ['id' => 1, 'nama' => 'Tes', 'role' => 'Manajer'];
        $this->withSession(['staff' => $staff])->get('/admin')->assertOk()->assertSee('Dashboard')->assertSee('Manager');
        $this->withSession(['staff' => $staff, 'locale' => 'ms'])->get('/admin')->assertOk()->assertSee('Papan pemuka')->assertSee('Pengurus');
    }

    private function ticket(string $locale): array
    {
        return [
            'email' => 'budi@mail.com', 'name' => 'Budi', 'phone' => '+60123456789', 'special' => null, 'locale' => $locale,
            'rooms' => [['code' => 'KWD-00001', 'room' => 'Deluxe King', 'room_no' => 201, 'check_in' => '2027-03-05', 'check_out' => '2027-03-07', 'nights' => 2, 'guests' => 2]],
            'total' => 55000, 'idr' => 2090000, 'method' => 'bank_transfer bca', 'order_id' => '8808123456789012', 'voucher' => null,
            'status_url' => 'https://example.test/konfirmasi/8808123456789012', 'ids' => [1],
        ];
    }

    public function test_email_etiket_english(): void
    {
        $mail = new ETicketMail($this->ticket('en'));
        $html = $mail->render();
        $this->assertStringContainsString('Your reservation is confirmed', $html);
        $this->assertStringContainsString('KWD-00001', $html);
        $this->assertStringContainsString('RM 550.00', $html);
        $this->assertStringContainsString('IDR 2,090,000', $html);
        $this->assertStringContainsString('5 Mar 2027', $html);
        $this->assertSame('Your e-ticket KWD-00001 · Kingwood Hotel and Resort', $mail->envelope()->subject);
    }

    public function test_email_etiket_melayu(): void
    {
        $html = (new ETicketMail($this->ticket('ms')))->render();
        $this->assertStringContainsString('Tempahan anda telah disahkan', $html);
        $this->assertStringContainsString('Kod tempahan', $html);
        $this->assertStringContainsString('RM 550.00', $html);
        $this->assertStringContainsString('5 Mac 2027', $html);
    }
}
