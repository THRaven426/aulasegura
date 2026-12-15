#!/usr/bin/env bash

AS_RAIZ="${AS_RAIZ:-/opt/aulasegura}"
AS_MOODLE="${AS_MOODLE:-$AS_RAIZ/moodle}"
AS_REPO="${AS_REPO:-$AS_RAIZ/repo}"
AS_DATOS="${AS_DATOS:-/var/lib/aulasegura/moodledata}"
AS_ETC="${AS_ETC:-/etc/aulasegura}"
AS_CONF="$AS_ETC/aulasegura.conf"
AS_SECRETOS="$AS_ETC/secretos.conf"
AS_TLS="$AS_ETC/tls"
AS_LOG="${AS_LOG:-/var/log/aulasegura}"
AS_REF_MOODLE="${AS_REF_MOODLE:-}"
AS_COMMIT_MOODLE="${AS_COMMIT_MOODLE:-5fdb0b5b1abfd8d1d084c616fd35d141db8ab27a}"
AS_COMMIT_O365="${AS_COMMIT_O365:-510cef2cbc098a295b7b30a360dafe0463a9187d}"
AS_HUELLA_PGDG="B97B0AFCAA1A47F044F244A07FCC7D46ACCC4CF8"
AS_URL_MOODLE="${AS_URL_MOODLE:-https://github.com/moodle/moodle.git}"
AS_URL_O365="${AS_URL_O365:-https://github.com/microsoft/o365-moodle.git}"
AS_PHP="${AS_PHP:-/usr/bin/php}"
AS_PHPV="${AS_PHPV:-8.3}"
AS_PG="${AS_PG:-17}"
AS_USUARIO_WEB="${AS_USUARIO_WEB:-www-data}"

if [[ -t 1 ]]; then
    C_OK=$'\e[32m'; C_AV=$'\e[33m'; C_ER=$'\e[31m'; C_TI=$'\e[1;36m'; C_NO=$'\e[0m'
else
    C_OK=''; C_AV=''; C_ER=''; C_TI=''; C_NO=''
fi

titulo() { printf '\n%s== %s ==%s\n' "$C_TI" "$*" "$C_NO"; }
info() { printf '  %s\n' "$*"; }
ok() { printf '  %s✔%s %s\n' "$C_OK" "$C_NO" "$*"; }
aviso() { printf '  %s!%s %s\n' "$C_AV" "$C_NO" "$*" >&2; }
error() { printf '%sERROR:%s %s\n' "$C_ER" "$C_NO" "$*" >&2; exit 1; }

es_root() { [[ $EUID -eq 0 ]] || error "Ejecuta como root (sudo)."; }

con_systemd() { [[ "$(ps -p 1 -o comm= 2>/dev/null)" == "systemd" ]]; }

servicio() {
    local accion="$1" nombre="$2"
    if con_systemd; then
        systemctl "$accion" "$nombre" >/dev/null 2>&1 || return 1
    else
        case "$accion" in
            enable|disable|daemon-reload) return 0 ;;
            *) service "$nombre" "$accion" >/dev/null 2>&1 || return 1 ;;
        esac
    fi
}

clave_aleatoria() {
    local largo="${1:-32}" tipo="${2:-compleja}" clave
    while :; do
        if [[ "$tipo" == "alfanumerica" ]]; then
            clave="$(LC_ALL=C tr -dc 'A-Za-z0-9' </dev/urandom | head -c "$largo")"
        else
            clave="$(LC_ALL=C tr -dc 'A-Za-z0-9!#%*+,.:?@^_~-' </dev/urandom | head -c "$largo")"
        fi
        [[ "$clave" =~ [a-z] && "$clave" =~ [A-Z] && "$clave" =~ [0-9] ]] || continue
        if [[ "$tipo" != "alfanumerica" && ! "$clave" =~ [^A-Za-z0-9] ]]; then
            continue
        fi
        printf '%s' "$clave"
        return 0
    done
}

conf_valor() {
    local clave="$1" fichero="${2:-$AS_CONF}"
    [[ -r "$fichero" ]] || return 0
    sed -n "s/^${clave}=\"\{0,1\}\([^\"]*\)\"\{0,1\}\s*$/\1/p" "$fichero" | tail -n1
}

