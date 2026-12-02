<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('comercial')->after('email');
            $table->boolean('active')->default(true)->after('role');
        });

        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('legal_name')->nullable();
            $table->string('type', 30)->default('empresa');
            $table->string('tax_id', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('website')->nullable();
            $table->string('address')->nullable();
            $table->string('postal_code', 10)->nullable();
            $table->string('city')->nullable();
            $table->string('province')->nullable();
            $table->string('country', 2)->default('ES');
            $table->unsignedSmallInteger('payment_terms_days')->default(30);
            $table->string('dir3_code')->nullable(); // Facturación electrónica a administraciones (FACe)
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index('name');
        });

        Schema::create('contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('position')->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 40)->nullable();
            $table->boolean('is_primary')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('opportunities', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('contact_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('service_type', 40);
            $table->string('stage', 20)->default('nuevo');
            $table->string('source', 20)->default('directo');
            $table->decimal('estimated_value', 12, 2)->nullable();
            $table->date('event_date')->nullable();
            $table->string('location')->nullable();
            $table->date('expected_close_date')->nullable();
            $table->text('description')->nullable();
            $table->string('lost_reason')->nullable();
            // Datos del lead cuando aún no es cliente (formulario web)
            $table->string('lead_name')->nullable();
            $table->string('lead_company')->nullable();
            $table->string('lead_email')->nullable();
            $table->string('lead_phone', 40)->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['stage', 'service_type']);
        });

        Schema::create('quotes', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->foreignId('opportunity_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->string('service_type', 40);
            $table->string('status', 20)->default('borrador');
            $table->date('issue_date');
            $table->date('valid_until')->nullable();
            $table->date('event_date')->nullable();
            $table->date('event_end_date')->nullable();
            $table->string('location')->nullable();
            $table->text('intro')->nullable();
            $table->text('conditions')->nullable();
            $table->decimal('discount_pct', 5, 2)->default(0);
            $table->decimal('tax_rate', 5, 2)->default(21);
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->unique();
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->foreignId('quote_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->string('status', 20)->default('borrador');
            $table->date('issue_date');
            $table->date('due_date')->nullable();
            $table->date('paid_at')->nullable();
            $table->string('client_reference')->nullable(); // nº pedido / expediente del cliente
            $table->text('notes')->nullable();
            $table->decimal('discount_pct', 5, 2)->default(0);
            $table->decimal('tax_rate', 5, 2)->default(21);
            $table->decimal('withholding_pct', 5, 2)->default(0); // IRPF
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->timestamps();
        });

        // Partidas compartidas por presupuestos y facturas
        Schema::create('line_items', function (Blueprint $table) {
            $table->id();
            $table->morphs('document');
            $table->unsignedSmallInteger('position')->default(0);
            $table->string('category', 30);
            $table->string('description');
            $table->decimal('quantity', 10, 2)->default(1);
            $table->string('unit', 20)->default('jornada');
            $table->decimal('unit_price', 12, 2)->default(0);
            $table->decimal('amount', 12, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('crew_members', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('speciality', 40);
            $table->boolean('is_freelance')->default(false);
            $table->string('email')->nullable();
            $table->string('phone', 40)->nullable();
            $table->decimal('day_rate', 10, 2)->nullable();
            $table->boolean('active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('equipment', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('category', 30);
            $table->string('serial_number')->nullable();
            $table->string('status', 20)->default('disponible');
            $table->decimal('day_rate', 10, 2)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('productions', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('quote_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('opportunity_id')->nullable()->constrained()->nullOnDelete();
            $table->string('service_type', 40);
            $table->string('status', 20)->default('planificada');
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->dateTime('call_time')->nullable(); // citación del equipo
            $table->string('location')->nullable();
            $table->string('venue_contact')->nullable();
            $table->string('delivery')->nullable(); // señal / plataforma / entrega
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['starts_at', 'ends_at']);
        });

        Schema::create('crew_member_production', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_id')->constrained()->cascadeOnDelete();
            $table->foreignId('crew_member_id')->constrained()->cascadeOnDelete();
            $table->string('role')->nullable();
            $table->decimal('fee', 10, 2)->nullable();
            $table->timestamps();
        });

        Schema::create('equipment_production', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_id')->constrained()->cascadeOnDelete();
            $table->foreignId('equipment_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->timestamps();
        });

        Schema::create('activities', function (Blueprint $table) {
            $table->id();
            $table->morphs('subject');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20)->default('nota');
            $table->text('body');
            $table->timestamps();
        });

        Schema::create('document_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('series', 10);
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('last_number')->default(0);
            $table->unique(['series', 'year']);
        });
    }

    public function down(): void
    {
        foreach (['document_sequences', 'activities', 'equipment_production', 'crew_member_production', 'productions',
            'equipment', 'crew_members', 'line_items', 'invoices', 'quotes', 'opportunities', 'contacts', 'clients'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['role', 'active']));
    }
};
