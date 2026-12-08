@props([
    'name', 'label', 'type' => 'text', 'value' => null, 'required' => false, 'optional' => false,
    'placeholder' => '', 'help' => null, 'options' => null, 'rows' => 0, 'prefix' => null, 'suffix' => null,
    'full' => false, 'autocomplete' => null, 'inputmode' => null,
])
@php
    $id = 'f-'.str_replace(['[', ']', '.'], '-', $name);
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $error = $errors->first($key);
    $val = old($key, $value);
    $describedBy = $error ? $id.'-err' : ($help ? $id.'-help' : null);
    $common = 'id="'.$id.'" name="'.$name.'"'.($required ? ' aria-required="true"' : '').($error ? ' aria-invalid="true"' : '')
        .($describedBy ? ' aria-describedby="'.$describedBy.'"' : '').($autocomplete ? ' autocomplete="'.$autocomplete.'"' : '')
        .($inputmode ? ' inputmode="'.$inputmode.'"' : '');
@endphp
<div class="field {{ $full ? 'full' : '' }} {{ $error ? 'has-error' : '' }}">
    <label class="label" for="{{ $id }}">{{ $label }} @if($required)<span class="req" aria-hidden="true">*</span>@endif @if($optional)<span class="opt">(opsional)</span>@endif</label>
    @if($options !== null)
        <select class="select" {!! $common !!}>
            <option value="">Pilih…</option>
            @foreach($options as $ov => $ol)
                <option value="{{ $ov }}" @selected((string) $val === (string) $ov)>{{ $ol }}</option>
            @endforeach
        </select>
    @elseif($rows)
        <textarea class="textarea" rows="{{ $rows }}" placeholder="{{ $placeholder }}" {!! $common !!}>{{ $val }}</textarea>
    @elseif($type === 'password')
        <div class="pw"><input class="input" type="password" placeholder="{{ $placeholder }}" {!! $common !!}><button type="button" data-toggle-pw="{{ $id }}" aria-label="Tampilkan kata sandi"><x-icon name="eye" /></button></div>
    @elseif($type === 'file')
        <input class="input" type="file" {{ $attributes->only(['accept', 'multiple']) }} {!! $common !!}>
    @elseif($prefix || $suffix)
        <div class="affix">@if($prefix)<span>{{ $prefix }}</span>@endif<input class="input" type="{{ $type }}" value="{{ $val }}" placeholder="{{ $placeholder }}" {!! $common !!}>@if($suffix)<span>{{ $suffix }}</span>@endif</div>
    @else
        <input class="input" type="{{ $type }}" value="{{ $val }}" placeholder="{{ $placeholder }}" {!! $common !!}>
    @endif
    @if($error)
        <p class="err" id="{{ $id }}-err"><x-icon name="alert" />{{ $error }}</p>
    @elseif($help)
        <p class="help" id="{{ $id }}-help">{!! $help !!}</p>
    @endif
</div>