conf_poner() {
    local clave="$1" valor="$2" fichero="${3:-$AS_CONF}"
    valor="${valor//\"/}"
    [[ -e "$fichero" ]] || (umask 077; : > "$fichero")
    if grep -q "^${clave}=" "$fichero"; then
        local tmp
        tmp="$(mktemp)"
        K="$clave" V="$valor" awk 'BEGIN{FS=OFS="="} $1==ENVIRON["K"] {print ENVIRON["K"] "=\"" ENVIRON["V"] "\""; next} {print}' "$fichero" > "$tmp"
        cat "$tmp" > "$fichero"
        rm -f "$tmp"
    else
        printf '%s="%s"\n' "$clave" "$valor" >> "$fichero"
    fi
}

moodle_cli() {
    local script="$1"
    shift
    local ruta="$AS_MOODLE/$script"
    [[ -f "$ruta" ]] || ruta="$AS_MOODLE/public/$script"
    sudo -u "$AS_USUARIO_WEB" -H "$AS_PHP" "$ruta" "$@"
}

as_cli() {
    local script="$1"
    shift
    moodle_cli "local/aulasegura/cli/$script" "$@"
}

preguntar() {
    local var="$1" texto="$2" defecto="${3:-}" respuesta
    if [[ -n "${!var:-}" ]]; then
        return 0
    fi
    if [[ "${AS_NO_INTERACTIVO:-0}" == "1" ]]; then
        printf -v "$var" '%s' "$defecto"
        return 0
    fi
    if [[ -n "$defecto" ]]; then
        read -r -p "  $texto [$defecto]: " respuesta </dev/tty || true
        respuesta="${respuesta:-$defecto}"
    else
        read -r -p "  $texto: " respuesta </dev/tty || true
    fi
    printf -v "$var" '%s' "$respuesta"
}

preguntar_secreto() {
    local var="$1" texto="$2" respuesta
    if [[ -n "${!var:-}" || "${AS_NO_INTERACTIVO:-0}" == "1" ]]; then
        return 0
    fi
    read -r -s -p "  $texto: " respuesta </dev/tty || true
    echo
    printf -v "$var" '%s' "$respuesta"
}

preguntar_si() {
    local texto="$1" defecto="${2:-s}" respuesta
    if [[ "${AS_NO_INTERACTIVO:-0}" == "1" ]]; then
        [[ "$defecto" == "s" ]]
        return
    fi
    read -r -p "  $texto [$( [[ $defecto == s ]] && echo S/n || echo s/N )]: " respuesta </dev/tty || true
    respuesta="${respuesta:-$defecto}"
    [[ "${respuesta,,}" =~ ^(s|si|sí|y|yes)$ ]]
}

tls_validar() {
    local cert="$1" clave="$2" fqdn="$3" cadena="${4:-}"
    local pub_cert pub_clave fin dias
    openssl x509 -in "$cert" -noout >/dev/null 2>&1 || { aviso "El certificado no es un X.509 PEM válido."; return 1; }
    openssl pkey -in "$clave" -noout >/dev/null 2>&1 || { aviso "La clave privada no es válida o está cifrada."; return 1; }
    pub_cert="$(openssl x509 -in "$cert" -noout -pubkey | openssl sha256)"
    pub_clave="$(openssl pkey -in "$clave" -pubout | openssl sha256)"
    [[ "$pub_cert" == "$pub_clave" ]] || { aviso "La clave privada no corresponde al certificado."; return 1; }
    if ! openssl x509 -in "$cert" -noout -checkhost "$fqdn" 2>/dev/null | grep -q "does match"; then
        aviso "El certificado no cubre el nombre $fqdn (revisa CN/SAN o comodín)."
        return 1
    fi
    if ! openssl x509 -in "$cert" -noout -checkend 0 >/dev/null 2>&1; then
        aviso "El certificado está caducado."
        return 1
    fi
    fin="$(openssl x509 -in "$cert" -noout -enddate | cut -d= -f2)"
    dias=$(( ( $(date -d "$fin" +%s) - $(date +%s) ) / 86400 ))
    if (( dias < 30 )); then
        aviso "El certificado caduca en $dias días ($fin)."
    else
        ok "Certificado válido para $fqdn hasta $fin ($dias días)."
    fi
    if [[ -n "$cadena" && -s "$cadena" ]]; then
        if openssl verify -untrusted "$cadena" "$cert" >/dev/null 2>&1; then
            ok "Cadena de confianza verificada contra las CA del sistema."
        elif openssl verify -CAfile "$cadena" "$cert" >/dev/null 2>&1; then
            ok "Cadena verificada con la CA aportada (CA interna)."
        else
            aviso "No se pudo verificar la cadena con los intermedios aportados."
            return 1
        fi
    else
        if openssl verify "$cert" >/dev/null 2>&1; then
            ok "Certificado de confianza para el sistema."
        else
            aviso "Falta la cadena (certificados intermedios / CA). Los navegadores pueden mostrar error."
            return 2
        fi
    fi
    return 0
}

