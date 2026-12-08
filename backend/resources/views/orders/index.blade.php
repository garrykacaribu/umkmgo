@extends('layouts.app')
@section('title', 'Pesanan Saya')
@section('content')
@php $rp = fn ($n) => \App\Support\Fmt::rp($n); @endphp
<div class="wrap page">
    <x-crumbs :items="['Beranda' => route('home'), 'Pesanan Saya' => '']" />
    <div class="row-between page-head"><div class="stack-sm"><h1>Pesanan Saya</h1><p class="muted">Pantau tahap pengerjaan dan hal yang perlu Anda lakukan.</p></div><a class="btn btn-secondary" href="{{ route('catalog') }}"><x-icon name="plus" size="sm" />Pesan paket baru</a></div>
    @forelse($orders as $o)
        @php $p = $o->progress(); @endphp
        <article class="order-card" style="margin-bottom:16px">
            <div class="stack-sm">
                <div class="row" style="gap:10px"><span class="mono small faint">{{ $o->code }}</span><x-badge :info="$o->statusInfo()" /></div>
                <h3>{{ $o->label() }} · {{ $o->business_name }}</h3>
                <p class="small muted">Dipesan {{ \App\Support\Fmt::date($o->created_at) }} · {{ $rp($o->total()) }}@if($o->domain) · <span class="mono">{{ $o->domain }}</span>@endif</p>
                <div class="stack-sm" style="max-width:520px;gap:6px"><div class="mini-progress {{ $p['ok'] ? 'ok' : '' }}" role="progressbar" aria-valuenow="{{ $p['pct'] }}" aria-valuemin="0" aria-valuemax="100" aria-label="Progres pesanan"><i style="width:{{ $p['pct'] }}%"></i></div><span class="small faint">{{ $p['text'] }}</span></div>
            </div>
            <div class="row">
                @if($o->status === 'menunggu_bayar')<a class="btn btn-primary btn-sm" href="{{ route('orders.payment', $o) }}">Bayar</a>@endif
                <a class="btn btn-secondary btn-sm" href="{{ route('orders.show', $o) }}">Lihat detail<x-icon name="arrow-r" size="sm" /></a>
            </div>
        </article>
    @empty
        <div class="panel empty"><x-icon name="bag" size="xl" /><h2>Belum ada pesanan</h2><p class="muted">Setelah memesan paket, progres pengerjaannya tampil di sini.</p><a class="btn btn-primary" href="{{ route('catalog') }}">Lihat Paket & Harga</a></div>
    @endforelse
</div>
@endsection
