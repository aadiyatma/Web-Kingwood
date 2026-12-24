@extends('layouts.auth')
@section('title', __('Daftar'))
@section('content')
<form class="card" method="post" action="{{ route('admin.register.post') }}">
  @csrf
  <div class="logo" style="margin-bottom:6px">kingwood<small>ADMIN</small></div>
  <h2>{{ __('Daftar akun staf') }}</h2>
  @include('partials.flash')
  <label for="n">{{ __('Nama lengkap') }}</label><input id="n" name="nama_lengkap" value="{{ old('nama_lengkap') }}" required>
  <label for="u">{{ __('Username') }}</label><input id="u" name="username" value="{{ old('username') }}" required autocomplete="username">
  <label for="r">{{ __('Role') }}</label>
  <select id="r" name="role">@foreach (['Resepsionis', 'Manajer'] as $l)
    <option value="{{ $l }}" @selected(old('role', 'Resepsionis') === $l)>{{ role_label($l) }}</option>@endforeach</select>
  <div class="row"><div><label for="p">{{ __('Kata sandi') }}</label><input id="p" type="password" name="password" required></div>
  <div><label for="p2">{{ __('Ulangi sandi') }}</label><input id="p2" type="password" name="password2" required></div></div>
  <label for="k">{{ __('Kode pendaftaran') }}</label><input id="k" name="kode" required>
  <div class="hint">{{ __('Kode diberikan manajemen hotel.') }}</div>
  <button class="btn block" style="margin-top:20px">{{ __('Daftar') }}</button>
  <p class="small muted" style="margin-top:16px">{{ __('Sudah punya akun?') }} <a href="{{ route('admin.login') }}" style="text-decoration:underline">{{ __('Masuk') }}</a></p>
</form>
@endsection
