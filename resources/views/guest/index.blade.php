@extends('layouts.guest')
@section('title', __('Beranda'))
@section('content')
<section class="hero"><div class="wrap">
  <h1>{{ __('Menginap lebih nyaman, tanpa terburu-buru.') }}</h1>
  <p>{{ __('Dirancang untuk perjalanan bisnis, liburan singkat, dan setiap momen di antaranya.') }}</p>
  <form class="search" action="{{ route('katalog') }}" method="get">
    <div><label for="in">{{ __('Check-in') }}</label><input id="in" type="date" name="in" min="{{ date('Y-m-d') }}" value="{{ $in }}" required></div>
    <div><label for="out">{{ __('Check-out') }}</label><input id="out" type="date" name="out" min="{{ date('Y-m-d') }}" value="{{ $out }}" required></div>
    <div><label for="tamu">{{ __('Tamu') }}</label>
      <input id="tamu" type="number" name="tamu" inputmode="numeric" min="1" max="{{ $maxGuests }}" value="{{ min(2, $maxGuests) }}" required></div>
    <button class="btn">{{ __('Cari kamar tersedia →') }}</button>
  </form>
</div></section>

<div class="wrap">
  <section class="facilities" id="fasilitas">
    <div><b>{{ __('Sarapan pilihan') }}</b><span>{{ __('Hidangan lokal setiap pagi') }}</span></div>
    <div><b>{{ __('Kolam tropis') }}</b><span>{{ __('Tenang di tengah taman') }}</span></div>
    <div><b>{{ __('Wi-Fi cepat') }}</b><span>{{ __('Tetap terhubung dengan nyaman') }}</span></div>
    <div><b>{{ __('Resepsionis 24 jam') }}</b><span>{{ __('Kami selalu siap membantu') }}</span></div>
  </section>

  @if ($feat)
  <section class="feature">
    <div class="pic"><img src="{{ room_img($feat) }}" alt="{{ $feat['name'] }}" onerror="this.remove()"></div>
    <div>
      <div class="eyebrow">{{ __('Pilihan menginap') }}</div>
      <h2>{{ $feat['name'] }}</h2>
      <p class="muted">{{ $feat['description'] }}</p>
      <p class="small muted">{{ __(':size m² · :bed · :cap tamu', ['size' => $feat['size_m2'], 'bed' => $feat['bed'], 'cap' => $feat['capacity']]) }}</p>
      <div class="price-big">{{ money($feat['price']) }}</div>
      <div class="small muted" style="margin-bottom:18px">{{ __('/ malam, sebelum pajak') }}</div>
      <a class="btn" href="{{ route('kamar.detail', $feat['slug']) }}">{{ __('Pilih kamar →') }}</a>
    </div>
  </section>
  @endif

  <section class="cta" id="tentang">
    <div><h2>{{ __('Perjalanan yang berkesan dimulai dari sini.') }}</h2>
      <span class="muted small">{{ __('Tim kami siap membantu rencana menginap Anda.') }}</span></div>
    <a class="btn" href="{{ route('katalog') }}">{{ __('Lihat semua kamar') }}</a>
  </section>
</div>
@endsection
