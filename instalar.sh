#!/usr/bin/env bash
set -euo pipefail

DIR_REPO="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
source "$DIR_REPO/sistema/comun.sh"

AS_VERSION="$(cat "$DIR_REPO/VERSION")"
CONFIG_ENTRADA=""
FUENTES=""
SIN_CURSOS=0
SIN_CORTAFUEGOS=0

uso() {
    cat <<EOF
Aula Segura $AS_VERSION - instalador para Ubuntu Server 24.04 LTS

Uso: sudo ./instalar.sh [opciones]

  --config FICHERO     instalación desatendida con un fichero de respuestas
                       (ver aulasegura.conf.ejemplo)
  --fuentes DIR        instalar sin Internet usando copias locales de Moodle y
                       de los plugins de Microsoft (ver docs/instalacion.md)
  --sin-cursos         no importar los cursos incluidos
  --sin-cortafuegos    no configurar ufw
  -h, --ayuda          esta ayuda
EOF
}

while [[ $# -gt 0 ]]; do
    case "$1" in
        --config) CONFIG_ENTRADA="$2"; shift 2 ;;
        --fuentes) FUENTES="$2"; shift 2 ;;
        --sin-cursos) SIN_CURSOS=1; shift ;;
        --sin-cortafuegos) SIN_CORTAFUEGOS=1; shift ;;
        -h|--ayuda) uso; exit 0 ;;
        *) uso; exit 1 ;;
    esac
done

trap 'rc=$?; if (( rc != 0 )); then aviso "La instalación no terminó (código $rc). Revisa los mensajes anteriores; corrige y vuelve a ejecutar el instalador."; fi' EXIT

comprobaciones() {
    titulo "Comprobaciones previas"
    es_root
    local ID VERSION_ID
    ID="$(. /etc/os-release && echo "$ID")"
    VERSION_ID="$(. /etc/os-release && echo "$VERSION_ID")"
    if [[ "${ID:-}" != "ubuntu" ]]; then
        error "Sistema no soportado: se requiere Ubuntu Server 24.04 LTS."
    fi
    if [[ "${VERSION_ID:-}" != "24.04" ]]; then
        aviso "Probado en Ubuntu 24.04 LTS; detectado ${VERSION_ID:-desconocido}."
        preguntar_si "¿Continuar de todos modos?" n || exit 1
    fi
    local mem
    mem=$(awk '/MemTotal/ {print int($2/1024)}' /proc/meminfo)
    (( mem >= 1900 )) || aviso "Memoria: ${mem} MB. Se recomiendan al menos 4 GB."
    (( mem >= 1900 )) && ok "Memoria: ${mem} MB"
    local libre
    libre=$(df -Pm /var | awk 'NR==2 {print $4}')
    (( libre >= 10000 )) || aviso "Espacio libre en /var: ${libre} MB. Se recomiendan 20 GB o más (vídeos y copias)."
    if [[ -f "$AS_CONF" && -f "$AS_MOODLE/config.php" ]]; then
        error "Aula Segura ya está instalada. Usa «aulasegura actualizar» o «aulasegura configurar»."
    fi
    ok "Ubuntu ${VERSION_ID}"
}

