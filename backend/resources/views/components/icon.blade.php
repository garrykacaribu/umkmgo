@props(['name', 'size' => ''])
<svg {{ $attributes->merge(['class' => trim('ic '.$size)]) }} aria-hidden="true"><use href="#i-{{ $name }}"/></svg>
