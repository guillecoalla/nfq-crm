<?php

namespace App\Http\Controllers;

use App\Models\CrewMember;
use App\Support\Catalog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CrewMemberController extends Controller
{
    public function index()
    {
        $crew = CrewMember::withCount(['productions as upcoming_count' => fn ($q) => $q->where('ends_at', '>=', now())->where('status', '!=', 'cancelada')])
            ->orderByDesc('active')->orderBy('name')->get();

        return view('crew.index', compact('crew'));
    }

    public function create()
    {
        return view('crew.form', ['member' => new CrewMember(['active' => true, 'speciality' => 'camara'])]);
    }

    public function store(Request $request)
    {
        CrewMember::create($this->validated($request));

        return redirect()->route('crew.index')->with('status', 'Técnico añadido.');
    }

    public function show(CrewMember $crew)
    {
        $crew->load(['productions' => fn ($q) => $q->with('client')->orderByDesc('starts_at')->limit(50)]);

        return view('crew.show', ['member' => $crew]);
    }

    public function edit(CrewMember $crew)
    {
        return view('crew.form', ['member' => $crew]);
    }

    public function update(Request $request, CrewMember $crew)
    {
        $crew->update($this->validated($request));

        return redirect()->route('crew.show', $crew)->with('status', 'Ficha actualizada.');
    }

    public function destroy(CrewMember $crew)
    {
        $crew->delete();

        return redirect()->route('crew.index')->with('status', 'Técnico eliminado.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'speciality' => ['required', Rule::in(array_keys(Catalog::CREW_SPECIALITIES))],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'day_rate' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ]) + ['is_freelance' => $request->boolean('is_freelance'), 'active' => $request->boolean('active')];
    }
}
