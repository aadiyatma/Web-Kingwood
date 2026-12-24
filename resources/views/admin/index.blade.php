@extends('layouts.admin', ['active' => 'dashboard'])
@section('title', __('Dashboard utama'))
@section('content')
<div class="head"><div><h1>{{ __('Dashboard utama') }}</h1><span class="muted">{{ tgl(date('Y-m-d')) }}</span></div>
  <a class="btn" href="{{ route('admin.reservasi.create') }}">{{ __('+ Tambah pesanan kamar') }}</a></div>
<div class="stats">@foreach ($stats as $l => $v)<div class="stat"><small>{{ __($l) }}</small><b>{{ $v }}</b></div>@endforeach</div>
<div class="stats">
  <div class="stat"><small>{{ __('Total kamar') }}</small><b>{{ array_sum($st) }}</b></div>
  <div class="stat"><small>{{ __('Kamar tersedia') }}</small><b>{{ $st['Tersedia'] ?? 0 }}</b></div>
  <div class="stat"><small>{{ __('Kamar dipesan') }}</small><b>{{ $st['Dipesan'] ?? 0 }}</b></div>
  <div class="stat"><small>{{ __('Pendapatan bulan ini') }}</small><b style="font-size:21px">{{ money($rev) }}</b></div>
</div>
<h2>{{ __('Reservasi terbaru') }}</h2>
<div class="tablewrap"><table>
  <tr><th>{{ __('Kode') }}</th><th>{{ __('Tamu') }}</th><th>{{ __('Kamar') }}</th><th>{{ __('Check-in') }}</th><th>{{ __('Check-out') }}</th><th>{{ __('Status') }}</th><th></th></tr>
  @forelse ($recent as $r)
  <tr><td><b>{{ kode_booking((int) $r->id_reservasi) }}</b></td><td>{{ $r->tamu->nama_lengkap }}</td>
    <td>{{ $r->kamar->nama_kamar }} <span class="muted small">{{ __('No. :no', ['no' => $r->kamar->nomor_kamar]) }}</span></td>
    <td>{{ tgl($r->tgl_checkin) }}</td><td>{{ tgl($r->tgl_checkout) }}</td>
    <td>{{ badge_status($r->status_reservasi) }}</td><td><a class="btn soft sm" href="{{ route('admin.reservasi.show', $r->id_reservasi) }}">{{ __('Detail') }}</a></td></tr>
  @empty
  <tr><td colspan="7" class="muted">{{ __('Belum ada reservasi.') }}</td></tr>
  @endforelse
</table></div>
@endsection
