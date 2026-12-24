# Kingwood PMS — versi Laravel 13

Konversi dari **Kingwood PMS v3.1 (PHP native)** ke Laravel 13. Tampilan berbahasa **Indonesia** (seperti proyek aslinya), harga dalam **ringgit (RM)**, pembayaran **Midtrans Snap** (diproses dalam rupiah), dan **e-ticket otomatis ke email tamu**.

ZIP ini berisi **file tambahan/pengganti** untuk project Laravel baru (bukan folder `vendor`). Butuh **PHP 8.3 atau lebih baru**.

## Cara pasang di Laragon (Windows)

Pakai **Terminal Laragon** (Menu → Terminal).

1. Pastikan `php -v` minimal 8.3.
2. Buat project baru (hapus dulu folder `kingwood-laravel` lama kalau ada):
   ```
   cd C:\laragon\www
   composer create-project laravel/laravel kingwood-laravel
   ```
3. Ekstrak ZIP ini. Buka folder `kingwood-laravel` di dalamnya, **select all**, copy-paste ke `C:\laragon\www\kingwood-laravel\`, pilih **Replace**.
4. Salin foto kamar ke `public\img\rooms\`.
5. Buat database kosong `kingwood_laravel` di HeidiSQL, lalu di `.env` ubah `DB_CONNECTION=sqlite` jadi `mysql`, hapus tanda `#` di baris `DB_HOST` sampai `DB_PASSWORD`, isi `DB_DATABASE=kingwood_laravel`. Tambahkan di bawah:
   ```
   KINGWOOD_STAFF_CODE=KINGWOOD-STAF
   KINGWOOD_ADMIN_CODE=KINGWOOD-ADMIN
   MYR_TO_IDR=3800
   ```
6. Jalankan:
   ```
   php artisan config:clear
   php artisan migrate --seed
   ```
7. Buka `http://kingwood-laravel.test`, daftar akun staf di `/admin/register`.

### Kalau harga tampil aneh (mis. "RM 6.000,00") atau sebelumnya sudah menjalankan versi lama

Harga dan total disimpan dalam **sen ringgit** (RM 250,00 = `25000`), sedangkan versi lama menyimpan rupiah (600000). Data lama harus direset:
```
php artisan migrate:fresh --seed
```
**Perintah ini menghapus semua data** (reservasi uji dan akun staf; daftar ulang di `/admin/register`).

## Alur tamu (tanpa keranjang)

Beranda / Katalog → **Detail kamar** (pilih tanggal dan isi **jumlah tamu**) → **Data pemesan** → **Pembayaran** → **Konfirmasi**. Satu pemesanan = satu tipe kamar. Fitur keranjang dan halaman *Cek reservasi* sudah dihapus. Kode referal/diskon diisi di halaman *Data pemesan*. Halaman konfirmasi tetap bisa dibuka dari tautan di email e-ticket.

**Jumlah tamu** diisi manual (kolom angka), dibatasi **maksimal sesuai kamar**: Standard Single 1, Deluxe King 2, Family Suite 4, Presidential Suite 3, Backpacker Dorm 1, Private Resort Villa 2. Batas ini tampil di katalog dan halaman detail, divalidasi browser dan server, dan di form admin batasnya menyesuaikan tipe kamar yang dipilih.
Mengubah batas: edit `'capacity'` tiap kamar di `config/katalog.php`.

## Tampilan: jarak kiri-kanan

Konten sebelumnya menempel ke tepi layar karena aturan `.page` di `public/css/style.css` menimpa padding kiri-kanan `.wrap`. Sekarang `.wrap` memakai `padding-left/right: clamp(20px, 5vw, 32px)` (jarak otomatis mengikuti lebar layar) dan `.page` hanya mengatur padding atas-bawah. Admin versi HP memakai padding 20px. Ubah angka di baris `.wrap` kalau mau lebih lega atau lebih rapat.

## Harga ringgit dan pembayaran rupiah

Semua harga tampil sebagai `RM 1.234,50`. Midtrans hanya menerima rupiah, jadi saat tamu membayar, total ringgit dikonversi: `Rp = RM × MYR_TO_IDR` (isi kurs terbaru di `.env`). Halaman bayar menampilkan keduanya, mis. *RM 550,00 → Rp 2.090.000 (RM 1 = Rp 3.800)*. Kurs yang dipakai disimpan per pembayaran (`kurs_idr`, `total_idr`), jadi perubahan kurs berikutnya tidak memengaruhi pembayaran yang sudah dibuka.
Harga kamar ada di tabel `kamar` kolom `harga_per_malam` dalam **sen** (atau sesuaikan `database/seeders/KamarSeeder.php`). Nilai status di database (`Sukses`, `Lunas`, `Batal`, ...) tetap seperti aslinya.

