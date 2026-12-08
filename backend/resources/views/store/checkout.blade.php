@extends('layouts.app')
@section('title', 'Data usaha')
@section('content')
<div class="wrap page">
    <x-crumbs :items="['Beranda' => route('home'), 'Keranjang' => route('cart'), 'Data usaha' => '']" />
    <div class="page-head"><h1>Data usaha & pembayaran</h1><p class="muted">Data ini dipakai tim untuk menghubungi Anda dan menyiapkan website.</p></div>
    <x-flow :current="1" />
    @if($blocked)<x-note kind="warn"><b>Keranjang belum bisa diproses.</b> Tambahkan paket terlebih dahulu.</x-note>@endif
    <form class="cols-2" method="post" action="{{ route('checkout.store') }}" enctype="multipart/form-data" novalidate>
        @csrf
        <div class="stack">
            <x-errors />
            <section class="panel pad stack"><h3>Data pemilik</h3><div class="form-grid">
                <x-field name="name" label="Nama lengkap" :value="$user->name" required autocomplete="name" />
                <x-field name="phone" label="Nomor WhatsApp" :value="$user->phone" required autocomplete="tel" inputmode="tel" placeholder="08xxxxxxxxxx" help="Jadwal konsultasi dikirim ke nomor ini." />
                <div class="field full"><span class="label">Email</span><div class="input" style="background:var(--surface-2)">{{ $user->email }}</div><p class="help">Invoice dan akses Pesanan Saya memakai email akun ini.</p></div>
            </div></section>
            @unless($targetOnly)
                <section class="panel pad stack"><h3>Data usaha</h3><div class="form-grid">
                    <x-field name="business_name" label="Nama usaha" :value="$user->business_name" required placeholder="Contoh: Kedai Kopi Senja" />
                    <x-field name="business_type" label="Jenis usaha" :value="$user->business_type" required :options="array_combine(\App\Support\Status::BIZ_TYPES, \App\Support\Status::BIZ_TYPES)" />
                    <x-field name="city" label="Kota / kabupaten" :value="$user->city" required placeholder="Contoh: Medan" />
                    <x-field name="social" label="Instagram atau website lama" optional placeholder="@namausaha" />
                    <x-field name="need" label="Ceritakan kebutuhan website Anda" required :rows="4" full placeholder="Contoh: ingin menampilkan menu, lokasi, jam buka, dan tombol pesan lewat WhatsApp." />
                    <x-field name="domain" label="Nama domain yang diinginkan" optional :suffix="$package->domain_ext" placeholder="namausaha" help="Kami cek ketersediaannya saat konsultasi." />
                    <x-field name="logo" label="Logo usaha" type="file" optional accept="image/png,image/jpeg" help="PNG atau JPG, maks. 2 MB." />
                </div></section>
            @else
                <x-note kind="info">Pesanan ini berisi layanan untuk website yang sudah ada, jadi data usaha diambil dari pesanan sebelumnya.</x-note>
            @endunless
            <section class="panel pad stack"><h3>Metode pembayaran</h3>
                <div class="stack-sm" role="radiogroup" aria-label="Metode pembayaran">
                    <label class="choice"><input type="radio" name="method" value="transfer" @checked(old('method', 'transfer') === 'transfer')><span class="grow"><b>Transfer bank</b><span class="help" style="display:block">Transfer ke rekening {{ $site['name'] }}, lalu unggah bukti.</span></span><x-icon name="bank" /></label>
                    @if($qrisEnabled)<label class="choice"><input type="radio" name="method" value="qris" @checked(old('method') === 'qris')><span class="grow"><b>QRIS</b><span class="help" style="display:block">Pindai kode dengan aplikasi bank atau dompet digital.</span></span><x-icon name="qr" /></label>@endif
                </div>
            </section>
            <div class="field @error('agree') has-error @enderror"><label class="check" for="agree"><input type="checkbox" id="agree" name="agree" value="1" @checked(old('agree')) @error('agree') aria-invalid="true" @enderror><span>Saya setuju dengan <a href="{{ route('terms') }}" target="_blank">Syarat & Ketentuan</a> dan <a href="{{ route('privacy') }}" target="_blank">Kebijakan Privasi</a>.</span></label>@error('agree')<p class="err"><x-icon name="alert" />{{ $message }}</p>@enderror</div>
        </div>
        <div class="stack sticky-col">
            @include('partials.summary', ['lines' => $lines, 'total' => $total])
            <button type="submit" class="btn btn-primary btn-block" @disabled($blocked)><x-icon name="lock" size="sm" />Buat Pesanan</button>
            <p class="help" style="text-align:center">Belum ada uang yang ditagih pada langkah ini.</p>
        </div>
    </form>
</div>
@endsection
