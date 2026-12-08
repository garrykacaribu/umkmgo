@props(['kind' => 'info', 'icon' => null])
@php $icons = ['info' => 'info', 'warn' => 'alert', 'bad' => 'alert', 'ok' => 'check-circle', 'mute' => 'info']; @endphp
<div class="note note-{{ $kind }}"><x-icon :name="$icon ?? $icons[$kind]" /><div>{{ $slot }}</div></div>
