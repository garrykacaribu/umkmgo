@props(['order'])
@php $idx = $order->stageIndex(); @endphp
<ol class="stepper">
    @foreach(\App\Support\Status::STAGES as $i => $s)
        @php
            $done = $order->status === 'online' ? true : $i < $idx;
            $cur = ! $done && $i === $idx;
            $date = $order->{$s['col']};
            $meta = $done ? ($date ? \App\Support\Fmt::date($date) : 'Selesai')
                : ($cur ? ($order->status === 'menunggu_bayar' ? 'Menunggu pembayaran' : ($order->status === 'verifikasi' ? ($order->paid_at ? 'Lunas · menunggu jadwal' : 'Sedang diverifikasi') : 'Sedang berjalan')) : $s['hint']);
        @endphp
        <li class="step {{ $done ? 'done' : ($cur ? 'cur' : '') }}" @if($cur) aria-current="step" @endif>
            <span class="dot">@if($done)<x-icon name="check" />@else{{ $i + 1 }}@endif</span>
            <div><div class="s-t">{{ $s['label'] }}</div><div class="s-m">{{ $meta }}</div></div>
        </li>
    @endforeach
</ol>
