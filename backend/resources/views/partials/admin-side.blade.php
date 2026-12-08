<div class="stack-sm"><x-logo :href="route('admin.dashboard')" suffix="Admin" /></div>
<span class="side-tag">Kelola</span>
<nav aria-label="Menu admin">
    @foreach($items as [$label, $route, $icon, $count, $pattern])
        <a href="{{ route($route) }}" @if(request()->routeIs(...explode('|', $pattern))) aria-current="page" @endif><x-icon :name="$icon" /><span>{{ $label }}</span>@if($count)<span class="count" aria-label="{{ $count }} perlu tindakan">{{ $count }}</span>@endif</a>
    @endforeach
</nav>
<div class="side-foot"><span class="side-tag" style="margin-bottom:4px">Lainnya</span><nav>
    <a href="{{ route('home') }}" target="_blank"><x-icon name="external" /><span>Lihat situs pelanggan</span></a>
    <form method="post" action="{{ route('logout') }}">@csrf<button type="submit"><x-icon name="logout" /><span>Keluar</span></button></form>
</nav></div>
