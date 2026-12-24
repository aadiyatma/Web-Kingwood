@extends('layouts.guest')
@section('title', __('Katalog kamar'))
@section('content')
<div class="wrap page">
  <div class="eyebrow">{{ __('Opsi menginap') }}</div>
  <h1>{{ __('Ruang nyaman untuk setiap perjalanan.') }}</h1>
  <p class="lead">{{ __('Dari singgah sederhana hingga liburan istimewa, temukan kamar yang sesuai dengan Anda.') }}</p>
  @if ($err)<div class="alert">{{ $err }}</div>@endif
  @include('partials.flash')

  <form class="prefs" method="get" action="{{ route('katalog') }}">
    <b>{{ __('Bantu saya memilih kamar') }}</b> <span class="small muted">— {{ __('rekomendasi dihitung dari kecocokan karakter kamar dengan preferensi Anda.') }}</span>
    <input type="hidden" name="cari_rekomendasi" value="1">
    @if ($hasDates)<input type="hidden" name="in" value="{{ $in }}"><input type="hidden" name="out" value="{{ $out }}">@endif
    <div class="goals">@foreach (\App\Services\Recommender::GOALS as $k => $l)
      <label><input type="checkbox" name="tujuan[]" value="{{ $k }}" @checked(in_array($k, $pref['goals']))>{{ __($l) }}</label>
    @endforeach</div>
    <div class="row3" style="align-items:end">
      <div><label for="tm">{{ __('Jumlah tamu') }}</label><input id="tm" type="number" name="tamu" inputmode="numeric" min="1" max="{{ $maxGuests }}" value="{{ $tamu }}" required></div>
      <div><label for="bd">{{ __('Anggaran maks. per malam (RM)') }}</label><input id="bd" name="budget" inputmode="decimal" placeholder="{{ __('Kosongkan jika bebas') }}" value="{{ $pref['budget'] ? rtrim(rtrim(number_format($pref['budget'] / 100, 2, '.', ''), '0'), '.') : '' }}"></div>
      <div style="display:flex;gap:8px"><button class="btn">{{ __('Tampilkan rekomendasi') }}</button><a class="btn soft" href="{{ route('katalog', ['reset' => 1]) }}">{{ __('Reset') }}</a></div>
    </div>
  </form>

  @if ($hasDates)
    <div class="note" style="margin-bottom:22px"><b>{{ __('Ketersediaan :from – :to', ['from' => tgl($in), 'to' => tgl($out)]) }}</b>{{ nights_label(jml_malam($in, $out)) }}</div>
  @endif

  <h2>{{ __('Katalog kamar') }}</h2>
  <p class="muted" style="margin-top:-6px">{{ __('Enam pilihan, satu tujuan: istirahat yang menyenangkan.') }}</p>
  <div class="catalog">
  @foreach ($types as $i => $t)
    @php $s = $sisa[$t['id']] ?? null; @endphp
    <article class="room">
      <div class="pic"><img src="{{ room_img($t) }}" alt="{{ $t['name'] }}" loading="lazy" onerror="this.remove()">
        <span class="no">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span></div>
      <div class="body">
        <div>
          @if (isset($scoreBy[$t['id']]))<span class="score">{{ __('Kecocokan :n%', ['n' => $scoreBy[$t['id']]]) }}</span> @endif
          @if ($s !== null)<span class="tag {{ $s ? '' : 'full' }}">{{ $s ? __('Tersedia (:n kamar)', ['n' => $s]) : __('Penuh pada tanggal ini') }}</span>@endif
        </div>
        <h3>{{ $t['name'] }}</h3>
        <div class="muted small">{{ $t['tagline'] }}</div>
        <div class="small muted" style="margin-top:6px">{{ __('Maksimal :n tamu', ['n' => $t['capacity']]) }}@if ($tamu > $t['capacity']) · <span style="color:var(--danger)">{{ __('tidak cukup untuk :n tamu', ['n' => $tamu]) }}</span>@endif</div>
        <div class="foot">
          <div><div class="small muted">{{ __('Harga per malam') }}</div><div class="price">{{ money($t['price']) }}</div></div>
          <a class="btn soft sm" href="{{ route('kamar.detail', $t['slug']) . $qs }}">{{ __('Lihat kamar →') }}</a>
        </div>
      </div>
    </article>
  @endforeach
  </div>

  <section class="recs">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px">
      <div><h2>{{ __('Rekomendasi kamar') }}</h2>
        <div class="small">{{ $mode === 'pref' ? __('Disusun dari tujuan menginap dan anggaran Anda.') : ($mode === 'viewed' ? __('Disusun dari kamar yang baru Anda lihat.') : __('Pilih tujuan menginap di atas untuk rekomendasi yang dipersonalisasi.')) }}</div></div>
      <span class="tagline">{{ __('Dipilih untuk Anda') }}</span>
    </div>
    <div class="grid">
    @foreach ($recs as $r)
      @php $t = $r['type']; @endphp
      <div class="it">
        <span class="tagline">{{ $r['reason'] }}</span>
        @if ($r['score'] !== null)<span class="score" style="align-self:flex-start">{{ __('Kecocokan :n%', ['n' => $r['score']]) }}</span>@endif
        <h3>{{ $t['name'] }}</h3>
        <div class="small">{{ $t['tagline'] }}</div>
        <div class="foot"><div><div class="small">{{ __('Harga per malam') }}</div><div class="price">{{ money($t['price']) }}</div></div>
          <a href="{{ route('kamar.detail', $t['slug']) . $qs }}">{{ __('Lihat kamar →') }}</a></div>
      </div>
    @endforeach
    </div>
  </section>
</div>
@endsection
