@props(['status' => null, 'color' => null])
@php
    $map = [
        // etapas
        'nuevo' => 'violet', 'contactado' => 'sky', 'presupuestado' => 'amber', 'negociacion' => 'orange', 'ganado' => 'green', 'perdido' => 'gray',
        // presupuestos / facturas
        'borrador' => 'gray', 'enviado' => 'sky', 'aceptado' => 'green', 'rechazado' => 'red', 'caducado' => 'gray',
        'emitida' => 'amber', 'cobrada' => 'green', 'anulada' => 'gray', 'vencida' => 'red',
        // producciones
        'planificada' => 'violet', 'confirmada' => 'sky', 'en_curso' => 'red', 'finalizada' => 'green', 'cancelada' => 'gray',
        // material
        'disponible' => 'green', 'mantenimiento' => 'amber', 'baja' => 'gray',
    ];
    $c = $color ?? ($map[$status] ?? 'gray');
    $classes = [
        'violet' => 'bg-violet/10 text-violet-300 border-violet/30',
        'sky' => 'bg-sky-500/10 text-sky-300 border-sky-500/30',
        'amber' => 'bg-amber-500/10 text-amber-300 border-amber-500/30',
        'orange' => 'bg-orange-500/10 text-orange-300 border-orange-500/30',
        'green' => 'bg-emerald-500/10 text-emerald-300 border-emerald-500/30',
        'red' => 'bg-coral/10 text-coral border-coral/30',
        'gray' => 'bg-white/5 text-ink-300 border-white/10',
    ][$c];
@endphp
<span {{ $attributes->merge(['class' => "badge $classes"]) }}>
    @if ($status === 'en_curso')<span class="h-1.5 w-1.5 rounded-full bg-coral animate-pulse"></span>@endif
    {{ $slot }}
</span>
