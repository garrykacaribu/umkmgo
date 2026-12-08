@extends('layouts.admin')
@section('title', 'Layanan & Paket')
@section('crumbs')<x-crumbs :items="['Dashboard' => route('admin.dashboard'), 'Layanan & Paket' => '']" />@endsection
@section('content')
@php $rp = fn ($n) => \App\Support\Fmt::rp($n); @endphp
<div class="row-between"><div class="stack-sm"><h1 style="font-size:clamp(24px,3vw,30px)">Layanan & Paket</h1><p class="muted">Perubahan harga dan isi paket langsung tampil di halaman Paket & Harga.</p></div><a class="btn btn-primary" href="{{ route('admin.packages.create') }}"><x-icon name="plus" size="sm" />Tambah paket</a></div>
@error('package')<x-note kind="bad">{{ $message }}</x-note>@enderror
<section class="panel"><div class="toolbar"><h2 class="grow" style="font-size:20px">Paket</h2></div><div class="tbl-wrap"><table class="tbl tbl-cards"><thead><tr><th>Paket</th><th class="r">Harga</th><th>Estimasi</th><th>Dipakai</th><th>Tampil di situs</th><th class="r">Aksi</th></tr></thead><tbody>
    @foreach($packages as $p)
        <tr>
            <td class="main"><div class="cell-main">{{ $p->name }} @if($p->is_recommended)<span class="badge b-gold" style="margin-left:6px">Rekomendasi</span>@endif</div><div class="cell-sub">{{ $p->tagline }}</div></td>
            <td data-label="Harga" class="r num">{{ $rp($p->price) }}</td>
            <td data-label="Estimasi">{{ $p->est_days }} hari kerja</td>
            <td data-label="Dipakai">{{ $p->orders_count }} pesanan</td>
            <td data-label="Tampil"><form method="post" action="{{ route('admin.packages.toggle', $p) }}">@csrf<button class="badge {{ $p->is_visible ? 'b-ok' : 'b-mute' }}" style="border:0;cursor:pointer" type="submit" title="Klik untuk mengubah"><x-icon :name="$p->is_visible ? 'eye' : 'eye-off'" />{{ $p->is_visible ? 'Tampil' : 'Disembunyikan' }}</button></form></td>
            <td data-label="Aksi" class="r"><a class="btn btn-ghost btn-sm" href="{{ route('admin.packages.edit', $p) }}"><x-icon name="edit" size="sm" />Ubah</a></td>
        </tr>
    @endforeach
</tbody></table></div></section>
<section class="panel"><div class="toolbar"><h2 class="grow" style="font-size:20px">Layanan tambahan</h2></div><div class="tbl-wrap"><table class="tbl tbl-cards"><thead><tr><th>Layanan</th><th class="r">Harga</th><th>Satuan</th><th class="r">Aksi</th></tr></thead><tbody>
    @foreach($addons as $a)
        <tr><td class="main"><div class="cell-main">{{ $a->name }}</div><div class="cell-sub">{{ $a->description }}</div></td><td data-label="Harga" class="r num">{{ $rp($a->price) }}</td><td data-label="Satuan">per {{ $a->unit }}</td><td data-label="Aksi" class="r"><a class="btn btn-ghost btn-sm" href="{{ route('admin.addons.edit', $a) }}"><x-icon name="edit" size="sm" />Ubah harga</a></td></tr>
    @endforeach
</tbody></table></div></section>
@endsection
