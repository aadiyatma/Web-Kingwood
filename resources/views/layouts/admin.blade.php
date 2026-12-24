@php
  $u = session('staff');
  $menu = [
    'dashboard'    => ['admin.dashboard', __('Dashboard utama')],
    'reservasi'    => ['admin.reservasi.index', __('Reservasi')],
    'checkout'     => ['admin.checkout', __('Check-out')],
    'pembayaran'   => ['admin.pembayaran.index', __('Pembayaran')],
    'tambah'       => ['admin.reservasi.create', __('Tambah pesanan kamar')],
    'housekeeping' => ['admin.housekeeping', __('Housekeeping')],
  ];
@endphp
<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title') — Kingwood Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Playfair+Display:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head><body class="admin"><div class="shell">
<aside class="side">
  <a class="logo" href="{{ route('admin.dashboard') }}">kingwood<small>PROPERTY MANAGEMENT</small></a>
  @foreach ($menu as $k => [$r, $l])
    <a class="nav {{ ($active ?? '') === $k ? 'on' : '' }}" href="{{ route($r) }}">{{ $l }}</a>
  @endforeach
  <div class="me"><b>{{ $u['nama'] }}</b><br>{{ role_label($u['role']) }}<br>
    <form method="post" action="{{ route('admin.logout') }}" style="display:inline">@csrf
      <button style="background:none;border:0;padding:0;color:inherit;font:inherit;text-decoration:underline;cursor:pointer">{{ __('Keluar') }}</button></form></div>
</aside>
<main class="main">
@include('partials.flash')
@yield('content')
</main></div></body></html>
