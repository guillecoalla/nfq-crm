<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\CrewMember;
use App\Models\Invoice;
use App\Models\Opportunity;
use App\Models\Production;
use App\Models\Quote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CrmTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/clients')->assertRedirect('/login');
    }

    public function test_public_registration_is_disabled(): void
    {
        $this->get('/register')->assertNotFound();
    }

    public function test_only_admins_manage_users(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'comercial']))->get('/users')->assertForbidden();
        $this->actingAs($this->admin())->get('/users')->assertOk();
    }

    public function test_deactivated_users_are_logged_out(): void
    {
        $this->actingAs(User::factory()->create(['active' => false]))->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_quote_totals_are_computed_server_side_and_numbered(): void
    {
        $client = Client::create(['name' => 'Cliente', 'type' => 'empresa']);
        $this->actingAs($this->admin())->post('/quotes', [
            'client_id' => $client->id, 'title' => 'Directo', 'service_type' => 'deportiva',
            'issue_date' => '2026-12-01', 'discount_pct' => 10, 'tax_rate' => 21,
            'items' => [
                ['category' => 'personal', 'description' => 'Cámara', 'quantity' => 3, 'unit' => 'jornada', 'unit_price' => 250],
                ['category' => 'streaming', 'description' => 'Streaming', 'quantity' => 1, 'unit' => 'evento', 'unit_price' => 500],
                ['category' => 'otros', 'description' => '', 'quantity' => 1, 'unit' => 'unidad', 'unit_price' => 999], // vacía: se ignora
            ],
        ])->assertRedirect();

        $q = Quote::first();
        $this->assertSame('P'.now()->year.'-0001', $q->number);
        $this->assertCount(2, $q->items);
        $this->assertEquals(1125.00, (float) $q->subtotal);   // (750 + 500) * 0.9
        $this->assertEquals(1361.25, (float) $q->total);      // + 21 % IVA
    }

    public function test_invoice_number_is_assigned_only_when_issued_and_is_correlative(): void
    {
        $this->actingAs($this->admin());
        $client = Client::create(['name' => 'Cliente', 'type' => 'empresa']);
        $make = function () use ($client) {
            $this->post('/invoices', [
                'client_id' => $client->id, 'title' => 'Servicio', 'issue_date' => now()->format('Y-m-d'),
                'discount_pct' => 0, 'tax_rate' => 21, 'withholding_pct' => 15,
                'items' => [['category' => 'personal', 'description' => 'Jornada', 'quantity' => 1, 'unit' => 'jornada', 'unit_price' => 1000]],
            ]);

            return Invoice::latest('id')->first();
        };

        $a = $make();
        $b = $make();
        $this->assertStringStartsWith('BORRADOR-', $a->number);
        $this->assertEquals(1060.00, (float) $a->total); // 1000 + 210 IVA - 150 IRPF

        $this->post("/invoices/{$b->id}/issue");
        $this->post("/invoices/{$a->id}/issue");
        $y = now()->year;
        $this->assertSame("F{$y}-0001", $b->fresh()->number);
        $this->assertSame("F{$y}-0002", $a->fresh()->number);

        // Emitida: ya no se puede editar ni borrar
        $this->get("/invoices/{$a->id}/edit")->assertForbidden();
        $this->delete("/invoices/{$a->id}")->assertForbidden();
    }

    public function test_accepting_a_quote_wins_the_opportunity(): void
    {
        $this->actingAs($this->admin());
        $client = Client::create(['name' => 'Cliente', 'type' => 'empresa']);
        $opp = Opportunity::create(['title' => 'Op', 'client_id' => $client->id, 'service_type' => 'eng', 'stage' => 'presupuestado']);
        $quote = Quote::create(['number' => 'P-X', 'client_id' => $client->id, 'opportunity_id' => $opp->id, 'title' => 'Q',
            'service_type' => 'eng', 'issue_date' => today(), 'status' => 'enviado']);

        $this->patch("/quotes/{$quote->id}/status", ['status' => 'aceptado']);
        $this->assertSame('ganado', $opp->fresh()->stage);
        $this->assertNotNull($opp->fresh()->closed_at);
    }

    public function test_production_conflicts_are_detected(): void
    {
        $this->actingAs($this->admin());
        $tech = CrewMember::create(['name' => 'Ana', 'speciality' => 'camara']);
        $first = Production::create(['title' => 'A', 'service_type' => 'eng', 'starts_at' => '2027-01-10 10:00', 'ends_at' => '2027-01-10 14:00']);
        $first->crew()->attach($tech->id);

        $this->post('/productions', [
            'title' => 'B', 'service_type' => 'eng', 'status' => 'confirmada',
            'starts_at' => '2027-01-10 13:00', 'ends_at' => '2027-01-10 18:00',
            'crew' => [['id' => $tech->id, 'role' => 'Cám. 1', 'fee' => 200]],
        ])->assertSessionHas('error');

        $this->post('/productions', [
            'title' => 'C', 'service_type' => 'eng', 'status' => 'confirmada',
            'starts_at' => '2027-01-11 10:00', 'ends_at' => '2027-01-11 18:00',
            'crew' => [['id' => $tech->id]],
        ])->assertSessionMissing('error');
    }

    public function test_web_form_creates_a_lead_with_valid_token(): void
    {
        config(['enfoque.leads.token' => 'secreto', 'enfoque.leads.notify' => []]);
        $payload = ['nombre' => 'Elena', 'empresa' => 'Marca', 'email' => 'elena@marca.test',
            'tipo_proyecto' => 'Podcast / Videopodcast', 'mensaje' => 'Queremos un videopodcast'];

        $this->postJson('/api/leads', $payload)->assertUnauthorized();
        $this->postJson('/api/leads', $payload, ['Authorization' => 'Bearer otro'])->assertUnauthorized();
        $this->postJson('/api/leads', $payload, ['Authorization' => 'Bearer secreto'])->assertCreated();

        $o = Opportunity::first();
        $this->assertSame('podcast', $o->service_type);
        $this->assertSame('web', $o->source);
        $this->assertSame('nuevo', $o->stage);
        $this->assertSame('elena@marca.test', $o->lead_email);
    }

    public function test_web_form_links_known_contacts_and_ignores_honeypot(): void
    {
        config(['enfoque.leads.token' => 'secreto', 'enfoque.leads.notify' => []]);
        $client = Client::create(['name' => 'Cliente', 'type' => 'empresa']);
        $client->contacts()->create(['name' => 'Pepe', 'email' => 'pepe@cliente.test']);
        $h = ['Authorization' => 'Bearer secreto'];

        $this->postJson('/api/leads', ['nombre' => 'Bot', 'email' => 'x@y.z', 'mensaje' => 'spam', 'website_url' => 'http://spam'], $h)->assertOk();
        $this->assertSame(0, Opportunity::count());

        $this->postJson('/api/leads', ['nombre' => 'Pepe', 'email' => 'pepe@cliente.test', 'mensaje' => 'Otro directo'], $h)->assertCreated();
        $this->assertSame($client->id, Opportunity::first()->client_id);
    }

    public function test_main_pages_render(): void
    {
        $this->seed(\Database\Seeders\DemoSeeder::class);
        $this->actingAs(User::first());
        foreach (['/dashboard', '/opportunities', '/opportunities?view=list', '/clients', '/clients/1', '/quotes', '/quotes/1',
            '/quotes/create', '/invoices', '/invoices/1', '/productions', '/productions?view=list', '/productions/1',
            '/productions/1/callsheet', '/crew', '/equipment', '/users'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/quotes/1/pdf')->assertOk()->assertHeader('content-type', 'application/pdf');
    }
}
