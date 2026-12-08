@extends('layouts.admin')
@section('title', 'Tiket Bantuan')
@section('crumbs')<x-crumbs :items="['Dashboard' => route('admin.dashboard'), 'Tiket Bantuan' => '']" />@endsection
@section('content')
<div class="stack-sm"><h1 style="font-size:clamp(24px,3vw,30px)">Tiket Bantuan</h1><p class="muted">Balas pertanyaan dan permintaan perubahan dari pelanggan.</p></div>
<section class="panel">
    <div class="toolbar"><div class="chips" role="group" aria-label="Filter tiket">
        <a class="chip" aria-pressed="{{ $filter === 'semua' ? 'true' : 'false' }}" href="{{ route('admin.tickets.index') }}">Semua <span class="c">{{ $all }}</span></a>
        @foreach(\App\Support\Status::TICKET as $k => $v)<a class="chip" aria-pressed="{{ $filter === $k ? 'true' : 'false' }}" href="{{ route('admin.tickets.index', ['status' => $k]) }}">{{ $v['label'] }} <span class="c">{{ $counts[$k] ?? 0 }}</span></a>@endforeach
    </div></div>
    @if($tickets->isEmpty())<div class="empty"><x-icon name="msg" size="xl" /><h3>Tidak ada tiket dengan status ini</h3></div>@else @include('support.ticket-table', ['tickets' => $tickets, 'admin' => true]) @endif
</section>
@endsection
