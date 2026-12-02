<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;

// Crea (o reactiva) un administrador: php artisan crm:admin "Nombre" email@enfoque.media
Artisan::command('crm:admin {name} {email}', function (string $name, string $email) {
    $given = $this->secret('Contraseña (vacío = generar una)');
    $password = $given ?: Str::password(14, symbols: false);
    $user = User::updateOrCreate(['email' => $email], [
        'name' => $name, 'password' => $password, 'role' => 'admin', 'active' => true,
    ]);
    $this->info("Administrador {$user->email} listo.");
    if (! $given) {
        $this->line("Contraseña: {$password}");
    }
})->purpose('Crear un usuario administrador del CRM');

// Marca como caducados los presupuestos enviados cuya validez ha pasado (tarea diaria)
Artisan::command('crm:expire-quotes', function () {
    $n = \App\Models\Quote::where('status', 'enviado')->whereDate('valid_until', '<', today())->update(['status' => 'caducado']);
    $this->info("{$n} presupuesto(s) caducado(s).");
})->purpose('Caducar presupuestos vencidos');

\Illuminate\Support\Facades\Schedule::command('crm:expire-quotes')->dailyAt('03:00');
