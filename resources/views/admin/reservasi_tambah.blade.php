@extends('layouts.admin', ['active' => 'tambah'])
@section('title', __('Tambah pesanan kamar'))
@section('content')
<div class="head"><h1>{{ __('Tambah pesanan kamar') }}</h1></div>
<form class="card" method="post" action="{{ route('admin.reservasi.store') }}" style="max-width:760px">@csrf
  <div class="row3">
    <div><label for="t">{{ __('Tipe kamar') }}</label><select id="t" name="room_type_id" required><option value="">{{ __('Pilih') }}</option>
      @foreach ($types as $t)<option value="{{ $t['id'] }}" data-cap="{{ $t['capacity'] }}" @selected(old('room_type_id') === $t['id'])>{{ $t['name'] }} — {{ money($t['price']) }}</option>@endforeach</select></div>
    <div><label for="ci">{{ __('Check-in') }}</label><input id="ci" type="date" name="check_in" value="{{ old('check_in', date('Y-m-d')) }}" min="{{ date('Y-m-d') }}" required></div>
    <div><label for="co">{{ __('Check-out') }}</label><input id="co" type="date" name="check_out" value="{{ old('check_out', date('Y-m-d', strtotime('+1 day'))) }}" min="{{ date('Y-m-d') }}" required></div>
  </div>
  <div class="row"><div><label for="n">{{ __('Nama tamu') }}</label><input id="n" name="nama" value="{{ old('nama') }}" required></div>
    <div><label for="hp">{{ __('Nomor HP') }}</label><input id="hp" name="hp" value="{{ old('hp') }}" required></div></div>
  <div class="row"><div><label for="em">{{ __('Email') }}</label><input id="em" type="email" name="email" value="{{ old('email') }}" required></div>
    <div><label for="g">{{ __('Jumlah tamu') }}</label><input id="g" type="number" min="1" name="guests" inputmode="numeric" value="{{ old('guests', 1) }}" required><div class="hint" id="gh"></div></div></div>
  <div class="row"><div><label for="vc">{{ __('Kode referal (opsional)') }}</label><input id="vc" name="voucher" value="{{ old('voucher') }}" placeholder="AMIKOM10"></div>
    <div><label for="rq">{{ __('Permintaan khusus') }}</label><input id="rq" name="special_request" value="{{ old('special_request') }}"></div></div>
  <p class="hint">{{ __('Nomor kamar dipilihkan otomatis dari kamar yang kosong. Pesanan resepsionis langsung berstatus Sukses dan Lunas (tanpa VA), dan e-ticket dikirim ke email tamu.') }}</p>
  <button class="btn" style="margin-top:14px">{{ __('Simpan pesanan') }}</button>
</form>
<script>
(function () {
  var sel = document.getElementById('t'), g = document.getElementById('g'), hint = document.getElementById('gh');
  var tpl = @json(__('Maksimal :n tamu untuk kamar ini.'));
  function update() {
    var o = sel.options[sel.selectedIndex], cap = o && o.dataset.cap ? parseInt(o.dataset.cap, 10) : 0;
    if (cap) {
      g.max = cap;
      if (parseInt(g.value || '0', 10) > cap) g.value = cap;
      hint.textContent = tpl.replace(':n', cap);
    } else { g.removeAttribute('max'); hint.textContent = ''; }
  }
  sel.addEventListener('change', update); update();
})();
</script>
@endsection