tls_instalar() {
    local cert="$1" clave="$2" cadena="${3:-}"
    install -d -m 0750 -o root -g root "$AS_TLS"
    if [[ -n "$cadena" && -s "$cadena" ]]; then
        cat "$cert" <(echo) "$cadena" | sed '/^$/d' > "$AS_TLS/fullchain.pem.nuevo"
    else
        cp "$cert" "$AS_TLS/fullchain.pem.nuevo"
    fi
    install -m 0600 -o root -g root "$clave" "$AS_TLS/clave.pem.nuevo"
    chmod 0644 "$AS_TLS/fullchain.pem.nuevo"
    if [[ -f "$AS_TLS/fullchain.pem" ]]; then
        local marca
        marca="$(date +%Y%m%d%H%M%S)"
        cp -p "$AS_TLS/fullchain.pem" "$AS_TLS/fullchain.pem.$marca"
        cp -p "$AS_TLS/clave.pem" "$AS_TLS/clave.pem.$marca"
    fi
    mv "$AS_TLS/fullchain.pem.nuevo" "$AS_TLS/fullchain.pem"
    mv "$AS_TLS/clave.pem.nuevo" "$AS_TLS/clave.pem"
}

copias_gpg_preparar() {
    local origen="$1" huella
    [[ -n "$origen" ]] || { aviso "Las copias deben cifrarse: indica la clave pública GPG (fichero .asc o huella)."; return 1; }
    if [[ -f "$origen" ]]; then
        huella="$(gpg --batch --with-colons --import-options show-only --import "$origen" 2>/dev/null | awk -F: '$1=="fpr"{print $10; exit}')"
        [[ -n "$huella" ]] || { aviso "$origen no contiene una clave pública GPG."; return 1; }
        gpg --batch --quiet --import "$origen" 2>/dev/null || { aviso "No se pudo importar $origen."; return 1; }
    else
        huella="$(gpg --batch --with-colons --list-keys "$origen" 2>/dev/null | awk -F: '$1=="fpr"{print $10; exit}')"
        [[ -n "$huella" ]] || { aviso "No hay ninguna clave pública GPG «$origen» en el anillo de root."; return 1; }
    fi
    if ! printf 'prueba' | gpg --batch --trust-model always -r "$huella" -e >/dev/null 2>&1; then
        aviso "La clave $huella no sirve para cifrar (¿caducada o revocada?)."
        return 1
    fi
    if gpg --batch --list-secret-keys "$huella" >/dev/null 2>&1; then
        aviso "La clave privada $huella está en este servidor: guárdala fuera y bórrala de aquí (gpg --delete-secret-keys)."
    fi
    COPIAS_GPG="$huella"
}

permisos_codigo() {
    chown -R root:"$AS_USUARIO_WEB" "$AS_MOODLE"
    find "$AS_MOODLE" -type d -exec chmod 0750 {} +
    find "$AS_MOODLE" -type f -exec chmod 0640 {} +
    find "$AS_MOODLE" -name '*.sh' -type f -exec chmod 0750 {} +
    [[ -f "$AS_MOODLE/config.php" ]] && chmod 0440 "$AS_MOODLE/config.php"
    return 0
}

