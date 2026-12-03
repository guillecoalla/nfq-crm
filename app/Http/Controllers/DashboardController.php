<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Opportunity;
use App\Models\Production;
use App\Models\Quote;
use App\Support\Catalog;

class DashboardController extends Controller
{
    public function __invoke()
    {
        Quote::expireOverdue(); // sin tarea programada: se comprueba al consultar
        $pipeline = Opportunity::open()
            ->selectRaw('stage, count(*) as n, coalesce(sum(estimated_value),0) as value')
            ->groupBy('stage')->get()->keyBy('stage');

        $yearStart = now()->startOfYear();

        return view('dashboard', [
            'pipeline' => $pipeline,
            'pipelineTotal' => $pipeline->sum('value'),
            'newLeads' => Opportunity::where('stage', 'nuevo')->with('client')->latest()->take(6)->get(),
            'upcoming' => Production::with('client', 'crew')
                ->where('status', '!=', 'cancelada')
                ->where('ends_at', '>=', now())
                ->where('starts_at', '<=', now()->addDays(21))
                ->orderBy('starts_at')->take(8)->get(),
            'pendingQuotes' => Quote::with('client')->where('status', 'enviado')->orderBy('valid_until')->take(6)->get(),
            'outstanding' => Invoice::outstanding()->sum('total'),
            'overdueCount' => Invoice::outstanding()->whereDate('due_date', '<', today())->count(),
            'invoicedYear' => Invoice::whereIn('status', ['emitida', 'cobrada'])->where('issue_date', '>=', $yearStart)->sum('subtotal'),
            'wonYear' => Opportunity::where('stage', 'ganado')->where('closed_at', '>=', $yearStart)->count(),
            'lostYear' => Opportunity::where('stage', 'perdido')->where('closed_at', '>=', $yearStart)->count(),
            'byService' => Invoice::whereIn('invoices.status', ['emitida', 'cobrada'])
                ->where('invoices.issue_date', '>=', $yearStart)
                ->join('quotes', 'quotes.id', '=', 'invoices.quote_id')
                ->selectRaw('quotes.service_type as service, sum(invoices.subtotal) as value')
                ->groupBy('quotes.service_type')->orderByDesc('value')->get(),
            'stages' => Catalog::STAGES,
        ]);
    }
}
