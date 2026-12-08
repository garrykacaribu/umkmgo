@php
    $art = [
        'cup' => '<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M12 24h34v12a15 15 0 0 1-15 15h-4a15 15 0 0 1-15-15Z"/><path d="M46 27h4a6 6 0 0 1 0 12h-4"/><path d="M22 8c-2 3 2 5 0 8M30 8c-2 3 2 5 0 8M38 8c-2 3 2 5 0 8"/><path d="M8 57h48"/></svg>',
        'shirt' => '<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="3" stroke-linejoin="round"><path d="M22 8 10 15 6 28l8 3v25h36V31l8-3-4-13-12-7a10 10 0 0 1-20 0Z"/><path d="M22 36h20M22 44h20" stroke-dasharray="3 4"/></svg>',
        'snack' => '<svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="3" stroke-linejoin="round"><path d="M16 8h32l-3 8 3 8v26l3 8H13l3-8V24l3-8Z"/><circle cx="32" cy="38" r="8"/><path d="M28 36l8 4"/></svg>',
    ];
    $mocks = [
        'kopi' => ['url' => 'kedaikopisenja.com', 'name' => 'Kedai Kopi Senja', 'title' => 'Kopi gula aren, diseduh tiap pagi', 'sub' => 'Buka 07.00–22.00 · Medan', 'art' => 'cup', 'thumb' => '', 'items' => [['Kopi Susu Aren', 'Rp18.000'], ['Americano', 'Rp15.000'], ['Roti Bakar', 'Rp14.000']]],
        'batik' => ['url' => 'batikmedanasri.com', 'name' => 'Batik Medan Asri', 'title' => 'Kain & kemeja batik motif Melayu Deli', 'sub' => 'Kirim ke seluruh Indonesia', 'art' => 'shirt', 'thumb' => 'batik', 'items' => [['Kemeja Pucuk Rebung', 'Rp285.000'], ['Kain Tabur Bunga', 'Rp340.000'], ['Selendang', 'Rp150.000']]],
        'keripik' => ['url' => 'keripikbaraka.my.id', 'name' => 'Keripik Baraka', 'title' => 'Keripik singkong renyah, pedasnya pas', 'sub' => 'Pesan lewat WhatsApp', 'art' => 'snack', 'thumb' => 'sky', 'items' => [['Original 250 g', 'Rp15.000'], ['Balado 250 g', 'Rp17.000'], ['Pisang Manis', 'Rp16.000']]],
    ];
    $m = $mocks[$key ?? 'kopi'];
@endphp
<figure class="mock" style="margin:0" aria-label="Contoh tampilan website {{ $m['name'] }}">
    <div class="mock-bar"><i></i><i></i><i></i><span class="mock-url"><x-icon name="lock" />{{ $m['url'] }}</span></div>
    <div class="mock-body">
        <div class="mock-nav">{{ $m['name'] }}<i></i><i></i><i></i></div>
        <div class="mock-hero"><div><b>{{ $m['title'] }}</b><small>{{ $m['sub'] }}</small><span class="mock-cta"><x-icon name="chat" />{{ ($shop ?? false) ? 'Beli sekarang' : 'Pesan via WhatsApp' }}</span></div><div class="mock-art">{!! $art[$m['art']] !!}</div></div>
        <div class="mock-grid">
            @foreach($m['items'] as [$n, $p])
                <div class="mock-item"><div class="mock-thumb {{ $m['thumb'] }}">{!! $art[$m['art']] !!}</div><b>{{ $n }}</b><span>{{ $p }}</span></div>
            @endforeach
        </div>
    </div>
</figure>
