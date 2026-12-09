@extends('layouts.admin')
@section('title', $order->code)
@section('crumbs')<x-crumbs :items="['Dashboard' => route('admin.dashboard'), 'Pesanan' => route('admin.orders.index'), $order->code => '']" />@endsection
@section('content')
@php
    $rp = fn ($n) => \App\Support\Fmt::rp($n); $F = \App\Support\Fmt::class; $S = \App\Support\Status::class;
    $next = $S::NEXT[$order->status] ?? null; $u = $order->user;
    $isImg = $order->proof_name && preg_match('/\.(jpe?g|png)$/i', $order->proof_name);
@endphp
<section class="panel pad stack">
    <div class="row-between" style="align-items:flex-start">
        <div class="stack-sm"><span class="mono small faint">{{ $order->code }} · dibuat {{ $F::dt($order->created_at) }}</span><h1 style="font-size:clamp(22px,2.8vw,28px)">{{ $order->business_name }}</h1>
            <p class="small muted">{{ $order->label() }} · {{ $rp($order->total()) }} · PIC: {{ $order->pic ?? 'belum ditentukan' }} · Estimasi online: {{ $order->eta ? $F::date($order->eta) : '—' }}</p></div>
        <x-badge :info="$order->statusInfo()" />
    </div>
    @if($order->status === 'uji_coba')<x-note kind="info">Menunggu pelanggan mencoba pratinjau. Pelanggan bisa menyetujui hasil atau mengajukan revisi dari halaman pesanannya.</x-note>@endif
    @if($order->status === 'dibatalkan')<x-note kind="mute">Pesanan dibatalkan.</x-note>@elseif($order->package_id)<x-stepper :order="$order" />@else<x-note kind="info">Pesanan layanan tambahan untuk website yang sudah ada. Setelah pembayaran diterima, perubahan langsung diterapkan.</x-note>@endif
</section>

<x-errors />
<section class="panel pad stack"><h2 style="font-size:20px">Tindakan</h2>
    @switch($order->status)
        @case('verifikasi')
            <div class="{{ $order->paidByGateway() ? 'stack' : 'cols-2e' }}">
                <form class="stack-sm" method="post" action="{{ route('admin.orders.verify', $order) }}">@csrf
                    @if($order->paidByGateway())
                        <h3>Jadwalkan pengerjaan</h3>
                        <x-note kind="ok" icon="check-circle">Lunas {{ $rp($order->total()) }} lewat Midtrans ({{ $order->midtrans_type }}) pada {{ $F::dt($order->paid_at) }}. Dana sudah terkonfirmasi otomatis, tidak perlu diperiksa manual.</x-note>
                    @else
                        <h3>Terima pembayaran</h3><p class="small muted">Pastikan dana {{ $rp($order->total()) }} sudah masuk sesuai bukti.</p>
                    @endif
                    @if($order->package_id)
                        <div class="form-grid">
                            <x-field name="pic" label="Penanggung jawab" required :value="$S::PICS[0]" :options="array_combine($S::PICS, $S::PICS)" />
                            <x-field name="eta" label="Estimasi online" type="date" required :value="now()->addDays((int) ceil(($order->package->est_days ?? 7) * 1.4) + 2)->toDateString()" />
                        </div>
                    @endif
                    <div><button class="btn btn-primary" type="submit"><x-icon name="check" size="sm" />{{ $order->package_id ? 'Terima & mulai konsultasi' : 'Terima & terapkan' }}</button></div>
                </form>
                @unless($order->paidByGateway())
                <form class="stack-sm" method="post" action="{{ route('admin.orders.reject', $order) }}">@csrf
                    <h3>Tolak bukti</h3><p class="small muted">Pesanan kembali ke Menunggu Pembayaran dan pelanggan diminta mengunggah ulang.</p>
                    <x-field name="reason" label="Alasan penolakan" required :rows="2" placeholder="Contoh: Nominal kurang kode unik Rp162." />
                    <div><button class="btn btn-danger-ghost" type="submit"><x-icon name="x" size="sm" />Tolak bukti</button></div>
                </form>
                @endunless
            </div>
            @break
        @case('menunggu_bayar')
            <div class="row">
                <form method="post" action="{{ route('admin.orders.remind', $order) }}">@csrf<button class="btn btn-secondary btn-sm" type="submit"><x-icon name="send" size="sm" />Catat pengingat</button></form>
                <form method="post" action="{{ route('admin.orders.cancel', $order) }}">@csrf<button class="btn btn-danger-ghost btn-sm" type="submit" data-confirm="Batalkan pesanan {{ $order->code }}?"><x-icon name="x" size="sm" />Batalkan pesanan</button></form>
            </div>
            @break
        @default
            @if($next)
                <form class="stack-sm" method="post" action="{{ route('admin.orders.advance', $order) }}">@csrf
                    @if($next === 'online')<x-note kind="warn">Biasanya tahap ini menunggu pelanggan menekan “Setujui hasil”. Lanjutkan hanya bila pelanggan sudah setuju.</x-note>@endif
                    <x-field name="note" label="Pesan untuk pelanggan" optional :rows="2" />
                    <div><button class="btn btn-primary btn-sm" type="submit"><x-icon name="arrow-r" size="sm" />Pindahkan ke {{ $S::STAGES[$S::STAGE_INDEX[$next]]['label'] }}</button></div>
                </form>
            @endif
    @endswitch
    @unless(in_array($order->status, ['verifikasi', 'menunggu_bayar']))
        <form class="stack-sm" method="post" action="{{ route('admin.orders.note', $order) }}">@csrf
            <x-field name="text" label="Tambah catatan progres (terlihat pelanggan)" :rows="2" placeholder="Contoh: Halaman Menu selesai, lanjut halaman Lokasi." />
            <div><button class="btn btn-secondary btn-sm" type="submit"><x-icon name="edit" size="sm" />Simpan catatan</button></div>
        </form>
    @endunless