conf_validar() {
    local -A re=(
        [FQDN]='^[A-Za-z0-9]([A-Za-z0-9.-]{0,251}[A-Za-z0-9])?$'
        [SUBIDA_MB]='^[0-9]{1,5}$'
        [REGISTROS_DIAS]='^[0-9]{1,5}$'
        [COPIAS_DIAS]='^[0-9]{1,4}$'
        [SESION_HORAS]='^[0-9]{1,2}$'
        [SMTP_PUERTO]='^([0-9]{1,5})?$'
        [SYSLOG_REMOTO]='^([A-Za-z0-9.-]+:[0-9]{1,5})?$'
        [SYSLOG_CA]='^(/[A-Za-z0-9._/-]+)?$'
        [COPIAS_DIR]='^/[A-Za-z0-9._/-]+$'
    )
    local k v
    for k in "${!re[@]}"; do
        v="${!k-}"
        [[ -z "$v" && "$k" != "FQDN" && "$k" != "COPIAS_DIR" ]] && continue
        [[ "$v" =~ ${re[$k]} ]] || error "Valor no válido en la configuración: $k=$v"
    done
}

conf_cargar() {
    local k
    for k in FQDN SUBIDA_MB REGISTROS_DIAS COPIAS_DIAS COPIAS_DIR SESION_HORAS SMTP_PUERTO SYSLOG_REMOTO SYSLOG_CA ANTIVIRUS; do
        printf -v "$k" '%s' "$(conf_valor "$k")"
    done
    SUBIDA_MB="${SUBIDA_MB:-1024}"; REGISTROS_DIAS="${REGISTROS_DIAS:-730}"
    COPIAS_DIAS="${COPIAS_DIAS:-30}"; COPIAS_DIR="${COPIAS_DIR:-/var/backups/aulasegura}"
    conf_validar
}

plantillas_aplicar() {
    local pl="$AS_REPO/sistema/plantillas" hijos memoria cron linea=""
    conf_validar
    memoria="$(awk '/MemTotal/ {print int($2/1024)}' /proc/meminfo)"
    hijos=$(( (memoria - 2500) / 200 ))
    (( hijos < 8 )) && hijos=8
    (( hijos > 60 )) && hijos=60
    sed -e "s|@HIJOS@|$hijos|" -e "s|@SUBIDA@|${SUBIDA_MB:-1024}|g" "$pl/php-fpm.conf" > "/etc/php/$AS_PHPV/fpm/pool.d/aulasegura.conf"
    rm -f "/etc/php/$AS_PHPV/fpm/pool.d/www.conf"
    install -m 0644 "$pl/php-cli.ini" "/etc/php/$AS_PHPV/cli/conf.d/90-aulasegura.ini"
    install -d -m 0750 -o root -g adm /var/log/nginx/aulasegura
    sed -e "s|@FQDN@|$FQDN|g" -e "s|@MOODLE@|$AS_MOODLE|g" -e "s|@TLS@|$AS_TLS|g" -e "s|@DATOS@|$AS_DATOS|g" \
        -e "s|@SUBIDA@|$(( ${SUBIDA_MB:-1024} + 16 ))|g" "$pl/nginx.conf" > /etc/nginx/sites-available/aulasegura
    [[ -s /proc/net/if_inet6 ]] || sed -i '/listen \[::\]/d' /etc/nginx/sites-available/aulasegura
    install -m 0644 "$pl/nginx-php.conf" /etc/nginx/snippets/aulasegura-php.conf
    ln -sf /etc/nginx/sites-available/aulasegura /etc/nginx/sites-enabled/aulasegura
    rm -f /etc/nginx/sites-enabled/default
    if [[ -n "${SYSLOG_REMOTO:-}" ]]; then
        local host="${SYSLOG_REMOTO%:*}" puerto="${SYSLOG_REMOTO##*:}" tls=""
        if [[ -n "${SYSLOG_CA:-}" ]]; then
            [[ -r "$SYSLOG_CA" ]] || error "No se puede leer SYSLOG_CA=$SYSLOG_CA"
            install -m 0644 "$SYSLOG_CA" "$AS_ETC/syslog-ca.pem"
            linea="global(DefaultNetstreamDriverCAFile=\"$AS_ETC/syslog-ca.pem\")\n"
            tls=" StreamDriver=\"gtls\" StreamDriverMode=\"1\" StreamDriverAuthMode=\"x509/name\" StreamDriverPermittedPeers=\"$host\""
        fi
        linea+="local5.*    action(type=\"omfwd\" target=\"$host\" port=\"$puerto\" protocol=\"tcp\"$tls queue.type=\"LinkedList\" queue.filename=\"aulasegura_fwd\" queue.maxDiskSpace=\"1g\" queue.saveOnShutdown=\"on\" action.resumeRetryCount=\"-1\")"
    fi
    sed -e "s|@REMOTO@|$linea|" "$pl/rsyslog.conf" > /etc/rsyslog.d/30-aulasegura.conf
    sed -e "s|@RETENCION@|${REGISTROS_DIAS:-730}|g" "$pl/logrotate.conf" > /etc/logrotate.d/aulasegura
    permisos_registros
    sello_asegurar
    cron="$AS_MOODLE/admin/cli/cron.php"
    [[ -f "$cron" ]] || cron="$AS_MOODLE/public/admin/cli/cron.php"
    if con_systemd; then
        local u
        for u in aulasegura-cron.service aulasegura-cron.timer aulasegura-copia.service aulasegura-copia.timer aulasegura-aviso@.service; do
            sed -e "s|@CRON@|$cron|g" -e "s|@USUARIO_WEB@|$AS_USUARIO_WEB|g" -e "s|@PHP@|$AS_PHP|g" "$pl/$u" > "/etc/systemd/system/$u"
        done
        systemctl daemon-reload
        if command -v auditctl >/dev/null; then
            sed -e "s|@MOODLE@|$AS_MOODLE|g" "$pl/auditd.rules" > /etc/audit/rules.d/aulasegura.rules
            augenrules --load >/dev/null 2>&1 || aviso "No se pudieron cargar las reglas de auditd."
        fi
    fi
    antivirus_ajustar
    nginx -t >/dev/null 2>&1 || { nginx -t; error "La configuración de nginx generada no es válida."; }
}

