@props(['href' => route('home'), 'suffix' => null])
<a href="{{ $href }}" class="logo" aria-label="UMKMGo, ke beranda"><span class="logo-mark"><x-icon name="store" size="sm" /></span><span>UMKM<em>Go</em>@if($suffix) <span class="faint" style="font-weight:600;font-size:13px">{{ $suffix }}</span>@endif</span></a>
