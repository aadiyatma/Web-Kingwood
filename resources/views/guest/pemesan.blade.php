@extends('layouts.guest', ['simple' => true, 'step' => 2])
@section('title', __('Data pemesan'))
@section('content')
<div class="wrap page">
  <h1>{{ __('Lengkapi data pemesan') }}</h1>
  <p class="lead">{{ __('Pastikan nomor HP dan email aktif agar e-ticket dapat diterima.') }}</p>
  @include('partials.flash')
  <form method="post" action="{{ route('pemesan.simpan') }}" class="grid2">
    @csrf
    <div class="card">
      <h3 style="font-family:var(--sans);font-weight:600;font-size:17px;color:var(--ink)">{{ __('Informasi kontak') }}</h3>
      <p class="small muted">{{ __('Data ini akan digunakan untuk keperluan reservasi Anda.') }}</p>
      <label for="nm">{{ __('Nama lengkap sesuai identitas') }}</label>
      <input id="nm" name="nama" value="{{ old('nama') }}" required autocomplete="name">
      <label for="hp">{{ __('Nomor HP / WhatsApp') }}</label>
      <input id="hp" name="hp" value="{{ old('hp') }}" placeholder="+60 12 345 6789" required inputmode="tel">
      <div class="hint">{{ __('Gunakan nomor yang dapat dihubungi oleh pihak hotel.') }}</div>
      <label for="em">{{ __('Alamat email') }}</label>
      <input id="em" type="email" name="email" value="{{ old('email') }}" required autocomplete="email">
      <div class="hint">{{ __('E-ticket akan dikirim ke email ini.') }}</div>
      <label for="rq">{{ __('Permintaan khusus (opsional)') }}</label>
      <input id="rq" name="special_request" maxlength="250" value="{{ old('special_request') }}" placeholder="{{ __('Contoh: kamar di lantai atas, jika tersedia.') }}">
      <label for="kr">{{ __('Kode referal (opsional)') }}</label>
      <input id="kr" name="kode" value="{{ old('kode', $kodeDefault) }}" placeholder="{{ __('Contoh: AMIKOM10') }}" style="text-transform:uppercase">
      <div class="hint">{{ __('Kode valid memberi diskon 10%. Jika tidak valid, tagihan dihitung normal.') }}</div>
      <label class="check"><input type="checkbox" name="setuju" value="1" @checked(old('setuju'))> {{ __('Saya menyetujui syarat reservasi dan kebijakan privasi hotel.') }}</label>
      <div style="display:flex;justify-content:space-between;align-items:center;margin-top:22px">
        <a class="small" href="{{ $kembali }}">{{ __('← Ubah pilihan kamar') }}</a>
        <button class="btn">{{ __('Lanjut ke pembayaran →') }}</button>
      </div>
    </div>
    @include('guest._ringkasan')
  </form>
</div>
@endsection
