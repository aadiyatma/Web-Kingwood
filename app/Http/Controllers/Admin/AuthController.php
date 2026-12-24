<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Staff;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    public function showLogin(Request $request)
    {
        if ($request->session()->has('staff')) return redirect()->route('admin.dashboard');
        return view('admin.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate(['username' => ['required'], 'password' => ['required']], [
            'username.required' => __('Username wajib diisi.'),
            'password.required' => __('Kata sandi wajib diisi.'),
        ]);

        $u = Staff::where('username', trim($data['username']))->first();
        if ($u && Hash::check($data['password'], $u->password)) {
            $request->session()->regenerate();
            $request->session()->put('staff', ['id' => $u->id_user, 'nama' => $u->nama_lengkap, 'role' => $u->role]);
            return redirect()->route('admin.dashboard');
        }

        return back()->withInput($request->only('username'))->with('err', __('Username atau kata sandi salah.'));
    }

    public function showRegister()
    {
        return view('admin.register');
    }

    public function register(Request $request)
    {
        $roles = ['Resepsionis', 'Manajer'];

        $data = $request->validate([
            'nama_lengkap' => ['required', 'string', 'min:3'],
            'username'     => ['required', 'regex:/^[a-zA-Z0-9_.]{4,50}$/', Rule::unique('user', 'username')],
            'role'         => ['required', Rule::in($roles)],
            'password'     => ['required', 'string', 'min:8'],
            'password2'    => ['same:password'],
            'kode'         => ['required', function ($attr, $val, $fail) use ($request) {
                $need = $request->input('role') === 'Manajer' ? config('kingwood.admin_code') : config('kingwood.staff_code');
                if (!hash_equals((string) $need, trim((string) $val))) $fail(__('Kode pendaftaran salah.'));
            }],
        ], [
            'nama_lengkap.required' => __('Nama lengkap minimal 3 karakter.'),
            'nama_lengkap.min'      => __('Nama lengkap minimal 3 karakter.'),
            'username.required'     => __('Username 4-50 karakter (huruf, angka, titik, garis bawah).'),
            'username.regex'        => __('Username 4-50 karakter (huruf, angka, titik, garis bawah).'),
            'username.unique'       => __('Username sudah dipakai.'),
            'role.required'         => __('Role tidak valid.'),
            'role.in'               => __('Role tidak valid.'),
            'password.required'     => __('Kata sandi minimal 8 karakter.'),
            'password.min'          => __('Kata sandi minimal 8 karakter.'),
            'password2.same'        => __('Konfirmasi kata sandi tidak sama.'),
            'kode.required'         => __('Kode pendaftaran salah.'),
        ]);

        Staff::create([
            'username' => $data['username'], 'password' => Hash::make($data['password']),
            'nama_lengkap' => $data['nama_lengkap'], 'role' => $data['role'],
        ]);

        return redirect()->route('admin.login')->with('ok', __('Pendaftaran berhasil. Silakan masuk.'));
    }

    public function logout(Request $request)
    {
        $request->session()->forget('staff');
        $request->session()->regenerate();
        return redirect()->route('admin.login');
    }
}
