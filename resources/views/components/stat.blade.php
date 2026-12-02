@props(['label', 'value', 'hint' => null, 'href' => null, 'accent' => false])
<{{ $href ? 'a href='.$href : 'div' }} class="card card-pad block {{ $href ? 'hover:border-white/20' : '' }}">
    <div class="text-xs uppercase tracking-wider text-ink-400">{{ $label }}</div>
    <div class="mt-2 text-xl sm:text-2xl font-semibold tabular-nums {{ $accent ? 'bg-brand bg-clip-text text-transparent' : '' }}">{{ $value }}</div>
    @if ($hint)<div class="mt-1 text-xs text-ink-400">{{ $hint }}</div>@endif
</{{ $href ? 'a' : 'div' }}>
