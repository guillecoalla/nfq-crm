<x-app-layout title="Mi perfil">
    <x-slot name="header"><x-page-title>Mi perfil</x-page-title></x-slot>
    <div class="max-w-xl space-y-6">
        <div class="card card-pad">@include('profile.partials.update-profile-information-form')</div>
        <div class="card card-pad">@include('profile.partials.update-password-form')</div>
    </div>
</x-app-layout>
