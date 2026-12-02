<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Invoice;
use App\Support\Catalog;
use App\Support\Numbering;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $invoices = Invoice::with('client')
            ->when($request->status === 'vencida', fn ($q) => $q->outstanding()->whereDate('due_date', '<', today()))
            ->when($request->status && $request->status !== 'vencida', fn ($q) => $q->where('status', $request->status))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('number', 'like', "%$s%")
                ->orWhere('title', 'like', "%$s%")->orWhereHas('client', fn ($c) => $c->where('name', 'like', "%$s%"))))
            ->orderByRaw("status = 'borrador' desc")->latest('issue_date')->latest('id')
            ->paginate(30)->withQueryString();

        return view('invoices.index', [
            'invoices' => $invoices,
            'outstanding' => Invoice::outstanding()->sum('total'),
            'overdue' => Invoice::outstanding()->whereDate('due_date', '<', today())->sum('total'),
        ]);
    }

    public function create(Request $request)
    {
        $invoice = new Invoice([
            'issue_date' => today(),
            'due_date' => today()->addDays(30),
            'tax_rate' => 21,
            'discount_pct' => 0,
            'withholding_pct' => 0,
            'client_id' => $request->client_id,
        ]);

        return view('invoices.form', $this->formData($invoice, collect()));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $invoice = DB::transaction(function () use ($data, $request) {
            $invoice = Invoice::create($data + ['number' => 'BORRADOR-'.uniqid(), 'status' => 'borrador']);
            $invoice->syncItems($request->input('items', []));

            return $invoice;
        });

        return redirect()->route('invoices.show', $invoice)->with('status', 'Factura guardada en borrador.');
    }

    public function show(Invoice $invoice)
    {
        $invoice->load(['client', 'quote', 'items', 'activities.user']);

        return view('invoices.show', compact('invoice'));
    }

    public function edit(Invoice $invoice)
    {
        abort_unless($invoice->isEditable(), 403, 'Una factura emitida no se puede modificar.');

        return view('invoices.form', $this->formData($invoice, $invoice->items));
    }

    public function update(Request $request, Invoice $invoice)
    {
        abort_unless($invoice->isEditable(), 403, 'Una factura emitida no se puede modificar.');
        $data = $this->validated($request);
        DB::transaction(function () use ($invoice, $data, $request) {
            $invoice->update($data);
            $invoice->syncItems($request->input('items', []));
        });

        return redirect()->route('invoices.show', $invoice)->with('status', 'Factura actualizada.');
    }

    public function destroy(Invoice $invoice)
    {
        abort_unless($invoice->isEditable(), 403, 'Sólo se pueden eliminar borradores. Las facturas emitidas se anulan.');
        $invoice->items()->delete();
        $invoice->delete();

        return redirect()->route('invoices.index')->with('status', 'Borrador eliminado.');
    }

    /** Emite la factura: le asigna número correlativo definitivo. */
    public function issue(Invoice $invoice)
    {
        abort_unless($invoice->isEditable(), 422);
        if ($invoice->items()->count() === 0) {
            return back()->with('error', 'La factura no tiene partidas.');
        }
        $invoice->update([
            'number' => Numbering::next('F', (int) $invoice->issue_date->format('Y')),
            'status' => 'emitida',
        ]);
        $invoice->log("Factura emitida con número {$invoice->number}");

        return back()->with('status', "Factura {$invoice->number} emitida.");
    }

    public function paid(Request $request, Invoice $invoice)
    {
        abort_unless($invoice->status === 'emitida', 422);
        $data = $request->validate(['paid_at' => ['required', 'date']]);
        $invoice->update(['status' => 'cobrada', 'paid_at' => $data['paid_at']]);
        $invoice->log('Cobrada el '.$invoice->paid_at->format('d/m/Y'));

        return back()->with('status', 'Factura marcada como cobrada.');
    }

    public function void(Invoice $invoice)
    {
        abort_unless(in_array($invoice->status, ['emitida', 'cobrada'], true), 422);
        $invoice->update(['status' => 'anulada']);
        $invoice->log('Factura anulada');

        return back()->with('status', 'Factura anulada. Si procede, emite una factura rectificativa.');
    }

    public function pdf(Invoice $invoice)
    {
        $invoice->load(['client', 'items', 'quote']);

        return Pdf::loadView('pdf.invoice', ['doc' => $invoice])
            ->setPaper('a4')
            ->stream("Factura-{$invoice->number}.pdf");
    }

    private function formData(Invoice $invoice, $items): array
    {
        return [
            'invoice' => $invoice,
            'items' => old('items', $items->map->only(['category', 'description', 'quantity', 'unit', 'unit_price'])->values()->all()),
            'clients' => Client::orderBy('name')->get(['id', 'name', 'payment_terms_days']),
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
            'title' => ['required', 'string', 'max:255'],
            'issue_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:issue_date'],
            'client_reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'discount_pct' => ['required', 'numeric', 'min:0', 'max:100'],
            'tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'withholding_pct' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);
    }
}
