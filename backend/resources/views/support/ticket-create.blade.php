@extends('layouts.app')
@section('title', 'Buat tiket')
@section('content')
<div class="wrap page" style="max-width:820px">
    <x-crumbs :items="['Bantuan' => route('support'), 'Buat tiket' => '']" />
    <div class="page-head"><h1>Buat tiket bantuan</h1><p class="muted">Jelaskan kendala atau perubahan yang Anda butuhkan. Tim membalas di halaman tiket.</p></div>
    @if($orders->isEmpty())
        <div class="panel empty"><x-icon name="bag" size="xl" /><h2>Belum ada pesanan</h2><p class="muted">Tiket bantuan dibuat untuk pesanan tertentu. Pesan paket terlebih dahulu.</p><a class="btn btn-primary" href="{{ route('catalog') }}">Lihat Paket & Harga</a></div>
    @else
        <x-errors />
        <form class="panel pad stack" method="post" action="{{ route('tickets.store') }}" enctype="multipart/form-data" novalidate>@csrf
            <div class="form-grid">
                <x-field name="category" label="Kategori" required :options="array_combine(\App\Models\Ticket::CATEGORIES, \App\Models\Ticket::CATEGORIES)" />
                <x-field name="order_id" label="Pesanan terkait" required :value="$selected" :options="$orders->mapWithKeys(fn ($o) => [$o->id => $o->code.' · '.$o->business_name])->all()" />
                <x-field name="title" label="Judul singkat" required full placeholder="Contoh: Ganti nomor WhatsApp di tombol pesan" />
                <x-field name="body" label="Detail permintaan" required full :rows="5" placeholder="Sebutkan halaman yang dimaksud dan perubahan yang Anda inginkan." />
                <x-field name="file" label="Lampiran" type="file" optional full help="Foto, PDF, atau ZIP · maks. 10 MB." />
            </div>
            <div class="row"><button class="btn btn-primary" type="submit"><x-icon name="send" size="sm" />Kirim Tiket</button><a class="btn btn-secondary" href="{{ route('support') }}">Batal</a></div>
        </form>
    @endif
</div>
@endsection
