@extends('layouts.app')
@section('title', 'Keranjang')
@section('content')
@php $rp = fn ($n) => \App\Support\Fmt::rp($n); @endphp
<div class="wrap page">
    <x-crumbs :items="['Beranda' => route('home'), 'Keranjang' => '']" />
    <div class="page-head"><h1>Keranjang</h1><p class="muted">Periksa layanan sebelum mengisi data usaha.</p></div>
    <x-flow :current="0" />
    @error('cart')<x-note kind="bad">{{ $message }}</x-note>@enderror
    @if($lines->isEmpty())
        <div class="panel empty"><x-icon name="cart" size="xl" /><h2>Keranjang masih kosong</h2><p class="muted">Pilih paket yang sesuai dengan usaha Anda. Layanan tambahan bisa ditambahkan setelahnya.</p><a class="btn btn-primary" href="{{ route('catalog') }}">Lihat Paket & Harga</a></div>
    @else
        <div class="cols-2">
            <div class="stack">
                @if($blocked)<x-note kind="warn"><b>Layanan tambahan perlu dipesan bersama paket.</b> Tambahkan paket dulu, atau pesan perawatan/upgrade untuk website yang sudah ada dari halaman Bantuan.</x-note>@endif
                <div class="panel">
                    @foreach($lines as $l)
                        <div class="row" style="padding:20px;align-items:flex-start;{{ $loop->first ? '' : 'border-top:1px solid var(--line)' }}">
                            <span class="svc-ic"><x-icon :name="$l['icon']" /></span>
                            <div class="grow stack-sm">
                                <div class="row-between"><h3>{{ $l['name'] }}</h3><span class="price">{{ $rp($l['total']) }}</span></div>
                                <p class="muted small">{{ $l['desc'] }}</p>
                                <div class="row" style="gap:8px">
                                    @if($l['monthly'])
                                        <form method="post" action="{{ route('cart.update', $l['index']) }}" class="row" style="gap:8px">@csrf @method('patch')
                                            <label class="small faint" for="m-{{ $l['index'] }}">Durasi</label>
                                            <select class="select" id="m-{{ $l['index'] }}" name="qty" style="width:auto;min-height:36px;padding:4px 10px" onchange="this.form.submit()">@foreach([1, 3, 6, 12] as $m)<option value="{{ $m }}" @selected($l['qty'] === $m)>{{ $m }} bulan</option>@endforeach</select>
                                            <noscript><button class="btn btn-secondary btn-sm">Ubah</button></noscript>
                                            <span class="small faint">{{ $rp($l['unit_price']) }}/bulan</span>
                                        </form>
                                    @endif
                                    <span class="grow"></span>
                                    <form method="post" action="{{ route('cart.remove', $l['index']) }}">@csrf @method('delete')<button class="btn btn-danger-ghost btn-sm" type="submit" aria-label="Hapus {{ $l['name'] }}"><x-icon name="trash" size="sm" />Hapus</button></form>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
                @if($moreAddons->isNotEmpty())
                    <div class="panel pad stack-sm"><h3>Tambah layanan</h3>
                        @foreach($moreAddons as $a)
                            <div class="row-between" style="padding-block:8px;border-top:1px solid var(--line)"><div class="grow"><b>{{ $a->name }}</b><p class="small muted">{{ $rp($a->price) }} / {{ $a->unit }}</p></div>
                                <form method="post" action="{{ route('cart.addon') }}">@csrf<input type="hidden" name="addon_id" value="{{ $a->id }}"><button class="btn btn-secondary btn-sm" type="submit"><x-icon name="plus" size="sm" />Tambah</button></form></div>
                        @endforeach
                    </div>
                @endif
                <a href="{{ route('catalog') }}" style="justify-self:start">← Kembali ke Paket & Harga</a>
            </div>
            <div class="sticky-col">
                @component('partials.summary', ['lines' => $lines, 'total' => $total])
                    @if($blocked)
                        <button class="btn btn-primary btn-block" disabled>Lanjut ke Checkout</button>
                    @else
                        <a class="btn btn-primary btn-block" href="{{ route('checkout') }}">Lanjut ke Checkout<x-icon name="arrow-r" size="sm" /></a>
                    @endif
                @endcomponent
            </div>
        </div>
    @endif
</div>
@endsection