antivirus_ajustar() {
    [[ "${ANTIVIRUS,,}" =~ ^(si|sí|yes)$ && -f /etc/clamav/clamd.conf ]] || return 0
    local limite=$(( ${SUBIDA_MB:-1024} + 16 )) k
    for k in StreamMaxLength MaxFileSize MaxScanSize; do
        sed -i "/^$k /d" /etc/clamav/clamd.conf
        echo "$k ${limite}M" >> /etc/clamav/clamd.conf
    done
    sed -i '/^AlertExceedsMax /d' /etc/clamav/clamd.conf
    echo "AlertExceedsMax true" >> /etc/clamav/clamd.conf
    id -nG clamav 2>/dev/null | grep -qw "$AS_USUARIO_WEB" || usermod -aG "$AS_USUARIO_WEB" clamav
}

sello_asegurar() {
    local clave="$AS_ETC/sello.key"
    if [[ ! -s "$clave" ]]; then
        (umask 077; openssl rand -hex 32 > "$clave.nuevo")
        mv "$clave.nuevo" "$clave"
    fi
    chown root:"$AS_USUARIO_WEB" "$clave"
    chmod 0440 "$clave"
}

permisos_registros() {
    install -d -m 0751 -o root -g adm "$AS_LOG"
    chown root:adm "$AS_LOG"
    chmod 0751 "$AS_LOG"
    install -d -m 0750 -o "$AS_USUARIO_WEB" -g adm "$AS_LOG/php"
    if [[ -f "$AS_LOG/php-error.log" && ! -e "$AS_LOG/php/php-error.log" ]]; then
        chown -h "$AS_USUARIO_WEB":adm "$AS_LOG/php-error.log"
        sudo -u "$AS_USUARIO_WEB" mv -n "$AS_LOG/php-error.log" "$AS_LOG/php/php-error.log" 2>/dev/null || rm -f "$AS_LOG/php-error.log"
    fi
}

git_fijado() {
    local url="$1" ref="$2" commit="$3" destino="$4"
    [[ "$commit" =~ ^[0-9a-f]{40}$ ]] || error "Commit no válido para $url: $commit"
    if [[ ! -d "$destino/.git" ]]; then
        rm -rf "$destino"
        git init -q "$destino"
        git -C "$destino" remote add origin "$url"
    fi
    git -C "$destino" -c protocol.version=2 fetch -q --depth 1 origin "${ref:-$commit}" \
        || git -C "$destino" -c protocol.version=2 fetch -q --depth 1 origin "$commit" \
        || error "No se pudo descargar $url ($ref $commit)."
    git -C "$destino" checkout -q --force --detach FETCH_HEAD
    [[ "$(git -C "$destino" rev-parse HEAD)" == "$commit" ]] \
        || error "$url: la versión descargada ($(git -C "$destino" rev-parse HEAD)) no es la esperada ($commit). No se instala."
}

