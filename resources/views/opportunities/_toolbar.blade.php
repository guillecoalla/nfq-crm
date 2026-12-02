@php use App\Support\Catalog; @endphp
<form class="flex flex-wrap items-center gap-2 mb-4">
    <input type="hidden" name="view" value="{{ $view }}">
    <div class="tabs flex gap-1 p-1 rounded-lg bg-ink-850 border border-white/10 mr-2">
        <a href="{{ route('opportunities.index', array_merge(request()->except('view', 'page'), ['view' => 'kanban'])) }}" class="{{ $view === 'kanban' ? 'active' : '' }}">Tablero</a>
        <a href="{{ route('opportunities.index', array_merge(request()->except('view', 'page'), ['view' => 'list'])) }}" class="{{ $view === 'list' ? 'active' : '' }}">Lista</a>
    </div>
    <input name="q" value="{{ request('q') }}" placeholder="Buscar…" class="input max-w-[220px]">
    <select name="service" class="input max-w-[230px]" onchange="this.form.submit()">
        <option value="">Todos los servicios</option>
        @foreach (Catalog::SERVICE_TYPES as $k => $l)<option value="{{ $k }}" @selected(request('service') === $k)>{{ $l }}</option>@endforeach
    </select>
    @if ($view === 'list')
        <select name="stage" class="input max-w-[180px]" onchange="this.form.submit()">
            <option value="">Todas las etapas</option>
            @foreach (Catalog::STAGES as $k => $l)<option value="{{ $k }}" @selected(request('stage') === $k)>{{ $l }}</option>@endforeach
        </select>
    @endif
</form>
