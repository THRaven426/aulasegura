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
AS_RAMA_MOODLE="${AS_RAMA_MOODLE:-MOODLE_503_STABLE}"
AS_RAMA_O365="${AS_RAMA_O365:-MOODLE_503_STABLE}"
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
    valor="${valor//\\/\\\\}"
    valor="${valor//\"/}"
    touch "$fichero"
    if grep -q "^${clave}=" "$fichero"; then
        local tmp
        tmp="$(mktemp)"
        awk -v k="$clave" -v v="$valor" 'BEGIN{FS=OFS="="} $1==k {print k "=\"" v "\""; next} {print}' "$fichero" > "$tmp"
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
            AS_TLS_CA_INTERNA=1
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

permisos_registros() {
    install -d -m 0751 -o root -g adm "$AS_LOG"
    chown root:adm "$AS_LOG"
    chmod 0751 "$AS_LOG"
    install -d -m 0750 -o "$AS_USUARIO_WEB" -g adm "$AS_LOG/php"
    if [[ -f "$AS_LOG/php-error.log" && ! -e "$AS_LOG/php/php-error.log" ]]; then
        mv "$AS_LOG/php-error.log" "$AS_LOG/php/php-error.log"
        chown "$AS_USUARIO_WEB":adm "$AS_LOG/php/php-error.log"
    fi
}

idioma_valido() {
    [[ "$1" =~ ^[a-z]{2,3}(_[a-z]+)?$ ]] || error "Código de idioma no válido: $1"
}

idioma_desde_zip() {
    local zip="$1" lang="$2" stage
    idioma_valido "$lang"
    stage="$(mktemp -d)"
    unzip -qo "$zip" -d "$stage" || { rm -rf "$stage"; return 1; }
    [[ -d "$stage/$lang" ]] || { rm -rf "$stage"; return 1; }
    install -d -m 2770 -o "$AS_USUARIO_WEB" -g "$AS_USUARIO_WEB" "$AS_DATOS/lang"
    rm -rf "$AS_DATOS/lang/$lang"
    cp -r "$stage/$lang" "$AS_DATOS/lang/$lang"
    chown -R "$AS_USUARIO_WEB:$AS_USUARIO_WEB" "$AS_DATOS/lang/$lang"
    rm -rf "$stage"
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
