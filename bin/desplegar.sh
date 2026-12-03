#!/usr/bin/env bash
# Se ejecuta en cada despliegue Git de Plesk. En «Acciones de despliegue adicionales» basta con:
#     bash bin/desplegar.sh
set -euo pipefail
_here="${BASH_SOURCE[0]%/*}"; [ "$_here" = "${BASH_SOURCE[0]}" ] && _here="."
source "$_here/_comun.sh"
cd "$APP_DIR"

if ! PHP="$(find_php)"; then
    if [ ! -f .env ]; then
        echo "Código actualizado. Falta la instalación inicial: ejecuta como root bin/instalar.sh (también quita el chroot que impide usar PHP aquí)."
        exit 0
    fi
    fail "No hay PHP 8.3+ accesible: la terminal SSH de la suscripción sigue en chroot. Ejecuta como root bin/instalar.sh o pon /bin/bash en Configuración de hosting > Acceso SSH."
fi
COMPOSER="$(find_composer)"
info "PHP: $PHP ($("$PHP" -r 'echo PHP_VERSION;'))"

export COMPOSER_HOME="${COMPOSER_HOME:-$APP_DIR/storage/.composer}"
"$PHP" "$COMPOSER" install --no-dev --optimize-autoloader --no-interaction --no-progress

if [ ! -f .env ]; then
    warn "Aún no hay .env: código actualizado, pero falta la instalación inicial (bash bin/instalar.sh)."
    exit 0
fi

"$PHP" artisan migrate --force
"$PHP" artisan optimize
ok "Despliegue completado."
