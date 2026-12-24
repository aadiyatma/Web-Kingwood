@extends('layouts.guest', ['simple' => true, 'step' => 3])
@section('title', __('Pembayaran'))
@section('content')
@if ($aktif && !$midtrans)
  @push('head')<meta http-equiv="refresh" content="15">@endpush {{-- mode simulasi: cek status otomatis tiap 15 detik --}}
@endif
<div class="wrap page">
  <h1>{{ __('Selesaikan pembayaran') }}</h1>
  <p class="lead">{!! __('Satu langkah lagi menuju waktu istirahat Anda. Kode booking: :code', ['code' => '<b>' . e($o['booking_code']) . '</b>']) !!}</p>
  @if (session('warn'))<div class="alert warn">{{ session('warn') }}</div>@endif
  @if (!$aktif)<div class="alert">{!! __('Batas waktu pembayaran telah berakhir dan pesanan dibatalkan. Silakan :link.', ['link' => '<a href="' . e(route('katalog')) . '" style="text-decoration:underline">' . e(__('buat reservasi baru')) . '</a>']) !!}</div>@endif
  <div class="grid2">
    <div class="card">
      @if ($aktif)<div class="alert warn">{!! __('Selesaikan pembayaran sebelum :time', ['time' => '<b>' . e(tgl_jam($o['batas_bayar'])) . '</b>']) !!}</div>@endif
      <h3 style="font-family:var(--sans);font-weight:600;font-size:17px;color:var(--ink)">{{ __('Metode pembayaran') }}</h3>

      @if ($aktif && $midtrans)
        <div class="note" style="margin-top:10px;text-align:center;font-weight:500">{{ __('Virtual Account, QRIS, e-wallet, dan lainnya (via Midtrans)') }}</div>
        <div class="vabox">
          <div class="small muted">{{ __('Kode pesanan') }}</div>
          <div class="no" id="va">{{ $o['va'] }}</div>
          <div class="small muted" style="margin-top:6px">{{ __('Total pembayaran') }}: <b>{{ money($totals['total']) }}</b></div>
          <div class="small muted">{{ __('Anda akan ditagih :idr dalam rupiah (RM 1 = Rp :rate).', ['idr' => idr($idrTotal), 'rate' => number_format((float) $kurs, 0, '.', ',')]) }}</div>
          <button type="button" id="pay-button" class="btn" style="margin-top:14px">{{ __('Bayar sekarang') }}</button>
          <div id="pay-msg" class="small muted" style="margin-top:10px"></div>
        </div>
        <h3 style="font-family:var(--sans);font-weight:600;font-size:15px;color:var(--ink);margin-top:22px">{{ __('Cara pembayaran') }}</h3>
        <ol class="small muted" style="padding-left:18px">
          <li>{{ __('Klik Bayar sekarang, lalu pilih metode pembayaran yang Anda inginkan.') }}</li>
          <li>{{ __('Selesaikan pembayaran sesuai petunjuk di jendela Midtrans (nominal otomatis sesuai tagihan).') }}</li>
          <li>{{ __('Halaman ini memperbarui status otomatis setelah pembayaran berhasil.') }}</li>
        </ol>
      @elseif ($aktif)
        <div class="note" style="margin-top:10px;text-align:center;font-weight:500">{{ __('Virtual Account (VA)') }}</div>
        <div class="vabox">
          <div class="small muted">{{ __('Nomor Virtual Account') }}</div>
          <div class="no" id="va">{{ va_format($o['va']) }}</div>
          <div class="small muted" style="margin-top:6px">{{ __('Nominal tepat (dalam rupiah):') }} <b>{{ idr($idrTotal) }}</b> · {{ config('kingwood.bank_owner') }}</div>
          <div class="small muted">{{ __('Setara :myr (RM 1 = Rp :rate).', ['myr' => money($totals['total']), 'rate' => number_format((float) $kurs, 0, '.', ',')]) }}</div>
          <button type="button" class="btn soft sm" style="margin-top:12px" onclick="navigator.clipboard.writeText('{{ $o['va'] }}');this.textContent=@json(__('Tersalin ✓'))">{{ __('Salin nomor VA') }}</button>
        </div>
        <h3 style="font-family:var(--sans);font-weight:600;font-size:15px;color:var(--ink);margin-top:22px">{{ __('Cara pembayaran') }}</h3>
        <ol class="small muted" style="padding-left:18px">
          <li>{{ __('Buka aplikasi mobile banking atau ATM, pilih menu Virtual Account.') }}</li>
          <li>{{ __('Masukkan nomor VA dan nominal :idr.', ['idr' => idr($idrTotal)]) }}</li>
          <li>{{ __('Status pembayaran akan diperbarui otomatis setelah pembayaran berhasil.') }}</li>
        </ol>
        @if (config('kingwood.va_simulator'))
        <div class="note" style="margin-top:16px"><b>{{ __('Mode simulasi') }}</b>{{ __('Untuk uji coba, bayar lewat simulator bank berikut. Halaman ini memeriksa status setiap 15 detik.') }}
          <p style="margin:10px 0 0"><a class="btn sm" target="_blank" rel="noopener" href="{{ route('va.simulasi', ['va' => $o['va']]) }}">{{ __('Buka simulator bank →') }}</a></p></div>
        @endif
      @endif
      <p style="margin-top:16px"><a class="small" href="{{ route('home') }}">{{ __('← Kembali ke beranda') }}</a></p>
    </div>
    @include('guest._ringkasan')
  </div>
</div>

@if ($aktif && $midtrans)
@php
  $jsText = [
    'preparing' => __('Menyiapkan pembayaran…'),
    'failed'    => __('Pembayaran tidak dapat dimulai.'),
    'pending'   => __('Instruksi pembayaran sudah dibuat. Selesaikan pembayaran, halaman ini akan otomatis diperbarui.'),
    'error'     => __('Pembayaran gagal. Silakan coba lagi.'),
    'closed'    => __('Jendela pembayaran ditutup. Klik "Bayar sekarang" untuk melanjutkan.'),
  ];
@endphp
@push('scripts')
<script src="{{ $snapJs }}" data-client-key="{{ $clientKey }}"></script>
<script>
(function () {
  var btn = document.getElementById('pay-button'), msg = document.getElementById('pay-msg');
  var csrf = document.querySelector('meta[name="csrf-token"]').content;
  var T = @json($jsText);

  btn.addEventListener('click', function () {
    btn.disabled = true; msg.textContent = T.preparing;
    fetch(@json(route('pembayaran.snap', $o['va'])), { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' } })
      .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, d: d }; }); })
      .then(function (x) {
        if (!x.ok) throw new Error(x.d.message || T.failed);
        msg.textContent = '';
        window.snap.pay(x.d.token, {
          onSuccess: function () { location.reload(); },
          onPending: function () { btn.disabled = false; msg.textContent = T.pending; },
          onError:   function () { btn.disabled = false; msg.textContent = T.error; },
          onClose:   function () { btn.disabled = false; msg.textContent = T.closed; }
        });
      })
      .catch(function (e) { btn.disabled = false; msg.textContent = e.message; });
  });

  // check the status every 8 seconds; reload once paid or cancelled
  setInterval(function () {
    fetch(@json(route('pembayaran.status', $o['va'])), { headers: { 'Accept': 'application/json' } })
      .then(function (r) { return r.json(); })
      .then(function (d) { if (d.status && d.status !== 'menunggu') location.reload(); })
      .catch(function () {});
  }, 8000);
})();
</script>
@endpush
@endif
@endsection
