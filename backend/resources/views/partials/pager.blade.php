@if($paginator->hasPages())
<nav class="pager" aria-label="Halaman">
    <span class="small faint grow">Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }}</span>
    @if($paginator->onFirstPage())<span class="off">‹</span>@else<a href="{{ $paginator->previousPageUrl() }}" aria-label="Sebelumnya">‹</a>@endif
    @foreach(range(1, $paginator->lastPage()) as $p)
        @if($p === $paginator->currentPage())<span class="on" aria-current="page">{{ $p }}</span>@else<a href="{{ $paginator->url($p) }}">{{ $p }}</a>@endif
    @endforeach
    @if($paginator->hasMorePages())<a href="{{ $paginator->nextPageUrl() }}" aria-label="Berikutnya">›</a>@else<span class="off">›</span>@endif
</nav>
@endif
