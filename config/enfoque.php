<?php

return [
    // Datos fiscales que aparecen en presupuestos y facturas
    'company' => [
        'name' => env('COMPANY_NAME', 'Enfoque Visual'),
        'legal_name' => env('COMPANY_LEGAL_NAME', 'Enfoque Visual'),
        'tax_id' => env('COMPANY_TAX_ID', ''),
        'address' => env('COMPANY_ADDRESS', ''),
        'city' => env('COMPANY_CITY', 'Asturias'),
        'email' => env('COMPANY_EMAIL', 'contacto@enfoque.media'),
        'phone' => env('COMPANY_PHONE', ''),
        'web' => env('COMPANY_WEB', 'enfoque.media'),
        'iban' => env('COMPANY_IBAN', ''),
    ],

    'quote_valid_days' => (int) env('QUOTE_VALID_DAYS', 30),

    'quote_conditions' => env('QUOTE_CONDITIONS',
        "· Presupuesto válido durante 30 días desde su emisión.\n".
        "· La reserva de fecha se confirma con la aceptación por escrito del presupuesto.\n".
        "· Jornada de 10 horas; las horas extra se facturan aparte.\n".
        "· Desplazamientos fuera de Asturias, dietas y alojamiento no incluidos salvo que se indique.\n".
        "· IVA no incluido en los precios unitarios."
    ),

    // Recepción de leads desde el formulario de enfoque.media
    'leads' => [
        'token' => env('LEADS_API_TOKEN'),
        'allowed_origins' => array_filter(explode(',', env('LEADS_ALLOWED_ORIGINS', 'https://enfoque.media,https://www.enfoque.media'))),
        'notify' => array_filter(explode(',', env('LEADS_NOTIFY_EMAILS', ''))),
    ],
];
