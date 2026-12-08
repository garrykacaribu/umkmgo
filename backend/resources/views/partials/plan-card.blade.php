@php $rp = fn ($n) => \App\Support\Fmt::rp($n); @endphp
<article class="plan {{ $p->is_recommended ? 'rec' : '' }}">
    @if($p->is_recommended)<span class="plan-flag">Rekomendasi</span>@endif
    <div class="stack-sm"><h3>{{ $p->name }}</h3><p class="muted small">{{ $p->tagline }}</p></div>
    <div class="plan-price">{{ $rp($p->price) }}<small>sekali bayar</small></div>
    <div class="plan-meta"><span class="badge b-mute"><x-icon name="clock" />± {{ $p->est_days }} hari kerja</span><span class="badge b-mute"><x-icon name="edit" />{{ $p->revisions }} kali revisi</span></div>
    <ul class="ticks">@foreach($p->features as $f)<li><x-icon name="check" /><span>{{ $f }}</span></li>@endforeach</ul>
    @unless($preview ?? false)
        <div class="plan-actions">
            <a class="btn btn-secondary" href="{{ route('package.show', $p) }}">Lihat detail</a>
            @if(($cartPackageId ?? null) === $p->id)
                <a class="btn btn-primary" href="{{ route('cart') }}"><x-icon name="check" size="sm" />Di keranjang</a>
            @else
                <form method="post" action="{{ route('cart.package') }}">@csrf<input type="hidden" name="package_id" value="{{ $p->id }}"><button class="btn btn-primary btn-block" type="submit">Pilih paket</button></form>
            @endif
        </div>
    @endunless
</article>
