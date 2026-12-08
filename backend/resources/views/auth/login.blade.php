@extends('layouts.app')
@section('title', 'Masuk')
@section('content')
<div class="wrap auth"><div class="auth-card"><div class="panel pad stack">
    <div class="stack-sm"><h1 style="font-size:28px">Masuk ke UMKMGo</h1><p class="muted">Pantau progres pesanan, kirim materi, dan buat tiket bantuan.</p></div>
    @error('email')<div class="err-summary" role="alert"><x-icon name="alert" size="sm" /> {{ $message }}</div>@enderror
    <form class="stack" method="post" action="{{ route('login') }}" novalidate>@csrf
        <x-field name="email" label="Email" type="email" required autocomplete="email" placeholder="nama@usaha.id" />
        <x-field name="password" label="Kata sandi" type="password" required autocomplete="current-password" />
        <div class="row-between"><label class="check" for="remember"><input type="checkbox" id="remember" name="remember" value="1" checked><span class="small">Ingat saya</span></label><a class="small" href="{{ route('password.request') }}">Lupa kata sandi?</a></div>
        <button type="submit" class="btn btn-primary btn-block">Masuk</button>
    </form>
    @if(app()->isLocal())
        <div class="demo-cred"><span><b>Akun contoh (seeder)</b><br><span class="mono small">rina@kedaikopisenja.id · demo1234<br>admin@umkmgo.id · admin123</span></span></div>
    @endif
    <p class="small muted" style="text-align:center">Belum punya akun? <a href="{{ route('register') }}">Daftar</a></p>
</div></div></div>
@endsection
