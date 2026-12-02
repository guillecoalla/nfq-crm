# Enfoque CRM

CRM a medida para **Enfoque Visual**, productora audiovisual de Asturias especializada en producción
deportiva, coberturas ENG, streaming institucional, eventos, televisión y podcast.

## Módulos

- **Panel**: pipeline abierto, facturación del año, pendiente de cobro, próximas producciones, solicitudes nuevas y presupuestos sin respuesta.
- **Oportunidades**: tablero kanban (Nuevo → Contactado → Presupuestado → Negociación → Ganado/Perdido) que se maneja arrastrando tarjetas, con filtro por tipo de servicio, motivo de pérdida y conversión de lead en cliente.
- **Clientes**: televisiones, administraciones (con códigos DIR3 para FACe), clubes y federaciones, productoras… Cada cliente tiene sus contactos, su historial y el resumen de lo facturado.
- **Presupuestos**: partidas por categoría (personal técnico, cámaras, realización, unidad móvil, grafismo y repeticiones, streaming, postproducción, desplazamientos), partidas habituales en un clic, descuento, IVA y PDF con la marca. Un presupuesto aceptado gana la oportunidad y se convierte en producción o en factura con un clic.
- **Facturas**: los borradores no consumen número, así que la serie correlativa (F2026-0001…) se asigna al emitir y no deja huecos. Admiten retención de IRPF, se marcan como cobradas, se anulan sin borrarse y generan su PDF.
- **Producciones**: calendario mensual por color de servicio, citación, entrega de señal y equipo humano y material asignados. Avisa si alguien o algo está en dos producciones a la vez y genera una hoja de servicio imprimible para el equipo.
- **Equipo técnico y material**: plantilla y freelances con tarifa por jornada, inventario con estado y próximas reservas.
- **Formulario web → CRM**: las solicitudes de enfoque.media entran como oportunidades. Ver [docs/FORMULARIO-WEB.md](docs/FORMULARIO-WEB.md).
- **Usuarios**: roles administrador y comercial. No hay registro público.

## Desarrollo local

```bash
composer install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed   # datos de demostración; usuario admin@demo.test / password
npm install && npm run build
php artisan serve
```

Tests: `php artisan test`.

Después de cambiar vistas o estilos, ejecuta `npm run build` y sube `public/build`, que va en el repositorio para que el servidor no necesite Node.

## Despliegue

Ver [docs/DESPLIEGUE-PLESK.md](docs/DESPLIEGUE-PLESK.md).

## Personalizar

- Catálogos (tipos de servicio, etapas, categorías de partida, especialidades, material): `app/Support/Catalog.php`.
- Datos fiscales, condiciones por defecto del presupuesto y token del formulario: `.env` / `config/enfoque.php`.
- Partidas habituales del editor: `resources/views/partials/items-editor.blade.php`.