## E-ticket ke email tamu

Terkirim **otomatis** saat reservasi menjadi Sukses: pembayaran Midtrans lunas, verifikasi manual admin, atau pesanan walk-in. Isi: kode booking, tipe dan nomor kamar, tanggal, jumlah tamu, total (RM dan padanan rupiah), metode bayar, dan tautan status.
- Webhook yang terkirim dua kali **tidak** mengirim email dua kali.
- Kalau pengiriman gagal, pembayaran tetap sah; error dicatat di `storage/logs/laravel.log` dan admin bisa klik **Kirim e-ticket / Kirim ulang e-ticket** di detail reservasi (terlihat juga kapan terkirim).

**Pengaturan email (`.env`).** Bawaan `MAIL_MAILER=log`: email *tidak benar-benar terkirim*, hanya ditulis ke `storage/logs/laravel.log`. Untuk mengirim sungguhan, pakai SMTP, contoh Gmail:
```
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=emailkamu@gmail.com
MAIL_PASSWORD=<App Password 16 karakter>
MAIL_FROM_ADDRESS=emailkamu@gmail.com
MAIL_FROM_NAME="Kingwood Hotel and Resort"
```
Gmail butuh *2-Step Verification* aktif dan **App Password**. Untuk uji coba aman gunakan Mailtrap; untuk produksi, layanan email transaksional (Brevo, Resend, SendGrid, Mailgun, dll.) lebih andal. Setelah mengubah `.env`: `php artisan config:clear`.

## Pembayaran Midtrans (Snap)

Alur: tamu klik **Bayar sekarang** → popup Midtrans → status pesanan otomatis menjadi *Sukses/Lunas* → e-ticket terkirim. Nomor pesanan (16 digit) dipakai sebagai `order_id`. Kalau key Midtrans **kosong**, aplikasi memakai mode simulasi (simulator bank dalam rupiah).

**1. Ambil kunci API** di Dashboard Midtrans → *Settings → Access Keys*. Untuk uji coba pakai **Sandbox** (`SB-Mid-server-…` dan `SB-Mid-client-…`); kalau belum terlihat, ganti *Environment* ke Sandbox atau masuk lewat `dashboard.sandbox.midtrans.com`.

**2. Isi `.env`:**
```
MIDTRANS_SERVER_KEY=SB-Mid-server-xxxxxxxx
MIDTRANS_CLIENT_KEY=SB-Mid-client-xxxxxxxx
MIDTRANS_IS_PRODUCTION=false
KINGWOOD_VA_SIMULATOR=false
```
Server Key itu rahasia: hanya di `.env`, jangan di-commit.

**3. Notification URL** di Dashboard Midtrans → *Settings → Payment → Notification URL*: `https://domain-kamu.com/midtrans/notification` (HTTPS, bisa diakses dari internet). Di localhost webhook tidak sampai, tetapi status tetap ter-update otomatis: halaman bayar menanyakan status ke API Midtrans tiap 8 detik.

**4. Uji coba:** kartu/akun uji ada di `https://docs.midtrans.com/docs/testing-payment-on-sandbox`. Menguji webhook manual lewat PowerShell (`gross_amount` harus **rupiah** persis seperti di popup, dan pesanan harus sudah pernah membuka popup Bayar sekarang):
```powershell
$serverKey = "SB-Mid-server-xxxx"; $order = "8808123456789012"; $code = "200"; $gross = "2090000.00"
$sig = -join ([Security.Cryptography.SHA512]::Create().ComputeHash([Text.Encoding]::UTF8.GetBytes($order+$code+$gross+$serverKey)) | % { $_.ToString("x2") })
$body = @{ order_id=$order; status_code=$code; gross_amount=$gross; transaction_status="settlement"; fraud_status="accept"; payment_type="bank_transfer"; signature_key=$sig } | ConvertTo-Json
Invoke-RestMethod -Method Post -Uri "http://kingwood-laravel.test/midtrans/notification" -ContentType "application/json" -Body $body
```

**5. Produksi:** key Production (`Mid-server-…`), `MIDTRANS_IS_PRODUCTION=true`, Notification URL di dashboard Production, akun Midtrans sudah disetujui.

**Cara kerja:** token Snap dibuat sekali per pesanan dan disimpan bersama nilai rupiahnya; webhook memeriksa `signature_key` (SHA512), mencocokkan nominal rupiah, dan hanya melunasi bila `settlement` (atau `capture` + `fraud_status=accept`). `expire`/`cancel` membatalkan pesanan dan mengembalikan stok; `deny` dibiarkan menunggu. Pembayaran yang masuk untuk pesanan yang sudah dibatalkan dicatat sebagai error di `storage/logs/laravel.log` (perlu refund manual di dashboard Midtrans).