cargar_respuestas() {
    if [[ -n "$CONFIG_ENTRADA" ]]; then
        [[ -r "$CONFIG_ENTRADA" ]] || error "No se puede leer $CONFIG_ENTRADA"
        local propietario permisos
        propietario="$(stat -L -c %u "$CONFIG_ENTRADA")"
        permisos="$(stat -L -c %a "$CONFIG_ENTRADA")"
        [[ "$propietario" == "0" && $(( 8#$permisos & 8#022 )) -eq 0 ]] \
            || error "$CONFIG_ENTRADA debe ser de root y no modificable por otros (chown root: y chmod 600)."
        (( (8#$permisos & 8#044) == 0 )) || aviso "$CONFIG_ENTRADA contiene secretos y es legible por otros usuarios: chmod 600."
        source "$CONFIG_ENTRADA"
        AS_NO_INTERACTIVO=1
    fi
}

preguntas() {
    titulo "Datos de la organización"
    preguntar FQDN "Nombre DNS del servidor (p. ej. formacion.empresa.local)" "$(hostname -f 2>/dev/null || hostname)"
    [[ "$FQDN" =~ ^[A-Za-z0-9.-]+$ ]] || error "Nombre DNS no válido."
    preguntar ORGANIZACION "Nombre de la organización" "Mi organización"
    preguntar NOMBRE_CORTO "Nombre corto de la plataforma" "Formacion"
    preguntar LOGO "Logotipo PNG o JPG (ruta; vacío para ninguno)" ""
    if [[ -n "$LOGO" ]]; then
        [[ -r "$LOGO" ]] || error "No se puede leer el logotipo $LOGO"
        file -b --mime-type "$LOGO" | grep -qE 'image/(png|jpeg)' || error "El logotipo debe ser PNG o JPG."
    fi
    preguntar FAVICON "Icono del navegador (PNG/ICO; vacío para ninguno)" ""
    preguntar COLOR "Color corporativo (#RRGGBB)" "#1f4e79"
    [[ "$COLOR" =~ ^#[0-9A-Fa-f]{6}$ ]] || error "Color no válido."
    preguntar FIRMANTE_NOMBRE "Nombre de quien firma los certificados (vacío para ninguno)" ""
    preguntar FIRMANTE_CARGO "Cargo del firmante" "Responsable de Seguridad de la Información"

    titulo "Cuenta local de seguridad"
    info "Es la única cuenta que no entra por Entra ID. Se usa para administrar y en caso de emergencia."
    info "Su contraseña (32 caracteres) se genera ahora y se le exigirá TOTP en el primer inicio de sesión."
    preguntar ADMIN_USUARIO "Nombre de usuario" "seguridad"
    [[ "$ADMIN_USUARIO" =~ ^[a-z0-9._-]{3,30}$ ]] || error "Usuario no válido (minúsculas, números, . _ -)."
    preguntar ADMIN_EMAIL "Correo de la cuenta de seguridad" "seguridad@${FQDN#*.}"
    preguntar EMAIL_SOPORTE "Correo de soporte que verán los usuarios" "$ADMIN_EMAIL"

    titulo "Correo saliente (SMTP)"
    info "Necesario para los avisos y para que los usuarios notifiquen la finalización."
    preguntar SMTP_HOST "Servidor SMTP (vacío para configurarlo después)" ""
    if [[ -n "$SMTP_HOST" ]]; then
        preguntar SMTP_PUERTO "Puerto" "587"
        preguntar SMTP_SEGURIDAD "Seguridad (tls/ssl/ninguna)" "tls"
        preguntar SMTP_USUARIO "Usuario SMTP (vacío si es relé sin autenticación)" ""
        [[ -n "$SMTP_USUARIO" ]] && preguntar_secreto SMTP_CLAVE "Contraseña SMTP"
    fi
    preguntar NOREPLY "Remitente de los correos" "formacion@${FQDN#*.}"

    titulo "Microsoft Entra ID"
    info "Registra antes la aplicación (docs/entra-id.md o entra/registrar-aplicacion.ps1)."
    info "URI de redirección: https://${FQDN}/auth/oidc/"
    preguntar ENTRA_TENANT "ID del inquilino (tenant) (vacío para configurarlo después)" ""
    if [[ -n "$ENTRA_TENANT" ]]; then
        preguntar ENTRA_CLIENTE "ID de la aplicación (cliente)"
        preguntar_secreto ENTRA_SECRETO "Secreto de la aplicación"
    fi

    titulo "Operación"
    preguntar SESION_HORAS "Horas máximas de sesión inactiva" "8"
    preguntar REGISTROS_DIAS "Días de retención de registros" "730"
    preguntar SYSLOG_REMOTO "Servidor syslog/SIEM remoto host:puerto (vacío para ninguno)" ""
    if [[ -n "$SYSLOG_REMOTO" ]]; then
        preguntar SYSLOG_CA "Certificado de la CA del SIEM para enviar por TLS (PEM; vacío: TCP sin cifrar, no recomendado)" ""
    fi
    preguntar COPIAS_DIR "Directorio de copias de seguridad" "/var/backups/aulasegura"
    preguntar COPIAS_DIAS "Días de retención de copias" "30"
    info "Las copias se cifran siempre con una clave pública GPG cuya clave privada se guarda fuera del servidor."
    while :; do
        preguntar COPIAS_GPG "Clave pública GPG para cifrar copias (ruta a un .asc o huella ya importada)" ""
        copias_gpg_preparar "$COPIAS_GPG" && break
        [[ "${AS_NO_INTERACTIVO:-0}" == "1" ]] && error "COPIAS_GPG no es una clave pública GPG válida."
        COPIAS_GPG=""
    done
    preguntar SUBIDA_MB "Tamaño máximo de subida en MB (vídeos)" "1024"
    preguntar ANTIVIRUS "Analizar ficheros subidos con ClamAV (si/no)" "si"
    preguntar IDIOMA "Idioma (es/ca/gl/eu/en)" "es"
    preguntar ZONA_HORARIA "Zona horaria" "Europe/Madrid"
    conf_validar
}

guardar_configuracion() {
    titulo "Guardando configuración"
    install -d -m 0750 -o root -g "$AS_USUARIO_WEB" "$AS_ETC"
    : > "$AS_CONF"
    : > "$AS_SECRETOS"
    chmod 0640 "$AS_CONF" "$AS_SECRETOS"
    chgrp "$AS_USUARIO_WEB" "$AS_CONF" "$AS_SECRETOS"
    if [[ -n "$LOGO" ]]; then
        install -m 0644 "$LOGO" "$AS_ETC/logo.${LOGO##*.}"
        LOGO="$AS_ETC/logo.${LOGO##*.}"
    fi
    if [[ -n "$FAVICON" && -r "$FAVICON" ]]; then
        install -m 0644 "$FAVICON" "$AS_ETC/favicon.${FAVICON##*.}"
        FAVICON="$AS_ETC/favicon.${FAVICON##*.}"
    fi
    local k
    for k in FQDN ORGANIZACION NOMBRE_CORTO LOGO FAVICON COLOR FIRMANTE_NOMBRE FIRMANTE_CARGO ADMIN_USUARIO ADMIN_EMAIL \
             EMAIL_SOPORTE NOREPLY SMTP_HOST SMTP_PUERTO SMTP_SEGURIDAD SMTP_USUARIO ENTRA_TENANT ENTRA_CLIENTE \
             SESION_HORAS REGISTROS_DIAS SYSLOG_REMOTO SYSLOG_CA COPIAS_DIR COPIAS_DIAS COPIAS_GPG SUBIDA_MB ANTIVIRUS IDIOMA \
             ZONA_HORARIA; do
        conf_poner "$k" "${!k:-}" "$AS_CONF"
    done
    conf_poner AUDIENCIA_AUTH "${AUDIENCIA_AUTH:-oidc}" "$AS_CONF"
    conf_poner AUDITORIA_SYSLOG "si" "$AS_CONF"
    conf_poner VERIFICACION_PUBLICA "${VERIFICACION_PUBLICA:-si}" "$AS_CONF"
    conf_poner AVISO_DIAS "${AVISO_DIAS:-30}" "$AS_CONF"
    conf_poner VERSION "$AS_VERSION" "$AS_CONF"
    conf_poner SMTP_CLAVE "${SMTP_CLAVE:-}" "$AS_SECRETOS"
    conf_poner ENTRA_SECRETO "${ENTRA_SECRETO:-}" "$AS_SECRETOS"
    ok "Configuración en $AS_CONF (secretos en $AS_SECRETOS)"
}

repositorio_postgresql() {
    if dpkg -s "postgresql-$AS_PG" >/dev/null 2>&1; then
        return 0
    fi
    if LC_ALL=C apt-cache policy "postgresql-$AS_PG" 2>/dev/null | grep -qE 'Candidate: [0-9]'; then
        return 0
    fi
    info "Moodle 5.3 requiere PostgreSQL $AS_PG: se añade el repositorio oficial apt.postgresql.org (firmado)."
    apt-get install -y -qq --no-install-recommends curl ca-certificates gnupg >/dev/null
    install -d /usr/share/postgresql-common/pgdg
    curl -fsSL https://www.postgresql.org/media/keys/ACCC4CF8.asc -o /usr/share/postgresql-common/pgdg/apt.postgresql.org.asc \
        || error "No se pudo descargar la clave del repositorio de PostgreSQL."
    local codigo huella
    huella="$(gpg --batch --show-keys --with-colons /usr/share/postgresql-common/pgdg/apt.postgresql.org.asc 2>/dev/null | awk -F: '$1 == "fpr" {print $10; exit}')"
    if [[ "$huella" != "$AS_HUELLA_PGDG" ]]; then
        rm -f /usr/share/postgresql-common/pgdg/apt.postgresql.org.asc
        error "La clave descargada del repositorio de PostgreSQL no tiene la huella esperada ($AS_HUELLA_PGDG)."
    fi
    codigo="$(. /etc/os-release && echo "$VERSION_CODENAME")"
    echo "deb [signed-by=/usr/share/postgresql-common/pgdg/apt.postgresql.org.asc] https://apt.postgresql.org/pub/repos/apt ${codigo}-pgdg main" \
        > /etc/apt/sources.list.d/pgdg.list
    cat > /etc/apt/apt.conf.d/51aulasegura-pgdg <<EOF
Unattended-Upgrade::Origins-Pattern {
    "origin=apt.postgresql.org,codename=${codigo}-pgdg";
};
EOF
    apt-get update -qq
}

fuente_verificada() {
    local dir="$1" commit="$2" head
    [[ -d "$dir/.git" ]] || error "$dir debe ser un clon de git para verificar la versión (ver docs/instalacion.md)."
    head="$(git -c safe.directory="$dir" -C "$dir" rev-parse HEAD 2>/dev/null)"
    [[ "$head" == "$commit" ]] || error "$dir está en $head y la versión verificada es $commit. No se instala."
    git -c safe.directory="$dir" -C "$dir" diff --quiet HEAD -- \
        && [[ -z "$(git -c safe.directory="$dir" -C "$dir" ls-files --others --exclude-standard)" ]] \
        || error "$dir tiene ficheros modificados o añadidos respecto al commit $commit. No se instala."
}

paquetes() {
    titulo "Paquetes del sistema"
    export DEBIAN_FRONTEND=noninteractive
    apt-get update -qq
    repositorio_postgresql
    local lista=(nginx "php$AS_PHPV-fpm" "php$AS_PHPV-cli" "php$AS_PHPV-pgsql" "php$AS_PHPV-curl" "php$AS_PHPV-gd"
        "php$AS_PHPV-intl" "php$AS_PHPV-mbstring" "php$AS_PHPV-xml" "php$AS_PHPV-zip" "php$AS_PHPV-soap"
        "php$AS_PHPV-bcmath" "php$AS_PHPV-readline" "php$AS_PHPV-opcache" "postgresql-$AS_PG" "postgresql-client-$AS_PG" git unzip
        composer ghostscript openssl ca-certificates sudo rsyslog logrotate unattended-upgrades file curl gnupg)
    if [[ "${ANTIVIRUS,,}" =~ ^(si|sí|yes)$ ]]; then
        lista+=(clamav clamav-daemon)
    fi
    [[ -n "${SYSLOG_CA:-}" ]] && lista+=(rsyslog-gnutls)
    if con_systemd; then
        lista+=(ufw fail2ban auditd chrony)
    fi
    apt-get install -y -qq --no-install-recommends "${lista[@]}" >/dev/null
    ok "Instalados: nginx, PHP $AS_PHPV, PostgreSQL y utilidades"
    if con_systemd; then
        dpkg-reconfigure -f noninteractive unattended-upgrades >/dev/null 2>&1 || true
        cat > /etc/apt/apt.conf.d/20auto-upgrades <<EOF
APT::Periodic::Update-Package-Lists "1";
APT::Periodic::Unattended-Upgrade "1";
EOF
        ok "Actualizaciones automáticas de seguridad activadas"
    fi
}

certificado_https() {
    titulo "Certificado HTTPS"
    tls_asistente "$FQDN"
    conf_poner TLS_TIPO "$AS_TLS_TIPO" "$AS_CONF"
}

base_de_datos() {
    titulo "Base de datos"
    servicio enable postgresql || true
    servicio start postgresql || true
    if command -v pg_lsclusters >/dev/null && ! pg_lsclusters -h | awk '{print $1}' | grep -qx "$AS_PG"; then
        pg_createcluster "$AS_PG" main --start >/dev/null
    fi
    local intentos=0
    local puerto
    puerto="$(pg_lsclusters -h 2>/dev/null | awk -v v="$AS_PG" '$1==v {print $3; exit}')"
    export PGPORT="${puerto:-5432}"
    until sudo -u postgres PGPORT="$PGPORT" psql -qtAc 'select 1' >/dev/null 2>&1; do
        (( intentos++ < 30 )) || error "PostgreSQL no arranca."
        sleep 1
    done
    BD_PUERTO="$(pg_lsclusters -h 2>/dev/null | awk -v v="$AS_PG" '$1==v {print $3; exit}')"
    BD_PUERTO="${BD_PUERTO:-5432}"
    BD_NOMBRE="aulasegura"
    BD_USUARIO="aulasegura"
    BD_CLAVE="$(clave_aleatoria 40 alfanumerica)"
    if sudo -u postgres psql -p "$PGPORT" -qtAc "select 1 from pg_roles where rolname='$BD_USUARIO'" | grep -q 1; then
        sudo -u postgres psql -p "$PGPORT" -q >/dev/null <<<"alter role $BD_USUARIO with login password '$BD_CLAVE'"
    else
        sudo -u postgres psql -p "$PGPORT" -q >/dev/null <<<"create role $BD_USUARIO with login password '$BD_CLAVE'"
    fi
    if ! sudo -u postgres psql -p "$PGPORT" -qtAc "select 1 from pg_database where datname='$BD_NOMBRE'" | grep -q 1; then
        sudo -u postgres createdb -p "$PGPORT" -E UTF8 -T template0 -O "$BD_USUARIO" "$BD_NOMBRE"
    fi
    sudo -u postgres psql -p "$PGPORT" -qc "revoke all on database $BD_NOMBRE from public" >/dev/null
    conf_poner BD_CLAVE "$BD_CLAVE" "$AS_SECRETOS"
    conf_poner BD_PUERTO "$BD_PUERTO" "$AS_CONF"
    ok "PostgreSQL $AS_PG (puerto $BD_PUERTO): base de datos $BD_NOMBRE, usuario $BD_USUARIO (clave aleatoria de 40 caracteres)"
}

codigo() {
    titulo "Código de la aplicación"
    [[ "$(readlink -f "$DIR_REPO")" != "$(readlink -f "$AS_REPO")" ]] \
        || error "Ejecuta el instalador desde una copia del repositorio fuera de $AS_REPO."
    install -d -m 0755 "$AS_RAIZ"
    rm -rf "$AS_REPO"
    install -d -m 0755 "$AS_REPO"
    cp -a "$DIR_REPO/." "$AS_REPO/"
    rm -rf "$AS_REPO/.git"
    chown -R root:root "$AS_REPO"
    chmod -R go-w "$AS_REPO"
    if [[ -n "$FUENTES" ]]; then
        [[ -d "$FUENTES/moodle" && -d "$FUENTES/o365" ]] || error "En $FUENTES deben existir moodle/ y o365/."
        fuente_verificada "$FUENTES/moodle" "$AS_COMMIT_MOODLE"
        fuente_verificada "$FUENTES/o365" "$AS_COMMIT_O365"
        rm -rf "$AS_MOODLE" "$AS_RAIZ/o365"
        install -d "$AS_MOODLE" "$AS_RAIZ/o365"
        cp -a "$FUENTES/moodle/." "$AS_MOODLE/"
        cp -a "$FUENTES/o365/." "$AS_RAIZ/o365/"
        ok "Moodle y plugins copiados desde $FUENTES"
    else
        info "Descargando Moodle 5.3 (commit ${AS_COMMIT_MOODLE:0:12})..."
        git_fijado "$AS_URL_MOODLE" "$AS_REF_MOODLE" "$AS_COMMIT_MOODLE" "$AS_MOODLE"
        rm -rf "$AS_RAIZ/o365"
        info "Descargando plugins de Microsoft 365 (commit ${AS_COMMIT_O365:0:12})..."
        git_fijado "$AS_URL_O365" "" "$AS_COMMIT_O365" "$AS_RAIZ/o365"
        ok "Moodle $(git -C "$AS_MOODLE" log -1 --format=%h) y plugins Microsoft $(git -C "$AS_RAIZ/o365" log -1 --format=%h)"
    fi
    instalar_plugins
    if [[ ! -f "$AS_MOODLE/vendor/autoload.php" ]]; then
        info "Instalando dependencias PHP de Moodle (composer)..."
        (cd "$AS_MOODLE" && COMPOSER_ALLOW_SUPERUSER=1 COMPOSER_HOME=/root/.composer \
            composer install --no-dev --classmap-authoritative --no-interaction --no-plugins --no-scripts -q)
    fi
    permisos_codigo
    ok "Código en $AS_MOODLE"
}

instalar_plugins() {
    local pub="$AS_MOODLE/public"
    rm -rf "$pub/auth/oidc" "$pub/local/o365" "$pub/local/aulasegura" "$pub/mod/quiz/accessrule/aulasegura"
    cp -a "$AS_RAIZ/o365/auth/oidc" "$pub/auth/oidc"
    cp -a "$AS_RAIZ/o365/local/o365" "$pub/local/o365"
    cp -a "$AS_REPO/plugins/local_aulasegura" "$pub/local/aulasegura"
    cp -a "$AS_REPO/plugins/quizaccess_aulasegura" "$pub/mod/quiz/accessrule/aulasegura"
}


datos_y_config() {
    titulo "Datos y config.php"
    install -d -m 2770 -o "$AS_USUARIO_WEB" -g "$AS_USUARIO_WEB" "$AS_DATOS"
    permisos_registros
    sello_asegurar
    local clave_act
    clave_act="$(clave_aleatoria 32 alfanumerica)"
    (umask 077; sed -e "s|@BD_NOMBRE@|$BD_NOMBRE|" -e "s|@BD_USUARIO@|$BD_USUARIO|" -e "s|@BD_CLAVE@|$BD_CLAVE|" -e "s|@BD_PUERTO@|$BD_PUERTO|" \
        -e "s|@FQDN@|$FQDN|" -e "s|@DATOS@|$AS_DATOS|" -e "s|@CLAVE_ACTUALIZACION@|$clave_act|" \
        "$AS_REPO/sistema/plantillas/config.php" > "$AS_MOODLE/config.php")
    chown root:"$AS_USUARIO_WEB" "$AS_MOODLE/config.php"
    chmod 0440 "$AS_MOODLE/config.php"
    conf_poner CLAVE_ACTUALIZACION "$clave_act" "$AS_SECRETOS"
    install -m 0644 "$AS_REPO/sistema/plantillas/php-cli.ini" "/etc/php/$AS_PHPV/cli/conf.d/90-aulasegura.ini"
    ok "config.php creado (sólo lectura para el servidor web)"
}

idioma() {
    local lang="${IDIOMA:-es}"
    [[ "$lang" == "en" ]] && return 0
    idioma_valido "$lang"
    local destino="$AS_DATOS/lang"
    sudo -u "$AS_USUARIO_WEB" mkdir -p "$destino"
    local zip
    zip="$(mktemp --suffix=.zip)"
    if [[ -n "$FUENTES" && -f "$FUENTES/idioma/$lang.zip" ]]; then
        cp "$FUENTES/idioma/$lang.zip" "$zip"
    elif ! idioma_descargar "$lang" "$zip"; then
        rm -f "$zip"
        aviso "No se pudo descargar el paquete de idioma «$lang»; se instala uno mínimo (Moodle mostrará parte en inglés)."
        aviso "Cuando haya conexión: Administración del sitio > Idioma > Paquetes de idioma, o «aulasegura idioma $lang»."
        sudo -u "$AS_USUARIO_WEB" mkdir -p "$destino/$lang"
        sudo -u "$AS_USUARIO_WEB" tee "$destino/$lang/langconfig.php" >/dev/null <<EOF
<?php
\$string['thislanguage'] = 'Español - Internacional';
\$string['thislanguageint'] = 'Spanish - International';
\$string['parentlanguage'] = '';
\$string['locale'] = 'es_ES.UTF-8';
\$string['decsep'] = ',';
\$string['thousandssep'] = '.';
\$string['strftimedatefullshort'] = '%d/%m/%Y';
\$string['strftimedatetimeshort'] = '%d/%m/%Y, %H:%M';
EOF
        return 0
    fi
    idioma_desde_zip "$zip" "$lang" || { rm -f "$zip"; error "El paquete de idioma «$lang» no es válido."; }
    rm -f "$zip"
    ok "Paquete de idioma «$lang» instalado"
}

instalar_moodle() {
    titulo "Instalación de Moodle"
    idioma
    ADMIN_CLAVE="$(clave_aleatoria 32)"
    local lang="${IDIOMA:-es}"
    [[ -f "$AS_DATOS/lang/$lang/langconfig.php" || "$lang" == "en" ]] || lang="en"
    info "Creando la base de datos de Moodle (tarda unos minutos)..."
    moodle_cli admin/cli/install_database.php --agree-license --lang="$lang" \
        --adminuser="$ADMIN_USUARIO" --adminpass="$(clave_aleatoria 32)" --adminemail="$ADMIN_EMAIL" \
        --fullname="$ORGANIZACION" --shortname="$NOMBRE_CORTO" --supportemail="$EMAIL_SOPORTE" \
        > "$AS_LOG/instalacion-moodle.log" 2>&1 || { tail -n 30 "$AS_LOG/instalacion-moodle.log"; error "Falló la instalación de Moodle."; }
    printf '%s\n' "$ADMIN_CLAVE" | moodle_cli admin/cli/reset_password.php --username="$ADMIN_USUARIO" --ignore-password-policy >/dev/null \
        || error "No se pudo fijar la contraseña de la cuenta local de seguridad."
    ok "Moodle instalado (registro en $AS_LOG/instalacion-moodle.log)"
    info "Aplicando configuración de seguridad e imagen corporativa..."
    as_cli configurar.php
    if [[ "$lang" != "en" ]]; then
        moodle_cli admin/cli/cfg.php --name=lang --set="$lang" >/dev/null
    fi
}

web() {
    titulo "Servidor web"
    touch "$AS_LOG/auditoria.log"
    chown syslog:adm "$AS_LOG/auditoria.log" 2>/dev/null || true
    chmod 0640 "$AS_LOG/auditoria.log"
    rm -f /etc/nginx/sites-enabled/default
    plantillas_aplicar
    sed -i 's/^\s*#\?\s*server_tokens .*/\tserver_tokens off;/' /etc/nginx/nginx.conf
    nginx -t >/dev/null 2>&1 || { nginx -t; error "Configuración de nginx no válida."; }
    servicio enable "php$AS_PHPV-fpm" || true
    servicio restart "php$AS_PHPV-fpm" || error "No arranca php-fpm."
    servicio enable nginx || true
    servicio restart nginx || error "No arranca nginx."
    ok "nginx (TLS 1.2/1.3, HSTS, cabeceras de seguridad) y PHP-FPM en marcha"
}

tareas() {
    titulo "Tareas programadas, copias y auditoría"
    install -m 0750 "$AS_REPO/sistema/aulasegura" /usr/local/sbin/aulasegura
    install -d -m 0755 "$AS_RAIZ/lib"
    install -m 0644 "$AS_REPO/sistema/comun.sh" "$AS_RAIZ/lib/comun.sh"
    install -d -m 0750 "${COPIAS_DIR:-/var/backups/aulasegura}"
    servicio restart rsyslog || aviso "No se pudo reiniciar rsyslog."
    if con_systemd; then
        systemctl enable --now aulasegura-cron.timer aulasegura-copia.timer >/dev/null 2>&1
        ok "Cron cada minuto y copia diaria (02:40) con systemd"
        command -v auditctl >/dev/null && ok "auditd vigila configuración, código, sistema y ejecuciones del servidor web"
        systemctl enable --now fail2ban >/dev/null 2>&1 || true
        systemctl enable --now chrony >/dev/null 2>&1 || true
    else
        local cron="$AS_MOODLE/admin/cli/cron.php"
        [[ -f "$cron" ]] || cron="$AS_MOODLE/public/admin/cli/cron.php"
        aviso "Sin systemd: programa «php $cron» cada minuto y «aulasegura copia» a diario."
    fi
    if [[ "${ANTIVIRUS,,}" =~ ^(si|sí|yes)$ ]]; then
        servicio stop clamav-freshclam || true
        freshclam --quiet >/dev/null 2>&1 || aviso "No se pudieron descargar las firmas de ClamAV ahora; se reintentará."
        servicio enable clamav-freshclam || true
        servicio start clamav-freshclam || true
        servicio enable clamav-daemon || true
        antivirus_ajustar
        servicio restart clamav-daemon || aviso "clamav-daemon no arrancó (necesita firmas)."
        local espera
        for espera in $(seq 1 60); do
            [[ -S /var/run/clamav/clamd.ctl ]] && break
            sleep 1
        done
        as_cli configurar.php >/dev/null || aviso "No se pudo volver a aplicar la configuración tras arrancar ClamAV."
    fi
    ok "Auditoría en $AS_LOG/auditoria.log (retención ${REGISTROS_DIAS:-730} días)${SYSLOG_REMOTO:+ y reenvío a $SYSLOG_REMOTO}"
}

cortafuegos() {
    (( SIN_CORTAFUEGOS )) && return 0
    con_systemd || return 0
    command -v ufw >/dev/null || return 0
    titulo "Cortafuegos"
    local ssh_puerto
    ssh_puerto="$(sshd -T 2>/dev/null | awk '/^port / {print $2; exit}')"
    ssh_puerto="${ssh_puerto:-22}"
    ufw default deny incoming >/dev/null
    ufw default allow outgoing >/dev/null
    ufw limit "$ssh_puerto/tcp" comment 'SSH' >/dev/null
    ufw allow 80/tcp comment 'HTTP (redirige a HTTPS)' >/dev/null
    ufw allow 443/tcp comment 'HTTPS' >/dev/null
    ufw --force enable >/dev/null
    ok "ufw: entrada denegada salvo SSH ($ssh_puerto), 80 y 443"
}

cursos() {
    (( SIN_CURSOS )) && return 0
    titulo "Cursos incluidos"
    local d registro
    registro="$(mktemp)"
    for d in "$AS_REPO"/cursos/*/; do
        [[ -f "$d/curso.md" ]] || continue
        [[ "$(basename "$d")" == "plantilla" ]] && continue
        if as_cli importar_curso.php --ruta="$d" --si-existe-omitir >"$registro" 2>&1; then
            ok "$(sed -n 's/^  titulo *//p' "$registro" | head -n1)"
        else
            aviso "No se pudo importar $(basename "$d"):"
            sed 's/^/      /' "$registro" >&2
        fi
    done
    rm -f "$registro"
}

credenciales() {
    local f=/root/aulasegura-credenciales.txt
    umask 077
    cat > "$f" <<EOF
Aula Segura $AS_VERSION - credenciales iniciales ($(date '+%Y-%m-%d %H:%M'))

URL:                 https://$FQDN/
Cuenta local:        $ADMIN_USUARIO
Contraseña:          $ADMIN_CLAVE

Guarda esta contraseña en el gestor de secretos de la organización y BORRA este fichero.
En el primer inicio de sesión se pedirá registrar una app TOTP (MFA).
Para entrar con la cuenta local cuando Entra ID está activo: https://$FQDN/login/index.php?noredirect=1
EOF
    chmod 0600 "$f"
}

resumen() {
    titulo "Instalación completada"
    as_cli comprobar.php || true
    echo
    info "URL:               https://$FQDN/"
    info "Cuenta local:      $ADMIN_USUARIO"
    info "Contraseña:        $ADMIN_CLAVE"
    info "                   (también en /root/aulasegura-credenciales.txt, sólo root; bórralo tras guardarla)"
    echo
    info "Siguientes pasos:"
    info "  1. Entra con la cuenta local y registra el TOTP (Preferencias > Autenticación multifactor)."
    if [[ -z "${ENTRA_TENANT:-}" ]]; then
        info "  2. Registra la aplicación en Entra ID y ejecuta «aulasegura entra» (docs/entra-id.md)."
    else
        info "  2. Completa el consentimiento de Microsoft 365 en el sitio (docs/entra-id.md, apartado 4)."
    fi
    info "  3. Crea la directiva de acceso condicional con MFA para la aplicación (docs/entra-id.md)."
    info "  4. Nombra gestores de formación: aulasegura gestor --anadir correo@dominio"
    [[ "${AS_TLS_TIPO:-}" == "autofirmado" ]] && info "  5. Sustituye el certificado autofirmado: aulasegura certificado"
    info ""
    info "Comprobación ENS en cualquier momento: aulasegura comprobar"
}

main() {
    cargar_respuestas
    comprobaciones
    preguntas
    paquetes
    guardar_configuracion
    certificado_https
    base_de_datos
    codigo
    datos_y_config
    instalar_moodle
    web
    tareas
    cortafuegos
    cursos
    if ! con_systemd; then
        moodle_cli admin/cli/cron.php >/dev/null 2>&1 || true
    else
        systemctl start aulasegura-cron.service >/dev/null 2>&1 || true
    fi
    credenciales
    resumen
}

main "$@"
