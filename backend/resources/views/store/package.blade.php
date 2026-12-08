@extends('layouts.app')
@section('title', 'Paket '.$package->name)
@section('content')
@php
    $rp = fn ($n) => \App\Support\Fmt::rp($n);
    $est = $package->est_days; $test = $est - max(1, (int) round($est * 0.15));
    $span = fn ($a, $b) => $a === $b ? "Hari {$a}" : "Hari {$a}–{$b}";
    $process = [[$span(1, 1), 'Konsultasi & brief', 'Membahas tujuan website, struktur halaman, dan materi yang dibutuhkan.'], [$span(2, max(2, $test - 1)), 'Pengerjaan', 'Tim membangun halaman, katalog produk, dan menghubungkan WhatsApp'.($package->has_shop ? ' serta pembayaran.' : '.')], [$span($test, max($test, $est - 1)), 'Uji coba & revisi', "Anda mencoba pratinjau dan boleh meminta hingga {$package->revisions} kali revisi."], [$span($est, $est), 'Online', 'Website tayang di domain Anda.']];
    $notIn = ["Perpanjangan domain & hosting mulai tahun ke-2 ({$rp($package->renewal_price)}/tahun)", 'Pembuatan logo baru', 'Foto produk (tersedia sebagai layanan tambahan)', 'Biaya iklan berbayar'];
    if (! $package->has_shop) { $notIn[] = 'Keranjang belanja dan pembayaran online (ada di Paket E-Commerce)'; }
    $visual = $package->has_shop ? 'batik' : ($package->price < 700000 ? 'keripik' : 'kopi');
@endphp
<div class="wrap page">
    <x-crumbs :items="['Beranda' => route('home'), 'Paket & Harga' => route('catalog'), 'Paket '.$package->name => '']" />
    <div class="cols-2e" style="gap:40px;align-items:start">
        <div class="pkg-visual">@include('partials.mock', ['key' => $visual, 'shop' => $package->has_shop])<p class="mock-caption"><x-icon name="info" size="sm" />Ilustrasi hasil Paket {{ $package->name }}</p></div>
        <form class="stack" method="post" action="{{ route('cart.package') }}">
            @csrf
            <input type="hidden" name="package_id" value="{{ $package->id }}">
            <div class="row">@if($package->is_recommended)<span class="badge b-gold"><x-icon name="check" />Rekomendasi</span>@endif<span class="badge b-mute"><x-icon name="clock" />± {{ $est }} hari kerja</span><span class="badge b-mute"><x-icon name="edit" />{{ $package->revisions }} kali revisi</span></div>
            <h1>Paket {{ $package->name }}</h1>
            <p class="muted" style="font-size:16px">{{ $package->tagline }}</p>
            <div class="plan-price">{{ $rp($package->price) }}<small>sekali bayar</small></div>
            <fieldset class="stack-sm" style="border:0;padding:0;margin:0"><legend class="label" style="margin-bottom:8px">Tambahkan layanan (opsional)</legend>
                @foreach($addons as $a)
                    <label class="choice"><input type="checkbox" name="addons[]" value="{{ $a->id }}" @checked(in_array($a->id, old('addons', [])))><span class="grow"><b>{{ $a->name }}</b><span class="help" style="display:block">{{ $a->description }}</span></span><span class="price">{{ $rp($a->price) }}<span class="faint small" style="font-weight:500">/{{ $a->unit }}</span></span></label>
                @endforeach
            </fieldset>
            <div class="row">
                <button class="btn btn-primary" type="submit" name="intent" value="order">Pesan Sekarang<x-icon name="arrow-r" size="sm" /></button>
                <button class="btn btn-secondary" type="submit" name="intent" value="cart"><x-icon name="cart" size="sm" />Tambah ke Keranjang</button>
            </div>
        </form>
    </div>
    <section class="section" style="padding-bottom:0"><div class="cols-2e">
        <div class="panel pad stack"><h3>Yang Anda dapatkan</h3><ul class="ticks">@foreach($package->features as $f)<li><x-icon name="check" /><span>{{ $f }}</span></li>@endforeach<li><x-icon name="check" /><span>Halaman Pesanan Saya untuk memantau progres</span></li></ul>
            <h3 style="margin-top:8px">Tidak termasuk</h3><ul class="ticks cross">@foreach($notIn as $f)<li><x-icon name="x" /><span>{{ $f }}</span></li>@endforeach</ul></div>
        <div class="panel pad stack"><h3>Alur & waktu</h3><ol class="process">@foreach($process as [$w, $t, $d])<li><span class="when">{{ $w }}</span><div class="stack-sm"><h4>{{ $t }}</h4><p class="muted small">{{ $d }}</p></div></li>@endforeach</ol><p class="help">Hari dihitung sebagai hari kerja setelah materi usaha lengkap.</p></div>
    </div></section>
</div>
@endsection
