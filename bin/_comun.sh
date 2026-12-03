# Funciones compartidas por instalar.sh y desplegar.sh (no ejecutar directamente).

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"

ok()   { printf '\033[32m✔\033[0m %s\n' "$*"; }
info() { printf '\033[36m→\033[0m %s\n' "$*"; }
warn() { printf '\033[33m!\033[0m %s\n' "$*"; }
fail() { printf '\033[31m✘ %s\033[0m\n' "$*"; exit 1; }

# PHP más reciente disponible (>= 8.3). Se puede forzar con PHP_BIN=/ruta/php
find_php() {
    if [ -n "${PHP_BIN:-}" ]; then echo "$PHP_BIN"; return; fi
    local candidates
    candidates="$(ls -d /opt/plesk/php/*/bin/php 2>/dev/null | sort -V -r) $(command -v php 2>/dev/null)"
    for p in $candidates; do
        if [ -x "$p" ] && "$p" -r 'exit(version_compare(PHP_VERSION, "8.3.0", ">=") ? 0 : 1);' 2>/dev/null; then
            echo "$p"; return
        fi
    done
    fail "No encuentro PHP 8.3 o superior. Instálalo en Plesk: Herramientas y configuración > Actualizaciones > PHP."
}

# Composer de Plesk, el del sistema o uno descargado en storage/
find_composer() {
    if [ -f /usr/lib/plesk-9.0/composer.phar ]; then echo "/usr/lib/plesk-9.0/composer.phar"; return; fi
    local c; c="$(command -v composer 2>/dev/null)"
    if [ -n "$c" ]; then echo "$c"; return; fi
    if [ ! -f "$APP_DIR/storage/composer.phar" ]; then
        curl -fsSL https://getcomposer.org/download/latest-stable/composer.phar -o "$APP_DIR/storage/composer.phar" \
            || fail "No hay Composer y no se ha podido descargar."
    fi
    echo "$APP_DIR/storage/composer.phar"
}