idioma_descargar() {
    local lang="$1" zip="$2" esperado
    idioma_valido "$lang"
    esperado="$(curl -fsSL --proto '=https' --max-time 60 "https://download.moodle.org/langpack/5.3/languages.md5" \
        | awk -F, -v l="$lang" '$1==l {print $2; exit}')" || true
    [[ "$esperado" =~ ^[0-9a-f]{32}$ ]] || { aviso "No se pudo obtener la suma de comprobación del idioma «$lang»."; return 1; }
    curl -fsSL --proto '=https' --max-time 120 -o "$zip" "https://download.moodle.org/download.php/direct/langpack/5.3/$lang.zip" \
        || return 1
    if [[ "$(md5sum "$zip" | cut -d' ' -f1)" != "$esperado" ]]; then
        aviso "El paquete de idioma «$lang» no coincide con la suma publicada por Moodle; se descarta."
        return 1
    fi
}

idioma_valido() {
    [[ "$1" =~ ^[a-z]{2,3}(_[a-z]+)?$ ]] || error "Código de idioma no válido: $1"
}

idioma_desde_zip() {
    local zip="$1" lang="$2" stage r=0
    idioma_valido "$lang"
    stage="$(mktemp -d)"
    if ! unzip -qo "$zip" -d "$stage" || [[ ! -d "$stage/$lang" ]] \
            || find "$stage/$lang" ! -type f ! -type d | grep -q .; then
        rm -rf "$stage"
        return 1
    fi
    chmod -R u=rwX,g=rX,o=rX "$stage/$lang"
    tar -C "$stage" -cf - "$lang" | sudo -u "$AS_USUARIO_WEB" sh -c '
        set -e; umask 007; d="$1"; l="$2"
        mkdir -p "$d"; rm -rf "$d/.$l.nuevo"; mkdir "$d/.$l.nuevo"
        tar -C "$d/.$l.nuevo" --no-same-owner --no-same-permissions -xf -
        rm -rf "$d/$l"; mv "$d/.$l.nuevo/$l" "$d/$l"; rmdir "$d/.$l.nuevo"' _ "$AS_DATOS/lang" "$lang" || r=1
    rm -rf "$stage"
    return $r
}

