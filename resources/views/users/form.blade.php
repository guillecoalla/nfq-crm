<x-app-layout :title="$user->exists ? $user->name : 'Nuevo usuario'">
    <x-slot name="header"><x-page-title :back="route('users.index')">{{ $user->exists ? 'Editar usuario' : 'Nuevo usuario' }}</x-page-title></x-slot>
    <form method="POST" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}" class="max-w-xl space-y-6">
        @csrf @if ($user->exists) @method('PUT') @endif
        <div class="card card-pad grid gap-4">
            <x-field name="name" label="Nombre" :value="$user->name" required />
            <x-field name="email" type="email" label="Email" :value="$user->email" required />
            <x-select name="role" label="Rol" :options="\App\Support\Catalog::ROLES" :value="$user->role" required />
            <x-field name="password" type="password" :label="$user->exists ? 'Nueva contraseña (vacío = no cambiar)' : 'Contraseña inicial'" :required="! $user->exists" autocomplete="new-password" help="Mínimo 8 caracteres." />
            @if ($user->exists && ! $user->is(auth()->user()))
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="active" value="1" class="checkbox" @checked($user->active)> Acceso activo</label>
            @elseif ($user->exists)
                <input type="hidden" name="active" value="1">
            @endif
        </div>
        <p class="text-xs text-ink-400">Administrador: todo, incluida la gestión de usuarios. Comercial: todo salvo usuarios.</p>
        <div class="flex gap-2"><button class="btn-primary">Guardar</button><a href="{{ route('users.index') }}" class="btn-ghost">Cancelar</a></div>
    </form>
</x-app-layout>
