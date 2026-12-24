@extends('layouts.guest')
@section('title', $t['name'])
@section('content')
<div class="wrap page">
  <div style="display:flex;justify-content:space-between" class="small muted">
    <span class="eyebrow">{{ __('Opsi menginap') }}</span>
    <a href="{{ route('katalog') }}">{{ __('← Kembali ke katalog') }}</a>
  </div>
  <div class="crumb">{{ __('Katalog kamar') }} / {{ __('Detail kamar') }}</div>
  <h1>{{ $t['name'] }}</h1>
  <p class="lead">{{ $t['tagline'] }}</p>

  @include('partials.flash')

  <div class="detail">
    <div class="pic"><img src="{{ room_img($t) }}" alt="{{ $t['name'] }}" onerror="this.remove()"></div>
    <form class="buy" method="post" action="{{ route('pesan.mulai') }}">
      @csrf
      <input type="hidden" name="room_type_id" value="{{ $t['id'] }}">
      <div class="eyebrow">{{ __('Pilih kamar Anda') }}</div>
      <div class="small muted" style="margin-top:8px">{{ __('Harga per malam') }}</div>
      <div class="price-big">{{ money($t['price']) }}</div>
      <div class="row">
        <div><label for="ci">{{ __('Check-in') }}</label><input id="ci" type="date" name="check_in" min="{{ date('Y-m-d') }}" value="{{ old('check_in', $in) }}" required></div>
        <div><label for="co">{{ __('Check-out') }}</label><input id="co" type="date" name="check_out" min="{{ date('Y-m-d') }}" value="{{ old('check_out', $out) }}" required></div>
      </div>
      <label for="tm">{{ __('Jumlah tamu') }}</label>
      <input id="tm" type="number" name="guests" inputmode="numeric" min="1" max="{{ $t['capacity'] }}" step="1" value="{{ old('guests', $tamu) }}" required>
      <div class="hint">{{ __('Maksimal :n tamu untuk kamar ini.', ['n' => $t['capacity']]) }}</div>
      <button class="btn block" style="margin-top:16px">{{ __('Cek ketersediaan & lanjutkan →') }}</button>
      <p class="hint">{{ __('Tentukan tanggal untuk melanjutkan pemesanan.') }}</p>
    </form>
  </div>

  <div class="about">
    <div>
      <h2>{{ __('Tentang kamar') }}</h2>
      <p class="muted">{{ $t['description'] }}</p>
      <p class="small muted">{{ __(':size m² · :bed · maks. :cap tamu', ['size' => $t['size_m2'], 'bed' => $t['bed'], 'cap' => $t['capacity']]) }}</p>
      <div class="note" style="margin-top:20px"><b>{{ __('Cocok untuk') }}</b>{{ $t['suitable_for'] }}</div>
    </div>
    <div>
      <h3>{{ __('Karakter kamar') }}</h3>
      <ul class="chars">@foreach (explode('|', $t['characteristics']) as $n => $c)
        <li><span>{{ str_pad($n + 1, 2, '0', STR_PAD_LEFT) }}</span>{{ $c }}</li>@endforeach</ul>
      @if (!empty($t['fasilitas']))<div style="margin-top:14px">@foreach ($t['fasilitas'] as $f)<span class="tag">{{ facility_label($f) }}</span> @endforeach</div>@endif
      <p class="small muted">{{ __('Fasilitas dikonfirmasi saat pemesanan.') }}</p>
    </div>
  </div>

  <section class="recs">
    <div style="display:flex;justify-content:space-between"><div><h2>{{ __('Rekomendasi kamar lainnya') }}</h2>
      <div class="small">{{ __('Bandingkan pilihan untuk menemukan ruang yang paling sesuai.') }}</div></div></div>
    <div class="grid">
    @foreach ($others as $rec)
      @php $o = $rec['type']; @endphp
      <div class="it" style="background:#fff;color:var(--ink)">
        <div class="pic" style="aspect-ratio:16/9"><img src="{{ room_img($o) }}" alt="" onerror="this.remove()"></div>
        <span class="score" style="align-self:flex-start">{{ __('Kemiripan :n%', ['n' => $rec['score']]) }}</span>
        <h3 style="color:var(--ink)">{{ $o['name'] }}</h3>
        <div class="small muted">{{ $o['tagline'] }}</div>
        <div class="foot"><div><div class="small muted">{{ __('Harga per malam') }}</div><div class="price" style="color:var(--ink)">{{ money($o['price']) }}</div></div>
          <a class="btn soft sm" href="{{ route('kamar.detail', $o['slug']) . $qs }}">{{ __('Lihat detail →') }}</a></div>
      </div>
    @endforeach
    </div>
  </section>
</div>

@if ($penuh)
<div class="modal" role="dialog" aria-modal="true" aria-labelledby="mt"><div class="box" style="max-width:480px">
  <h3 id="mt">{{ __('Kamar tidak tersedia') }}</h3>
  <p class="muted small">{{ __('Semua kamar :room sudah terisi pada :from – :to.', ['room' => $t['name'], 'from' => tgl($in), 'to' => tgl($out)]) }}
    {{ $alts ? __('Berikut rekomendasi kamar serupa yang masih tersedia di tanggal yang sama:') : __('Coba ubah tanggal menginap.') }}</p>
  @foreach ($alts as $rec)
    @php $a = $rec['type']; @endphp
    <a href="{{ route('kamar.detail', $a['slug']) . '?in=' . urlencode($in) . '&out=' . urlencode($out) . '&tamu=' . $tamu }}"
       style="display:flex;justify-content:space-between;align-items:center;gap:10px;text-align:left;border:1px solid var(--line);border-radius:8px;padding:10px 14px;margin:8px 0">
      <span><b>{{ $a['name'] }}</b><br><span class="small muted">{{ money($a['price']) }} {{ __('per malam') }}</span></span>
      <span class="score" style="margin:0">{{ __('Mirip :n%', ['n' => $rec['score']]) }}</span></a>
  @endforeach
  <a class="btn block" style="margin-top:10px" href="{{ route('kamar.detail', $t['slug']) }}">{{ __('Ubah tanggal') }}</a>
</div></div>
@endif
@endsection
