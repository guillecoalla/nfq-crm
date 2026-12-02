@php use App\Support\Catalog; $p = $production; $contact = $p->client?->contacts->first(); @endphp
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Hoja de servicio · {{ $p->title }}</title>
<style>
    body { font-family: Inter, -apple-system, 'Segoe UI', Arial, sans-serif; color: #111; max-width: 820px; margin: 24px auto; padding: 0 20px; font-size: 14px; }
    header { display: flex; justify-content: space-between; align-items: center; background: #050505; color: #fff; padding: 16px 20px; border-bottom: 4px solid #ff5757; }
    header img { height: 26px; }
    h1 { font-size: 22px; margin: 20px 0 4px; }
    .sub { color: #666; margin-bottom: 18px; }
    .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 10px; margin-bottom: 18px; }
    .grid div { background: #f4f4f6; padding: 10px 12px; }
    .grid b { display: block; font-size: 10px; text-transform: uppercase; letter-spacing: 1px; color: #8c52ff; margin-bottom: 3px; }
    .call { font-size: 20px; font-weight: 700; color: #ff5757; }
    table { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
    th { text-align: left; font-size: 10px; text-transform: uppercase; letter-spacing: 1px; color: #666; border-bottom: 2px solid #111; padding: 6px 4px; }
    td { padding: 7px 4px; border-bottom: 1px solid #e3e3e8; }
    h2 { font-size: 12px; text-transform: uppercase; letter-spacing: 2px; margin: 22px 0 6px; }
    .notes { white-space: pre-line; background: #f4f4f6; padding: 12px; }
    .print { position: fixed; top: 12px; right: 12px; padding: 8px 14px; background: #ff5757; color: #fff; border: 0; border-radius: 6px; cursor: pointer; }
    @media print { .print { display: none; } body { margin: 0; } header { -webkit-print-color-adjust: exact; print-color-adjust: exact; } .grid div, .notes { -webkit-print-color-adjust: exact; print-color-adjust: exact; } }
</style>
</head>
<body>
<button class="print" onclick="window.print()">Imprimir / PDF</button>
<header><img src="{{ asset('img/logo-white.png') }}" alt="Enfoque Visual"><span style="letter-spacing:3px;font-size:11px;text-transform:uppercase">Hoja de servicio</span></header>
<h1>{{ $p->title }}</h1>
<div class="sub">{{ Catalog::label(Catalog::SERVICE_TYPES, $p->service_type) }}@if ($p->client) · {{ $p->client->name }}@endif · {{ Catalog::PRODUCTION_STATUSES[$p->status] }}</div>

<div class="grid">
    <div><b>Fecha</b>{{ ucfirst($p->starts_at->translatedFormat('l j \d\e F Y')) }}</div>
    <div><b>Citación</b><span class="call">{{ $p->call_time?->format('H:i') ?? '—' }}</span>@if ($p->call_time && ! $p->call_time->isSameDay($p->starts_at)) <small>({{ $p->call_time->format('d/m') }})</small>@endif</div>
    <div><b>Horario</b>{{ $p->starts_at->format('H:i') }} – {{ $p->ends_at->format($p->ends_at->isSameDay($p->starts_at) ? 'H:i' : 'd/m H:i') }}</div>
    <div><b>Lugar</b>{{ $p->location ?: '—' }}</div>
    <div><b>Contacto en recinto</b>{{ $p->venue_contact ?: '—' }}</div>
    <div><b>Contacto cliente</b>{{ $contact ? $contact->name.($contact->phone ? ' · '.$contact->phone : '') : '—' }}</div>
    <div><b>Entrega / señal</b>{{ $p->delivery ?: '—' }}</div>
</div>

<h2>Equipo</h2>
<table>
    <thead><tr><th>Nombre</th><th>Función</th><th>Teléfono</th></tr></thead>
    <tbody>
    @forelse ($p->crew as $c)
        <tr><td>{{ $c->name }}</td><td>{{ $c->pivot->role ?: Catalog::label(Catalog::CREW_SPECIALITIES, $c->speciality) }}</td><td>{{ $c->phone }}</td></tr>
    @empty
        <tr><td colspan="3">Sin asignar</td></tr>
    @endforelse
    </tbody>
</table>

@if ($p->equipment->isNotEmpty())
<h2>Material</h2>
<table>
    <thead><tr><th>Material</th><th>Categoría</th><th>Nº serie</th><th>Uds.</th></tr></thead>
    <tbody>
    @foreach ($p->equipment as $e)
        <tr><td>{{ $e->name }}</td><td>{{ Catalog::label(Catalog::EQUIPMENT_CATEGORIES, $e->category) }}</td><td>{{ $e->serial_number }}</td><td>{{ $e->pivot->quantity }}</td></tr>
    @endforeach
    </tbody>
</table>
@endif

@if ($p->notes)<h2>Notas</h2><div class="notes">{{ $p->notes }}</div>@endif
</body>
</html>
