@extends('layouts.guest', ['simple' => true, 'step' => 1])
@section('title', __('Cart'))
@section('content')
<div class="wrap page">
  <h1>{{ __('Reservation cart') }}</h1>
  <p class="lead">{{ __('Review your selected rooms and add a discount code if you have one.') }}</p>
  @include('partials.flash')

  @if (!$items)
    <div class="card"><p>{{ __('Your cart is empty.') }}</p><a class="btn" href="{{ route('katalog') }}">{{ __('View room catalog') }}</a></div>
  @else
  <div class="grid2">
    <div class="card">
      @foreach ($items as $it)
      <div class="cartrow">
        <div class="pic"><img src="{{ room_img($it['type']) }}" alt="" onerror="this.remove()"></div>
        <div><b>{{ $it['name'] }}</b>{{ $it['qty'] > 1 ? ' × ' . $it['qty'] : '' }}
          <div class="small muted">{{ tgl($it['check_in']) }} – {{ tgl($it['check_out']) }} · {{ nights_label((int) $it['nights']) }} · {{ guests_label((int) $it['guests']) }}</div>
          <div>{{ money($it['sub']) }}</div>
          @if ($it['stok'] < $it['qty'])<div class="small" style="color:var(--danger)">{{ __('Not enough stock for these dates. Remove it or change the dates.') }}</div>@endif</div>
        <form method="post" action="{{ route('keranjang.hapus', $it['idx']) }}">@csrf @method('DELETE')
          <button class="btn soft sm">{{ __('Remove') }}</button></form>
      </div>
      @endforeach
      <p style="margin-top:14px"><a class="small" href="{{ route('katalog') }}">{{ __('+ Add another room') }}</a></p>

      <h3 style="font-family:var(--sans);font-weight:600;font-size:16px;color:var(--ink);margin-top:22px">{{ __('Discount code') }}</h3>
      @if ($v)
        <form method="post" action="{{ route('keranjang.voucher.hapus') }}" class="note" style="display:flex;justify-content:space-between;align-items:center">@csrf @method('DELETE')
          <span><b style="display:inline">{{ $v['code'] }}</b> {{ __('active — :percent% off', ['percent' => $v['percent']]) }}</span>
          <button class="btn soft sm">{{ __('Remove') }}</button></form>
      @else
        <form method="post" action="{{ route('keranjang.voucher') }}" class="voucher">@csrf<input name="kode" placeholder="{{ __('e.g. AMIKOM10') }}" aria-label="{{ __('Discount code') }}">
          <button class="btn">{{ __('Apply') }}</button></form>
      @endif
    </div>
    <div>
      @include('guest._ringkasan')
      @if ($ok)<a class="btn block" style="margin-top:14px" href="{{ route('pemesan') }}">{{ __('Continue to guest details →') }}</a>
      @else<button class="btn block" style="margin-top:14px" disabled>{{ __('Fix your cart first') }}</button>@endif
    </div>
  </div>
  @endif
</div>
@endsection
