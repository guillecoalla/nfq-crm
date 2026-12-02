@if ($paginator->hasPages())
<nav class="flex items-center justify-between mt-4 text-sm">
    <div class="text-ink-400">{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} de {{ $paginator->total() }}</div>
    <div class="flex gap-2">
        @if ($paginator->onFirstPage())<span class="btn-secondary btn-sm opacity-40">← Anterior</span>@else<a class="btn-secondary btn-sm" href="{{ $paginator->previousPageUrl() }}">← Anterior</a>@endif
        @if ($paginator->hasMorePages())<a class="btn-secondary btn-sm" href="{{ $paginator->nextPageUrl() }}">Siguiente →</a>@else<span class="btn-secondary btn-sm opacity-40">Siguiente →</span>@endif
    </div>
</nav>
@endif
