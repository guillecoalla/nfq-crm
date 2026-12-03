#!/usr/bin/env bash
# Se ejecuta en cada despliegue Git de Plesk. En «Acciones de despliegue adicionales» basta con:
#     bash bin/desplegar.sh
set -euo pipefail
source "$(dirname "${BASH_SOURCE[0]}")/_comun.sh"
cd "$APP_DIR"

PHP="$(find_php)"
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
