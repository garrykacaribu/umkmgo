@extends('layouts.admin')
@section('title', 'Ubah '.$addon->name)
@section('crumbs')<x-crumbs :items="['Dashboard' => route('admin.dashboard'), 'Layanan & Paket' => route('admin.packages.index'), $addon->name => '']" />@endsection
@section('content')
<h1 style="font-size:clamp(24px,3vw,30px)">Ubah {{ $addon->name }}</h1>
<x-errors />
<form class="panel pad stack" method="post" action="{{ route('admin.addons.update', $addon) }}" novalidate style="max-width:640px">@csrf @method('put')
    <x-field name="price" label="Harga" required prefix="Rp" :suffix="'/ '.$addon->unit" inputmode="numeric" :value="$addon->price" />
    <x-field name="description" label="Deskripsi" required :rows="3" :value="$addon->description" />
    <div class="row"><button class="btn btn-primary" type="submit">Simpan</button><a class="btn btn-secondary" href="{{ route('admin.packages.index') }}">Batal</a></div>
</form>
@endsection
