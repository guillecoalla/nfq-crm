<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\CrewMember;
use App\Models\Equipment;
use App\Models\Opportunity;
use App\Models\Production;
use App\Models\Quote;
use App\Models\User;
use App\Support\Numbering;
use Illuminate\Database\Seeder;

/** Datos ficticios para probar el CRM en local. No se ejecuta en producción. */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::updateOrCreate(['email' => 'admin@demo.test'], [
            'name' => 'Admin Demo', 'password' => 'password', 'role' => 'admin', 'active' => true,
        ]);
        auth()->login($admin);

        $clients = collect([
            ['Televisión Autonómica Demo', 'television', 'Oviedo'],
            ['Club Deportivo Ejemplo', 'deporte', 'Gijón'],
            ['Ayuntamiento de Villademo', 'institucion', 'Avilés'],
            ['Productora Ficticia S.L.', 'productora', 'Madrid'],
            ['Federación Demo de Baloncesto', 'deporte', 'Oviedo'],
        ])->map(fn ($c, $i) => tap(Client::create([
            'name' => $c[0], 'type' => $c[1], 'city' => $c[2], 'province' => 'Asturias',
            'tax_id' => 'B0000000'.$i, 'email' => 'admin@cliente'.$i.'.test', 'payment_terms_days' => $c[1] === 'institucion' ? 60 : 30,
        ]), fn ($client) => $client->contacts()->create([
            'name' => ['Laura Méndez', 'Javier Suárez', 'Marta Fernández', 'Pablo García', 'Ana Rodríguez'][$i],
            'position' => ['Jefa de producción', 'Director de comunicación', 'Técnica de prensa', 'Productor ejecutivo', 'Responsable de medios'][$i],
            'email' => 'contacto@cliente'.$i.'.test', 'phone' => '600 000 00'.$i, 'is_primary' => true,
        ])));

        $crew = collect([
            ['Carlos Realización', 'realizador', false, 320], ['Sara Cámara', 'camara', false, 220], ['Diego Cámara', 'camara', true, 200],
            ['Lucía Sonido', 'sonido', true, 220], ['Iván Repeticiones', 'repeticiones', true, 250], ['Nora Grafismo', 'grafismo', false, 230],
            ['Hugo Streaming', 'streaming', true, 210],
        ])->map(fn ($c) => CrewMember::create(['name' => $c[0], 'speciality' => $c[1], 'is_freelance' => $c[2], 'day_rate' => $c[3], 'phone' => '611 222 333']));

        $equipment = collect([
            ['Cámara de estudio #1', 'camara'], ['Cámara de estudio #2', 'camara'], ['Cámara ENG #1', 'camara'],
            ['Mezclador de vídeo 2 M/E', 'mesa_video'], ['Servidor de repeticiones 4 canales', 'repeticiones'],
            ['Encoder streaming', 'streaming'], ['Mochila bonding 5G', 'conectividad'], ['Flight-pack 4 cámaras', 'unidad_movil'], ['Intercom 6 puestos', 'intercom'],
        ])->map(fn ($e, $i) => Equipment::create(['name' => $e[0], 'category' => $e[1], 'serial_number' => 'SN-'.(1000 + $i)]));

        $opps = [
            [0, 'Retransmisión liga regional · 6 jornadas', 'deportiva', 'negociacion', 18000, 20],
            [1, 'Rueda de prensa presentación temporada', 'streaming', 'presupuestado', 1800, 9],
            [2, 'Streaming plenos municipales 2027', 'streaming', 'contactado', 9500, 35],
            [3, 'Cobertura ENG festival', 'eng', 'nuevo', 2400, 14],
            [4, 'Final autonómica baloncesto', 'deportiva', 'ganado', 6200, 5],
        ];
        foreach ($opps as [$ci, $title, $service, $stage, $value, $days]) {
            $o = Opportunity::create([
                'title' => $title, 'client_id' => $clients[$ci]->id, 'contact_id' => $clients[$ci]->contacts->first()->id,
                'user_id' => $admin->id, 'service_type' => $service, 'stage' => $stage, 'source' => 'directo',
                'estimated_value' => $value, 'event_date' => today()->addDays($days), 'location' => $clients[$ci]->city,
                'closed_at' => $stage === 'ganado' ? now() : null,
            ]);
            $o->log('Oportunidad creada');
        }
        Opportunity::create([
            'title' => 'Podcast / Videopodcast · Marca Demo', 'service_type' => 'podcast', 'stage' => 'nuevo', 'source' => 'web',
            'lead_name' => 'Elena Prueba', 'lead_company' => 'Marca Demo', 'lead_email' => 'elena@marca.test', 'lead_phone' => '622 000 111',
            'description' => "Queremos grabar un videopodcast mensual con 3 cámaras y sacar clips para redes.\n¿Podéis pasarnos presupuesto?",
        ])->log('Solicitud recibida desde el formulario de enfoque.media');

        // Presupuesto aceptado + producción
        $won = Opportunity::where('stage', 'ganado')->first();
        $quote = Quote::create([
            'number' => Numbering::next('P'), 'client_id' => $won->client_id, 'opportunity_id' => $won->id, 'user_id' => $admin->id,
            'title' => 'Producción multicámara · Final autonómica', 'service_type' => 'deportiva', 'status' => 'aceptado',
            'issue_date' => today()->subDays(10), 'valid_until' => today()->addDays(20), 'event_date' => $won->event_date,
            'location' => 'Pabellón Demo, Oviedo', 'conditions' => config('enfoque.quote_conditions'), 'tax_rate' => 21, 'discount_pct' => 5,
            'intro' => "Producción y realización multicámara del partido con 4 cámaras, repeticiones, marcador en directo y emisión en streaming.",
            'sent_at' => now()->subDays(9), 'accepted_at' => now()->subDays(3),
        ]);
        $quote->syncItems([
            ['category' => 'personal', 'description' => 'Realizador/a', 'quantity' => 1, 'unit' => 'jornada', 'unit_price' => 380],
            ['category' => 'personal', 'description' => 'Operador/a de cámara', 'quantity' => 4, 'unit' => 'jornada', 'unit_price' => 260],
            ['category' => 'personal', 'description' => 'Técnico/a de sonido', 'quantity' => 1, 'unit' => 'jornada', 'unit_price' => 260],
            ['category' => 'unidad_movil', 'description' => 'Flight-pack 4 cámaras con control de realización', 'quantity' => 1, 'unit' => 'jornada', 'unit_price' => 1900],
            ['category' => 'grafismo', 'description' => 'Sistema de repeticiones con operador', 'quantity' => 1, 'unit' => 'jornada', 'unit_price' => 650],
            ['category' => 'grafismo', 'description' => 'Marcador y rótulos en directo', 'quantity' => 1, 'unit' => 'evento', 'unit_price' => 420],
            ['category' => 'streaming', 'description' => 'Emisión streaming YouTube + web', 'quantity' => 1, 'unit' => 'evento', 'unit_price' => 350],
            ['category' => 'desplazamiento', 'description' => 'Kilometraje', 'quantity' => 120, 'unit' => 'km', 'unit_price' => 0.35],
        ]);
        $prod = Production::create([
            'title' => 'Final autonómica baloncesto', 'client_id' => $won->client_id, 'quote_id' => $quote->id, 'opportunity_id' => $won->id,
            'service_type' => 'deportiva', 'status' => 'confirmada', 'starts_at' => $won->event_date->copy()->setTime(16, 0),
            'ends_at' => $won->event_date->copy()->setTime(22, 0), 'call_time' => $won->event_date->copy()->setTime(13, 30),
            'location' => 'Pabellón Demo, Oviedo', 'delivery' => 'Streaming YouTube + señal limpia a cliente por SRT',
            'venue_contact' => 'Responsable de instalación · 600 111 222',
        ]);
        $prod->crew()->sync([$crew[0]->id => ['role' => 'Realizador', 'fee' => 320], $crew[1]->id => ['role' => 'Cám. 1', 'fee' => 220],
            $crew[2]->id => ['role' => 'Cám. 2', 'fee' => 200], $crew[4]->id => ['role' => 'Repeticiones', 'fee' => 250]]);
        $prod->equipment()->sync([$equipment[7]->id => ['quantity' => 1], $equipment[4]->id => ['quantity' => 1], $equipment[5]->id => ['quantity' => 1]]);

        // Otras producciones del mes (una con solape de técnico para ver el aviso)
        foreach ([[2, 'Pleno municipal ordinario', 'streaming', 'confirmada', 2], [0, 'Magazine deportivo · grabación', 'television', 'planificada', 7],
                  [1, 'Rueda de prensa fichaje', 'streaming', 'confirmada', 12], [4, 'Jornada liga regional', 'deportiva', 'planificada', 5]] as [$ci, $t, $s, $st, $d]) {
            $p = Production::create([
                'title' => $t, 'client_id' => $clients[$ci]->id, 'service_type' => $s, 'status' => $st,
                'starts_at' => today()->addDays($d)->setTime(10, 0), 'ends_at' => today()->addDays($d)->setTime(14, 0), 'location' => $clients[$ci]->city,
            ]);
            $p->crew()->sync([$crew[6]->id => ['role' => 'Streaming', 'fee' => 210]]);
        }
        Production::where('title', 'Jornada liga regional')->first()->update(['starts_at' => $prod->starts_at->copy()->subHours(2), 'ends_at' => $prod->starts_at->copy()->addHours(2)]);
        Production::where('title', 'Jornada liga regional')->first()->crew()->attach($crew[1]->id, ['role' => 'Cám. 1']);

        // Presupuesto enviado
        $q2 = Quote::create([
            'number' => Numbering::next('P'), 'client_id' => $clients[1]->id, 'opportunity_id' => Opportunity::where('stage', 'presupuestado')->value('id'),
            'user_id' => $admin->id, 'title' => 'Streaming rueda de prensa', 'service_type' => 'streaming', 'status' => 'enviado',
            'issue_date' => today()->subDays(4), 'valid_until' => today()->addDays(26), 'tax_rate' => 21, 'discount_pct' => 0, 'sent_at' => now()->subDays(4),
        ]);
        $q2->syncItems([
            ['category' => 'personal', 'description' => 'Operador/a de cámara', 'quantity' => 2, 'unit' => 'media_jornada', 'unit_price' => 150],
            ['category' => 'streaming', 'description' => 'Emisión streaming multiplataforma', 'quantity' => 1, 'unit' => 'evento', 'unit_price' => 450],
        ]);

        // Facturas: una cobrada, una emitida vencida, un borrador
        foreach ([['cobrada', -60], ['emitida', -45], ['borrador', 0]] as [$status, $d]) {
            $inv = \App\Models\Invoice::create([
                'number' => $status === 'borrador' ? 'BORRADOR-'.uniqid() : Numbering::next('F'),
                'client_id' => $clients[$status === 'cobrada' ? 0 : 2]->id, 'title' => $status === 'cobrada' ? 'Producción jornada 10' : 'Streaming pleno municipal',
                'status' => $status, 'issue_date' => today()->addDays($d), 'due_date' => today()->addDays($d + 30),
                'paid_at' => $status === 'cobrada' ? today()->addDays($d + 25) : null, 'tax_rate' => 21, 'discount_pct' => 0, 'withholding_pct' => 0,
            ]);
            $inv->syncItems([['category' => 'streaming', 'description' => 'Servicio de producción y emisión', 'quantity' => 1, 'unit' => 'servicio', 'unit_price' => $status === 'cobrada' ? 4800 : 1250]]);
        }
    }
}
