#!/usr/bin/env bash
# Instalación inicial del CRM en Plesk. Ejecutar UNA vez, como root, desde la terminal del servidor:
#
#     bash /var/www/vhosts/enfoque.media/crm.enfoque.media/bin/instalar.sh
#
# Hace: PHP de la web y acceso SSH sin chroot, raíz del documento en /public, base de datos y usuario MySQL,
# .env, dependencias, tablas, usuario administrador y permisos. Se puede repetir sin romper nada.
set -euo pipefail
_here="${BASH_SOURCE[0]%/*}"; [ "$_here" = "${BASH_SOURCE[0]}" ] && _here="."
source "$_here/_comun.sh"
cd "$APP_DIR"
[ -f artisan ] || fail "No encuentro el código del CRM en $APP_DIR."

# --- Contexto Plesk -------------------------------------------------------------------------------
OWNER="$(stat -c %U "$APP_DIR")"
GROUP="$(stat -c %G "$APP_DIR")"
SUBSCRIPTION="${SUBSCRIPTION:-$(echo "$APP_DIR" | awk -F/ '$2=="var" && $4=="vhosts" {print $5}')}"
SITE="${SITE:-$(basename "$APP_DIR")}"
WEBSPACE="/var/www/vhosts/$SUBSCRIPTION"
HAS_PLESK=0; [ "$(id -u)" = "0" ] && command -v plesk >/dev/null 2>&1 && HAS_PLESK=1

PHP="$(find_php)" || fail "No encuentro PHP 8.3 o superior. Instálalo en Plesk: Herramientas y configuración > Actualizaciones > PHP."
PHP_VER="$("$PHP" -r 'echo PHP_MAJOR_VERSION.PHP_MINOR_VERSION;')"   # p. ej. 85
COMPOSER="$(find_composer)"

echo
echo "  Enfoque CRM · instalación"
echo "  Carpeta: $APP_DIR   Web: https://$SITE   Usuario del sistema: $OWNER"
echo "  PHP: $PHP ($("$PHP" -r 'echo PHP_VERSION;'))"
echo

# Ejecuta un comando como el usuario de la suscripción (para que los archivos no queden a nombre de root)
as_owner() {
    if [ "$(id -u)" = "0" ] && [ "$OWNER" != "root" ]; then
        runuser -u "$OWNER" -- env HOME="$WEBSPACE" COMPOSER_HOME="$APP_DIR/storage/.composer" bash -c "cd '$APP_DIR' && $*"
    else
        COMPOSER_HOME="$APP_DIR/storage/.composer" bash -c "cd '$APP_DIR' && $*"
    fi
}

# Escribe CLAVE="valor" en .env (sustituye o añade)
set_env() {
    local value="${2//\\/\\\\}"; value="${value//\"/\\\"}"
    KEY="$1" VAL="\"$value\"" "$PHP" -r '
        $k = getenv("KEY"); $line = $k."=".getenv("VAL"); $found = false;
        $lines = file(".env", FILE_IGNORE_NEW_LINES);
        foreach ($lines as &$l) { if (strpos($l, $k."=") === 0) { $l = $line; $found = true; } }
        if (! $found) { $lines[] = $line; }
        file_put_contents(".env", implode("\n", $lines)."\n");'
}
get_env() { grep -E "^$1=" .env 2>/dev/null | head -1 | cut -d= -f2- | sed -e 's/^"//' -e 's/"$//'; }
random() { "$PHP" -r "echo bin2hex(random_bytes($1));"; }

# --- 1. Ajustes de Plesk -----------------------------------------------------------------------------
if [ "$HAS_PLESK" = "1" ]; then
    info "Configurando Plesk…"
    plesk bin subscription --update "$SUBSCRIPTION" -shell /bin/bash >/dev/null 2>&1 \
        && ok "Acceso SSH de la suscripción sin chroot (necesario para los despliegues Git)" \
        || warn "No he podido quitar el chroot. Hazlo en Configuración de hosting > Acceso SSH > /bin/bash."

    REL="${APP_DIR#$WEBSPACE/}"
    plesk bin site --update "$SITE" -www-root "$REL/public" >/dev/null 2>&1 \
        && ok "Raíz del documento: $REL/public" \
        || warn "No he podido cambiar la raíz del documento (el .htaccess de la raíz lo cubre igualmente)."

    HANDLER="$(plesk bin php_handler --list 2>/dev/null | grep -oE "plesk-php${PHP_VER}-fpm[a-z-]*" | head -1 || true)"
    if [ -n "$HANDLER" ] && plesk bin site --update "$SITE" -php_handler_id "$HANDLER" >/dev/null 2>&1; then
        ok "La web usa PHP ${PHP_VER:0:1}.${PHP_VER:1} ($HANDLER)"
    else
        warn "Revisa que la web use PHP ${PHP_VER:0:1}.${PHP_VER:1} en Configuración de hosting."
    fi
