<x-app-layout title="Usuarios">
    <x-slot name="header"><x-page-title sub="Personas con acceso al CRM">Usuarios</x-page-title></x-slot>
    <x-slot name="actions"><a href="{{ route('users.create') }}" class="btn-primary">+ Nuevo usuario</a></x-slot>
    <div class="card overflow-x-auto max-w-3xl">
        <table class="table">
            <thead><tr><th>Nombre</th><th>Email</th><th>Rol</th><th>Estado</th></tr></thead>
            <tbody>
            @foreach ($users as $u)
                <tr>
                    <td><a href="{{ route('users.edit', $u) }}" class="link font-medium">{{ $u->name }}</a></td>
                    <td class="text-ink-300">{{ $u->email }}</td>
                    <td>{{ \App\Support\Catalog::ROLES[$u->role] ?? $u->role }}</td>
                    <td>@if ($u->active)<x-badge color="green">Activo</x-badge>@else<x-badge>Desactivado</x-badge>@endif</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</x-app-layout>
