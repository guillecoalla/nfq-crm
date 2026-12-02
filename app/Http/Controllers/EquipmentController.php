<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Support\Catalog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EquipmentController extends Controller
{
    public function index(Request $request)
    {
        $equipment = Equipment::query()
            ->with(['productions' => fn ($q) => $q->where('status', '!=', 'cancelada')
                ->where('ends_at', '>=', now())->orderBy('starts_at')])
            ->when($request->category, fn ($q, $c) => $q->where('category', $c))
            ->orderBy('category')->orderBy('name')->get();

        return view('equipment.index', compact('equipment'));
    }

    public function create()
    {
        return view('equipment.form', ['item' => new Equipment(['status' => 'disponible', 'category' => 'camara'])]);
    }

    public function store(Request $request)
    {
        Equipment::create($this->validated($request));

        return redirect()->route('equipment.index')->with('status', 'Material añadido.');
    }

    public function edit(Equipment $equipment)
    {
        return view('equipment.form', ['item' => $equipment]);
    }

    public function update(Request $request, Equipment $equipment)
    {
        $equipment->update($this->validated($request));

        return redirect()->route('equipment.index')->with('status', 'Material actualizado.');
    }

    public function destroy(Equipment $equipment)
    {
        $equipment->delete();

        return redirect()->route('equipment.index')->with('status', 'Material eliminado.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::in(array_keys(Catalog::EQUIPMENT_CATEGORIES))],
            'serial_number' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(array_keys(Catalog::EQUIPMENT_STATUSES))],
            'day_rate' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ]);
    }
}
