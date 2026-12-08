@extends('layouts.app')
@section('title', 'Paket & Harga')
@section('content')
@php
    $rp = fn ($n) => \App\Support\Fmt::rp($n);
    $yes = '<svg class="ic yes" aria-label="Termasuk"><use href="#i-check"/></svg>';
    $no = '<span class="no" aria-label="Tidak termasuk">—</span>';
    $rows = [
        'Halaman' => fn ($p) => e($p->pages_label),
        'Produk di katalog' => fn ($p) => e($p->products_label),
        'Domain + hosting tahun pertama' => fn ($p) => 'Domain '.e($p->domain_ext),
        'Email bisnis' => fn ($p) => $p->emails ? $p->emails.' akun' : $no,
        'Keranjang & checkout' => fn ($p) => $p->has_shop ? $yes : $no,
        'Pembayaran transfer & QRIS' => fn ($p) => $p->has_shop ? $yes : $no,
        'Pelatihan admin' => fn ($p) => $p->has_training ? '1 sesi' : $no,
        'Revisi' => fn ($p) => $p->revisions.' kali',
        'Estimasi pengerjaan' => fn ($p) => '± '.$p->est_days.' hari kerja',
        'Perpanjangan mulai tahun ke-2' => fn ($p) => $rp($p->renewal_price).'/tahun',
        'Harga' => fn ($p) => '<b class="price">'.$rp($p->price).'</b>',
    ];
@endphp
<div class="wrap page">
    <x-crumbs :items="['Beranda' => route('home'), 'Paket & Harga' => '']" />
    <div class="page-head"><h1>Paket digitalisasi untuk UMKM</h1><p class="muted" style="max-width:68ch">Harga sekali bayar untuk pembuatan website. Domain dan hosting tahun pertama sudah termasuk; perpanjangan ditagih per tahun mulai tahun kedua.</p></div>
    <div class="pricing">@foreach($packages as $p)@include('partials.plan-card', ['p' => $p])@endforeach</div>

    <section class="section" style="padding-bottom:0"><div class="section-head"><h2>Bandingkan isi paket</h2><p class="muted">Geser tabel ke samping bila layar Anda sempit.</p></div>
        <div class="scroll-x"><table class="cmp"><thead><tr><th scope="col">Fitur</th>@foreach($packages as $p)<th scope="col" class="{{ $p->is_recommended ? 'rec' : '' }}">{{ $p->name }}</th>@endforeach</tr></thead>
        <tbody>@foreach($rows as $label => $fn)<tr><th scope="row">{{ $label }}</th>@foreach($packages as $p)<td class="{{ $p->is_recommended ? 'rec' : '' }}">{!! $fn($p) !!}</td>@endforeach</tr>@endforeach</tbody></table></div>
    </section>

    <section class="section" id="addons" style="padding-bottom:0"><div class="section-head"><h2>Layanan tambahan</h2><p class="muted">Bisa dipesan bersama paket, atau untuk website yang sudah online lewat halaman Bantuan.</p></div>
        <div class="grid-3">@foreach($addons as $a)
            <div class="addon"><span class="svc-ic"><x-icon :name="$a->icon" /></span><h3>{{ $a->name }}</h3><p class="muted small">{{ $a->description }}</p><p><b class="price">{{ $rp($a->price) }}</b> <span class="faint small">/ {{ $a->unit }}</span></p>
                @if(in_array($a->id, $cartAddonIds))
                    <a class="btn btn-secondary btn-sm" href="{{ route('cart') }}"><x-icon name="check" size="sm" />Sudah di keranjang</a>
                @else
                    <form method="post" action="{{ route('cart.addon') }}">@csrf<input type="hidden" name="addon_id" value="{{ $a->id }}"><button class="btn btn-secondary btn-sm" type="submit"><x-icon name="plus" size="sm" />Tambah ke keranjang</button></form>
                @endif
            </div>
        @endforeach</div>
    </section>
</div>
@endsection