</section>

<div class="cols-2">
    <div class="stack">
        <section class="panel pad stack-sm"><h3>Kebutuhan pelanggan</h3><p class="muted">{{ $order->need ?? '—' }}</p><dl class="kv" style="margin-top:8px"><dt>Domain</dt><dd class="mono">{{ $order->domain ?? '—' }}</dd><dt>Media sosial</dt><dd>{{ $order->social ?? '—' }}</dd></dl></section>
        @if($order->package_id)
            <section class="panel pad stack-sm"><h3>Materi usaha</h3><ul class="checklist">@foreach($order->materialList() as $k => $ok)<li>@if($ok)<x-icon name="check-circle" class="ok" />@else<x-icon name="clock" class="pending" />@endif<span>{{ $S::MATERIALS[$k] }}</span></li>@endforeach</ul></section>
        @endif
        <section class="panel pad stack"><h3>Aktivitas</h3><x-timeline :order="$order" admin /></section>
    </div>
    <div class="stack">
        <section class="panel pad stack-sm"><h3>Pelanggan</h3><dl class="kv"><dt>Nama</dt><dd>{{ $u->name }}</dd><dt>Jenis usaha</dt><dd>{{ $u->business_type ?? '—' }}</dd><dt>Kota</dt><dd>{{ $u->city ?? '—' }}</dd><dt>Email</dt><dd>{{ $u->email }}</dd><dt>WhatsApp</dt><dd class="mono">{{ $u->phone ?? '—' }}</dd></dl>
            @if($u->phone)<button type="button" class="btn btn-secondary btn-sm" data-copy="{{ $u->phone }}"><x-icon name="copy" size="sm" />Salin nomor WhatsApp</button>@endif</section>
        <section class="panel pad stack-sm"><h3>Pembayaran</h3><dl class="kv"><dt>Metode</dt><dd>{{ $order->payment_method === 'qris' ? 'QRIS' : 'Transfer bank' }}</dd><dt>Subtotal</dt><dd class="num">{{ $rp($order->subtotal) }}</dd><dt>Kode unik</dt><dd class="num">{{ $order->unique_code }}</dd><dt>Harus dibayar</dt><dd class="num">{{ $rp($order->total()) }}</dd><dt>Batas bayar</dt><dd>{{ $F::dt($order->pay_deadline) }}</dd><dt>Lunas</dt><dd>{{ $order->paid_at ? $F::dt($order->paid_at) : '—' }}</dd></dl>
            @if($order->proof_path)<a class="btn btn-secondary btn-sm" href="{{ route('files.proof', $order) }}"><x-icon name="file" size="sm" />Unduh bukti: {{ $order->proof_name }}</a>@endif</section>
        <section class="panel pad stack-sm"><h3>Item pesanan</h3>@foreach($order->items as $i)<div class="sum-row"><span class="muted">{{ $i->name }}@if($i->unit === 'bulan') · {{ $i->qty }} bulan @endif @if($i->targetOrder) <span class="mono small">({{ $i->targetOrder->code }})</span>@endif</span><span class="num">{{ $rp($i->lineTotal()) }}</span></div>@endforeach</section>
    </div>
</div>
@endsection
