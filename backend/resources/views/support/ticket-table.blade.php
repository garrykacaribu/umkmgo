<div class="tbl-wrap"><table class="tbl tbl-cards"><thead><tr><th>Tiket</th><th>Pesanan</th>@if($admin)<th>Pelanggan</th>@endif<th>Status</th><th>Diperbarui</th></tr></thead><tbody>
@foreach($tickets as $t)
    <tr>
        <td class="main"><a class="cell-main" href="{{ $admin ? route('admin.tickets.show', $t) : route('tickets.show', $t) }}">{{ $t->title }}</a><div class="cell-sub"><span class="mono">{{ $t->code }}</span> · {{ $t->category }}</div></td>
        <td data-label="Pesanan"><span class="mono small">{{ $t->order->code }}</span></td>
        @if($admin)<td data-label="Pelanggan">{{ $t->user->name }}</td>@endif
        <td data-label="Status"><x-badge :info="$t->statusInfo()" /></td>
        <td data-label="Diperbarui" class="small muted">{{ \App\Support\Fmt::dt($t->updated_at) }}</td>
    </tr>
@endforeach
</tbody></table></div>
