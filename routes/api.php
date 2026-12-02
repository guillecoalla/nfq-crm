<?php

use App\Http\Controllers\Api\LeadController;
use Illuminate\Support\Facades\Route;

// Formulario de contacto de enfoque.media → oportunidad en el CRM
Route::post('/leads', [LeadController::class, 'store'])->middleware('throttle:20,1')->name('api.leads');
