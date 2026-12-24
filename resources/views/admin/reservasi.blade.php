@extends('layouts.admin', ['active' => 'reservasi'])
@section('title', __('Reservasi'))
@section('content')
<div class="head"><h1>{{ __('Reservasi') }}</h1><a class="btn" href="{{ route('admin.reservasi.create') }}">{{ __('+ Tambah pesanan kamar') }}</a></div>
<form class="filters" method="get" action="{{ route('admin.reservasi.index') }}">
  <input name="q" placeholder="{{ __('Cari nama, email, atau nomor VA') }}" value="{{ $q }}">
  <select name="status"><option value="">{{ __('Semua status') }}</option>
    @foreach (['Pending', 'Sukses', 'Batal'] as $s2)<option value="{{ $s2 }}" @selected($f === $s2)>{{ status_label($s2) }}</option>@endforeach</select>
  <button class="btn soft">{{ __('Terapkan') }}</button>
</form>
<div class="tablewrap"><table>
  <tr><th>{{ __('Kode') }}</th><th>{{ __('Tamu') }}</th><th>{{ __('Kamar') }}</th><th>{{ __('Menginap') }}</th><th>{{ __('Total') }}</th><th>{{ __('Pembayaran') }}</th><th>{{ __('Status') }}</th><th></th></tr>
  @forelse ($rows as $r)
  @php $n = jml_malam($r->tgl_checkin, $r->tgl_checkout); $p = $r->pembayaranUtama; @endphp
  <tr><td><b>{{ kode_booking((int) $r->id_reservasi) }}</b></td>
    <td>{{ $r->tamu->nama_lengkap }}<div class="small muted">{{ $r->tamu->no_hp }}</div></td>
    <td>{{ $r->kamar->nama_kamar }}<div class="small muted">{{ __('No. :no', ['no' => $r->kamar->nomor_kamar]) }}</div></td>
    <td>{{ tgl($r->tgl_checkin) }} – {{ tgl($r->tgl_checkout) }}<div class="small muted">{{ nights_label($n) }}</div></td>
    <td>{{ money($p->total_bayar) }}</td><td>{{ badge_status($p->status_bayar) }}</td>
    <td>{{ badge_status($r->status_reservasi) }}</td>
    <td><a class="btn soft sm" href="{{ route('admin.reservasi.show', $r->id_reservasi) }}">{{ __('Detail') }}</a></td></tr>
  @empty
  <tr><td colspan="8" class="muted">{{ __('Tidak ada data.') }}</td></tr>
  @endforelse
</table></div>
@endsection
