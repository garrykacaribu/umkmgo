<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ], [], ['password' => 'kata sandi']);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => 'Email atau kata sandi salah. Periksa kembali, atau pilih "Lupa kata sandi?".']);
        }

        $request->session()->regenerate();
        $user = $request->user();
        $default = $user->isAdmin() ? route('admin.dashboard') : route('orders.index');
        return redirect()->intended($default)->with('ok', 'Selamat datang, '.explode(' ', $user->name)[0].'.');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['required', 'regex:/^(\+?62|0)8[0-9\-\s]{8,14}$/'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'agree' => ['accepted'],
        ], [
            'phone.regex' => 'Gunakan format 08xxxxxxxxxx atau +62, 10–13 digit.',
            'email.unique' => 'Email ini sudah terdaftar. Silakan masuk.',
            'agree.accepted' => 'Centang persetujuan Syarat & Ketentuan untuk mendaftar.',
        ], ['name' => 'nama', 'phone' => 'nomor WhatsApp', 'password' => 'kata sandi']);

        $user = User::create([
            'name' => $data['name'],
            'email' => strtolower($data['email']),
            'phone' => $data['phone'],
            'password' => $data['password'],
            'role' => 'customer',
        ]);
        Auth::login($user);
        $request->session()->regenerate();
        return redirect()->intended(route('orders.index'))->with('ok', 'Akun dibuat. Anda sudah masuk.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('home')->with('ok', 'Anda sudah keluar.');
    }
}
