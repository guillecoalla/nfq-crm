@props(['back' => null, 'sub' => null])
@if ($back)<a href="{{ $back }}" class="text-xs text-ink-400 hover:text-white">← Volver</a>@endif
<h1 class="text-2xl font-semibold tracking-tight">{{ $slot }}</h1>
@if ($sub)<div class="mt-1 text-sm text-ink-300">{{ $sub }}</div>@endif
