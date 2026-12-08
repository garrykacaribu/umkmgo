@extends($admin ? 'layouts.admin' : 'layouts.app')
@section('title', $ticket->code)
@if($admin)
    @section('crumbs')<x-crumbs :items="['Dashboard' => route('admin.dashboard'), 'Tiket Bantuan' => route('admin.tickets.index'), $ticket->code => '']" />@endsection
@endif
@section('content')
@php $F = \App\Support\Fmt::class; $mine = fn ($m) => $admin ? $m->sender === 'tim' : $m->sender === 'pelanggan'; @endphp
<div class="{{ $admin ? '' : 'wrap page' }}" style="max-width:860px;{{ $admin ? '' : 'margin-inline:auto' }}">
    @unless($admin)<x-crumbs :items="['Bantuan' => route('support'), $ticket->code => '']" />@endunless
    <section class="panel pad stack">
        <div class="row-between" style="align-items:flex-start">
            <div class="stack-sm"><span class="mono small faint">{{ $ticket->code }} · {{ $ticket->category }}</span><h1 style="font-size:clamp(22px,2.6vw,28px)">{{ $ticket->title }}</h1>
                <p class="small muted">Pesanan <a href="{{ $admin ? route('admin.orders.show', $ticket->order) : route('orders.show', $ticket->order) }}">{{ $ticket->order->code }}</a> · dibuat {{ $F::dt($ticket->created_at) }}@if($admin) · {{ $ticket->user->name }}@endif</p></div>
            <div class="row"><x-badge :info="$ticket->statusInfo()" />
                @if($admin)
                    <form class="row" style="gap:6px" method="post" action="{{ route('admin.tickets.status', $ticket) }}">@csrf
                        <label class="sr" for="tstatus">Ubah status</label>
                        <select class="select" id="tstatus" name="status" style="width:auto;min-height:36px">@foreach(\App\Support\Status::TICKET as $k => $v)<option value="{{ $k }}" @selected($ticket->status === $k)>{{ $v['label'] }}</option>@endforeach</select>
                        <button class="btn btn-secondary btn-sm" type="submit">Simpan</button>
                    </form>
                @elseif($ticket->status !== 'selesai')
                    <form method="post" action="{{ route('tickets.close', $ticket) }}">@csrf<button class="btn btn-secondary btn-sm" type="submit"><x-icon name="check" size="sm" />Tandai selesai</button></form>
                @endif
            </div>
        </div>
        <hr class="divider">
        <div class="thread">
            @foreach($ticket->messages as $m)
                <div class="msg {{ $mine($m) ? 'mine' : '' }}">
                    <span class="meta"><b>{{ $m->sender === 'tim' ? 'Tim UMKMGo' : ($admin ? $ticket->user->name : 'Anda') }}</b> · {{ $F::dt($m->created_at) }}</span>
                    <span style="white-space:pre-line">{{ $m->body }}</span>
                    @if($m->file_path)<a class="small" href="{{ route('files.ticket', $m) }}"><x-icon name="file" size="sm" /> {{ $m->file_name }}</a>@endif
                </div>
            @endforeach
        </div>
        <hr class="divider">
        @if($ticket->status === 'selesai' && ! $admin)<x-note kind="mute">Tiket ini sudah selesai. Kirim balasan bila masalah muncul lagi, tiket akan dibuka kembali.</x-note>@endif
        <form class="stack-sm" method="post" action="{{ $admin ? route('admin.tickets.reply', $ticket) : route('tickets.reply', $ticket) }}">@csrf
            <x-field name="body" :label="$admin ? 'Balas pelanggan' : 'Tulis balasan'" :rows="3" />
            <div><button class="btn btn-primary btn-sm" type="submit"><x-icon name="send" size="sm" />Kirim balasan</button></div>
        </form>
    </section>
</div>
@endsection
