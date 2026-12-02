# Conectar el formulario de enfoque.media con el CRM

Cada envío del formulario **«Cuéntanos qué quieres producir»** puede crear automáticamente una
**oportunidad** en la etapa *Nuevo*, con origen *Formulario web*. Además se avisa por email
(`LEADS_NOTIFY_EMAILS` o, si está vacío, a los administradores).
Si el email ya pertenece a un contacto de un cliente, la oportunidad se vincula a ese cliente.

## Endpoint

```
POST https://crm.enfoque.media/api/leads
Authorization: Bearer <LEADS_API_TOKEN>
Content-Type: application/json   (o application/x-www-form-urlencoded)
Accept: application/json
```

| Campo           | Obligatorio | Formulario de la web               |
|-----------------|-------------|------------------------------------|
| `nombre`        | sí          | Nombre                             |
| `email`         | sí          | Email                              |
| `mensaje`       | sí          | Cuéntanos qué necesitas            |
| `empresa`       | no          | Empresa                            |
| `telefono`      | no          | Teléfono                           |
| `tipo_proyecto` | no          | Tipo de proyecto (texto del desplegable tal cual, p. ej. «Cobertura ENG») |
| `fecha`         | no          | Fecha del evento (AAAA-MM-DD), si algún día se añade al formulario |
| `lugar`         | no          | Lugar, si algún día se añade       |
| `website_url`   | no          | **Campo trampa anti-spam**: oculto en la web. Si llega relleno, se descarta |

Respuestas: `201` creada · `401` token incorrecto · `422` faltan datos · `429` demasiados envíos (máx. 20/min).

## Importante: enviar desde el servidor, no desde el navegador

El token **no debe aparecer en el HTML ni en el JavaScript** de la web pública. El formulario
tiene que seguir enviándose a su propio script en enfoque.media, y ese script, además de mandar el
email de siempre, reenvía los datos al CRM.

### Ejemplo en PHP (en el script que ya procesa el formulario)

```php
// Después de validar el formulario y enviar el email habitual:
$payload = [
    'nombre'        => $_POST['nombre'] ?? '',
    'empresa'       => $_POST['empresa'] ?? '',
    'email'         => $_POST['email'] ?? '',
    'telefono'      => $_POST['telefono'] ?? '',
    'tipo_proyecto' => $_POST['tipo_proyecto'] ?? '',
    'mensaje'       => $_POST['mensaje'] ?? '',
    'website_url'   => $_POST['website_url'] ?? '', // campo trampa
];

$ch = curl_init('https://crm.enfoque.media/api/leads');
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => json_encode($payload),
    CURLOPT_HTTPHEADER     => [
        'Content-Type: application/json',
        'Accept: application/json',
        'Authorization: Bearer ' . getenv('ENFOQUE_CRM_TOKEN'), // guárdalo fuera del código público
    ],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 5,
]);
curl_exec($ch);   // si el CRM falla, el email ya se ha enviado: no se pierde la solicitud
curl_close($ch);
```

Campo trampa para el HTML del formulario (invisible para personas, los bots lo rellenan):

```html
<input type="text" name="website_url" tabindex="-1" autocomplete="off"
       style="position:absolute;left:-9999px" aria-hidden="true">
```

### Prueba rápida

```bash
curl -X POST https://crm.enfoque.media/api/leads \
  -H "Authorization: Bearer TU_TOKEN" -H "Accept: application/json" \
  -d nombre="Prueba" -d email="prueba@ejemplo.com" -d tipo_proyecto="Cobertura ENG" -d mensaje="Test"
```
