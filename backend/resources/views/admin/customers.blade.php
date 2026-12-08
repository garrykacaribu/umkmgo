@extends('layouts.admin')
@section('title', 'Pelanggan')
@section('crumbs')<x-crumbs :items="['Dashboard' => route('admin.dashboard'), 'Pelanggan' => '']" />@endsection
@section('content')
@php $rp = fn ($n) => \App\Support\Fmt::rp($n); $F = \App\Support\Fmt::class; @endphp
<div class="stack-sm"><h1 style="font-size:clamp(24px,3vw,30px)">Pelanggan</h1><p class="muted">{{ $customers->count() }} pelanggan terdaftar.</p></div>
<section class="panel">
    @if($customers->isEmpty())<div class="empty"><p class="muted">Belum ada pelanggan.</p></div>@else
    <div class="tbl-wrap"><table class="tbl tbl-cards"><thead><tr><th>Pelanggan</th><th>Usaha</th><th>Kota</th><th>WhatsApp</th><th class="r">Pesanan</th><th class="r">Total lunas</th><th>Terakhir pesan</th></tr></thead><tbody>
        @foreach($customers as $c)
            <tr>
                <td class="main"><div class="row" style="gap:10px;flex-wrap:nowrap"><span class="avatar">{{ $c->initials() }}</span><div><a class="cell-main" href="{{ route('admin.orders.index', ['q' => $c->email]) }}">{{ $c->name }}</a><div class="cell-sub">{{ $c->email }}</div></div></div></td>
                <td data-label="Usaha">{{ $c->business_name ?? '—' }}<div class="cell-sub">{{ $c->business_type }}</div></td>
                <td data-label="Kota">{{ $c->city ?? '—' }}</td>
                <td data-label="WhatsApp" class="mono small">{{ $c->phone ?? '—' }}</td>
                <td data-label="Pesanan" class="r num">{{ $c->orders_count }}</td>
                <td data-label="Total lunas" class="r num">{{ $rp($c->orders->sum(fn ($o) => $o->total())) }}</td>
                <td data-label="Terakhir" class="small muted">{{ $c->orders_max_created_at ? $F::date($c->orders_max_created_at) : '—' }}</td>
            </tr>
        @endforeach
    </tbody></table></div>@endif
</section>
@endsection
