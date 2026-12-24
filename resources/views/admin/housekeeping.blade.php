@extends('layouts.admin', ['active' => 'housekeeping'])
@section('title', __('Housekeeping'))
@section('content')
<div class="head"><div><h1>{{ __('Housekeeping') }}</h1><span class="muted">{!! __('Koreksi status kamar secara manual: :a atau :b. Status Dipesan otomatis terpasang saat reservasi Sukses, dan kembali Tersedia lewat menu Check-out.', ['a' => '<b>' . e(status_label('Tersedia')) . '</b>', 'b' => '<b>' . e(status_label('Dipesan')) . '</b>']) !!}</span></div></div>
<div class="filters">
  <a class="btn {{ $f === '' ? '' : 'soft' }} sm" href="{{ route('admin.housekeeping') }}">{{ __('Semua') }}</a>
  @foreach (['Tersedia', 'Dipesan'] as $st)
    <a class="btn {{ $f === $st ? '' : 'soft' }} sm" href="{{ route('admin.housekeeping', ['f' => $st]) }}">{{ status_label($st) }} ({{ $cnt[$st] ?? 0 }})</a>
  @endforeach
</div>
@forelse ($by as $nama => $rooms)
  <h2 style="margin-top:26px">{{ $nama }}</h2>
  <div class="rooms-grid">
  @foreach ($rooms as $r)
    @php $to = $r->status_kamar === 'Tersedia' ? 'Dipesan' : 'Tersedia'; @endphp
    <div class="unit">
      <b>{{ (int) $r->nomor_kamar }}</b> {{ badge_status($r->status_kamar) }}
      <div class="small muted" style="margin-top:4px">
        {{ $r->tamu_aktif ? __('Tamu: :name', ['name' => $r->tamu_aktif]) : ($r->berikutnya ? __('Booking berikutnya :date', ['date' => tgl($r->berikutnya)]) : __('Tidak ada booking')) }}</div>
      <form method="post" action="{{ route('admin.housekeeping.update', $f ? ['f' => $f] : []) }}">@csrf<input type="hidden" name="id_kamar" value="{{ $r->id_kamar }}">
        <button class="btn soft sm" name="status" value="{{ $to }}">{{ __('Tandai :status', ['status' => status_label($to)]) }}</button></form>
    </div>
  @endforeach</div>
@empty
  <p class="muted">{{ __('Tidak ada kamar dengan status ini.') }}</p>
@endforelse
@endsection
