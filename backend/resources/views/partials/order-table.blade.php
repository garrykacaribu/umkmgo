@php $rp = fn ($n) => \App\Support\Fmt::rp($n); @endphp
<div class="tbl-wrap"><table class="tbl tbl-cards"><thead><tr><th>Pesanan</th>@unless($compact ?? false)<th>Pelanggan</th>@endunless<th>Paket</th><th class="r">Total</th>@unless($compact ?? false)<th>Dibuat</th>@endunless<th>Status</th></tr></thead><tbody>
@foreach($orders as $o)
    <tr>
        <td class="main"><a class="cell-main" href="{{ route('admin.orders.show', $o) }}">{{ $o->business_name }}</a><div class="cell-sub mono">{{ $o->code }}</div></td>
        @unless($compact ?? false)<td data-label="Pelanggan">{{ $o->user->name }}</td>@endunless
        <td data-label="Paket">{{ $o->package->name ?? 'Layanan' }}</td>
        <td data-label="Total" class="r num">{{ $rp($o->total()) }}</td>
        @unless($compact ?? false)<td data-label="Dibuat" class="small muted">{{ \App\Support\Fmt::date($o->created_at) }}</td>@endunless
        <td data-label="Status"><x-badge :info="$o->statusInfo()" /></td>
    </tr>
@endforeach
</tbody></table></div>
