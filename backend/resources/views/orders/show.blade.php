@extends('layouts.app')
@section('title', $order->code)
@section('content')
@php
    $rp = fn ($n) => \App\Support\Fmt::rp($n); $F = \App\Support\Fmt::class; $M = \App\Support\Status::MATERIALS;
    $missing = $order->missingMaterials();
    $pay = match (true) { $order->status === 'menunggu_bayar' => 'Belum dibayar', $order->status === 'verifikasi' => 'Menunggu verifikasi', (bool) $order->paid_at => 'Lunas · '.$F::date($order->paid_at), default => 'Dibatalkan' };
    $maintTxt = $order->maint_until ? ($order->maintActive() ? 'Aktif s.d. '.$F::date($order->maint_until) : 'Berakhir '.$F::date($order->maint_until)) : ($order->maint_months ? $order->maint_months.' bulan, mulai saat online' : 'Tidak aktif');
@endphp
<div class="wrap page">
    <x-crumbs :items="['Pesanan Saya' => route('orders.index'), $order->code => '']" />
    <section class="panel pad stack" style="margin-bottom:20px">
        <div class="row-between" style="align-items:flex-start">
            <div class="stack-sm"><span class="mono small faint">{{ $order->code }}</span><h1 style="font-size:clamp(24px,3vw,32px)">{{ $order->label() }} · {{ $order->business_name }}</h1><p class="small muted">Dipesan {{ $F::dt($order->created_at) }} · {{ $order->items->pluck('name')->implode(' + ') }}</p></div>
            <div class="row"><x-badge :info="$order->statusInfo()" /><a class="btn btn-secondary btn-sm" href="{{ route('orders.invoice', $order) }}"><x-icon name="file" size="sm" />Invoice</a></div>
        </div>
        <div class="grid-4" style="gap:16px">
            @foreach([['Estimasi online', $order->status === 'online' ? $F::date($order->online_at) : ($order->eta ? $F::date($order->eta) : 'Ditentukan saat konsultasi'), 'calendar'], ['Pembayaran', $pay.' · '.$rp($order->total()), 'bank'], ['Penanggung jawab', $order->pic ? $order->pic.' (tim UMKMGo)' : 'Ditentukan setelah verifikasi', 'user'], ['Domain', $order->domain ?? '—', 'globe']] as [$l, $v, $i])
                <div class="stack-sm" style="gap:2px"><span class="small faint row" style="gap:6px"><x-icon :name="$i" size="sm" />{{ $l }}</span><span style="font-weight:600">{{ $v }}</span></div>
            @endforeach
        </div>
    </section>
    @if($order->package_id && $order->status !== 'dibatalkan')
        <section class="panel pad stack" style="margin-bottom:20px"><h2 style="font-size:20px">Progres pengerjaan</h2><x-stepper :order="$order" /></section>
    @endif
    <div class="cols-2">
        <div class="stack">
            <section class="panel pad stack"><h2 style="font-size:20px">Yang perlu Anda lakukan</h2>
                @switch($order->status)
                    @case('menunggu_bayar')
                        <x-note kind="warn" icon="clock"><b>Menunggu pembayaran {{ $rp($order->total()) }}.</b> Bayar sebelum {{ $F::dt($order->pay_deadline) }} agar pesanan diproses.</x-note>
                        <div><a class="btn btn-primary" href="{{ route('orders.payment', $order) }}">Bayar sekarang<x-icon name="arrow-r" size="sm" /></a></div>
                        @break
                    @case('verifikasi')
                        <x-note kind="info" icon="shield"><b>Bukti pembayaran sedang diverifikasi.</b> File <span class="mono">{{ $order->proof_name }}</span> diterima. Anda akan dihubungi setelah terverifikasi.</x-note>
                        @break
                    @case('konsultasi')
                    @case('pengerjaan')
                        <p class="muted">{{ $order->status === 'konsultasi' ? 'Tim akan menghubungi Anda untuk konsultasi. Sambil menunggu, lengkapi materi usaha.' : 'Tim sedang membangun website Anda. Pratinjau tersedia di tahap Uji Coba.' }}</p>
                        @if($missing)<x-note kind="warn">Materi yang belum dikirim: <b>{{ collect($missing)->map(fn ($k) => $M[$k])->implode(', ') }}</b>.</x-note>@else<x-note kind="ok">Semua materi sudah lengkap.</x-note>@endif
                        @if($missing)
                            <form class="stack-sm" method="post" action="{{ route('orders.materials', $order) }}" enctype="multipart/form-data">
                                @csrf
                                <span class="label">Materi yang Anda kirim sekarang</span>
                                @foreach($missing as $k)<label class="choice"><input type="checkbox" name="items[]" value="{{ $k }}" @checked(in_array($k, old('items', [])))><span class="grow">{{ $M[$k] }}</span></label>@endforeach
                                @error('items')<p class="err"><x-icon name="alert" />{{ $message }}</p>@enderror
                                <x-field name="files[]" label="File materi" type="file" optional multiple help="Foto, PDF, ZIP, XLSX, atau DOCX · maks. 10 MB per file." />
                                <x-field name="note" label="Catatan untuk tim" optional :rows="2" />
                                <div><button class="btn btn-primary" type="submit"><x-icon name="upload" size="sm" />Kirim materi</button></div>
                            </form>
                        @endif
                        @break
                    @case('uji_coba')
                        <p class="muted">Pratinjau website Anda siap dicoba. Periksa teks, foto, harga, dan tombol WhatsApp.</p>
                        <div class="copy-line"><div><span class="help">Alamat pratinjau</span><div class="mono">pratinjau.umkmgo.id/{{ $order->slug() }}</div></div><x-icon name="external" /></div>
                        <form method="post" action="{{ route('orders.approve', $order) }}">@csrf<button class="btn btn-primary" type="submit" data-confirm="Setujui hasil dan online-kan website? Sisa kuota revisi tidak bisa dipakai lagi."><x-icon name="check" size="sm" />Setujui hasil</button></form>
                        @if($order->revisions_left > 0)
                            <form class="stack-sm" method="post" action="{{ route('orders.revision', $order) }}">@csrf
                                <x-field name="text" label="Ajukan revisi (sisa {{ $order->revisions_left }} kali)" :rows="3" placeholder="Tulis semua perubahan dalam satu pengajuan." />
                                <div><button class="btn btn-secondary" type="submit"><x-icon name="edit" size="sm" />Kirim revisi</button></div>
                            </form>
                        @else
                            <p class="help">Kuota revisi habis. Perubahan berikutnya bisa lewat perawatan bulanan.</p>
                        @endif
                        @break
                    @case('online')
                        <x-note kind="ok"><b>Website online</b>@if($order->domain) di <span class="mono">{{ $order->domain }}</span>@endif sejak {{ $F::date($order->online_at) }}.</x-note>
                        @if($order->package_id)<div class="row"><a class="btn btn-secondary" href="{{ route('support', ['tab' => 'perawatan']) }}"><x-icon name="wrench" size="sm" />Atur perawatan</a><a class="btn btn-ghost" href="{{ route('support', ['tab' => 'upgrade']) }}"><x-icon name="trend" size="sm" />Upgrade paket</a></div>@endif
                        @break
                    @default
                        <x-note kind="mute">Pesanan ini dibatalkan.</x-note>
                @endswitch
            </section>
            <section class="panel pad stack"><h2 style="font-size:20px">Aktivitas</h2><x-timeline :order="$order" /></section>
        </div>
        <div class="stack">
            @if($order->package_id)
                <section class="panel pad stack"><div class="row-between"><h3>Materi usaha</h3><span class="small faint">{{ count($M) - count($missing) }}/{{ count($M) }}</span></div>
                    <ul class="checklist">@foreach($order->materialList() as $k => $ok)<li>@if($ok)<x-icon name="check-circle" class="ok" />@else<x-icon name="clock" class="pending" />@endif<span class="{{ $ok ? '' : 'muted' }}">{{ $M[$k] }}</span></li>@endforeach</ul></section>
                <section class="panel pad stack-sm"><h3>Perawatan bulanan</h3><p class="small muted">{{ $maintTxt }}</p></section>
            @endif
            <section class="panel pad stack-sm" style="background:var(--accent-tint)"><h3>Butuh bantuan?</h3><p class="small muted">Tanyakan apa pun tentang pesanan ini. Tim membalas di halaman tiket.</p><a class="btn btn-secondary btn-sm" href="{{ route('tickets.create', ['pesanan' => $order->id]) }}"><x-icon name="msg" size="sm" />Buat tiket</a></section>
        </div>
    </div>
</div>
@endsection
