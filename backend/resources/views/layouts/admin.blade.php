<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Admin') · Admin {{ $site['name'] }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=IBM+Plex+Mono:wght@500;600&display=swap">
    <link rel="stylesheet" href="{{ asset('css/umkmgo.css') }}">
</head>
<body>
@include('partials.icons')
@php
    $items = [
        ['Dashboard', 'admin.dashboard', 'dash', 0, 'admin.dashboard'],
        ['Pesanan', 'admin.orders.index', 'bag', $adminCounts['verifikasi'], 'admin.orders.*'],
        ['Layanan & Paket', 'admin.packages.index', 'box', 0, 'admin.packages.*|admin.addons.*'],
        ['Pelanggan', 'admin.customers.index', 'users', 0, 'admin.customers.*'],
        ['Tiket Bantuan', 'admin.tickets.index', 'life', $adminCounts['tiket'], 'admin.tickets.*'],
        ['Pengaturan', 'admin.settings.edit', 'settings', 0, 'admin.settings.*'],
    ];
@endphp
<div class="admin">
    <aside class="side" aria-label="Navigasi admin">@include('partials.admin-side')</aside>
    <div style="min-width:0">
        <div class="topbar">
            <button type="button" class="icon-btn menu-btn admin-only" data-toggle="admin-drawer" aria-label="Buka menu admin"><x-icon name="menu" /></button>
            @yield('crumbs')
            <span class="grow"></span>
            <span class="badge b-mute hide-m" style="padding:6px 12px"><x-icon name="calendar" />{{ \App\Support\Fmt::long() }}</span>
            <span class="row hide-m" style="gap:8px"><span class="avatar">{{ auth()->user()->initials() }}</span><span class="small"><b>{{ auth()->user()->name }}</b><br><span class="faint">{{ auth()->user()->email }}</span></span></span>
        </div>
        <main class="workspace" id="main">@yield('content')</main>
    </div>
</div>
<aside class="drawer left side" id="admin-drawer" hidden style="position:fixed;height:auto" aria-label="Navigasi admin"><button type="button" class="icon-btn" data-toggle="admin-drawer" aria-label="Tutup menu" style="justify-self:end"><x-icon name="x" /></button>@include('partials.admin-side')</aside>
<x-flash />
@include('partials.scripts')
</body>
</html>
