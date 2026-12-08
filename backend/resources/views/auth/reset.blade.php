@extends('layouts.app')
@section('title', 'Buat kata sandi baru')
@section('content')
<div class="wrap auth"><div class="auth-card"><div class="panel pad stack">
    <div class="stack-sm"><h1 style="font-size:28px">Buat kata sandi baru</h1></div>
    <x-errors />
    <form class="stack" method="post" action="{{ route('password.update') }}" novalidate>@csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-field name="email" label="Email" type="email" :value="$email" required autocomplete="email" />
        <x-field name="password" label="Kata sandi baru" type="password" required autocomplete="new-password" help="Minimal 8 karakter, gabungkan huruf dan angka." />
        <x-field name="password_confirmation" label="Ulangi kata sandi" type="password" required autocomplete="new-password" />
        <button type="submit" class="btn btn-primary btn-block">Simpan kata sandi</button>
    </form>
</div></div></div>
@endsection
