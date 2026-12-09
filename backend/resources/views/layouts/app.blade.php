<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Jasa website untuk UMKM') · {{ $site['name'] }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=IBM+Plex+Mono:wght@500;600&display=swap">
    <link rel="stylesheet" href="{{ asset('css/umkmgo.css') }}">
</head>
<body>
@include('partials.icons')
@php
    $nav = [['Beranda', 'home', 'home'], ['Paket & Harga', 'catalog', 'grid']];
    if (auth()->check() && ! auth()->user()->isAdmin()) { $nav[] = ['Pesanan Saya', 'orders.index', 'bag']; }
    $nav[] = ['Bantuan', 'support', 'life'];
    $active = fn ($r) => request()->routeIs($r) || ($r === 'catalog' && request()->routeIs('package.show')) || ($r === 'orders.index' && request()->routeIs('orders.*')) || ($r === 'support' && request()->routeIs('tickets.*'));
@endphp
<header class="site-head">
    <div class="wrap head-row">
        <x-logo />
        <nav class="nav" aria-label="Menu utama">
            @foreach($nav as [$label, $route])
                <a href="{{ route($route) }}" @if($active($route)) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        <div class="head-actions">
            <a class="icon-btn" href="{{ route('cart') }}" aria-label="Keranjang, {{ $cartCount }} item"><x-icon name="cart" />@if($cartCount)<span class="count dot">{{ $cartCount }}</span>@endif</a>
            @auth
                <details class="menu rel hide-m">
                    <summary class="user-btn"><span class="avatar">{{ auth()->user()->initials() }}</span>{{ explode(' ', auth()->user()->name)[0] }}<x-icon name="chev-d" size="sm" /></summary>
                    <div class="pop" role="menu">
                        <div class="pad-sm small faint">{{ auth()->user()->email }}</div>
                        @if(auth()->user()->isAdmin())
                            <a role="menuitem" href="{{ route('admin.dashboard') }}"><x-icon name="dash" />Panel Admin</a>
                        @else
                            <a role="menuitem" href="{{ route('orders.index') }}"><x-icon name="bag" />Pesanan Saya</a>
                            <a role="menuitem" href="{{ route('support') }}"><x-icon name="life" />Bantuan & Tiket</a>
                        @endif
                        <form method="post" action="{{ route('logout') }}">@csrf<button role="menuitem" type="submit"><x-icon name="logout" />Keluar</button></form>
                    </div>
                </details>
            @else
                <a class="btn btn-secondary btn-sm hide-m" href="{{ route('login') }}">Masuk</a>
                <a class="btn btn-primary btn-sm hide-m" href="{{ route('catalog') }}">Pilih Paket</a>
            @endauth
            <button type="button" class="icon-btn menu-btn" data-toggle="mobile-nav" aria-expanded="false" aria-label="Buka menu"><x-icon name="menu" /></button>
        </div>
    </div>
    <nav class="mobile-nav wrap" id="mobile-nav" hidden aria-label="Menu utama">
        @foreach($nav as [$label, $route, $icon])
            <a href="{{ route($route) }}" @if($active($route)) aria-current="page" @endif><x-icon :name="$icon" />{{ $label }}</a>
        @endforeach
        @auth
            @if(auth()->user()->isAdmin())<a href="{{ route('admin.dashboard') }}"><x-icon name="dash" />Panel Admin</a>@endif
            <form method="post" action="{{ route('logout') }}">@csrf<button type="submit"><x-icon name="logout" />Keluar</button></form>
        @else
            <a href="{{ route('login') }}"><x-icon name="user" />Masuk</a>
        @endauth
    </nav>
</header>

<main id="main">@yield('content')</main>

<footer class="foot">
    <div class="wrap">
        <div class="foot-grid">
            <div class="stack-sm"><x-logo /><p class="muted" style="max-width:34ch">Jasa pembuatan website, katalog digital, dan toko online untuk UMKM di Sumatera Utara.</p><p class="small faint">Proyek PBL D4 TRPL Politeknik Negeri Medan.</p></div>
            <div><h4>Layanan</h4><ul><li><a href="{{ route('catalog') }}">Paket & Harga</a></li><li><a href="{{ route('catalog') }}#addons">Layanan tambahan</a></li><li><a href="{{ route('support', ['tab' => 'perawatan']) }}">Perawatan website</a></li></ul></div>
            <div><h4>Bantuan</h4><ul><li><a href="{{ route('home') }}#cara">Cara kerja</a></li><li><a href="{{ route('support', ['tab' => 'faq']) }}">Pertanyaan umum</a></li><li><a href="{{ route('terms') }}">Syarat & Ketentuan</a></li><li><a href="{{ route('privacy') }}">Kebijakan Privasi</a></li></ul></div>
            <div><h4>Kontak</h4><ul class="small">
                <li class="row" style="gap:8px"><x-icon name="chat" size="sm" /><span>{{ $site['wa'] }}</span></li>
                <li class="row" style="gap:8px"><x-icon name="mail" size="sm" /><span>{{ $site['email'] }}</span></li>
                <li class="row" style="gap:8px;align-items:flex-start"><x-icon name="pin" size="sm" /><span>{{ $site['address'] }}</span></li>
                <li class="row" style="gap:8px"><x-icon name="clock" size="sm" /><span>{{ $site['hours'] }}</span></li>
            </ul></div>
        </div>
        <div class="foot-bottom"><span>© {{ now()->year }} {{ $site['name'] }}</span><span>Harga dalam Rupiah</span></div>
    </div>
</footer>

<x-flash />
@include('partials.scripts')
@stack('scripts')
</body>
</html>
