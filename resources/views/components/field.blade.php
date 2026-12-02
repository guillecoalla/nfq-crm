@props(['name', 'label' => null, 'type' => 'text', 'value' => null, 'required' => false, 'help' => null])
@php $id = 'f_'.str_replace(['[', ']', '.'], '_', $name); $key = str_replace(['[', ']'], ['.', ''], $name); @endphp
<div {{ $attributes->only('class') }}>
    @if ($label)<label for="{{ $id }}" class="label">{{ $label }}@if ($required) <span class="text-coral">*</span>@endif</label>@endif
    @if ($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $attributes->get('rows', 4) }}" class="input" @required($required) {{ $attributes->except(['class', 'rows']) }}>{{ old($key, $value) }}</textarea>
    @else
        <input id="{{ $id }}" type="{{ $type }}" name="{{ $name }}" value="{{ old($key, $value) }}" class="input" @required($required) {{ $attributes->except('class') }}>
    @endif
    @if ($help)<p class="text-xs text-ink-400 mt-1">{{ $help }}</p>@endif
    @error($key)<p class="input-error">{{ $message }}</p>@enderror
</div>
