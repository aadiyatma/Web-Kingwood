<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ __('Simulator Bank') }}</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/style.css') }}"></head>
<body class="guest"><div class="sim">
  <div class="top"><b>{{ __('Simulator Bank') }}</b><br><small>{{ __('Khusus uji coba — bukan transaksi sungguhan') }}</small></div>
  <form method="post" action="{{ route('va.bayar') }}">@csrf
    @if ($msg)<div class="alert {{ $ok ? 'ok' : '' }}" style="margin-top:18px">{{ $msg }}</div>@endif
    <label for="va">{{ __('Nomor Virtual Account') }}</label><input id="va" name="va" value="{{ $va }}" inputmode="numeric" required>
    <label for="nm">{{ __('Nominal (Rp)') }}</label><input id="nm" name="nominal" inputmode="numeric" placeholder="{{ __('Contoh: 2090000') }}" required>
    <button class="btn block" style="margin-top:18px">{{ __('Bayar') }}</button>
  </form></div></body></html>
