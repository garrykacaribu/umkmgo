@extends('layouts.admin')
@section('title', 'Dashboard')
@section('crumbs')<x-crumbs :items="['Dashboard' => '']" />@endsection
@section('content')
@php
    $rp = fn ($n) => \App\Support\Fmt::rp($n); $F = \App\Support\Fmt::class;
    $tone = ['info' => ['var(--info-soft)', 'var(--info)'], 'warn' => ['var(--warn-soft)', 'var(--warn)'], 'accent' => ['var(--accent-soft)', 'var(--accent)'], 'bad' => ['var(--bad-soft)', 'var(--bad)'], 'ok' => ['var(--ok-soft)', 'var(--ok)']];
    $tiles = [
        ['Perlu verifikasi pembayaran', $counts['verifikasi'] ?? 0, 'shield', 'info', route('admin.orders.index', ['status' => 'verifikasi'])],
        ['Menunggu pembayaran', $counts['menunggu_bayar'] ?? 0, 'clock', 'warn', route('admin.orders.index', ['status' => 'menunggu_bayar'])],
        ['Sedang dikerjakan', $working, 'wrench', 'accent', route('admin.orders.index', ['status' => 'dikerjakan'])],
        ['Tiket terbuka', $openTickets, 'msg', 'bad', route('admin.tickets.index', ['status' => 'terbuka'])],
    ];
    $pipe = [['menunggu_bayar', 'Menunggu bayar', 'warn'], ['verifikasi', 'Verifikasi', 'info'], ['konsultasi', 'Konsultasi', 'accent'], ['pengerjaan', 'Pengerjaan', 'accent'], ['uji_coba', 'Uji coba', 'warn'], ['online', 'Online', 'ok']];
@endphp
<div class="row-between"><div class="stack-sm"><h1 style="font-size:clamp(24px,3vw,30px)">{{ $F::greet() }}, {{ explode(' ', auth()->user()->name)[0] }}</h1><p class="muted">Ringkasan pesanan dan tiket per {{ $F::long() }}.</p></div><a class="btn btn-secondary" href="{{ route('admin.orders.index') }}">Lihat semua pesanan<x-icon name="arrow-r" size="sm" /></a></div>
<div class="grid-4">@foreach($tiles as [$l, $v, $i, $t, $url])
    <a class="stat" href="{{ $url }}"><span class="stat-top"><span class="chip-ic" style="background:{{ $tone[$t][0] }};color:{{ $tone[$t][1] }}"><x-icon :name="$i" /></span>{{ $l }}</span><span class="v">{{ $v }}</span><span class="small {{ $v ? '' : 'faint' }}" @if($v) style="color:{{ $tone[$t][1] }}" @endif>{{ $v ? 'Lihat daftar →' : 'Tidak ada' }}</span></a>
@endforeach</div>
<section class="panel pad stack"><div class="row-between"><h2 style="font-size:20px">Alur pesanan</h2><span class="small muted">Pesanan lunas {{ $F::monthYear() }}: <b class="num">{{ $rp($paidThisMonth) }}</b></span></div>
    <div class="pipe">@foreach($pipe as [$k, $l, $t])
        <a href="{{ route('admin.orders.index', ['status' => in_array($k, \App\Support\Status::ACTIVE) ? 'dikerjakan' : $k]) }}"><span class="pv">{{ $counts[$k] ?? 0 }}</span><span class="pl">{{ $l }}</span><span class="bar" style="background:{{ $tone[$t][1] }};opacity:{{ ($counts[$k] ?? 0) ? 1 : .25 }}"></span></a>
    @endforeach</div></section>
<div class="cols-2">
    <section class="panel"><div class="toolbar"><h2 class="grow" style="font-size:20px">Pesanan terbaru</h2><a class="btn btn-ghost btn-sm" href="{{ route('admin.orders.index') }}">Semua pesanan</a></div>
        @if($latest->isEmpty())<div class="empty"><p class="muted">Belum ada pesanan.</p></div>@else @include('partials.order-table', ['orders' => $latest, 'compact' => true]) @endif</section>
    <div class="stack">
        <section class="panel pad stack-sm"><h3>Perlu tindakan</h3>
            @if($todo->isEmpty())<p class="muted small">Semua beres. Tidak ada yang menunggu tindakan.</p>@else
            <ul class="todo">@foreach($todo as $t)<li><span style="width:32px;height:32px;border-radius:9px;display:grid;place-items:center;background:var(--surface-2)"><x-icon :name="$t['icon']" size="sm" /></span><div class="grow"><b class="small">{{ $t['title'] }}</b><div class="small faint">{{ $t['sub'] }}</div></div><a class="btn btn-ghost btn-sm" href="{{ $t['url'] }}">Buka</a></li>@endforeach</ul>@endif
        </section>
        <section class="panel pad stack-sm"><h3>Aksi cepat</h3>
            <a class="btn btn-secondary btn-block" href="{{ route('admin.orders.index', ['status' => 'verifikasi']) }}"><x-icon name="shield" size="sm" />Verifikasi pembayaran</a>
            <a class="btn btn-secondary btn-block" href="{{ route('admin.packages.create') }}"><x-icon name="plus" size="sm" />Tambah paket</a>
            <a class="btn btn-secondary btn-block" href="{{ route('admin.tickets.index', ['status' => 'terbuka']) }}"><x-icon name="msg" size="sm" />Balas tiket</a>
        </section>
    </div>
</div>
@endsection
