@extends('layouts.auth')
@section('title', __('Masuk'))
@section('content')
<form class="card" method="post" action="{{ route('admin.login.post') }}">
  @csrf
  <div class="logo" style="margin-bottom:6px">kingwood<small>ADMIN</small></div>
  <h2>{{ __('Masuk ke dashboard') }}</h2>
  @include('partials.flash')
  <label for="u">{{ __('Username') }}</label><input id="u" name="username" value="{{ old('username') }}" required autofocus autocomplete="username">
  <label for="p">{{ __('Kata sandi') }}</label><input id="p" type="password" name="password" required autocomplete="current-password">
  <button class="btn block" style="margin-top:20px">{{ __('Masuk') }}</button>
  <p class="small muted" style="margin-top:16px">{{ __('Belum punya akun staf?') }} <a href="{{ route('admin.register') }}" style="text-decoration:underline">{{ __('Daftar') }}</a></p>
</form>
@endsection
