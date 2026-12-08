<div class="toasts" role="status" aria-live="polite">
    @foreach(['ok' => 'check-circle', 'info' => 'info'] as $k => $icon)
        @if(session($k))
            <div class="toast" data-autohide><x-icon :name="$icon" class="{{ $k === 'ok' ? 't-ok' : '' }}" /><div>{{ session($k) }}</div><button type="button" data-close aria-label="Tutup">×</button></div>
        @endif
    @endforeach
</div>
