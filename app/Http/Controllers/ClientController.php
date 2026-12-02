<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Support\Catalog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ClientController extends Controller
{
    public function index(Request $request)
    {
        $clients = Client::query()
            ->withCount(['opportunities as open_opportunities_count' => fn ($q) => $q->open()])
            ->withSum(['invoices as billed' => fn ($q) => $q->whereIn('status', ['emitida', 'cobrada'])], 'subtotal')
            ->with('primaryContact')
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%$s%")
                ->orWhere('legal_name', 'like', "%$s%")->orWhere('tax_id', 'like', "%$s%")
                ->orWhere('city', 'like', "%$s%")))
            ->when($request->type, fn ($q, $t) => $q->where('type', $t))
            ->orderBy('name')
            ->paginate(25)->withQueryString();

        return view('clients.index', compact('clients'));
    }

    public function create()
    {
        return view('clients.form', ['client' => new Client(['type' => 'empresa', 'payment_terms_days' => 30, 'country' => 'ES'])]);
    }

    public function store(Request $request)
    {
        $client = Client::create($this->validated($request));
        if ($request->filled('contact_name')) {
            $client->contacts()->create([
                'name' => $request->contact_name,
                'email' => $request->contact_email,
                'phone' => $request->contact_phone,
                'position' => $request->contact_position,
                'is_primary' => true,
            ]);
        }

        return redirect()->route('clients.show', $client)->with('status', 'Cliente creado.');
    }

    public function show(Client $client)
    {
        $client->load(['contacts', 'opportunities.user', 'quotes', 'invoices', 'productions', 'activities.user']);

        return view('clients.show', [
            'client' => $client,
            'billed' => $client->invoices->whereIn('status', ['emitida', 'cobrada'])->sum('subtotal'),
            'outstanding' => $client->invoices->where('status', 'emitida')->sum('total'),
        ]);
    }

    public function edit(Client $client)
    {
        return view('clients.form', compact('client'));
    }

    public function update(Request $request, Client $client)
    {
        $client->update($this->validated($request));

        return redirect()->route('clients.show', $client)->with('status', 'Cliente actualizado.');
    }

    public function destroy(Client $client)
    {
        if ($client->invoices()->exists() || $client->quotes()->exists()) {
            return back()->with('error', 'Este cliente tiene presupuestos o facturas: no se puede eliminar.');
        }
        $client->delete();

        return redirect()->route('clients.index')->with('status', 'Cliente eliminado.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'legal_name' => ['nullable', 'string', 'max:255'],
            'type' => ['required', Rule::in(array_keys(Catalog::CLIENT_TYPES))],
            'tax_id' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'website' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'postal_code' => ['nullable', 'string', 'max:10'],
            'city' => ['nullable', 'string', 'max:255'],
            'province' => ['nullable', 'string', 'max:255'],
            'country' => ['nullable', 'string', 'size:2'],
            'payment_terms_days' => ['required', 'integer', 'min:0', 'max:365'],
            'dir3_code' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ]);
    }
}
