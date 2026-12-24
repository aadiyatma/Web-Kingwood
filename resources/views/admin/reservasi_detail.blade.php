@extends('layouts.admin', ['active' => 'reservasi'])
@section('title', __('Detail reservasi'))
@section('content')
<div class="head"><div><a class="small muted" href="{{ route('admin.reservasi.index') }}">{{ __('← Semua reservasi') }}</a><h1>{{ kode_booking((int) $r->id_reservasi) }}</h1></div>{{ badge_status($r->status_reservasi) }}</div>
<div class="row" style="align-items:start">
  <div class="card">
    <h3>{{ __('Data pemesan') }}</h3>
    <dl class="kv"><dt>{{ __('Nama') }}</dt><dd>{{ $r->tamu->nama_lengkap }}</dd><dt>{{ __('HP / WhatsApp') }}</dt><dd>{{ $r->tamu->no_hp }}</dd>
      <dt>{{ __('Email') }}</dt><dd>{{ $r->tamu->email }}</dd><dt>{{ __('Permintaan khusus') }}</dt><dd>{{ $r->permintaan_khusus ?: '-' }}</dd></dl>
    <h3>{{ __('Menginap') }}</h3>
    <dl class="kv"><dt>{{ __('Kamar') }}</dt><dd>{{ $r->kamar->nama_kamar }} — {{ __('No. :no', ['no' => $r->kamar->nomor_kamar]) }}</dd>
      <dt>{{ __('Check-in') }}</dt><dd>{{ tgl($r->tgl_checkin) }}</dd><dt>{{ __('Check-out') }}</dt><dd>{{ tgl($r->tgl_checkout) }} ({{ nights_label($n) }})</dd>
      <dt>{{ __('Tamu') }}</dt><dd>{{ $r->jumlah_tamu }}</dd><dt>{{ __('Harga per malam') }}</dt><dd>{{ money($r->kamar->harga_per_malam) }}</dd></dl>
  </div>
  <div class="card">
    <h3>{{ __('Pembayaran') }} {{ badge_status($utama->status_bayar) }}</h3>
    <dl class="kv"><dt>{{ __('Metode') }}</dt><dd>{{ $utama->kode_va ? ($utama->metode_bayar ? 'Midtrans · ' . ucwords(str_replace('_', ' ', $utama->metode_bayar)) : __('Virtual Account')) : __('Langsung di hotel (walk-in)') }}</dd>
      @if ($utama->kode_va)<dt>{{ $utama->snap_token ? __('Order ID Midtrans') : __('No. VA') }}</dt><dd>{{ va_format($utama->kode_va) }}</dd>@endif
      <dt>{{ __('Kode referal') }}</dt><dd>{{ $utama->kode_referal ?: '-' }}</dd>
      <dt>{{ __('Total bayar (kamar ini)') }}</dt><dd><b>{{ money($utama->total_bayar) }}</b></dd>
      @if ($utama->total_idr)<dt>{{ __('Ditagih dalam rupiah') }}</dt><dd>{{ idr($utama->total_idr) }} (RM 1 = IDR {{ number_format((float) $utama->kurs_idr, 0, '.', ',') }})</dd>@endif
      @if ($extra > 0)<dt>{{ __('Pelunasan akhir (check-out)') }}</dt><dd>{{ money($extra) }}</dd>@endif
      @if ($utama->status_bayar === 'Belum Lunas' && $utama->batas_bayar)<dt>{{ __('Batas bayar') }}</dt><dd>{{ tgl_jam($utama->batas_bayar) }}</dd>@endif</dl>
    <form method="post" style="display:grid;gap:10px">@csrf
    @if ($r->status_reservasi === 'Pending' && $utama->kode_va)
      <button class="btn" formaction="{{ route('admin.reservasi.lunas', $r->id_reservasi) }}" onclick='return confirm(@json(__("Tandai lunas secara manual?")))'>{{ __('✓ Verifikasi pembayaran manual') }}</button>
    @endif
    @if (in_array($r->status_reservasi, ['Pending', 'Sukses'], true))
      <button class="btn soft" formaction="{{ route('admin.reservasi.batal', $r->id_reservasi) }}" onclick='return confirm(@json(__("Batalkan reservasi ini?")))'>{{ __('Batalkan reservasi') }}</button>
    @endif
    </form>
    <p class="hint">{{ __('Pesanan yang berisi beberapa kamar memakai satu nomor pesanan; verifikasi manual berlaku untuk semua kamar di pesanan tersebut.') }}</p>

    @if ($r->status_reservasi === 'Sukses')
    <h3 style="margin-top:20px">{{ __('E-ticket') }}</h3>
    <p class="small muted">{{ $utama->eticket_sent_at ? __('Terkirim ke :email pada :date', ['email' => $r->tamu->email, 'date' => tgl_jam($utama->eticket_sent_at)]) : __('Belum terkirim.') }}</p>
    <form method="post" action="{{ route('admin.reservasi.tiket', $r->id_reservasi) }}">@csrf
      <button class="btn soft">{{ $utama->eticket_sent_at ? __('Kirim ulang e-ticket') : __('Kirim e-ticket') }}</button></form>
    @endif
  </div>
</div>
@endsection