tls_desde_pfx() {
    local pfx="$1" destino="$3"
    install -d -m 0700 "$destino"
    export AS_PFX_CLAVE="$2"
    local r=0
    {
        openssl pkcs12 -in "$pfx" -passin env:AS_PFX_CLAVE -nokeys -clcerts -out "$destino/cert.pem" 2>/dev/null \
            || openssl pkcs12 -legacy -in "$pfx" -passin env:AS_PFX_CLAVE -nokeys -clcerts -out "$destino/cert.pem" 2>/dev/null
    } && {
        (umask 077
        openssl pkcs12 -in "$pfx" -passin env:AS_PFX_CLAVE -nocerts -nodes -out "$destino/clave.pfx.pem" 2>/dev/null \
            || openssl pkcs12 -legacy -in "$pfx" -passin env:AS_PFX_CLAVE -nocerts -nodes -out "$destino/clave.pfx.pem" 2>/dev/null)
    } || r=1
    if (( r == 0 )); then
        openssl pkcs12 -in "$pfx" -passin env:AS_PFX_CLAVE -nokeys -cacerts -out "$destino/cadena.pem" 2>/dev/null \
            || openssl pkcs12 -legacy -in "$pfx" -passin env:AS_PFX_CLAVE -nokeys -cacerts -out "$destino/cadena.pem" 2>/dev/null \
            || true
        (umask 077; openssl pkey -in "$destino/clave.pfx.pem" -out "$destino/clave.pem" 2>/dev/null) || r=1
        rm -f "$destino/clave.pfx.pem"
    fi
    unset AS_PFX_CLAVE
    (( r == 0 )) || return 1
    chmod 0600 "$destino"/*.pem
    return 0
}

tls_autofirmado() {
    local fqdn="$1"
    install -d -m 0750 "$AS_TLS"
    openssl req -x509 -newkey rsa:3072 -sha256 -days 90 -nodes \
        -keyout "$AS_TLS/clave.pem" -out "$AS_TLS/fullchain.pem" \
        -subj "/CN=$fqdn" -addext "subjectAltName=DNS:$fqdn" >/dev/null 2>&1
    chmod 0600 "$AS_TLS/clave.pem"
    chmod 0644 "$AS_TLS/fullchain.pem"
}

tls_asistente() {
    local fqdn="$1" opcion cert clave cadena pfx clave_pfx tmp r
    echo
    info "Certificado HTTPS para $fqdn"
    info "  1) La organización ya tiene certificado: ficheros PEM (certificado, clave privada y cadena)"
    info "  2) La organización ya tiene certificado: fichero PFX/P12 exportado de Windows"
    info "  3) No hay certificado todavía: generar uno autofirmado temporal (90 días, NO apto para producción)"
    while :; do
        opcion="${AS_TLS_OPCION:-}"
        [[ -n "$opcion" ]] || read -r -p "  Opción [1]: " opcion </dev/tty || true
        opcion="${opcion:-1}"
        case "$opcion" in
            1)
                cert="${AS_TLS_CERT:-}"; clave="${AS_TLS_CLAVE:-}"; cadena="${AS_TLS_CADENA:-}"
                preguntar cert "Ruta del certificado (PEM)"
                preguntar clave "Ruta de la clave privada (PEM, sin contraseña)"
                preguntar cadena "Ruta de la cadena/intermedios (vacío si el certificado ya la incluye)" ""
                if [[ ! -r "$cert" || ! -r "$clave" ]]; then
                    [[ "${AS_NO_INTERACTIVO:-0}" == "1" ]] && error "No se pueden leer $cert o $clave."
                    aviso "No se pueden leer los ficheros."; AS_TLS_OPCION=""; AS_TLS_CERT=""; AS_TLS_CLAVE=""; continue
                fi
                r=0; tls_validar "$cert" "$clave" "$fqdn" "$cadena" || r=$?
                if (( r == 1 )) || { (( r == 2 )) && ! preguntar_si "¿Continuar sin cadena completa?" n; }; then
                    AS_TLS_OPCION=""; AS_TLS_CERT=""; AS_TLS_CLAVE=""; AS_TLS_CADENA=""
                    [[ "${AS_NO_INTERACTIVO:-0}" == "1" ]] && error "Certificado no válido."
                    continue
                fi
                tls_instalar "$cert" "$clave" "$cadena"
                AS_TLS_TIPO="organizacion"
                return 0
                ;;
            2)
                pfx="${AS_TLS_PFX:-}"; clave_pfx="${AS_TLS_PFX_CLAVE:-}"
                preguntar pfx "Ruta del fichero .pfx/.p12"
                preguntar_secreto clave_pfx "Contraseña del PFX"
                tmp="$(mktemp -d)"
                if ! tls_desde_pfx "$pfx" "$clave_pfx" "$tmp"; then
                    rm -rf "$tmp"; aviso "No se pudo abrir el PFX (¿contraseña?)."
                    AS_TLS_OPCION=""; AS_TLS_PFX=""; AS_TLS_PFX_CLAVE=""
                    [[ "${AS_NO_INTERACTIVO:-0}" == "1" ]] && error "PFX no válido."
                    continue
                fi
                r=0; tls_validar "$tmp/cert.pem" "$tmp/clave.pem" "$fqdn" "$tmp/cadena.pem" || r=$?
                if (( r == 1 )) || { (( r == 2 )) && ! preguntar_si "¿Continuar sin cadena completa?" n; }; then
                    rm -rf "$tmp"; AS_TLS_OPCION=""; AS_TLS_PFX=""; AS_TLS_PFX_CLAVE=""
                    [[ "${AS_NO_INTERACTIVO:-0}" == "1" ]] && error "Certificado no válido."
                    continue
                fi
                tls_instalar "$tmp/cert.pem" "$tmp/clave.pem" "$tmp/cadena.pem"
                rm -rf "$tmp"
                AS_TLS_TIPO="organizacion"
                return 0
                ;;
            3)
                aviso "Se generará un certificado autofirmado. Sustitúyelo con «aulasegura certificado» antes de producción."
                tls_autofirmado "$fqdn"
                AS_TLS_TIPO="autofirmado"
                return 0
                ;;
            *)
                [[ "${AS_NO_INTERACTIVO:-0}" == "1" ]] && error "AS_TLS_OPCION no válida: $opcion (1, 2 o 3)."
                AS_TLS_OPCION="" ;;
        esac
    done
}
