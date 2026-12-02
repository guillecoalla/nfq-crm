<?php

namespace App\Support;

/**
 * Catálogos del negocio de Enfoque Visual. Las claves se guardan en BD; las
 * etiquetas son lo que se muestra. Para añadir una opción basta con añadirla aquí.
 */
class Catalog
{
    public const SERVICE_TYPES = [
        'deportiva' => 'Producción deportiva',
        'eng' => 'Cobertura ENG',
        'streaming' => 'Streaming institucional',
        'eventos' => 'Evento / Feria / Convención',
        'television' => 'Programa de televisión',
        'podcast' => 'Podcast / Videopodcast',
        'audiovisual' => 'Producción audiovisual',
        'tecnicos' => 'Servicios técnicos',
        'otro' => 'Otro',
    ];

    public const CLIENT_TYPES = [
        'television' => 'Televisión / Medio',
        'institucion' => 'Administración pública',
        'deporte' => 'Club / Federación / Liga',
        'productora' => 'Productora / Agencia',
        'empresa' => 'Empresa / Marca',
        'evento' => 'Organizador de eventos',
        'otro' => 'Otro',
    ];

    public const STAGES = [
        'nuevo' => 'Nuevo',
        'contactado' => 'Contactado',
        'presupuestado' => 'Presupuestado',
        'negociacion' => 'Negociación',
        'ganado' => 'Ganado',
        'perdido' => 'Perdido',
    ];

    public const OPEN_STAGES = ['nuevo', 'contactado', 'presupuestado', 'negociacion'];

    public const SOURCES = [
        'web' => 'Formulario web',
        'directo' => 'Contacto directo',
        'email' => 'Email',
        'telefono' => 'Teléfono',
        'referido' => 'Recomendación',
        'licitacion' => 'Licitación pública',
        'recurrente' => 'Cliente recurrente',
    ];

    public const QUOTE_STATUSES = [
        'borrador' => 'Borrador',
        'enviado' => 'Enviado',
        'aceptado' => 'Aceptado',
        'rechazado' => 'Rechazado',
        'caducado' => 'Caducado',
    ];

    public const INVOICE_STATUSES = [
        'borrador' => 'Borrador',
        'emitida' => 'Emitida',
        'cobrada' => 'Cobrada',
        'anulada' => 'Anulada',
    ];

    public const PRODUCTION_STATUSES = [
        'planificada' => 'Planificada',
        'confirmada' => 'Confirmada',
        'en_curso' => 'En curso',
        'finalizada' => 'Finalizada',
        'cancelada' => 'Cancelada',
    ];

    public const ITEM_CATEGORIES = [
        'personal' => 'Personal técnico',
        'camaras' => 'Cámaras y ópticas',
        'realizacion' => 'Realización / Control',
        'unidad_movil' => 'Unidad móvil / Flight-pack',
        'sonido' => 'Sonido',
        'iluminacion' => 'Iluminación',
        'grafismo' => 'Grafismo y repeticiones',
        'streaming' => 'Streaming / Conectividad',
        'postproduccion' => 'Postproducción / Edición',
        'desplazamiento' => 'Desplazamientos y dietas',
        'otros' => 'Otros',
    ];

    public const UNITS = [
        'jornada' => 'jornada',
        'media_jornada' => 'media jornada',
        'hora' => 'hora',
        'unidad' => 'ud.',
        'servicio' => 'servicio',
        'km' => 'km',
        'evento' => 'evento',
    ];

    public const CREW_SPECIALITIES = [
        'realizador' => 'Realizador/a',
        'productor' => 'Productor/a',
        'camara' => 'Operador/a de cámara',
        'sonido' => 'Técnico/a de sonido',
        'tecnico_vision' => 'Control de cámaras / Visión',
        'repeticiones' => 'Operador/a de repeticiones',
        'grafismo' => 'Grafista',
        'streaming' => 'Técnico/a de streaming',
        'iluminacion' => 'Iluminador/a',
        'editor' => 'Editor/a / Postproducción',
        'auxiliar' => 'Auxiliar',
        'redactor' => 'Redactor/a / Periodista',
    ];

    public const EQUIPMENT_CATEGORIES = [
        'camara' => 'Cámara',
        'optica' => 'Óptica',
        'mesa_video' => 'Mezclador de vídeo',
        'repeticiones' => 'Sistema de repeticiones',
        'sonido' => 'Sonido',
        'iluminacion' => 'Iluminación',
        'streaming' => 'Encoder / Streaming',
        'conectividad' => 'Conectividad / Bonding',
        'unidad_movil' => 'Unidad móvil / Flight-pack',
        'intercom' => 'Intercom',
        'otro' => 'Otro',
    ];

    public const EQUIPMENT_STATUSES = [
        'disponible' => 'Disponible',
        'mantenimiento' => 'En mantenimiento',
        'baja' => 'De baja',
    ];

    public const ACTIVITY_TYPES = [
        'nota' => 'Nota',
        'llamada' => 'Llamada',
        'email' => 'Email',
        'reunion' => 'Reunión',
        'sistema' => 'Sistema',
    ];

    public const ROLES = [
        'admin' => 'Administrador',
        'comercial' => 'Comercial',
    ];

    public static function label(array $catalog, ?string $key): string
    {
        return $key === null ? '—' : ($catalog[$key] ?? $key);
    }
}
