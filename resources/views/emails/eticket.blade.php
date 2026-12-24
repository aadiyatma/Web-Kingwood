<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>
<body style="margin:0;background:#f4f1ec;font-family:Arial,Helvetica,sans-serif;color:#2b2b2b">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f1ec;padding:24px 12px"><tr><td align="center">
<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:10px;overflow:hidden">
  <tr><td style="background:#3b2a20;color:#ffffff;padding:22px 28px">
    <div style="font-size:22px;letter-spacing:1px">kingwood</div>
    <div style="font-size:11px;letter-spacing:2px;opacity:.8">HOTEL AND RESORT</div></td></tr>
  <tr><td style="padding:28px">
    <h1 style="margin:0 0 6px;font-size:22px">{{ __('Reservasi Anda telah dikonfirmasi') }}</h1>
    <p style="margin:0 0 18px;color:#555">{{ __('Halo :name, terima kasih telah memesan di Kingwood. Berikut e-ticket Anda.', ['name' => $t['name']]) }}</p>

    @foreach ($t['rooms'] as $room)
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #e5ded4;border-radius:8px;margin-bottom:12px"><tr><td style="padding:14px 16px">
      <div style="font-size:12px;color:#888">{{ __('Kode booking') }}</div>
      <div style="font-size:20px;font-weight:bold;letter-spacing:1px">{{ $room['code'] }}</div>
      <div style="margin-top:8px"><b>{{ $room['room'] }}</b> · {{ __('Kamar :no', ['no' => $room['room_no']]) }}</div>
      <div style="color:#555;font-size:14px;margin-top:4px">{{ tgl($room['check_in']) }} → {{ tgl($room['check_out']) }} · {{ nights_label($room['nights']) }} · {{ guests_label((int) $room['guests']) }}</div>
    </td></tr></table>
    @endforeach

    <table role="presentation" width="100%" cellpadding="4" cellspacing="0" style="font-size:14px;margin-top:8px">
      <tr><td style="color:#888">{{ __('Check-in') }}</td><td align="right">{{ __('Mulai 14.00') }}</td></tr>
      <tr><td style="color:#888">{{ __('Check-out') }}</td><td align="right">{{ __('Sebelum 12.00') }}</td></tr>
      @if ($t['special'])<tr><td style="color:#888">{{ __('Permintaan khusus') }}</td><td align="right">{{ $t['special'] }}</td></tr>@endif
      @if ($t['voucher'])<tr><td style="color:#888">{{ __('Kode referal') }}</td><td align="right">{{ $t['voucher'] }}</td></tr>@endif
      <tr><td style="color:#888">{{ __('Metode pembayaran') }}</td><td align="right">{{ $t['method'] ? ucwords(str_replace('_', ' ', $t['method'])) : ($t['order_id'] ? __('Pembayaran online') : __('Dibayar di hotel')) }}</td></tr>
      <tr><td style="border-top:1px solid #e5ded4;padding-top:10px"><b>{{ __('Total dibayar') }}</b></td><td align="right" style="border-top:1px solid #e5ded4;padding-top:10px"><b>{{ money($t['total']) }}</b></td></tr>
      @if ($t['idr'])<tr><td style="color:#888">{{ __('Ditagih dalam rupiah') }}</td><td align="right" style="color:#555">{{ idr($t['idr']) }}</td></tr>@endif
    </table>

    <p style="background:#faf6ef;border-radius:8px;padding:12px 14px;font-size:14px;margin:18px 0 0">{{ __('Tunjukkan e-ticket ini beserta KTP/Paspor saat check-in.') }}</p>
    @if ($t['status_url'])<p style="margin:16px 0 0"><a href="{{ $t['status_url'] }}" style="color:#3b2a20">{{ __('Lihat reservasi Anda secara online') }}</a></p>@endif
  </td></tr>
  <tr><td style="background:#faf6ef;padding:16px 28px;font-size:12px;color:#777">
    Kingwood Hotel and Resort · Yogyakarta, Indonesia · {{ config('kingwood.hotel_phone') }}<br>{{ __('Ada pertanyaan? Balas email ini atau hubungi kami.') }}</td></tr>
</table></td></tr></table>
</body></html>
