@props(['name', 'label' => null, 'options' => [], 'value' => null, 'required' => false, 'placeholder' => null])
@php $id = 'f_'.$name; $current = (string) old($name, $value); @endphp
<div {{ $attributes->only('class') }}>
    @if ($label)<label for="{{ $id }}" class="label">{{ $label }}@if ($required) <span class="text-coral">*</span>@endif</label>@endif
    <select id="{{ $id }}" name="{{ $name }}" class="input" @required($required) {{ $attributes->except('class') }}>
        @if ($placeholder !== null)<option value="">{{ $placeholder }}</option>@endif
        @foreach ($options as $key => $text)
            <option value="{{ $key }}" @selected($current === (string) $key)>{{ $text }}</option>
        @endforeach
    </select>
    @error($name)<p class="input-error">{{ $message }}</p>@enderror
</div>
