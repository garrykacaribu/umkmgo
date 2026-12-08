@extends('layouts.admin')
@section('title', 'Pengaturan')
@section('crumbs')<x-crumbs :items="['Dashboard' => route('admin.dashboard'), 'Pengaturan' => '']" />@endsection
@section('content')
<div class="stack-sm"><h1 style="font-size:clamp(24px,3vw,30px)">Pengaturan</h1><p class="muted">Kontak dan rekening ini tampil di footer dan halaman pembayaran pelanggan.</p></div>
<x-errors />
<form class="stack" method="post" action="{{ route('admin.settings.update') }}" novalidate style="max-width:860px">@csrf @method('put')
    <section class="panel pad stack"><h3>Profil bisnis</h3><div class="form-grid">
        <x-field name="name" label="Nama bisnis" required :value="$s['name']" />
        <x-field name="email" label="Email layanan" type="email" required :value="$s['email']" />
        <x-field name="wa" label="WhatsApp layanan" required :value="$s['wa']" />
        <x-field name="hours" label="Jam layanan" required :value="$s['hours']" />
        <x-field name="address" label="Alamat" required full :value="$s['address']" />
    </div></section>
    <section class="panel pad stack"><h3>Pembayaran</h3><div class="form-grid">
        <x-field name="bank" label="Nama bank" required :value="$s['bank']" />
        <x-field name="acc_no" label="Nomor rekening" required inputmode="numeric" :value="$s['acc_no']" />
        <x-field name="acc_name" label="Atas nama" required full :value="$s['acc_name']" />
    </div>
    <label class="switch" for="qris"><span><b>Terima pembayaran QRIS</b><br><span class="help">Bila dimatikan, pelanggan hanya melihat opsi transfer bank.</span></span><input type="checkbox" id="qris" name="qris" value="1" @checked(old('qris', $s['qris'] === '1'))></label></section>
    <div class="row"><button class="btn btn-primary" type="submit"><x-icon name="check" size="sm" />Simpan pengaturan</button></div>
</form>
@endsection
