@extends('layouts.admin')
@section('title', 'Pesanan')
@section('crumbs')<x-crumbs :items="['Dashboard' => route('admin.dashboard'), 'Pesanan' => '']" />@endsection
@section('content')
<div class="stack-sm"><h1 style="font-size:clamp(24px,3vw,30px)">Pesanan</h1><p class="muted">Verifikasi pembayaran dan perbarui tahap pengerjaan setiap pesanan.</p></div>
<section class="panel">
    <div class="toolbar">
        <form class="search" method="get" action="{{ route('admin.orders.index') }}" role="search"><x-icon name="search" size="sm" /><label class="sr" for="q">Cari pesanan</label><input id="q" type="search" name="q" value="{{ $q }}" placeholder="Cari kode, usaha, atau pelanggan"><input type="hidden" name="status" value="{{ $filter }}"></form>
        <div class="chips" role="group" aria-label="Filter status">
            @foreach(\App\Http\Controllers\Admin\OrderController::FILTERS as $k => $l)
                <a class="chip" aria-pressed="{{ $filter === $k ? 'true' : 'false' }}" href="{{ route('admin.orders.index', array_filter(['status' => $k, 'q' => $q])) }}">{{ $l }} <span class="c">{{ $counts[$k] }}</span></a>
            @endforeach
        </div>
    </div>
    @if($orders->isEmpty())
        <div class="empty"><x-icon name="search" size="xl" /><h3>Tidak ada pesanan yang cocok</h3><p class="muted small">{{ $q ? 'Tidak ada hasil untuk “'.$q.'” pada filter ini.' : 'Belum ada pesanan dengan status ini.' }}</p><a class="btn btn-secondary btn-sm" href="{{ route('admin.orders.index') }}">Hapus filter</a></div>
    @else
        @include('partials.order-table', ['orders' => $orders])
        @include('partials.pager', ['paginator' => $orders])
    @endif
</section>
@endsection
