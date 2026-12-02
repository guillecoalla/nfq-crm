# Despliegue en Plesk (crm.enfoque.media)

El CRM es una aplicación Laravel 13. Necesita **PHP 8.3 o superior**, **MySQL/MariaDB** y **Composer**.
Los estilos y el JavaScript ya van compilados en `public/build`, así que **no hace falta Node.js en el servidor**.

## 1. Subdominio

1. *Sitios web y dominios* → **Añadir subdominio** → `crm` en `enfoque.media`.
2. En el subdominio → **Configuración de hosting**:
   - **Raíz del documento:** `crm.enfoque.media/public`. Tiene que apuntar a `public`, nunca a la carpeta raíz del proyecto.
   - **Versión de PHP:** 8.3 o 8.4 (FPM servido por Apache o nginx).
3. **SSL/TLS** → *Let's Encrypt* para `crm.enfoque.media`, con *Redirigir HTTP a HTTPS* activado.

## 2. Base de datos

*Bases de datos* → **Añadir base de datos**, por ejemplo `enfoque_crm` con un usuario propio.
Apunta el nombre, el usuario y la contraseña: van al `.env`.

## 3. Código (Git)

Recomendado: *Git* en el subdominio → **Repositorio remoto** con la URL del repo de GitHub.
- Ruta de despliegue: la carpeta raíz del subdominio (`crm.enfoque.media`), **no** `public`.
- Modo de despliegue: automático (al hacer push) o manual.
- **Acciones de despliegue adicionales** (ajusta la ruta de PHP a tu versión):

```bash
/opt/plesk/php/8.3/bin/php /usr/lib/plesk-9.0/composer.phar install --no-dev --optimize-autoloader --no-interaction
/opt/plesk/php/8.3/bin/php artisan migrate --force
/opt/plesk/php/8.3/bin/php artisan optimize
```

> Si tu Plesk no tiene `composer.phar` en esa ruta, instala la extensión **PHP Composer** de Plesk o ejecuta `composer install` por SSH.

## 4. Primera instalación (una vez, por SSH o terminal de Plesk)

```bash
cd ~/crm.enfoque.media          # o la ruta que use tu suscripción
cp .env.production.example .env  # y edítalo: base de datos, correo y datos fiscales
php artisan key:generate
php artisan migrate --force
php artisan crm:admin "Tu nombre" tu-email@enfoque.media
php artisan optimize
```

`crm:admin` te pide una contraseña. Si la dejas vacía, genera una y la muestra una sola vez.

Permisos: `storage/` y `bootstrap/cache/` tienen que poder escribirse con el usuario de la suscripción (en Plesk ya es así por defecto).

## 5. Tarea programada

*Tareas programadas* → **Añadir tarea** → *Ejecutar un comando* cada minuto (`* * * * *`):

```bash
/opt/plesk/php/8.3/bin/php /var/www/vhosts/enfoque.media/crm.enfoque.media/artisan schedule:run
```

De momento solo marca como **caducados** los presupuestos enviados que han pasado su fecha de validez (a las 03:00).

## 6. Copias de seguridad

Incluye la base de datos `enfoque_crm` en el *Administrador de copias de seguridad* de Plesk.
Los PDF se generan al vuelo, así que con la base de datos y el `.env` se puede restaurar todo.

## Actualizaciones

Cada `git push` a la rama configurada se despliega solo si el modo es automático. Si no, pulsa *Desplegar ahora* en Plesk.
Las acciones del punto 3 instalan las dependencias, aplican las migraciones y regeneran la caché.
