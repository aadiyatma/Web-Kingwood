@extends('layouts.guest', ['simple' => true])
@section('title', __('Check reservation'))
@section('content')
<div class="wrap page" style="max-width:520px">
  <h1>{{ __('Check reservation status') }}</h1>
  <p class="lead">{{ __('Enter the order number (or Virtual Account number) and the email you used when booking.') }}</p>
  @include('partials.flash')
  <form class="card" method="post" action="{{ route('status.cek') }}">@csrf
    <label for="k">{{ __('Order / Virtual Account number') }}</label><input id="k" name="va" inputmode="numeric" placeholder="8808 1234 5678 9012" value="{{ old('va') }}" required>
    <label for="e">{{ __('Email address') }}</label><input id="e" type="email" name="email" value="{{ old('email') }}" required>
    <button class="btn block" style="margin-top:18px">{{ __('Check status') }}</button>
  </form>
</div>
@endsection