## Checklist deploy (produksi)

Hosting harus mendukung **PHP 8.3+**, MySQL, dan ekstensi umum Laravel.

1. **Document root domain harus mengarah ke folder `public/`.**
2. Upload project (tanpa `.env` lokal), lalu di server: `composer install --no-dev --optimize-autoloader` (tanpa SSH: jalankan di laptop dan upload folder `vendor`).
3. Buat `.env` di server:
   ```
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://domain-kamu.com
   DB_CONNECTION=mysql   (+ DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD)
   KINGWOOD_STAFF_CODE=<kode baru>
   KINGWOOD_ADMIN_CODE=<kode baru>
   MYR_TO_IDR=<kurs terbaru>
   MIDTRANS_SERVER_KEY=...   MIDTRANS_CLIENT_KEY=...   MIDTRANS_IS_PRODUCTION=true
   KINGWOOD_VA_SIMULATOR=false
   MAIL_MAILER=smtp   (+ MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD, MAIL_FROM_ADDRESS, MAIL_FROM_NAME)
   ```
   Lalu `php artisan key:generate --force`.
4. `php artisan migrate --force`, `php artisan db:seed --class=KamarSeeder --force`, lalu `php artisan config:cache`, `route:cache`, `view:cache`. Folder `storage/` dan `bootstrap/cache/` harus bisa ditulis web server.
5. Pakai **HTTPS**. Di belakang proxy/Cloudflare, kalau form gagal dengan error 419, atur trusted proxies di `bootstrap/app.php`.
6. `KINGWOOD_VA_SIMULATOR=false` wajib di produksi (simulator bisa melunasi pesanan tanpa bayar). Pasang Notification URL Midtrans. Tes kirim email sekali.
7. Setiap ubah `.env` di server: `php artisan config:cache` lagi.

## Peta file

| Fungsi | File |
|---|---|
| Pengaturan (kurs, pajak, kode staf, voucher) | `config/kingwood.php`, `config/midtrans.php`, `.env` |
| Teks katalog + **jumlah tamu maksimal tiap kamar** | `config/katalog.php` |
| Skema & data awal | `database/migrations/*`, `database/seeders/KamarSeeder.php` |
| Logika pemesanan, stok, pembayaran, check-out | `app/Services/{BookingService,Draft,Pricing,RoomCatalog,Recommender}.php` |
| Pilihan kamar tamu (pengganti keranjang) | `app/Services/Draft.php`, `app/Http/Controllers/Guest/BookingController.php` |
| Midtrans | `app/Services/MidtransService.php`, `app/Http/Controllers/Guest/MidtransController.php` |
| E-ticket | `app/Mail/ETicketMail.php`, `app/Services/TicketMailer.php`, `resources/views/emails/*` |
| Halaman tamu / admin | `app/Http/Controllers/{Guest,Admin}/*`, `resources/views/{guest,admin}/*` |
| Tampilan (CSS) | `public/css/style.css` |
| Rute | `routes/web.php` |
| Tes | `tests/Feature/{KingwoodLogicTest,BookingFlowTest,MidtransTest}.php` |

## Pengujian

```
php artisan test
```
Tes memakai SQLite in-memory (diatur `phpunit.xml` bawaan Laravel), jadi database MySQL-mu tidak tersentuh; butuh ekstensi `pdo_sqlite` (aktif di Laragon). Email di tes dicegat (`Mail::fake()`).

**Sudah diverifikasi saat perubahan ini** (di luar Laragon, terhadap source Laravel 13.48 asli):
- Semua file PHP lolos `php -l`; 23 view Blade (termasuk 2 template email) dikompilasi dengan Blade compiler Laravel 13 tanpa error.
- Lapisan service dijalankan dengan Eloquent asli di SQLite: **55/55 pemeriksaan lolos** (format Indonesia, kapasitas tamu per kamar, pilihan kamar sementara, kurs rupiah, payload Snap, webhook, e-ticket, stok/overbooking, check-out + denda, rekomendasi).
- Semua `route()` terdefinisi dan semua method controller yang di-route ada; tidak ada sisa referensi ke keranjang/cek reservasi/dua bahasa.

**Belum bisa diverifikasi di sini:** tampilan di browser (termasuk perbaikan jarak kiri-kanan), menjalankan file tes dengan PHPUnit, memanggil Midtrans sungguhan, dan mengirim email lewat SMTP sungguhan. Jalankan `php artisan test` sekali di Laragon dan cek halaman detail kamar di lebar layar HP; kalau ada yang janggal, kirim screenshot atau pesan error-nya.
