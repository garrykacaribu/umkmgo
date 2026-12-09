@extends('layouts.app')
@section('title', 'Pembayaran '.$order->code)
@section('content')
@php
    $rp = fn ($n) => \App\Support\Fmt::rp($n); $F = \App\Support\Fmt::class;
    $total = $order->total(); $m = $order->payment_method === 'qris' && $site['qris'] === '1' ? 'qris' : 'transfer';
    $amount = preg_replace('/(\d{3})$/', '<mark>$1</mark>', e($rp($total)));
@endphp
<div class="wrap page">
    <x-crumbs :items="['Pesanan Saya' => route('orders.index'), $order->code => route('orders.show', $order), 'Pembayaran' => '']" />
    <div class="page-head"><h1>Selesaikan pembayaran</h1><p class="muted">Pesanan <span class="mono">{{ $order->code }}</span> dibuat {{ $F::dt($order->created_at) }}.</p></div>
    <x-flow :current="2" />
    <div class="cols-2">
        <div class="stack">
            <x-note kind="warn" icon="clock">Bayar sebelum <b>{{ $F::dt($order->pay_deadline) }}</b>.</x-note>
            @error('pay')<div class="err-summary" role="alert"><x-icon name="alert" size="sm" /> {{ $message }}</div>@enderror
            @if($onlinePay)
                <section class="panel pad stack" id="bayar-online">
                    <div class="stack-sm">
                        <span class="eyebrow">Cara tercepat</span>
                        <h3>Bayar otomatis</h3>
                        <p class="muted small">Virtual Account, QRIS, GoPay, atau kartu. Pesanan langsung lunas tanpa perlu mengunggah bukti dan tanpa menunggu admin memeriksa.</p>
                    </div>
                    <form method="post" action="{{ route('orders.snap', $order) }}">@csrf
                        <button class="btn btn-primary btn-block" type="submit"><x-icon name="shield" size="sm" />Bayar {{ $rp($total) }} sekarang</button>
                    </form>
                    @if($snapSandbox)<x-note kind="mute">Mode uji coba Midtrans: tidak ada uang sungguhan yang berpindah.</x-note>@endif
                </section>
                <div class="row-between" style="gap:12px;align-items:center">
                    <span style="flex:1;height:1px;background:var(--line, #e5e7eb)"></span>
                    <span class="small muted">atau transfer manual</span>
                    <span style="flex:1;height:1px;background:var(--line, #e5e7eb)"></span>
                </div>
            @endif
            <section class="panel pad stack">
                <div class="stack-sm"><span class="eyebrow">Jumlah yang harus dibayar</span><div class="row-between"><span class="amount">{!! $amount !!}</span><button type="button" class="btn btn-secondary btn-sm" data-copy="{{ $total }}"><x-icon name="copy" size="sm" />Salin jumlah</button></div><p class="help">Transfer tepat sampai 3 digit terakhir agar pembayaran cepat dicocokkan.</p></div>
                <form class="tabs" method="post" action="{{ route('orders.method', $order) }}" role="tablist" aria-label="Metode pembayaran">@csrf
                    <button type="submit" name="method" value="transfer" role="tab" aria-selected="{{ $m === 'transfer' ? 'true' : 'false' }}">Transfer bank</button>
                    @if($site['qris'] === '1')<button type="submit" name="method" value="qris" role="tab" aria-selected="{{ $m === 'qris' ? 'true' : 'false' }}">QRIS</button>@endif
                </form>
                @if($m === 'transfer')
                    <div class="stack-sm">
                        <div class="copy-line"><div><span class="help">Bank</span><div><b>{{ $site['bank'] }}</b></div></div><x-icon name="bank" /></div>
                        <div class="copy-line"><div><span class="help">Nomor rekening</span><div class="mono" style="font-size:17px">{{ $site['acc_no'] }}</div></div><button type="button" class="btn btn-ghost btn-sm" data-copy="{{ str_replace(' ', '', $site['acc_no']) }}"><x-icon name="copy" size="sm" />Salin</button></div>
                        <div class="copy-line"><div><span class="help">Atas nama</span><div><b>{{ $site['acc_name'] }}</b></div></div></div>
                    </div>
                @else
                    <div class="stack-sm"><h4>Pindai QRIS dengan aplikasi bank atau dompet digital</h4><ol class="small muted" style="margin:0;padding-left:18px;display:grid;gap:4px"><li>Buka menu QRIS di aplikasi Anda.</li><li>Pindai kode QRIS {{ $site['name'] }} (dikirim admin lewat WhatsApp).</li><li>Pastikan jumlahnya {{ $rp($total) }}, lalu bayar.</li><li>Simpan tangkapan layar bukti pembayaran.</li></ol><x-note kind="mute">Gambar QRIS statis bisa ditambahkan admin di versi berikutnya.</x-note></div>
                @endif
            </section>
            <form class="panel pad stack" method="post" action="{{ route('orders.proof', $order) }}" enctype="multipart/form-data">@csrf
                <h3>Unggah bukti pembayaran</h3>
                <x-field name="proof" label="Foto atau tangkapan layar bukti" type="file" required accept="image/*,application/pdf" help="JPG, PNG, atau PDF · maks. 5 MB." />
                <div class="row"><button class="btn btn-primary" type="submit"><x-icon name="send" size="sm" />Kirim Bukti Pembayaran</button><a class="btn btn-secondary" href="{{ route('orders.show', $order) }}">Bayar nanti</a></div>
            </form>
        </div>
        <aside class="panel pad stack sticky-col" aria-label="Rincian tagihan">
            <div class="row-between"><h3>Rincian tagihan</h3><span class="mono small">{{ $order->code }}</span></div>
            <div class="stack-sm">@foreach($order->items as $i)<div class="sum-row"><span class="muted">{{ $i->name }}@if($i->unit === 'bulan') · {{ $i->qty }} bulan @endif</span><span class="num">{{ $rp($i->lineTotal()) }}</span></div>@endforeach
                <div class="sum-row"><span class="muted">Kode unik</span><span class="num">{{ $rp($order->unique_code) }}</span></div></div>
            <div class="sum-row total"><span>Total transfer</span><span class="num">{{ $rp($total) }}</span></div>
        </aside>
    </div>
</div>
@if($onlinePay)
    @push('scripts')
        <script src="{{ $snapScript }}" data-client-key="{{ $snapClientKey }}"></script>
        @if(session('snap_token'))
            <script>
                window.addEventListener('load', function () {
                    if (!window.snap) return;
                    snap.pay(@json(session('snap_token')), {
                        onSuccess: function () { window.location.href = @json(route('orders.show', $order)); },
                        onPending: function () { window.location.href = @json(route('orders.show', $order)); },
                        onError: function () { window.location.reload(); }
                    });
                });
            </script>
        @endif
    @endpush
@endif
@endsection
