<!DOCTYPE html>
<html lang="id"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'Kingwood') — Kingwood Hotel and Resort</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Playfair+Display:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/style.css') }}">
@stack('head')
</head><body class="guest">
<header class="topbar"><div class="wrap bar">
  <a class="logo" href="{{ route('home') }}">kingwood<small>HOTEL AND RESORT</small></a>
  @if ($simple ?? false)
    <span class="help">{{ __('Butuh bantuan?') }} {{ config('kingwood.hotel_phone') }}</span>
  @else
    <nav>
      <a href="{{ route('home') }}">{{ __('Beranda') }}</a>
      <a href="{{ route('katalog') }}">{{ __('Kamar') }}</a>
      <a href="{{ route('home') }}#fasilitas">{{ __('Fasilitas') }}</a>
      <a class="btn sm" href="{{ route('katalog') }}">{{ __('Reservasi sekarang') }}</a>
    </nav>
  @endif
</div></header>
@if (!empty($step))
<div class="wrap"><div class="steps">
  @foreach ([1 => __('Pilih kamar'), 2 => __('Data pemesan'), 3 => __('Pembayaran')] as $n => $l)
    <div class="{{ $n < $step ? 'done' : ($n === $step ? 'on' : '') }}"><i>{{ $n < $step ? '✓' : $n }}</i>{{ $l }}</div>
  @endforeach
</div></div>
@endif

@yield('content')

<footer class="site"><div class="wrap">
  <div><div class="logo">kingwood</div>
    <div>Yogyakarta, Indonesia · {{ config('kingwood.hotel_phone') }}</div></div>
  <div><a href="#">{{ __('Kebijakan privasi') }}</a><a href="#">{{ __('Syarat & ketentuan') }}</a><br>
    <span style="opacity:.7">© {{ date('Y') }} Kingwood Hotel and Resort</span></div>
</div></footer>
@stack('scripts')
</body></html>
