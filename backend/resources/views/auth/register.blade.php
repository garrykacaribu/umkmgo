@extends('layouts.app')
@section('title', 'Daftar')
@section('content')
<div class="wrap auth"><div class="auth-card"><div class="panel pad stack">
    <div class="stack-sm"><h1 style="font-size:28px">Buat akun</h1><p class="muted">Satu akun untuk semua pesanan dan tiket bantuan usaha Anda.</p></div>
    <x-errors />
    <form class="stack" method="post" action="{{ route('register') }}" novalidate>@csrf
        <x-field name="name" label="Nama lengkap" required autocomplete="name" />
        <x-field name="email" label="Email" type="email" required autocomplete="email" placeholder="nama@usaha.id" />
        <x-field name="phone" label="Nomor WhatsApp" required autocomplete="tel" inputmode="tel" placeholder="08xxxxxxxxxx" />
        <x-field name="password" label="Kata sandi" type="password" required autocomplete="new-password" help="Minimal 8 karakter, gabungkan huruf dan angka." />
        <x-field name="password_confirmation" label="Ulangi kata sandi" type="password" required autocomplete="new-password" />
        <div class="field @error('agree') has-error @enderror"><label class="check" for="agree"><input type="checkbox" id="agree" name="agree" value="1" @checked(old('agree'))><span class="small">Saya setuju dengan <a href="{{ route('terms') }}" target="_blank">Syarat & Ketentuan</a>.</span></label>@error('agree')<p class="err"><x-icon name="alert" />{{ $message }}</p>@enderror</div>
        <button type="submit" class="btn btn-primary btn-block">Daftar</button>
    </form>
    <p class="small muted" style="text-align:center">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
</div></div></div>
@endsection
