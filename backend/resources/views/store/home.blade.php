@extends('layouts.app')
@section('title', 'Website untuk UMKM')
@section('content')
@php $rp = fn ($n) => \App\Support\Fmt::rp($n); $min = $packages->min('price') ?? 0; @endphp
<section class="hero"><div class="wrap">
    <div class="stack-lg">
        <div class="stack">
            <span class="eyebrow">Jasa digitalisasi untuk UMKM</span>
            <h1>Usaha Anda punya website sendiri, <span>tanpa ribet urusan teknis</span></h1>
            <p class="hero-lead">Pilih paket, kirim foto dan daftar produk, lalu pantau pengerjaannya dari satu halaman sampai website Anda online.</p>
        </div>
        <div class="row">
            <a class="btn btn-primary" href="{{ route('catalog') }}"><x-icon name="grid" size="sm" />Lihat Paket & Harga</a>
            <a class="btn btn-secondary" href="{{ route('support', ['tab' => 'faq']) }}"><x-icon name="chat" size="sm" />Konsultasi Gratis</a>
        </div>
        <div class="hero-points"><span><x-icon name="check" />Mulai {{ $rp($min) }} sekali bayar</span><span><x-icon name="check" />Domain & hosting tahun pertama termasuk</span><span><x-icon name="check" />Progres bisa dipantau</span></div>
    </div>
    <div class="hero-visual">@include('partials.mock', ['key' => 'kopi'])<p class="mock-caption"><x-icon name="info" size="sm" />Contoh hasil Paket Business</p></div>
</div></section>

<section class="section" style="padding-top:24px"><div class="wrap">
    <div class="section-head"><span class="eyebrow">Layanan</span><h2>Pilih bentuk kehadiran digital yang Anda butuhkan</h2></div>
    <div class="grid-4">
        @foreach([['layout', 'Website Usaha', 'Profil usaha, lokasi, jam buka, dan kontak dalam satu alamat web.'], ['list', 'Katalog Digital', 'Produk dan harga tertata, mudah dibagikan ke WhatsApp dan Instagram.'], ['cart', 'Toko Online', 'Pelanggan bisa memilih produk, checkout, dan bayar lewat transfer atau QRIS.'], ['wrench', 'Perawatan Website', 'Backup, pembaruan keamanan, dan perubahan konten setiap bulan.']] as [$i, $t, $d])
            <a class="svc" href="{{ route('catalog') }}"><span class="svc-ic"><x-icon :name="$i" /></span><h3>{{ $t }}</h3><p class="muted small">{{ $d }}</p><span class="go">Lihat paketnya<x-icon name="arrow-r" size="sm" /></span></a>
        @endforeach
    </div>
</div></section>

<section class="band" id="cara"><div class="wrap section">
    <div class="section-head"><span class="eyebrow">Cara kerja</span><h2>Empat langkah sampai website Anda online</h2><p class="muted">Setiap langkah tercatat di halaman Pesanan Saya.</p></div>
    <ol class="steps">
        <li><h3>Pilih paket</h3><p class="muted small">Bandingkan isi paket dan tambahkan layanan yang perlu saja.</p></li>
        <li><h3>Bayar & kirim materi</h3><p class="muted small">Bayar lewat transfer atau QRIS, lalu unggah logo, foto, dan daftar harga.</p></li>
        <li><h3>Kami kerjakan</h3><p class="muted small">Tim mengerjakan website. Anda mencoba pratinjau dan boleh minta revisi.</p></li>
        <li><h3>Website online</h3><p class="muted small">Website tayang di domain Anda. Perawatan bulanan bisa diaktifkan kapan saja.</p></li>
    </ol>
</div></section>

<section class="section"><div class="wrap">
    <div class="row-between" style="margin-bottom:24px;align-items:end"><div class="section-head" style="margin:0"><span class="eyebrow">Paket</span><h2>Harga jelas sejak awal</h2></div><a class="btn btn-ghost" href="{{ route('catalog') }}">Bandingkan semua paket<x-icon name="arrow-r" size="sm" /></a></div>
    <div class="pricing">
        @foreach($packages as $p)
            <div class="plan {{ $p->is_recommended ? 'rec' : '' }}" style="gap:10px">@if($p->is_recommended)<span class="plan-flag">Rekomendasi</span>@endif<h3>{{ $p->name }}</h3><p class="muted small">{{ $p->tagline }}</p><div class="plan-price">{{ $rp($p->price) }}<small>sekali bayar</small></div><a class="btn btn-secondary btn-block" href="{{ route('package.show', $p) }}">Lihat detail</a></div>
        @endforeach
    </div>
</div></section>

<section class="band"><div class="wrap section">
    <div class="section-head"><span class="eyebrow">Contoh hasil</span><h2>Seperti ini website UMKM yang kami buat</h2><p class="muted">Contoh desain untuk ilustrasi.</p></div>
    <div class="grid-3">@foreach(['kopi' => 'Business', 'batik' => 'E-Commerce', 'keripik' => 'Starter'] as $k => $pk)<div>@include('partials.mock', ['key' => $k, 'shop' => $k === 'batik'])<p class="mock-caption">Paket {{ $pk }}</p></div>@endforeach</div>
</div></section>

<section class="section"><div class="wrap cols-2e">
    <div class="section-head"><span class="eyebrow">Pertanyaan umum</span><h2>Yang sering ditanyakan pemilik usaha</h2><p class="muted">Belum terjawab? Hubungi kami di {{ $site['wa'] }}.</p></div>
    <div class="faq">@foreach(array_slice($faq, 0, 5) as $i => [$q, $a])<details @if($i === 0) open @endif><summary>{{ $q }}<x-icon name="plus" /></summary><p>{{ $a }}</p></details>@endforeach</div>
</div></section>

<section class="section" style="padding-top:0"><div class="wrap"><div class="cta-band"><div class="stack-sm"><h2>Siap membawa usaha Anda online?</h2><p>Mulai dari {{ $rp($min) }}. Konsultasi dulu juga boleh, gratis.</p></div><a class="btn btn-secondary" href="{{ route('catalog') }}">Pilih Paket</a></div></div></section>
@endsection
