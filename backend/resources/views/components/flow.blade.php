@props(['current'])
@php $steps = ['Keranjang', 'Data usaha', 'Pembayaran', 'Selesai']; @endphp
<ol class="flow" aria-label="Langkah pemesanan">
    @foreach($steps as $i => $s)
        <li class="{{ $i < $current ? 'done' : ($i === $current ? 'cur' : '') }}" @if($i === $current) aria-current="step" @endif>
            <span class="n">@if($i < $current)<x-icon name="check" size="sm" />@else{{ $i + 1 }}@endif</span>{{ $s }}@if($i < count($steps) - 1)<span class="bar"></span>@endif
        </li>
    @endforeach
</ol>
