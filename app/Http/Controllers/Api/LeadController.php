<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Contact;
use App\Models\Opportunity;
use App\Models\User;
use App\Notifications\NewLead;
use App\Support\Catalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;

/**
 * Recibe las solicitudes del formulario «Cuéntanos qué quieres producir» de enfoque.media.
 * Autenticación: cabecera «Authorization: Bearer <LEADS_API_TOKEN>» (envío servidor a servidor),
 * que es lo recomendado para no exponer el token en el navegador.
 */
class LeadController extends Controller
{
    /** Mapea las opciones del desplegable de la web a los tipos de servicio del CRM. */
    private const WEB_PROJECT_TYPES = [
        'produccion deportiva' => 'deportiva',
        'cobertura eng' => 'eng',
        'streaming institucional' => 'streaming',
        'evento / feria / convencion' => 'eventos',
        'programa de television' => 'television',
        'podcast / videopodcast' => 'podcast',
        'produccion audiovisual' => 'audiovisual',
        'servicios tecnicos' => 'tecnicos',
        'otro' => 'otro',
    ];

    public function store(Request $request)
    {
        $token = config('enfoque.leads.token');
        abort_if(blank($token) || ! hash_equals($token, (string) $request->bearerToken()), 401, 'Token no válido');

        // Campo trampa anti-spam: si viene relleno, respondemos OK pero no guardamos nada.
        if (filled($request->input('website_url'))) {
            return response()->json(['ok' => true]);
        }

        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'empresa' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'telefono' => ['nullable', 'string', 'max:40'],
            'tipo_proyecto' => ['nullable', 'string', 'max:100'],
            'mensaje' => ['required', 'string', 'max:10000'],
            'fecha' => ['nullable', 'date'],
            'lugar' => ['nullable', 'string', 'max:255'],
        ]);

        $data += ['empresa' => null, 'telefono' => null, 'tipo_proyecto' => null, 'fecha' => null, 'lugar' => null];
        $service = $this->mapServiceType($data['tipo_proyecto']);

        // Si el email ya es de un contacto conocido, vinculamos la oportunidad a su cliente.
        $contact = Contact::where('email', $data['email'])->first();
        $client = $contact?->client;

        $opportunity = Opportunity::create([
            'title' => Catalog::SERVICE_TYPES[$service].' · '.($data['empresa'] ?: $data['nombre']),
            'client_id' => $client?->id,
            'contact_id' => $contact?->id,
            'service_type' => $service,
            'stage' => 'nuevo',
            'source' => 'web',
            'event_date' => $data['fecha'] ?? null,
            'location' => $data['lugar'] ?? null,
            'description' => $data['mensaje'],
            'lead_name' => $data['nombre'],
            'lead_company' => $data['empresa'] ?? null,
            'lead_email' => $data['email'],
            'lead_phone' => $data['telefono'] ?? null,
        ]);
        $opportunity->log('Solicitud recibida desde el formulario de enfoque.media'.($client ? " (cliente existente: {$client->name})" : ''));

        $this->notify($opportunity);

        return response()->json(['ok' => true, 'id' => $opportunity->id], 201);
    }

    private function mapServiceType(?string $value): string
    {
        if (! $value) {
            return 'otro';
        }
        if (isset(Catalog::SERVICE_TYPES[$value])) {
            return $value;
        }
        $key = mb_strtolower(trim(\Illuminate\Support\Str::ascii($value)));

        return self::WEB_PROJECT_TYPES[$key] ?? 'otro';
    }

    private function notify(Opportunity $opportunity): void
    {
        $emails = config('enfoque.leads.notify');
        $recipients = $emails ?: User::where('active', true)->where('role', 'admin')->pluck('email')->all();
        if (! $recipients) {
            return;
        }
        try {
            Notification::route('mail', $recipients)->notify(new NewLead($opportunity));
        } catch (\Throwable $e) {
            report($e); // un fallo de correo no debe perder el lead
        }
    }
}
