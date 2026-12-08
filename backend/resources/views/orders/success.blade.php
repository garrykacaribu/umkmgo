@extends('layouts.app')
@section('title', 'Bukti terkirim')
@section('content')
<div class="wrap page" style="max-width:880px">
    <x-flow :current="3" />
    <section class="panel pad stack" style="justify-items:start">
        <span class="success-mark"><x-icon name="check" size="xl" /></span>
        <h1>Bukti pembayaran terkirim</h1>
        <p class="muted" style="max-width:62ch">Pesanan <b class="mono">{{ $order->code }}</b> menunggu verifikasi admin, paling lambat 1×24 jam di hari kerja. Setelah itu jadwal konsultasi dikirim ke WhatsApp Anda.</p>
        <div class="row"><a class="btn btn-primary" href="{{ route('orders.show', $order) }}">Lihat Progres Pesanan<x-icon name="arrow-r" size="sm" /></a><a class="btn btn-secondary" href="{{ route('orders.invoice', $order) }}">Lihat Invoice</a></div>
    </section>
</div>
@endsection
