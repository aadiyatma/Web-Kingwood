@extends('layouts.admin', ['active' => 'pembayaran'])
@section('title', __('Pembayaran'))
@section('content')
<div class="head"><div><h1>{{ __('Pembayaran') }}</h1><span class="muted">{{ __('Status pembayaran diperbarui otomatis saat tamu membayar. Verifikasi manual hanya untuk kasus khusus.') }}</span></div></div>
<form class="filters" method="get" action="{{ route('admin.pembayaran.index') }}"><select name="status"><option value="">{{ __('Semua status') }}</option>
  @foreach (['Belum Lunas', 'Lunas', 'Batal'] as $x)<option value="{{ $x }}" @selected($f === $x)>{{ status_label($x) }}</option>@endforeach</select>
  <button class="btn soft">{{ __('Terapkan') }}</button></form>
<div class="tablewrap"><table>
  <tr><th>{{ __('Tamu') }}</th><th>{{ __('No. pesanan / VA') }}</th><th>{{ __('Kamar') }}</th><th>{{ __('Kode referal') }}</th><th>{{ __('Total') }}</th><th>{{ __('Batas bayar') }}</th><th>{{ __('Status') }}</th><th></th></tr>
  @forelse ($rows as $r)
  <tr><td>{{ $r['nama'] }}</td>
    <td>@if ($r['kode_va']){{ va_format($r['kode_va']) }}@else<span class="muted">{{ __('Langsung (walk-in)') }}</span>@endif</td>
    <td>{{ $r['n'] }}</td><td>{{ $r['kode_referal'] ?: '-' }}</td>
    <td>{{ money($r['total']) }}</td><td>{{ $r['batas'] ? tgl_jam($r['batas']) : '-' }}</td>
    <td>{{ badge_status($r['st']) }}</td>
    <td>@if ($r['st'] === 'Belum Lunas' && $r['kode_va'])
      <form method="post" style="display:flex;gap:6px">@csrf<input type="hidden" name="va" value="{{ $r['kode_va'] }}">
        <button class="btn sm" formaction="{{ route('admin.pembayaran.lunas') }}" onclick='return confirm(@json(__("Tandai lunas secara manual?")))'>{{ __('Verifikasi') }}</button>
        <button class="btn soft sm" formaction="{{ route('admin.pembayaran.batal') }}" onclick='return confirm(@json(__("Batalkan pembayaran ini?")))'>{{ __('Batal') }}</button></form>
      @endif</td></tr>
  @empty
  <tr><td colspan="8" class="muted">{{ __('Belum ada data.') }}</td></tr>
  @endforelse
</table></div>
@endsection
