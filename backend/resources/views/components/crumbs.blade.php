@props(['items'])
<nav class="crumbs" aria-label="Lokasi halaman">
    @foreach($items as $label => $url)
        @if(! $loop->last)
            <a href="{{ $url }}">{{ $label }}</a><x-icon name="chev-r" size="sm" />
        @else
            <span aria-current="page">{{ $label }}</span>
        @endif
    @endforeach
</nav>
