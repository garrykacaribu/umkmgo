@props(['info'])
<span class="badge {{ $info['cls'] }}"><x-icon :name="$info['icon']" />{{ $info['label'] }}</span>
