@props(['order', 'admin' => false])
<ul class="timeline">
    @forelse($order->logs as $log)
        @php
            $who = $log->actor === 'pelanggan' ? ($admin ? $order->user->name : 'Anda') : ($log->actor === 'tim' ? 'Tim UMKMGo' : 'Sistem');
            $cls = $log->actor === 'pelanggan' ? 'you' : ($log->actor === 'sistem' ? 'ok' : '');
            $icon = $log->actor === 'pelanggan' ? 'user' : ($log->actor === 'sistem' ? 'check' : 'store');
        @endphp
        <li>
            <span class="tl-dot {{ $cls }}"><x-icon :name="$icon" /></span>
            <div class="stack-sm" style="gap:2px">
                <span class="small"><b>{{ $who }}</b> <span class="faint">· {{ \App\Support\Fmt::dt($log->created_at) }}</span></span>
                <span class="small muted">{{ $log->message }}</span>
                @if($log->file_path)
                    <a class="small" href="{{ route('files.log', $log) }}"><x-icon name="file" size="sm" /> {{ $log->file_name }}</a>
                @endif
            </div>
        </li>
    @empty
        <li><span class="small muted">Belum ada aktivitas.</span></li>
    @endforelse
</ul>
