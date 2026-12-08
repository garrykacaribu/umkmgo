@php
    $rp = fn ($n) => \App\Support\Fmt::rp($n);
    $maint = $lines->first(fn ($l) => $l['monthly']);
    $pkg = $lines->firstWhere('kind', 'package');
@endphp
<aside class="panel pad stack" aria-label="Ringkasan pesanan">
    <h3>Ringkasan pesanan</h3>
    <div class="stack-sm">@foreach($lines as $l)<div class="sum-row"><span class="muted">{{ $l['name'] }}@if($l['monthly']) · {{ $l['qty'] }} bulan @endif</span><span class="num">{{ $rp($l['total']) }}</span></div>@endforeach</div>
    <div class="sum-row total"><span>Dibayar sekarang</span><span class="num">{{ $rp($total) }}</span></div>
    <div class="stack-sm small muted">
        @if($maint)<p><x-icon name="info" size="sm" /> Perawatan dibayar di muka untuk {{ $maint['qty'] }} bulan, dihitung sejak website online.</p>@endif
        @if($pkg)<p><x-icon name="calendar" size="sm" /> Perpanjangan domain & hosting mulai tahun ke-2: {{ $rp($pkg['model']->renewal_price) }}/tahun. Tidak ditagih sekarang.</p>@endif
        <p><x-icon name="shield" size="sm" /> Ditambah kode unik 3 digit di halaman pembayaran.</p>
    </div>
    {{ $slot ?? '' }}
</aside>
