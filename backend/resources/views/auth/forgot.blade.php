@extends('layouts.app')
@section('title', 'Lupa kata sandi')
@section('content')
<div class="wrap auth"><div class="auth-card"><div class="panel pad stack">
    @if(session('sent'))
        <span class="success-mark"><x-icon name="mail" size="xl" /></span>
        <h1 style="font-size:26px">Periksa email Anda</h1>
        <p class="muted">Jika <b>{{ session('sent') }}</b> terdaftar, tautan untuk membuat kata sandi baru sudah dikirim.</p>
        @if(config('mail.default') === 'log')<x-note kind="mute">Mode pengembangan: email tidak benar-benar dikirim. Tautan reset ada di file <span class="mono">storage/logs/laravel.log</span>.</x-note>@endif
        <a class="btn btn-primary btn-block" href="{{ route('login') }}">Kembali ke halaman Masuk</a>
    @else
        <div class="stack-sm"><h1 style="font-size:28px">Lupa kata sandi</h1><p class="muted">Masukkan email akun Anda. Kami kirimkan tautan untuk membuat kata sandi baru.</p></div>
        <form class="stack" method="post" action="{{ route('password.email') }}" novalidate>@csrf
            <x-field name="email" label="Email" type="email" required autocomplete="email" />
            <button type="submit" class="btn btn-primary btn-block">Kirim tautan</button>
        </form>
        <a href="{{ route('login') }}" style="justify-self:center">Kembali ke halaman Masuk</a>
    @endif
</div></div></div>
@endsection
