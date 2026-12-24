@extends('layouts.guest', ['simple' => true, 'step' => $lunas ? 4 : 3])
@section('title', __('Konfirmasi reservasi'))
@section('content')
<div class="wrap page">
  <h1>{{ $lunas ? __('Reservasi telah dikonfirmasi') : __('Pesanan dibatalkan') }}</h1>
  <p class="lead">{{ $lunas ? __('E-ticket resmi dikirim ke alamat email Anda.') : __('Batas waktu pembayaran berakhir atau pesanan dibatalkan hotel.') }}</p>
  <div class="grid2">
    <div class="card">
      <div class="stamp"><span class="pill {{ $lunas ? '' : 'bad' }}">{{ $lunas ? __('LUNAS') : __('BATAL') }}</span>
        <b>{{ __('Kode Booking: :code', ['code' => $o['booking_code']]) }}</b></div>
      <h3 style="font-family:var(--sans);font-weight:600;font-size:18px;color:var(--ink)">{{ __('Detail pemesanan') }}</h3>
      <dl class="kv">
        <dt>{{ __('Nama lengkap') }}</dt><dd>{{ $o['nama'] }}</dd>
        <dt>{{ __('Alamat email') }}</dt><dd>{{ $o['email'] }}</dd>
        <dt>{{ __('HP / WhatsApp') }}</dt><dd>{{ $o['hp'] }}</dd>
        <dt>{{ __('Permintaan khusus') }}</dt><dd>{{ $o['special'] ?: '-' }}</dd>
        @if ($lunas)<dt>{{ __('Kamar') }}</dt><dd>{{ implode(', ', $o['kamar']) }}</dd>@endif
        @if ($o['metode'])
        <dt>{{ __('Metode pembayaran') }}</dt><dd>{{ ucwords(str_replace('_', ' ', $o['metode'])) }} (Midtrans)</dd>
        <dt>{{ __('Kode pesanan') }}</dt><dd>{{ $o['va'] }}</dd>
        @else
        <dt>{{ __('Metode pembayaran') }}</dt><dd>{{ __('Virtual Account') }} {{ va_format($o['va']) }}</dd>
        @endif
        <dt>{{ __('Ditagih dalam rupiah') }}</dt><dd>{{ idr($o['idr_total']) }}</dd>
      </dl>
      @if ($lunas)
      <div class="note"><b>{{ __('E-ticket telah dikirim ke alamat email yang Anda daftarkan.') }}</b>
        {{ __('Silakan cek kotak masuk atau folder spam Anda, lalu tunjukkan e-ticket beserta KTP/Paspor saat check-in.') }}
        {{ __('Belum menerima? Hubungi kami di :phone.', ['phone' => config('kingwood.hotel_phone')]) }}</div>
      @endif
      <p style="margin-top:18px"><a class="small" href="{{ route('home') }}">{{ __('← Kembali ke beranda') }}</a></p>
    </div>
    @include('guest._ringkasan')
  </div>
</div>
@endsection
