@extends('layouts.admin')
@php $isNew = ! $package->exists; @endphp
@section('title', $isNew ? 'Tambah paket' : 'Ubah paket')
@section('crumbs')<x-crumbs :items="['Dashboard' => route('admin.dashboard'), 'Layanan & Paket' => route('admin.packages.index'), ($isNew ? 'Tambah paket' : 'Ubah paket') => '']" />@endsection
@section('content')
<div class="stack-sm"><h1 style="font-size:clamp(24px,3vw,30px)">{{ $isNew ? 'Tambah paket' : 'Ubah Paket '.$package->name }}</h1><p class="muted">{{ $isNew ? 'Paket baru tampil di situs setelah disimpan, bila opsi tampil dicentang.' : "Dipakai di {$package->orders_count} pesanan. Harga baru hanya berlaku untuk pesanan berikutnya." }}</p></div>
<x-errors />
<form class="stack" method="post" action="{{ $isNew ? route('admin.packages.store') : route('admin.packages.update', $package) }}" novalidate style="max-width:900px">
    @csrf @unless($isNew) @method('put') @endunless
    <section class="panel pad stack"><h3>Informasi paket</h3><div class="form-grid">
        <x-field name="name" label="Nama paket" required :value="$package->name" placeholder="Contoh: Premium" />
        <x-field name="price" label="Harga" required prefix="Rp" inputmode="numeric" :value="$package->price" help="Tanpa titik, contoh 1499000." />
        <x-field name="tagline" label="Untuk siapa paket ini" required full :value="$package->tagline" />
        <x-field name="est_days" label="Estimasi pengerjaan" type="number" required suffix="hari kerja" :value="$package->est_days" />
        <x-field name="revisions" label="Jumlah revisi" type="number" required suffix="kali" :value="$package->revisions" />
        <x-field name="renewal_price" label="Perpanjangan per tahun" required prefix="Rp" inputmode="numeric" :value="$package->renewal_price" />
        <x-field name="domain_ext" label="Domain" required :value="$package->domain_ext" :options="['.my.id' => '.my.id', '.com' => '.com']" />
        <x-field name="features" label="Isi paket (satu baris satu poin)" required full :rows="6" :value="implode(PHP_EOL, $package->features ?? [])" help="Minimal 2 poin. Ditampilkan sebagai daftar centang di kartu paket." />
    </div></section>
    <section class="panel pad stack-sm"><h3>Tampilan di situs</h3>
        <label class="switch" for="is_visible"><span><b>Tampilkan di halaman Paket & Harga</b><br><span class="help">Paket tersembunyi tetap tersimpan di pesanan lama.</span></span><input type="checkbox" id="is_visible" name="is_visible" value="1" @checked(old('is_visible', $package->is_visible))></label>
        <hr class="divider">
        <label class="switch" for="is_recommended"><span><b>Tandai sebagai Rekomendasi</b><br><span class="help">Hanya satu paket yang bisa ditandai.</span></span><input type="checkbox" id="is_recommended" name="is_recommended" value="1" @checked(old('is_recommended', $package->is_recommended))></label>
    </section>
    <div class="row"><button class="btn btn-primary" type="submit"><x-icon name="check" size="sm" />Simpan paket</button><a class="btn btn-secondary" href="{{ route('admin.packages.index') }}">Batal</a></div>
</form>
@unless($isNew)
    <form method="post" action="{{ route('admin.packages.destroy', $package) }}">@csrf @method('delete')<button class="btn btn-danger-ghost" type="submit" data-confirm="Hapus Paket {{ $package->name }}?"><x-icon name="trash" size="sm" />Hapus paket</button></form>
@endunless
@endsection
