@extends('layouts.app')
@section('title', 'Invoice '.$order->code)
@section('content')
@php $rp = fn ($n) => \App\Support\Fmt::rp($n); $F = \App\Support\Fmt::class; $c = $order->created_at->copy()->setTimezone('Asia/Jakarta'); @endphp
<div class="wrap page" style="max-width:820px">
    <div class="row-between no-print" style="margin-bottom:16px"><a href="{{ route('orders.show', $order) }}">← Kembali ke pesanan</a><button type="button" class="btn btn-secondary btn-sm" onclick="window.print()"><x-icon name="file" size="sm" />Cetak / simpan PDF</button></div>
    <section class="panel pad stack">
        <div class="row-between" style="align-items:flex-start"><x-logo /><div style="text-align:right"><h2>INVOICE</h2><p class="mono small">INV/{{ $c->format('Y/m') }}/{{ substr($order->code, -3) }}</p></div></div>
        <div class="cols-2e">
            <dl class="kv"><dt>Ditagihkan kepada</dt><dd>{{ $order->user->name }}</dd><dt>Usaha</dt><dd>{{ $order->business_name }}</dd><dt>Email</dt><dd>{{ $order->user->email }}</dd></dl>
            <dl class="kv"><dt>Pesanan</dt><dd class="mono">{{ $order->code }}</dd><dt>Tanggal</dt><dd>{{ $F::dt($order->created_at) }}</dd><dt>Status</dt><dd>{{ $order->paid_at ? 'Lunas' : ($order->status === 'verifikasi' ? 'Menunggu verifikasi' : 'Belum dibayar') }}</dd></dl>
        </div>
        <div class="tbl-wrap"><table class="tbl"><thead><tr><th>Item</th><th class="r">Harga</th><th class="r">Jumlah</th><th class="r">Subtotal</th></tr></thead><tbody>
            @foreach($order->items as $i)<tr><td>{{ $i->name }}</td><td class="r num">{{ $rp($i->price) }}</td><td class="r num">{{ $i->qty }}{{ $i->unit === 'bulan' ? ' bln' : '' }}</td><td class="r num">{{ $rp($i->lineTotal()) }}</td></tr>@endforeach
            <tr><td colspan="3">Kode unik</td><td class="r num">{{ $rp($order->unique_code) }}</td></tr>
        </tbody></table></div>
        <div class="sum-row total"><span>Total</span><span class="num">{{ $rp($order->total()) }}</span></div>
        <p class="help">Pembayaran ke {{ $site['bank'] }} {{ $site['acc_no'] }} a.n. {{ $site['acc_name'] }}. {{ $site['name'] }} · {{ $site['address'] }}</p>
    </section>
</div>
@endsection
