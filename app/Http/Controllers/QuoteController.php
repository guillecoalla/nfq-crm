<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\Opportunity;
use App\Models\Production;
use App\Models\Quote;
use App\Support\Catalog;
use App\Support\Numbering;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class QuoteController extends Controller
{
    public function index(Request $request)
    {
        Quote::expireOverdue(); // sin tarea programada: se comprueba al consultar
        $quotes = Quote::with('client')
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('number', 'like', "%$s%")
                ->orWhere('title', 'like', "%$s%")->orWhereHas('client', fn ($c) => $c->where('name', 'like', "%$s%"))))
            ->latest('issue_date')->latest('id')
            ->paginate(30)->withQueryString();

        return view('quotes.index', compact('quotes'));
    }

    public function create(Request $request)
    {
        $quote = new Quote([
            'issue_date' => today(),
            'valid_until' => today()->addDays(config('enfoque.quote_valid_days')),
            'tax_rate' => 21,
            'discount_pct' => 0,
            'service_type' => 'deportiva',
            'conditions' => config('enfoque.quote_conditions'),
            'client_id' => $request->client_id,
        ]);

        if ($request->opportunity_id && $opp = Opportunity::find($request->opportunity_id)) {
            $quote->fill([
                'opportunity_id' => $opp->id,
                'client_id' => $opp->client_id,
                'title' => $opp->title,
                'service_type' => $opp->service_type,
                'event_date' => $opp->event_date,
                'location' => $opp->location,
            ]);
        }

        return view('quotes.form', $this->formData($quote, collect()));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $quote = DB::transaction(function () use ($data, $request) {
            $quote = Quote::create($data + ['number' => Numbering::next('P'), 'status' => 'borrador', 'user_id' => auth()->id()]);
            $quote->syncItems($request->input('items', []));

            return $quote;
        });
        $quote->log('Presupuesto creado');
        if ($quote->opportunity && in_array($quote->opportunity->stage, ['nuevo', 'contactado'], true)) {
            $quote->opportunity->setStage('presupuestado');
        }

        return redirect()->route('quotes.show', $quote)->with('status', "Presupuesto {$quote->number} creado.");
    }

    public function show(Quote $quote)
    {
        $quote->load(['client', 'opportunity', 'items', 'invoices', 'productions', 'activities.user', 'user']);

        return view('quotes.show', compact('quote'));
    }

    public function edit(Quote $quote)
    {
        return view('quotes.form', $this->formData($quote, $quote->items));
    }

    public function update(Request $request, Quote $quote)
    {
        $data = $this->validated($request);
        DB::transaction(function () use ($quote, $data, $request) {
            $quote->update($data);
            $quote->syncItems($request->input('items', []));
        });
        $quote->log('Presupuesto modificado');

        return redirect()->route('quotes.show', $quote)->with('status', 'Presupuesto actualizado.');
    }

    public function destroy(Quote $quote)
    {
        if ($quote->invoices()->exists()) {
            return back()->with('error', 'El presupuesto ya está facturado: no se puede eliminar.');
        }
        $quote->delete();

        return redirect()->route('quotes.index')->with('status', 'Presupuesto eliminado.');
    }

    public function pdf(Quote $quote)
    {
        $quote->load(['client', 'items', 'opportunity.contact']);

        return Pdf::loadView('pdf.quote', ['doc' => $quote])
            ->setPaper('a4')
            ->stream("Presupuesto-{$quote->number}.pdf");
    }

    public function status(Request $request, Quote $quote)
    {
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(Catalog::QUOTE_STATUSES))]]);
        $status = $data['status'];
        $quote->status = $status;
        if ($status === 'enviado') {
            $quote->sent_at ??= now();
        }
        if ($status === 'aceptado') {
            $quote->accepted_at = now();
        }
        $quote->save();
        $quote->log('Estado: '.Catalog::QUOTE_STATUSES[$status]);

        if ($opp = $quote->opportunity) {
            match ($status) {
                'enviado' => $opp->isOpen() && $opp->stage !== 'negociacion' ? $opp->setStage('presupuestado') : null,
                'aceptado' => $opp->setStage('ganado'),
                'rechazado' => $opp->setStage('perdido', 'Presupuesto rechazado'),
                default => null,
            };
        }

        return back()->with('status', 'Presupuesto marcado como '.mb_strtolower(Catalog::QUOTE_STATUSES[$status]).'.');
    }

    public function duplicate(Quote $quote)
    {
        $copy = DB::transaction(function () use ($quote) {
            $copy = $quote->replicate(['number', 'status', 'sent_at', 'accepted_at', 'subtotal', 'total']);
            $copy->fill([
                'number' => Numbering::next('P'),
                'status' => 'borrador',
                'issue_date' => today(),
                'valid_until' => today()->addDays(config('enfoque.quote_valid_days')),
                'title' => $quote->title.' (copia)',
                'user_id' => auth()->id(),
            ])->save();
            $copy->syncItems($quote->items->toArray());

            return $copy;
        });

        return redirect()->route('quotes.edit', $copy)->with('status', "Copia creada: {$copy->number}.");
    }

    /** Crea una factura en borrador con las partidas del presupuesto. */
    public function invoice(Quote $quote)
    {
        $invoice = DB::transaction(function () use ($quote) {
            $invoice = Invoice::create([
                'number' => 'BORRADOR-'.uniqid(),
                'client_id' => $quote->client_id,
                'quote_id' => $quote->id,
                'title' => $quote->title,
                'status' => 'borrador',
                'issue_date' => today(),
                'due_date' => today()->addDays($quote->client->payment_terms_days ?? 30),
                'discount_pct' => $quote->discount_pct,
                'tax_rate' => $quote->tax_rate,
            ]);
            $invoice->syncItems($quote->items->toArray());

            return $invoice;
        });
        $quote->log('Factura en borrador generada');

        return redirect()->route('invoices.edit', $invoice)->with('status', 'Factura creada en borrador. Revísala y emítela.');
    }

    /** Crea la producción en el calendario a partir del presupuesto aceptado. */
    public function production(Quote $quote)
    {
        $start = ($quote->event_date ?? today())->copy()->setTime(9, 0);
        $end = ($quote->event_end_date ?? $quote->event_date ?? today())->copy()->setTime(21, 0);
        $production = Production::create([
            'title' => $quote->title,
            'client_id' => $quote->client_id,
            'quote_id' => $quote->id,
            'opportunity_id' => $quote->opportunity_id,
            'service_type' => $quote->service_type,
            'status' => 'confirmada',
            'starts_at' => $start,
            'ends_at' => $end,
            'location' => $quote->location,
        ]);
        $production->log("Creada desde el presupuesto {$quote->number}");

        return redirect()->route('productions.edit', $production)->with('status', 'Producción creada. Ajusta horarios y asigna equipo.');
    }

    private function formData(Quote $quote, $items): array
    {
        return [
            'quote' => $quote,
            'items' => old('items', $items->map->only(['category', 'description', 'quantity', 'unit', 'unit_price'])->values()->all()),
            'clients' => Client::orderBy('name')->get(['id', 'name']),
            'opportunities' => Opportunity::open()->orderBy('title')->get(['id', 'title', 'client_id']),
        ];
    }

    private function validated(Request $request): array
    {
        $request->validate([
            'items' => ['array'],
            'items.*.category' => ['required', Rule::in(array_keys(Catalog::ITEM_CATEGORIES))],
            'items.*.description' => ['nullable', 'string', 'max:500'],
            'items.*.quantity' => ['nullable', 'numeric', 'min:0'],
            'items.*.unit' => ['required', Rule::in(array_keys(Catalog::UNITS))],
            'items.*.unit_price' => ['nullable', 'numeric'],
        ]);

        return $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'opportunity_id' => ['nullable', 'exists:opportunities,id'],
            'title' => ['required', 'string', 'max:255'],
            'service_type' => ['required', Rule::in(array_keys(Catalog::SERVICE_TYPES))],
            'issue_date' => ['required', 'date'],
            'valid_until' => ['nullable', 'date', 'after_or_equal:issue_date'],
            'event_date' => ['nullable', 'date'],
            'event_end_date' => ['nullable', 'date', 'after_or_equal:event_date'],
            'location' => ['nullable', 'string', 'max:255'],
            'intro' => ['nullable', 'string'],
            'conditions' => ['nullable', 'string'],
            'discount_pct' => ['required', 'numeric', 'min:0', 'max:100'],
            'tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);
    }
}
