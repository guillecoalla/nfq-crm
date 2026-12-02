<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Opportunity;
use App\Models\User;
use App\Support\Catalog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OpportunityController extends Controller
{
    public function index(Request $request)
    {
        $query = Opportunity::with(['client', 'user'])
            ->when($request->service, fn ($q, $s) => $q->where('service_type', $s))
            ->when($request->user, fn ($q, $u) => $q->where('user_id', $u))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('title', 'like', "%$s%")
                ->orWhere('lead_company', 'like', "%$s%")->orWhere('lead_name', 'like', "%$s%")
                ->orWhereHas('client', fn ($c) => $c->where('name', 'like', "%$s%"))));

        $view = $request->get('view', 'kanban');
        if ($view === 'list') {
            $opportunities = $query->when($request->stage, fn ($q, $s) => $q->where('stage', $s))
                ->latest()->paginate(30)->withQueryString();

            return view('opportunities.list', compact('opportunities'));
        }

        // Kanban: abiertas + cerradas de los últimos 30 días
        $opportunities = $query->where(fn ($q) => $q->open()->orWhere('closed_at', '>=', now()->subDays(30)))
            ->orderByRaw('event_date is null, event_date')->get()->groupBy('stage');

        return view('opportunities.kanban', [
            'columns' => $opportunities,
            'users' => User::where('active', true)->orderBy('name')->get(),
        ]);
    }

    public function create(Request $request)
    {
        $opportunity = new Opportunity([
            'client_id' => $request->client_id,
            'stage' => 'nuevo',
            'source' => 'directo',
            'service_type' => 'deportiva',
            'user_id' => auth()->id(),
        ]);

        return view('opportunities.form', $this->formData($opportunity));
    }

    public function store(Request $request)
    {
        $opportunity = Opportunity::create($this->validated($request));
        $opportunity->log('Oportunidad creada');

        return redirect()->route('opportunities.show', $opportunity)->with('status', 'Oportunidad creada.');
    }

    public function show(Opportunity $opportunity)
    {
        $opportunity->load(['client.contacts', 'contact', 'user', 'quotes', 'productions', 'activities.user']);

        return view('opportunities.show', compact('opportunity'));
    }

    public function edit(Opportunity $opportunity)
    {
        return view('opportunities.form', $this->formData($opportunity));
    }

    public function update(Request $request, Opportunity $opportunity)
    {
        $data = $this->validated($request);
        $stage = $data['stage'];
        unset($data['stage']);
        $opportunity->update($data);
        $opportunity->setStage($stage, $data['lost_reason'] ?? null);

        return redirect()->route('opportunities.show', $opportunity)->with('status', 'Oportunidad actualizada.');
    }

    public function destroy(Opportunity $opportunity)
    {
        $opportunity->delete();

        return redirect()->route('opportunities.index')->with('status', 'Oportunidad eliminada.');
    }

    /** Cambio de etapa desde el kanban (arrastrar) o botones rápidos. */
    public function stage(Request $request, Opportunity $opportunity)
    {
        $data = $request->validate([
            'stage' => ['required', Rule::in(array_keys(Catalog::STAGES))],
            'lost_reason' => ['nullable', 'string', 'max:255'],
        ]);
        $opportunity->setStage($data['stage'], $data['lost_reason'] ?? null);

        return $request->wantsJson() ? response()->json(['ok' => true]) : back()->with('status', 'Etapa actualizada.');
    }

    /** Convierte un lead del formulario web en cliente real. */
    public function convert(Opportunity $opportunity)
    {
        abort_if($opportunity->client_id, 422, 'La oportunidad ya tiene cliente.');

        $client = Client::create([
            'name' => $opportunity->lead_company ?: $opportunity->lead_name,
            'type' => 'empresa',
            'email' => $opportunity->lead_email,
            'phone' => $opportunity->lead_phone,
        ]);
        $contact = $client->contacts()->create([
            'name' => $opportunity->lead_name ?: $client->name,
            'email' => $opportunity->lead_email,
            'phone' => $opportunity->lead_phone,
            'is_primary' => true,
        ]);
        $opportunity->update(['client_id' => $client->id, 'contact_id' => $contact->id]);
        $opportunity->log("Lead convertido en cliente: {$client->name}");

        return redirect()->route('clients.edit', $client)->with('status', 'Cliente creado a partir del lead. Completa sus datos fiscales.');
    }

    private function formData(Opportunity $opportunity): array
    {
        return [
            'opportunity' => $opportunity,
            'clients' => Client::orderBy('name')->with('contacts')->get(),
            'users' => User::where('active', true)->orderBy('name')->get(),
        ];
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'client_id' => ['nullable', 'exists:clients,id'],
            'contact_id' => ['nullable', 'exists:contacts,id'],
            'user_id' => ['nullable', 'exists:users,id'],
            'service_type' => ['required', Rule::in(array_keys(Catalog::SERVICE_TYPES))],
            'stage' => ['required', Rule::in(array_keys(Catalog::STAGES))],
            'source' => ['required', Rule::in(array_keys(Catalog::SOURCES))],
            'estimated_value' => ['nullable', 'numeric', 'min:0'],
            'event_date' => ['nullable', 'date'],
            'location' => ['nullable', 'string', 'max:255'],
            'expected_close_date' => ['nullable', 'date'],
            'description' => ['nullable', 'string'],
            'lost_reason' => ['nullable', 'string', 'max:255'],
            'lead_name' => ['nullable', 'string', 'max:255'],
            'lead_company' => ['nullable', 'string', 'max:255'],
            'lead_email' => ['nullable', 'email', 'max:255'],
            'lead_phone' => ['nullable', 'string', 'max:40'],
        ]);
    }
}