fi

# --- 2. .env y base de datos ------------------------------------------------------------------------
[ -f .env ] || { cp .env.production.example .env; ok "Creado .env"; }

if [ -z "$(get_env DB_DATABASE)" ]; then
    DB_NAME="crm_enfoque"; DB_USER="crm_enfoque"; DB_PASS="$(random 12)"
    CREATED=0
    if [ "$HAS_PLESK" = "1" ]; then
        info "Creando base de datos MySQL…"
        if plesk bin database --create "$DB_NAME" -domain "$SUBSCRIPTION" -type mysql >/dev/null 2>&1 \
           && plesk bin database --create-dbuser "$DB_USER" -passwd "$DB_PASS" -domain "$SUBSCRIPTION" -server localhost:3306 -database "$DB_NAME" >/dev/null 2>&1; then
            CREATED=1; ok "Base de datos $DB_NAME y usuario $DB_USER creados"
        else
            warn "No he podido crearla automáticamente (¿ya existe una?)."
        fi
    fi
    if [ "$CREATED" = "0" ]; then
        echo "  Indica los datos de una base de datos MySQL ya creada en Plesk:"
        read -rp "    Nombre de la base de datos: " DB_NAME
        read -rp "    Usuario: " DB_USER
        read -rsp "    Contraseña: " DB_PASS; echo
    fi
    set_env DB_CONNECTION mysql; set_env DB_HOST localhost; set_env DB_PORT 3306
    set_env DB_DATABASE "$DB_NAME"; set_env DB_USERNAME "$DB_USER"; set_env DB_PASSWORD "$DB_PASS"
fi

set_env APP_URL "https://$SITE"
[ -n "$(get_env LEADS_API_TOKEN)" ] || set_env LEADS_API_TOKEN "$(random 32)"
[ -n "$(get_env MAIL_FROM_ADDRESS)" ] || set_env MAIL_FROM_ADDRESS "crm@$SUBSCRIPTION"
chmod 640 .env

# --- 3. Código, tablas y administrador -------------------------------------------------------------
[ "$(id -u)" = "0" ] && chown -R "$OWNER:$GROUP" "$APP_DIR"

info "Instalando dependencias (puede tardar un minuto)…"
as_owner "'$PHP' '$COMPOSER' install --no-dev --optimize-autoloader --no-interaction --no-progress -q"
ok "Dependencias instaladas"

[ -n "$(get_env APP_KEY)" ] || as_owner "'$PHP' artisan key:generate --force -q"
as_owner "'$PHP' artisan config:clear -q"
as_owner "'$PHP' artisan migrate --force" || fail "No se ha podido conectar a la base de datos. Revisa DB_* en $APP_DIR/.env y vuelve a ejecutar este script."
ok "Tablas creadas"

ADMIN_PASS=""
if ! as_owner "'$PHP' artisan crm:admin-exists -q"; then
    ADMIN_NAME="${1:-}"; ADMIN_EMAIL="${2:-}"
    [ -n "$ADMIN_NAME" ]  || read -rp "  Tu nombre (administrador del CRM): " ADMIN_NAME
    [ -n "$ADMIN_EMAIL" ] || read -rp "  Tu email para entrar: " ADMIN_EMAIL
    ADMIN_PASS="$("$PHP" -r 'echo substr(str_replace(["+","/","="], "", base64_encode(random_bytes(18))), 0, 14);')"
    as_owner "'$PHP' artisan crm:admin \"$ADMIN_NAME\" \"$ADMIN_EMAIL\" --password='$ADMIN_PASS' -n -q"
    ok "Administrador creado"
fi

as_owner "'$PHP' artisan optimize -q"
[ "$(id -u)" = "0" ] && chown -R "$OWNER:$GROUP" "$APP_DIR"
chmod -R ug+rwX storage bootstrap/cache

# --- 4. Comprobación -----------------------------------------------------------------------------
CODE="$(curl -sk -o /dev/null -w '%{http_code}' "https://$SITE/login" || echo 000)"
echo
if [ "$CODE" = "200" ]; then ok "https://$SITE responde correctamente"; else warn "https://$SITE/login devuelve HTTP $CODE (revisa SSL o la raíz del documento)"; fi
echo
echo "  ─────────────────────────────────────────────"
echo "  CRM instalado: https://$SITE"
if [ -n "$ADMIN_PASS" ]; then
echo "  Usuario:    $ADMIN_EMAIL"
echo "  Contraseña: $ADMIN_PASS   (cámbiala en «Mi perfil»)"
fi
echo
echo "  Despliegues Git: en «Acciones de despliegue adicionales» pon solo:"
echo "      bash bin/desplegar.sh"
echo "  Datos fiscales para los PDF (NIF, dirección, IBAN): variables COMPANY_* en $APP_DIR/.env"
echo "  ─────────────────────────────────────────────"
