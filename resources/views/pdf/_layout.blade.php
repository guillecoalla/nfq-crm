@php
    use App\Support\Catalog;
    $co = config('enfoque.company');
    $client = $doc->client;
    $isInvoice = $doc instanceof \App\Models\Invoice;
    $fmtQty = fn ($q) => rtrim(rtrim(number_format($q, 2, ',', '.'), '0'), ',');
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<style>
    @page { margin: 36px 0 56px 0; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 9pt; color: #1a1a1f; margin: 0; }
    .band { background: #050505; color: #fff; padding: 22px 40px; margin-top: -36px; }
    .band table { width: 100%; }
    .grad { height: 4px; background: #ff5757; }
    .grad span { display: block; height: 4px; width: 50%; margin-left: 50%; background: #8c52ff; }
    .doc-type { font-size: 8pt; letter-spacing: 3px; text-transform: uppercase; color: #a7a7ae; text-align: right; }
    .doc-num { font-size: 15pt; font-weight: bold; text-align: right; }
    .wrap { padding: 26px 40px 20px; }
    .cols { width: 100%; margin-bottom: 18px; }
    .cols td { vertical-align: top; width: 50%; }
    .lbl { font-size: 7pt; text-transform: uppercase; letter-spacing: 1.5px; color: #8c52ff; font-weight: bold; margin-bottom: 4px; }
    .muted { color: #6b6b75; }
    h1 { font-size: 14pt; margin: 0 0 6px; }
    .meta { width: 100%; border-collapse: collapse; margin: 10px 0 18px; }
    .meta td { padding: 6px 8px; background: #f4f4f6; border-right: 2px solid #fff; font-size: 8pt; }
    .meta b { display: block; font-size: 6.5pt; text-transform: uppercase; letter-spacing: 1px; color: #6b6b75; font-weight: normal; }
    .items { width: 100%; border-collapse: collapse; }
    .items th { text-align: left; font-size: 7pt; text-transform: uppercase; letter-spacing: 1px; color: #6b6b75; border-bottom: 1.5px solid #1a1a1f; padding: 6px 4px; }
    .items td { padding: 6px 4px; border-bottom: 0.5px solid #e2e2e6; }
    .items .cat td { font-size: 7pt; text-transform: uppercase; letter-spacing: 1.5px; color: #ff5757; font-weight: bold; border-bottom: none; padding-top: 12px; }
    .r { text-align: right; }
    .totals { page-break-inside: avoid; width: 45%; margin-left: 55%; margin-top: 14px; border-collapse: collapse; }
    .totals td { padding: 4px; }
    .totals .grand td { font-size: 13pt; font-weight: bold; border-top: 1.5px solid #1a1a1f; padding-top: 8px; }
    .box { page-break-inside: avoid; margin-top: 22px; padding: 12px 14px; background: #f4f4f6; font-size: 8pt; line-height: 1.5; }
    .intro { line-height: 1.55; margin-bottom: 16px; }
    .foot { position: fixed; bottom: -56px; left: 0; right: 0; padding: 14px 40px; font-size: 7pt; color: #6b6b75; border-top: 0.5px solid #e2e2e6; }
</style>
</head>
<body>
<div class="band">
    <table><tr>
        <td><img src="{{ public_path('img/logo-white.png') }}" style="height: 30px;"></td>
        <td>
            <div class="doc-type">{{ $isInvoice ? 'Factura' : 'Presupuesto' }}</div>
            <div class="doc-num">{{ $isInvoice && $doc->status === 'borrador' ? 'BORRADOR' : $doc->number }}</div>
        </td>
    </tr></table>
</div>
<div class="grad"><span></span></div>

<div class="wrap">
    <table class="cols"><tr>
        <td>
            <div class="lbl">De</div>
            <strong>{{ $co['legal_name'] }}</strong><br>
            @if ($co['tax_id'])NIF: {{ $co['tax_id'] }}<br>@endif
            @if ($co['address']){{ $co['address'] }}<br>@endif
            {{ $co['city'] }}<br>
            <span class="muted">{{ $co['email'] }}@if ($co['phone']) · {{ $co['phone'] }}@endif</span>
        </td>
        <td>
            <div class="lbl">{{ $isInvoice ? 'Facturar a' : 'Para' }}</div>
            <strong>{{ $client->legal_name ?: $client->name }}</strong><br>
            @if ($client->tax_id)NIF: {{ $client->tax_id }}<br>@endif
            @if ($client->fullAddress()){{ $client->fullAddress() }}<br>@endif
            @if (! $isInvoice && $doc->opportunity?->contact)<span class="muted">At.: {{ $doc->opportunity->contact->name }}</span><br>@endif
            @if ($isInvoice && $client->dir3_code)<span class="muted">DIR3: {{ $client->dir3_code }}</span>@endif
        </td>
    </tr></table>

    <h1>{{ $doc->title }}</h1>
    <table class="meta"><tr>
        <td><b>Fecha</b>{{ $doc->issue_date->format('d/m/Y') }}</td>
        @if ($isInvoice)
            <td><b>Vencimiento</b>{{ $doc->due_date?->format('d/m/Y') ?? '—' }}</td>
            @if ($doc->client_reference)<td><b>Su referencia</b>{{ $doc->client_reference }}</td>@endif
            @if ($doc->quote)<td><b>Presupuesto</b>{{ $doc->quote->number }}</td>@endif
        @else
            <td><b>Válido hasta</b>{{ $doc->valid_until?->format('d/m/Y') ?? '—' }}</td>
            <td><b>Servicio</b>{{ Catalog::label(Catalog::SERVICE_TYPES, $doc->service_type) }}</td>
            @if ($doc->event_date)<td><b>Fecha del evento</b>{{ $doc->event_date->format('d/m/Y') }}@if ($doc->event_end_date && ! $doc->event_end_date->eq($doc->event_date)) – {{ $doc->event_end_date->format('d/m/Y') }}@endif</td>@endif
            @if ($doc->location)<td><b>Lugar</b>{{ $doc->location }}</td>@endif
        @endif
    </tr></table>

    @if (! $isInvoice && $doc->intro)<div class="intro">{!! nl2br(e($doc->intro)) !!}</div>@endif

    <table class="items">
        <thead><tr><th>Concepto</th><th class="r" style="width: 90px">Cantidad</th><th class="r" style="width: 80px">Precio</th><th class="r" style="width: 85px">Importe</th></tr></thead>
        <tbody>
        @foreach ($doc->items->groupBy('category') as $cat => $rows)
            @unless ($isInvoice)<tr class="cat"><td colspan="4">{{ Catalog::label(Catalog::ITEM_CATEGORIES, $cat) }}</td></tr>@endunless
            @foreach ($rows as $it)
                <tr>
                    <td>{{ $it->description }}</td>
                    <td class="r">{{ $fmtQty($it->quantity) }} {{ Catalog::label(Catalog::UNITS, $it->unit) }}</td>
                    <td class="r">{{ money($it->unit_price) }}</td>
                    <td class="r">{{ money($it->amount) }}</td>
                </tr>
            @endforeach
        @endforeach
        </tbody>
    </table>

    <table class="totals">
        @if ($doc->discount_pct > 0)
            <tr><td>Suma</td><td class="r">{{ money($doc->grossAmount()) }}</td></tr>
            <tr><td>Descuento {{ (float) $doc->discount_pct }}%</td><td class="r">−{{ money($doc->discountAmount()) }}</td></tr>
        @endif
        <tr><td>Base imponible</td><td class="r">{{ money($doc->subtotal) }}</td></tr>
        <tr><td>IVA {{ (float) $doc->tax_rate }}%</td><td class="r">{{ money($doc->taxAmount()) }}</td></tr>
        @if (($doc->withholding_pct ?? 0) > 0)
            <tr><td>Retención IRPF {{ (float) $doc->withholding_pct }}%</td><td class="r">−{{ money($doc->withholdingAmount()) }}</td></tr>
        @endif
        <tr class="grand"><td>Total</td><td class="r">{{ money($doc->total) }}</td></tr>
    </table>

    @if ($isInvoice && ($co['iban'] || $doc->notes))
        <div class="box">
            @if ($co['iban'])<strong>Forma de pago:</strong> transferencia bancaria a {{ $co['iban'] }}<br>@endif
            @if ($doc->notes){!! nl2br(e($doc->notes)) !!}@endif
        </div>
    @elseif (! $isInvoice && $doc->conditions)
        <div class="box"><div class="lbl">Condiciones</div>{!! nl2br(e($doc->conditions)) !!}</div>
    @endif
</div>

<div class="foot">{{ $co['legal_name'] }}@if ($co['tax_id']) · NIF {{ $co['tax_id'] }}@endif · {{ $co['web'] }} · {{ $co['email'] }}</div>
</body>
</html>
