@extends('layouts.app')
@section('title', 'Bantuan')
@section('content')
@php $rp = fn ($n) => \App\Support\Fmt::rp($n); $F = \App\Support\Fmt::class; @endphp
<div class="wrap page">
    <x-crumbs :items="['Beranda' => route('home'), 'Bantuan' => '']" />
    <div class="page-head"><h1>Bantuan</h1><p class="muted">Tiket bantuan, perawatan website, upgrade paket, dan jawaban pertanyaan umum.</p></div>
    <nav class="tabs" aria-label="Bagian bantuan">
        @foreach(['tiket' => 'Tiket Saya', 'perawatan' => 'Perawatan', 'upgrade' => 'Upgrade Paket', 'faq' => 'Pertanyaan Umum'] as $k => $l)
            <a href="{{ route('support', ['tab' => $k]) }}" aria-selected="{{ $tab === $k ? 'true' : 'false' }}">{{ $l }}</a>
        @endforeach
    </nav>

    @if($tab === 'tiket')
        <div class="panel">
            <div class="toolbar"><div class="grow"><b>{{ $tickets->count() }} tiket</b><span class="small faint"> · balasan tim muncul di halaman tiket</span></div><a class="btn btn-primary btn-sm" href="{{ route('tickets.create') }}"><x-icon name="plus" size="sm" />Buat Tiket</a></div>
            @if($tickets->isEmpty())
                <div class="empty"><x-icon name="msg" size="xl" /><h3>Belum ada tiket</h3><p class="muted small">Laporkan kendala atau minta perubahan konten lewat tiket.</p></div>
            @else
                @include('support.ticket-table', ['tickets' => $tickets, 'admin' => false])
            @endif
        </div>
    @elseif($tab === 'perawatan')
        <div class="cols-2">
            <div class="panel">
                @forelse($sites as $o)
                    <div class="row" style="padding:18px 20px;{{ $loop->first ? '' : 'border-top:1px solid var(--line)' }}">
                        <span class="svc-ic"><x-icon name="globe" /></span>
                        <div class="grow"><b class="mono">{{ $o->domain ?? $o->business_name }}</b><p class="small muted">{{ $o->business_name }} · {{ $o->label() }}</p></div>
                        @if($o->status !== 'online')
                            <span class="badge b-mute"><x-icon name="clock" />Aktif setelah online</span>
                        @else
                            @if($o->maintActive())<span class="badge b-ok"><x-icon name="check-circle" />Aktif s.d. {{ $F::date($o->maint_until) }}</span>@else<span class="badge b-mute"><x-icon name="x" />Belum aktif</span>@endif
                            <form class="row" style="gap:6px" method="post" action="{{ route('support.maintenance', $o) }}">@csrf
                                <label class="sr" for="mm-{{ $o->id }}">Durasi</label>
                                <select class="select" id="mm-{{ $o->id }}" name="months" style="width:auto;min-height:36px;padding:4px 10px">@foreach([1, 3, 6, 12] as $n)<option value="{{ $n }}">{{ $n }} bulan · {{ $rp(($maintAddon->price ?? 0) * $n) }}</option>@endforeach</select>
                                <button class="btn btn-primary btn-sm" type="submit">{{ $o->maintActive() ? 'Perpanjang' : 'Aktifkan' }}</button>
                            </form>
                        @endif
                    </div>
                @empty
                    <div class="empty"><p class="muted">Belum ada website.</p></div>
                @endforelse
            </div>
            @if($maintAddon)<aside class="panel pad stack-sm"><h3>{{ $maintAddon->name }}</h3><p class="price" style="font-size:22px">{{ $rp($maintAddon->price) }}<span class="faint small" style="font-weight:500"> / bulan</span></p><p class="small muted">{{ $maintAddon->description }}</p></aside>@endif
        </div>
    @elseif($tab === 'upgrade')
        <div class="stack">
            @php $eligible = $sites->whereNotIn('status', ['menunggu_bayar', 'dibatalkan']); @endphp
            @forelse($eligible as $o)
                @php $ups = $packages->filter(fn ($p) => $p->price > ($o->package->price ?? PHP_INT_MAX)); @endphp
                <section class="panel pad stack">
                    <div class="row-between"><div><b>{{ $o->business_name }}</b> <span class="mono small faint">{{ $o->code }}</span><p class="small muted">Saat ini: {{ $o->label() }}</p></div><x-badge :info="$o->statusInfo()" /></div>
                    @if($ups->isEmpty())
                        <x-note kind="ok">Pesanan ini sudah memakai paket tertinggi.</x-note>
                    @else
                        <div class="grid-3" style="gap:12px">@foreach($ups as $p)
                            <form class="addon" method="post" action="{{ route('support.upgrade', $o) }}">@csrf<input type="hidden" name="package_id" value="{{ $p->id }}"><h3>Paket {{ $p->name }}</h3><p class="small muted">{{ $p->tagline }}</p><p>Bayar selisih <b class="price">{{ $rp($p->price - $o->package->price) }}</b></p><button class="btn btn-secondary btn-sm" type="submit"><x-icon name="trend" size="sm" />Upgrade ke {{ $p->name }}</button></form>
                        @endforeach</div>
                    @endif
                </section>
            @empty
                <div class="panel empty"><p class="muted">Upgrade tersedia setelah pembayaran pesanan terverifikasi.</p></div>
            @endforelse
        </div>
    @else
        <div class="cols-2">
            <div class="faq">@foreach($faq as $i => [$q, $a])<details @if($i === 0) open @endif><summary>{{ $q }}<x-icon name="plus" /></summary><p>{{ $a }}</p></details>@endforeach</div>
            <aside class="panel pad stack-sm"><h3>Hubungi kami</h3><p class="small muted">{{ $site['hours'] }}</p>
                <div class="copy-line"><div><span class="help">WhatsApp</span><div class="mono">{{ $site['wa'] }}</div></div><button type="button" class="btn btn-ghost btn-sm" data-copy="{{ $site['wa'] }}"><x-icon name="copy" size="sm" />Salin</button></div>
                <div class="copy-line"><div><span class="help">Email</span><div class="mono">{{ $site['email'] }}</div></div></div></aside>
        </div>
    @endif
</div>
@endsection
