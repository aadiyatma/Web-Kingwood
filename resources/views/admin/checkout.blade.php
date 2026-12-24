@extends('layouts.admin', ['active' => 'checkout'])
@section('title', __('Check-out'))
@section('content')
<div class="head"><div><h1>{{ __('Check-out tamu') }}</h1><span class="muted">{{ __('Input nomor kamar dan tanggal check-out, hitung biaya tambahan/denda, lalu konfirmasi pelunasan akhir.') }}</span></div></div>
@if ($err)<div class="alert">{{ $err }}</div>@endif
<div class="row" style="align-items:start">
  <form class="card" method="post" action="{{ route('admin.checkout.proses') }}">@csrf
    <h3>{{ __('1. Data check-out') }}</h3>
    <label for="nk">{{ __('Nomor kamar') }}</label><input id="nk" name="nomor_kamar" inputmode="numeric" value="{{ $form['nomor'] }}" placeholder="{{ __('Contoh: 201') }}" required>
    <label for="tc">{{ __('Tanggal check-out') }}</label><input id="tc" type="date" name="tgl_checkout" value="{{ $form['tgl'] }}" max="{{ date('Y-m-d') }}" required>
    <label for="bl">{{ __('Biaya tambahan / denda lain (RM)') }}</label><input id="bl" name="biaya_lain" inputmode="decimal" value="{{ $form['biaya'] }}" placeholder="{{ __('0 jika tidak ada') }}">
    <div class="hint">{{ __('Keterlambatan check-out dihitung otomatis sebagai malam tambahan + pajak. Biaya lain (minibar, kerusakan, dll.) diisi manual.') }}</div>
    <button class="btn" style="margin-top:16px" name="aksi" value="hitung">{{ __('Hitung tagihan') }}</button>
  </form>

  <div>
  @if ($prev)
    @php $r = $prev['reservasi']; @endphp
    <form class="card" method="post" action="{{ route('admin.checkout.proses') }}">@csrf
      <input type="hidden" name="nomor_kamar" value="{{ $form['nomor'] }}"><input type="hidden" name="tgl_checkout" value="{{ $form['tgl'] }}">
      <input type="hidden" name="biaya_lain" value="{{ $form['biaya'] }}">
      <h3>{{ __('2. Pelunasan akhir') }}</h3>
      <dl class="kv"><dt>{{ __('Tamu') }}</dt><dd>{{ $r->tamu->nama_lengkap }}</dd>
        <dt>{{ __('Kamar') }}</dt><dd>{{ $prev['kamar']->nama_kamar }} — {{ __('No. :no', ['no' => (int) $prev['kamar']->nomor_kamar]) }}</dd>
        <dt>{{ __('Check-in') }}</dt><dd>{{ tgl($r->tgl_checkin) }}</dd>
        <dt>{{ __('Check-out rencana') }}</dt><dd>{{ tgl($r->tgl_checkout) }}</dd>
        <dt>{{ __('Check-out aktual') }}</dt><dd>{{ tgl($prev['tgl_aktual']) }}</dd>
        <dt>{{ __('Malam tambahan') }}</dt><dd>{{ nights_label((int) $prev['extra_nights']) }}{{ $prev['extra_nights'] ? ' → ' . money($prev['extra_charge']) . ' ' . __('(termasuk pajak)') : '' }}</dd>
        <dt>{{ __('Biaya tambahan lain') }}</dt><dd>{{ money($prev['biaya_lain']) }}</dd></dl>
      <div class="summary"><div class="total"><span>{{ __('Total pelunasan akhir') }}</span><b>{{ money($prev['total']) }}</b></div></div>
      @if ($prev['total'] > 0)
        <div class="alert warn" style="margin-top:14px">{!! __('Ada biaya tambahan/denda. Terima pembayaran :amount dari tamu, lalu konfirmasi.', ['amount' => '<b>' . e(money($prev['total'])) . '</b>']) !!}</div>
        <button class="btn block" name="aksi" value="konfirmasi">{{ __('Konfirmasi pelunasan & check-out') }}</button>
      @else
        <div class="note" style="margin-top:14px">{{ __('Tidak ada biaya tambahan/denda.') }}</div>
        <button class="btn block" style="margin-top:12px" name="aksi" value="konfirmasi">{{ __('Konfirmasi check-out') }}</button>
      @endif
      <p class="hint">{!! __('Setelah dikonfirmasi, status kamar menjadi :status.', ['status' => '<b>' . e(status_label('Tersedia')) . '</b>']) !!}</p>
    </form>
  @endif
  </div>
</div>

<h2 style="margin-top:28px">{{ __('Kamar yang sedang dipesan / ditempati') }}</h2>
<div class="tablewrap"><table>
  <tr><th>{{ __('No. kamar') }}</th><th>{{ __('Tipe') }}</th><th>{{ __('Tamu') }}</th><th>{{ __('Check-in') }}</th><th>{{ __('Check-out rencana') }}</th><th></th></tr>
  @forelse ($occ as $o)
  <tr><td><b>{{ (int) $o['kamar']->nomor_kamar }}</b></td><td>{{ $o['kamar']->nama_kamar }}</td><td>{{ $o['r']->tamu->nama_lengkap }}</td>
    <td>{{ tgl($o['r']->tgl_checkin) }}</td><td>{{ tgl($o['r']->tgl_checkout) }}{!! $o['r']->tgl_checkout < date('Y-m-d') ? ' <span class="badge b-dibatalkan">' . e(__('Lewat')) . '</span>' : '' !!}</td>
    <td><a class="btn soft sm" href="{{ route('admin.checkout', ['nomor' => (int) $o['kamar']->nomor_kamar]) }}">{{ __('Check-out') }}</a></td></tr>
  @empty
  <tr><td colspan="6" class="muted">{{ __('Tidak ada tamu yang sedang menginap.') }}</td></tr>
  @endforelse
</table></div>
@endsection
