<?php

use App\Models\Quote;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;

// Crea (o reactiva) un administrador: php artisan crm:admin "Nombre" email@enfoque.media [--password=...]
Artisan::command('crm:admin {name} {email} {--password=}', function (string $name, string $email) {
    $given = $this->option('password') ?: ($this->input->isInteractive() ? $this->secret('Contraseña (vacío = generar una)') : null);
    $password = $given ?: Str::password(14, symbols: false);
    $user = User::updateOrCreate(['email' => $email], [
        'name' => $name, 'password' => $password, 'role' => 'admin', 'active' => true,
    ]);
    $this->info("Administrador {$user->email} listo.");
    if (! $given) {
        $this->line("Contraseña: {$password}");
    }
})->purpose('Crear un usuario administrador del CRM');

// Caduca presupuestos enviados con la validez vencida (también se hace solo al abrir el panel o los presupuestos)
Artisan::command('crm:expire-quotes', function () {
    $this->info(Quote::expireOverdue().' presupuesto(s) caducado(s).');
})->purpose('Caducar presupuestos vencidos');

// Usado por bin/instalar.sh: código de salida 0 si ya hay algún administrador
Artisan::command('crm:admin-exists', function () {
    return User::where('role', 'admin')->exists() ? 0 : 1;
})->purpose('Comprobar si existe un administrador');
