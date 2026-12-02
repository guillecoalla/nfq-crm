<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\CrewMember;
use App\Models\Equipment;
use App\Models\Production;
use App\Models\Quote;
use App\Support\Catalog;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProductionController extends Controller
{
    public const COLORS = [
        'deportiva' => '#ff5757', 'eng' => '#f59e0b', 'streaming' => '#8c52ff', 'eventos' => '#22c55e',
        'television' => '#3b82f6', 'podcast' => '#ec4899', 'audiovisual' => '#14b8a6', 'tecnicos' => '#94a3b8', 'otro' => '#64748b',
    ];

    /** Calendario mensual. */
    public function index(Request $request)
    {
        if ($request->get('view') === 'list') {
            $productions = Production::with(['client', 'crew'])
                ->when($request->status, fn ($q, $s) => $q->where('status', $s))
                ->when(! $request->past, fn ($q) => $q->where('ends_at', '>=', today()))
                ->orderBy('starts_at', $request->past ? 'desc' : 'asc')
                ->paginate(30)->withQueryString();

            return view('productions.list', compact('productions'));
        }

        $month = $request->month ? Carbon::createFromFormat('Y-m', $request->month)->startOfMonth() : today()->startOfMonth();
        $gridStart = $month->copy()->startOfWeek(Carbon::MONDAY);
        $gridEnd = $month->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);

        $productions = Production::with('client')
            ->where('starts_at', '<=', $gridEnd->copy()->endOfDay())
            ->where('ends_at', '>=', $gridStart)
            ->orderBy('starts_at')->get();

        $days = [];
        for ($d = $gridStart->copy(); $d <= $gridEnd; $d->addDay()) {
            $day = $d->copy();
            $days[] = [
                'date' => $day,
                'inMonth' => $day->month === $month->month,
                'items' => $productions->filter(fn ($p) => $p->starts_at->copy()->startOfDay() <= $day && $p->ends_at >= $day),
            ];
        }

        return view('productions.calendar', ['month' => $month, 'days' => $days, 'colors' => self::COLORS]);
    }

    public function create(Request $request)
    {
        $date = $request->date ? Carbon::parse($request->date) : today()->addDay();
        $production = new Production([
            'status' => 'planificada',
            'service_type' => 'deportiva',
            'starts_at' => $date->copy()->setTime(9, 0),
            'ends_at' => $date->copy()->setTime(21, 0),
            'client_id' => $request->client_id,
        ]);

        return view('productions.form', $this->formData($production));
    }

    public function store(Request $request)
    {
        $production = DB::transaction(function () use ($request) {
            $production = Production::create($this->validated($request));
            $this->syncResources($production, $request);

            return $production;
        });
        $production->log('Producción creada');

        return $this->redirectWithConflicts($production, 'Producción creada.');
    }

    public function show(Production $production)
    {
        $production->load(['client.contacts', 'quote', 'opportunity', 'crew', 'equipment', 'activities.user']);

        return view('productions.show', [
            'production' => $production,
            'conflicts' => $production->status === 'cancelada' ? collect() : $production->conflicts(),
            'crewCost' => $production->crew->sum('pivot.fee'),
        ]);
    }

    public function edit(Production $production)
    {
        $production->load(['crew', 'equipment']);

        return view('productions.form', $this->formData($production));
    }

    public function update(Request $request, Production $production)
    {
        DB::transaction(function () use ($request, $production) {
            $production->update($this->validated($request));
            $this->syncResources($production, $request);
        });
        $production->log('Producción modificada');

        return $this->redirectWithConflicts($production, 'Producción actualizada.');
    }

    public function destroy(Production $production)
    {
        $production->delete();

        return redirect()->route('productions.index')->with('status', 'Producción eliminada.');
    }

    /** Hoja de servicio imprimible para el equipo. */
    public function callsheet(Production $production)
    {
        $production->load(['client.contacts', 'crew', 'equipment']);

        return view('productions.callsheet', compact('production'));
    }

    private function redirectWithConflicts(Production $production, string $message)
    {
        $production->load(['crew', 'equipment']);
        $conflicts = $production->status === 'cancelada' ? collect() : $production->conflicts();
        $redirect = redirect()->route('productions.show', $production)->with('status', $message);

        return $conflicts->isNotEmpty()
            ? $redirect->with('error', 'Atención, hay solapes: '.$conflicts->implode(' · '))
            : $redirect;
    }

    private function syncResources(Production $production, Request $request): void
    {
        $crew = collect($request->input('crew', []))
            ->filter(fn ($row) => ! empty($row['id']))
            ->mapWithKeys(fn ($row) => [(int) $row['id'] => [
                'role' => $row['role'] ?? null,
                'fee' => ($row['fee'] ?? '') === '' ? null : (float) $row['fee'],
            ]]);
        $production->crew()->sync($crew->all());

        $equipment = collect($request->input('equipment', []))
            ->filter(fn ($row) => ! empty($row['id']))
            ->mapWithKeys(fn ($row) => [(int) $row['id'] => ['quantity' => max(1, (int) ($row['quantity'] ?? 1))]]);
        $production->equipment()->sync($equipment->all());
    }

    private function formData(Production $production): array
    {
        return [
            'production' => $production,
            'clients' => Client::orderBy('name')->get(['id', 'name']),
            'quotes' => Quote::whereIn('status', ['enviado', 'aceptado'])->latest()->get(['id', 'number', 'title']),
            'crewMembers' => CrewMember::where('active', true)->orderBy('name')->get(),
            'equipmentList' => Equipment::where('status', '!=', 'baja')->orderBy('category')->orderBy('name')->get(),
            'selectedCrew' => old('crew', $production->exists ? $production->crew->map(fn ($c) => ['id' => $c->id, 'role' => $c->pivot->role, 'fee' => $c->pivot->fee])->values()->all() : []),
            'selectedEquipment' => old('equipment', $production->exists ? $production->equipment->map(fn ($e) => ['id' => $e->id, 'quantity' => $e->pivot->quantity])->values()->all() : []),
        ];
    }

    private function validated(Request $request): array
    {
        $request->validate([
            'crew' => ['array'],
            'crew.*.id' => ['nullable', 'exists:crew_members,id'],
            'crew.*.fee' => ['nullable', 'numeric', 'min:0'],
            'equipment' => ['array'],
            'equipment.*.id' => ['nullable', 'exists:equipment,id'],
            'equipment.*.quantity' => ['nullable', 'integer', 'min:1'],
        ]);

        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'client_id' => ['nullable', 'exists:clients,id'],
            'quote_id' => ['nullable', 'exists:quotes,id'],
            'service_type' => ['required', Rule::in(array_keys(Catalog::SERVICE_TYPES))],
            'status' => ['required', Rule::in(array_keys(Catalog::PRODUCTION_STATUSES))],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'call_time' => ['nullable', 'date'],
            'location' => ['nullable', 'string', 'max:255'],
            'venue_contact' => ['nullable', 'string', 'max:255'],
            'delivery' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ]);
    }
}
