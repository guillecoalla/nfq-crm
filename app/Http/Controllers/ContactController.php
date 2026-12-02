<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Contact;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function store(Request $request, Client $client)
    {
        $data = $this->validated($request);
        if ($data['is_primary']) {
            $client->contacts()->update(['is_primary' => false]);
        }
        $client->contacts()->create($data);

        return back()->with('status', 'Contacto añadido.');
    }

    public function update(Request $request, Contact $contact)
    {
        $data = $this->validated($request);
        if ($data['is_primary']) {
            $contact->client->contacts()->whereKeyNot($contact->id)->update(['is_primary' => false]);
        }
        $contact->update($data);

        return back()->with('status', 'Contacto actualizado.');
    }

    public function destroy(Contact $contact)
    {
        $contact->delete();

        return back()->with('status', 'Contacto eliminado.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'position' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'notes' => ['nullable', 'string'],
        ]) + ['is_primary' => $request->boolean('is_primary')];
    }
}
