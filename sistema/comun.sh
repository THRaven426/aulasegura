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
AS_VERSIONES="$AS_ETC/versiones.conf"
AS_VUELTA_ATRAS="${AS_VUELTA_ATRAS:-/var/lib/aulasegura/vuelta-atras}"
AS_INSTALADO="${AS_INSTALADO:-/var/lib/aulasegura/instalado}"
# Versiones verificadas, rutas de ejecución y usuario web: valores fijos que no se toman del entorno.
# shellcheck disable=SC2034
if ! [[ "$(declare -p AS_COMMIT_MOODLE 2>/dev/null)" =~ ^declare\ -[a-zA-Z]*r ]]; then
    readonly AS_REF_MOODLE="v5.3.2"
    readonly AS_COMMIT_MOODLE="07e0b772dd712500fb508b6c0515da33f323b1f6"
    readonly AS_REF_O365="MOODLE_503_STABLE"
    readonly AS_COMMIT_O365="510cef2cbc098a295b7b30a360dafe0463a9187d"
    readonly AS_HUELLA_PGDG="B97B0AFCAA1A47F044F244A07FCC7D46ACCC4CF8"
    readonly AS_URL_MOODLE="https://github.com/moodle/moodle.git"
    readonly AS_URL_O365="https://github.com/microsoft/o365-moodle.git"
    readonly AS_PHP="/usr/bin/php"
    readonly AS_USUARIO_WEB="www-data"
fi
AS_PHPV="${AS_PHPV:-8.3}"
AS_PG="${AS_PG:-17}"

AS_CREDENCIALES=/root/aulasegura-credenciales.txt
AS_NOMBRE="Aula Segura"
AS_IMAGEN_MAX_MB=5
UI_REGISTRO="${UI_REGISTRO:-}"
UI_PASO=0
UI_PASOS_TOTAL="${UI_PASOS_TOTAL:-0}"

ui_iniciar() {
    UI_TTY=0
    [[ -t 1 ]] && UI_TTY=1
    UI_UTF8=0
    case "${LC_ALL:-${LC_CTYPE:-${LANG:-}}}" in
        *[Uu][Tt][Ff]-8*|*[Uu][Tt][Ff]8*) UI_UTF8=1 ;;
    esac
    UI_ANCHO=80
    if (( UI_TTY )); then
        local columnas
        columnas="$(tput cols 2>/dev/null || true)"
        [[ "$columnas" =~ ^[0-9]+$ ]] && (( columnas >= 40 && columnas < 80 )) && UI_ANCHO="$columnas"
    fi
    if (( UI_TTY )) && [[ -z "${NO_COLOR:-}" && "${TERM:-dumb}" != "dumb" ]]; then
        C_OK=$'\e[32m'; C_AV=$'\e[33m'; C_ER=$'\e[31m'; C_TI=$'\e[1m'; C_TE=$'\e[2m'; C_AC=$'\e[36m'; C_NO=$'\e[0m'
    else
        C_OK=''; C_AV=''; C_ER=''; C_TI=''; C_TE=''; C_AC=''; C_NO=''
    fi
    if (( UI_UTF8 )); then
        M_OK='✔'; M_AV='!'; M_ER='✘'; M_IN='·'; M_SE='■'
        B_LLENO='█'; B_VACIO='░'; B_IZQ='▕'; B_DER='▏'
        R_H='─'; R_V='│'; R_SI='┌'; R_SD='┐'; R_II='└'; R_ID='┘'
        UI_GIRO=('⠋' '⠙' '⠹' '⠸' '⠼' '⠴' '⠦' '⠧' '⠇' '⠏')
    else
        M_OK='+'; M_AV='!'; M_ER='x'; M_IN='-'; M_SE='=='
        B_LLENO='#'; B_VACIO='.'; B_IZQ='['; B_DER=']'
        R_H='-'; R_V='|'; R_SI='+'; R_SD='+'; R_II='+'; R_ID='+'
        UI_GIRO=('|' '/' '-' "\\")
    fi
}
ui_iniciar

ui_repetir() {
    local n="$1" c="$2" s=""
    while (( n-- > 0 )); do s+="$c"; done
    printf '%s' "$s"
}

ui_rellenar() {
    local texto="$1" ancho="$2" largo
    # Cuenta caracteres y no bytes aunque el terminal use la configuración regional C.
    largo="$(printf '%s' "$texto" | LC_ALL=C.UTF-8 wc -m 2>/dev/null)" || largo="${#texto}"
    printf '%s%s' "$texto" "$(ui_repetir $(( ancho - largo )) ' ')"
}

ui_cabecera() {
    local linea1="$AS_NOMBRE ${AS_VERSION:-}" linea2="${1:-}" interior=$(( UI_ANCHO - 4 )) borde
    if (( ! UI_TTY )); then
        printf '%s · %s\n%s\n' "$linea1" "$linea2" "$(ui_repetir $(( ${#linea1} + ${#linea2} + 3 )) '=')"
        return 0
    fi
    borde="$(ui_repetir $(( interior + 2 )) "$R_H")"
    printf '%s%s%s%s%s\n' "$C_TE" "$R_SI" "$borde" "$R_SD" "$C_NO"
    printf '%s%s%s %s%s%s %s%s%s\n' "$C_TE" "$R_V" "$C_NO" "$C_TI" "$(ui_rellenar "$linea1" "$interior")" "$C_NO" "$C_TE" "$R_V" "$C_NO"
    printf '%s%s%s %s %s%s%s\n' "$C_TE" "$R_V" "$C_NO" "$(ui_rellenar "$linea2" "$interior")" "$C_TE" "$R_V" "$C_NO"
    printf '%s%s%s%s%s\n' "$C_TE" "$R_II" "$borde" "$R_ID" "$C_NO"
}

ui_barra() {
    local actual="$1" total="$2" ancho="${3:-20}" llenos
    (( total > 0 )) || total=1
    llenos=$(( actual * ancho / total ))
    printf '%s%s%s%s' "$B_IZQ" "$(ui_repetir "$llenos" "$B_LLENO")" "$C_TE$(ui_repetir $(( ancho - llenos )) "$B_VACIO")$C_NO" "$B_DER"
}

paso() {
    UI_PASO=$(( UI_PASO + 1 ))
    local total=$(( UI_PASOS_TOTAL > UI_PASO ? UI_PASOS_TOTAL : UI_PASO ))
    printf '\n%sPaso %d/%d%s %s %s%s%s\n' "$C_TI" "$UI_PASO" "$total" "$C_NO" "$(ui_barra "$UI_PASO" "$total")" "$C_TI" "$*" "$C_NO"
}

titulo() {
    if (( UI_TTY )); then
        printf '\n%s%s %s%s\n' "$C_TI" "$M_SE" "$*" "$C_NO"
    else
        printf '\n== %s ==\n' "$*"
    fi
}
info() { printf '  %s\n' "$*"; }
nota() {
    local -a palabras=()
    read -r -a palabras <<<"$*"
    printf '%s' "$C_TE"
    ui_lista "  " "${palabras[@]}"
    printf '%s' "$C_NO"
}
ui_mensaje() {
    local prefijo="$1" texto="$2" palabra linea="" ancho=$(( UI_ANCHO - 5 )) primera=1
    local -a palabras=()
    read -r -a palabras <<<"$texto"
    for palabra in "${palabras[@]}"; do
        if [[ -n "$linea" ]] && (( ${#linea} + ${#palabra} + 1 > ancho )); then
            if (( primera )); then printf '  %s %s\n' "$prefijo" "$linea"; else printf '    %s\n' "$linea"; fi
            primera=0
            linea=""
        fi
        linea+="${linea:+ }$palabra"
    done
    if (( primera )); then printf '  %s %s\n' "$prefijo" "$linea"; else printf '    %s\n' "$linea"; fi
}
ok() { ui_mensaje "$C_OK$M_OK$C_NO" "$*"; }
aviso() { ui_mensaje "$C_AV$M_AV$C_NO" "$*" >&2; }
fallo() { ui_mensaje "$C_ER$M_ER$C_NO" "$*" >&2; }
error() { printf '\n' >&2; ui_mensaje "$C_ER$M_ER ERROR:$C_NO" "$*" >&2; exit 1; }

plural() {
    if (( $1 == 1 )); then printf '%s %s' "$1" "$2"; else printf '%s %s' "$1" "$3"; fi
}

ui_fila() {
    local estado="$1" etiqueta="$2" detalle="${3:-}" marca color
    case "$estado" in
        ok) marca="$M_OK"; color="$C_OK" ;;
        aviso) marca="$M_AV"; color="$C_AV" ;;
        fallo) marca="$M_ER"; color="$C_ER" ;;
        *) marca="$M_IN"; color="$C_TE" ;;
    esac
    local -a palabras=()
    local linea="" palabra max=$(( UI_ANCHO - 28 )) primera=1
    read -r -a palabras <<<"$detalle"
    for palabra in "${palabras[@]}"; do
        if [[ -n "$linea" ]] && (( ${#linea} + ${#palabra} + 1 > max )); then
            ui_fila_linea "$primera" "$color" "$marca" "$etiqueta" "$linea"
            primera=0
            linea=""
        fi
        linea+="${linea:+ }$palabra"
    done
    ui_fila_linea "$primera" "$color" "$marca" "$etiqueta" "$linea"
}

ui_fila_linea() {
    if (( $1 )); then
        printf '  %s%s%s %s %s\n' "$2" "$3" "$C_NO" "$(ui_rellenar "$4" 22)" "$5"
    else
        printf '%s%s\n' "$(ui_repetir 27 ' ')" "$5"
    fi
}

ui_lista() {
    local sangria="$1" linea="" palabra max
    shift
    max=$(( UI_ANCHO - ${#sangria} - 1 ))
    for palabra in "$@"; do
        if [[ -n "$linea" ]] && (( ${#linea} + ${#palabra} + 1 > max )); then
            printf '%s%s\n' "$sangria" "$linea"
            linea=""
        fi
        linea+="${linea:+ }$palabra"
    done
    [[ -z "$linea" ]] || printf '%s%s\n' "$sangria" "$linea"
}

ui_registro_preparar() {
    local r="${UI_REGISTRO:-$AS_LOG/instalacion.log}"
    if [[ ! -w "$r" ]] && ! { [[ ! -e "$r" && -d "${r%/*}" && -w "${r%/*}" ]] && (umask 027; : > "$r"); }; then
        r="$(mktemp -t aulasegura-XXXXXX.log)"
    fi
    UI_REGISTRO="$r"
}

ui_girar() {
    local pid="$1" texto="$2" inicio="$SECONDS" i=0 max=$(( UI_ANCHO - 16 ))
    (( ${#texto} <= max )) || texto="${texto:0:max-1}…"
    while kill -0 "$pid" 2>/dev/null; do
        printf '\r  %s%s%s %s %s(%d s)%s' "$C_AC" "${UI_GIRO[i % ${#UI_GIRO[@]}]}" "$C_NO" "$texto" "$C_TE" $(( SECONDS - inicio )) "$C_NO"
        i=$(( i + 1 ))
        sleep 0.1
    done
    printf '\r\e[K'
}

ui_ejecutar() {
    local opcional=0
    if [[ "${1:-}" == "--opcional" ]]; then opcional=1; shift; fi
    local texto="$1"
    shift
    local inicio="$SECONDS" rc=0 pid linea0
    ui_registro_preparar
    linea0="$(wc -l < "$UI_REGISTRO")"
    printf '\n[%s] %s\n' "$(date '+%F %T')" "$texto" >> "$UI_REGISTRO"
    (( UI_TTY )) || info "$texto..."
    { trap - ERR INT TERM; "$@"; } </dev/null >>"$UI_REGISTRO" 2>&1 &
    pid=$!
    trap 'kill -TERM "$pid" 2>/dev/null; wait "$pid" 2>/dev/null; printf "\n"; error "Interrumpido durante: $texto (registro: $UI_REGISTRO)"' INT TERM
    (( UI_TTY )) && ui_girar "$pid" "$texto"
    wait "$pid" || rc=$?
    trap - INT TERM
    printf '[%s] código %d\n' "$(date '+%F %T')" "$rc" >> "$UI_REGISTRO"
    if (( rc == 0 )); then
        ok "$texto ${C_TE}($(( SECONDS - inicio )) s)${C_NO}"
    elif (( opcional )); then
        aviso "$texto: no se pudo completar (detalles en $UI_REGISTRO)"
    else
        fallo "$texto (código $rc). Últimas líneas del registro:"
        tail -n +"$(( linea0 + 3 ))" "$UI_REGISTRO" | sed '$d' | tail -n 15 | sed "s/^/      $R_V /" >&2
        nota "Registro completo: $UI_REGISTRO" >&2
    fi
    return "$rc"
}

es_root() { [[ $EUID -eq 0 ]] || error "Ejecuta como root (sudo)."; }

con_systemd() { [[ "$(ps -p 1 -o comm= 2>/dev/null)" == "systemd" ]]; }

# El núcleo admite auditoría (CONFIG_AUDIT). Sin ella auditd no arranca (núcleos de contenedores o de WSL).
nucleo_con_auditoria() {
    [[ -e /proc/self/loginuid ]] || return 1
    (( EUID == 0 )) && command -v auditctl >/dev/null 2>&1 || return 0
    ! auditctl -s 2>&1 | grep -qi -e 'protocol not supported' -e 'cannot open netlink audit socket'
}

nucleo_sin_auditoria_texto() {
    printf 'el núcleo no admite auditoría (CONFIG_AUDIT), así que auditd no puede arrancar: en producción usa Ubuntu Server con su núcleo'
}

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

# aulasegura.conf y secretos.conf se leen en bash (conf_valor y «source» de los ficheros de respuestas) y en
# PHP (parse_ini_file con INI_SCANNER_RAW, que no interpreta escapes, y trim de espacios y comillas en los
# extremos). conf_linea elige la única forma que ambos leen igual: entre comillas dobles si el valor no tiene
# $ ` \ ni comillas dobles; si no, entre comillas simples si no tiene comillas simples ni «;». Lo demás no
# se puede representar y se rechaza.
conf_linea() {
    local clave="$1" valor="$2"
    [[ "$valor" != *[[:cntrl:]]* ]] || return 1
    [[ "$valor" =~ ^[\ \"\'] || "$valor" =~ [\ \"\']$ ]] && return 1
    if [[ "$valor" != *[\$\`\\\"]* ]]; then
        printf '%s="%s"' "$clave" "$valor"
    elif [[ "$valor" != *\'* && "$valor" != *\;* ]]; then
        printf "%s='%s'" "$clave" "$valor"
    else
        return 1
    fi
}

conf_valor_admisible() {
    conf_linea X "$1" >/dev/null
}

conf_valor_motivo() {
    printf '%s' "no puede empezar ni terminar con espacios o comillas, ni contener tabuladores o saltos de línea, ni combinar comillas simples o «;» con \$, \`, \\ o comillas dobles"
}

conf_valor() {
    local clave="$1" fichero="${2:-$AS_CONF}" l linea="" v
    [[ -r "$fichero" ]] || return 0
    while IFS= read -r l || [[ -n "$l" ]]; do
        [[ "$l" == "$clave="* ]] && linea="$l"
    done < "$fichero"
    [[ -n "$linea" ]] || return 0
    v="${linea#*=}"
    if [[ "$v" =~ ^\"(.*)\"[[:space:]]*$ || "$v" =~ ^\'(.*)\'[[:space:]]*$ ]]; then
        v="${BASH_REMATCH[1]}"
    else
        v="${v%"${v##*[![:space:]]}"}"
    fi
    printf '%s' "$v"
}

conf_poner() {
    local clave="$1" valor="$2" fichero="${3:-$AS_CONF}" linea tmp
    [[ "$clave" =~ ^[A-Z][A-Z0-9_]*$ ]] || error "Nombre de clave de configuración no válido: $clave"
    linea="$(conf_linea "$clave" "$valor")" \
        || error "No se puede guardar $clave en $fichero: el valor $(conf_valor_motivo)."
    [[ -e "$fichero" ]] || (umask 077; : > "$fichero")
    tmp="$(mktemp)"
    K="$clave=" L="$linea" awk 'BEGIN {k = ENVIRON["K"]; l = ENVIRON["L"]}
        index($0, k) == 1 {if (!hecho) print l; hecho = 1; next}
        {print}
        END {if (!hecho) print l}' "$fichero" > "$tmp"
    cat "$tmp" > "$fichero"
    rm -f "$tmp"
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
    local var="$1" texto="$2" defecto="${3:-}" respuesta=""
    if [[ -n "${!var:-}" ]]; then
        return 0
    fi
    if [[ "${AS_NO_INTERACTIVO:-0}" == "1" ]]; then
        printf -v "$var" '%s' "$defecto"
        return 0
    fi
    if [[ -n "$defecto" ]]; then
        read -r -p "  $texto ${C_TE}[$defecto]${C_NO}: " respuesta </dev/tty || true
        respuesta="${respuesta:-$defecto}"
    else
        read -r -p "  $texto: " respuesta </dev/tty || true
    fi
    printf -v "$var" '%s' "$respuesta"
}

preguntar_valido() {
    local var="$1" texto="$2" defecto="$3" validador="$4" opcional="${5:-}"
    if [[ -n "$opcional" && -n "$defecto" ]]; then
        texto+=" («-» para quitarlo)"
    elif [[ -n "$opcional" ]]; then
        texto+=" (opcional)"
    fi
    while :; do
        printf -v "$var" '%s' ""
        preguntar "$var" "$texto" "$defecto"
        [[ -n "$opcional" && "${!var}" == "-" ]] && printf -v "$var" '%s' ""
        [[ -n "$opcional" && -z "${!var}" ]] && return 0
        "$validador" "${!var}" && return 0
        [[ "${AS_NO_INTERACTIVO:-0}" == "1" ]] && error "Valor no válido para $var en el fichero de respuestas."
        [[ "${!var}" == "$defecto" ]] && defecto=""
    done
}

preguntar_imagen() {
    local var="$1" texto="$2" tipo="${3:-}" defecto="${!1:-}" ruta
    if [[ -n "$defecto" ]]; then
        texto+=" (ruta; «-» para quitarlo)"
    else
        texto+=" (ruta; vacío para ninguno)"
    fi
    while :; do
        printf -v "$var" '%s' ""
        preguntar "$var" "$texto" "$defecto"
        ruta="${!var}"
        [[ "$ruta" == "-" ]] && ruta=""
        if [[ -z "$ruta" ]]; then
            printf -v "$var" '%s' ""
            return 0
        fi
        # shellcheck disable=SC2088
        [[ "$ruta" == "~/"* ]] && ruta="$HOME/${ruta:2}"
        ruta="$(readlink -f -- "$ruta" 2>/dev/null || printf '%s' "$ruta")"
        if imagen_valida "$ruta" "$tipo"; then
            printf -v "$var" '%s' "$ruta"
            return 0
        fi
        [[ "${AS_NO_INTERACTIVO:-0}" == "1" ]] && error "Imagen no válida en $var: ${!var}"
        [[ "${!var}" == "$defecto" ]] && defecto=""
    done
}

confirmar() {
    local texto="$1"
    if [[ "${AS_NO_INTERACTIVO:-0}" == "1" || "${AS_SI:-0}" == "1" ]]; then
        nota "Confirmación asumida (${AS_MOTIVO_SI:---si})."
        return 0
    fi
    preguntar_si "$texto" n
}

preguntar_secreto() {
    local var="$1" texto="$2" respuesta=""
    if [[ -n "${!var:-}" || "${AS_NO_INTERACTIVO:-0}" == "1" ]]; then
        return 0
    fi
    read -r -s -p "  $texto: " respuesta </dev/tty || true
    echo
    printf -v "$var" '%s' "$respuesta"
}

preguntar_si() {
    local texto="$1" defecto="${2:-s}" respuesta=""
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
    local comprobar=(-checkhost "$fqdn")
    ipv4_valida "$fqdn" && comprobar=(-checkip "$fqdn")
    if ! openssl x509 -in "$cert" -noout "${comprobar[@]}" 2>/dev/null | grep -q "does match"; then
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
    local origen="$1" modo="${2:-}" huella casa="" r=0
    local -a g=(gpg --batch)
    [[ -n "$origen" ]] || { aviso "Las copias deben cifrarse: indica la clave pública GPG (fichero .asc o huella)."; return 1; }
    if [[ -f "$origen" ]]; then
        if [[ "$modo" == "validar" ]]; then
            casa="$(mktemp -d)"
            g+=(--homedir "$casa")
        fi
        huella="$("${g[@]}" --with-colons --import-options show-only --import "$origen" 2>/dev/null | awk -F: '$1=="fpr"{print $10; exit}')"
        if [[ -z "$huella" ]]; then
            aviso "$origen no contiene una clave pública GPG."
            r=1
        elif ! "${g[@]}" --quiet --import "$origen" 2>/dev/null; then
            aviso "No se pudo importar $origen."
            r=1
        fi
    else
        huella="$(gpg --batch --with-colons --list-keys "$origen" 2>/dev/null | awk -F: '$1=="fpr"{print $10; exit}')"
        [[ -n "$huella" ]] || { aviso "No hay ninguna clave pública GPG «$origen» en el anillo de root."; return 1; }
    fi
    if (( r == 0 )) && ! printf 'prueba' | "${g[@]}" --trust-model always -r "$huella" -e >/dev/null 2>&1; then
        aviso "La clave $huella no sirve para cifrar (¿caducada o revocada?)."
        r=1
    fi
    if [[ -n "$casa" ]]; then
        gpgconf --homedir "$casa" --kill all >/dev/null 2>&1 || true
        rm -rf "${casa:?}"
    fi
    (( r == 0 )) || return 1
    if [[ "$modo" != "validar" ]] && gpg --batch --list-secret-keys "$huella" >/dev/null 2>&1; then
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
        [SESION_MINUTOS]='^(30|60|120|180|240)$'
        [SESIONES_SIMULTANEAS]='^[123]$'
        [DPO_EMAIL]="$AS_RE_CORREO"
        [SSH_ENDURECER]='^(si|no)$'
        [COPIAS]='^(si|no)$'
        [CORTAFUEGOS]='^(si|no)$'
        [SMTP_PUERTO]='^([0-9]{1,5})?$'
        [PUERTO_HTTP]='^[1-9][0-9]{0,4}$'
        [PUERTO_HTTPS]='^[1-9][0-9]{0,4}$'
        [SYSLOG_REMOTO]='^([A-Za-z0-9.-]+:[0-9]{1,5})?$'
        [SYSLOG_CA]='^(/[A-Za-z0-9._/-]+)?$'
        [COPIAS_DIR]='^/[A-Za-z0-9._/-]+$'
        [COPIAS_REMOTO]='^(([A-Za-z0-9._-]+@)?[A-Za-z0-9.-]+:/[A-Za-z0-9._/-]*)?$'
        [COLOR]='^#[0-9A-Fa-f]{6}$'
        [COLOR_ACENTO]='^#[0-9A-Fa-f]{6}$'
        [MODO_COLOR]='^(claro|oscuro|auto)$'
        [IDIOMA]='^[a-z]{2,3}(_[a-z]+)?$'
        [IDIOMAS]='^[a-z]{2,3}(_[a-z]+)?(,[a-z]{2,3}(_[a-z]+)?)*$'
    )
    local k v
    for k in "${!re[@]}"; do
        v="${!k-}"
        [[ -z "$v" && "$k" != "FQDN" && "$k" != "COPIAS_DIR" ]] && continue
        [[ "$v" =~ ${re[$k]} ]] || error "Valor no válido en la configuración: $k=$v"
    done
    puertos_web_validos "${PUERTO_HTTP:-80}" "${PUERTO_HTTPS:-443}" \
        || error "Valor no válido en la configuración: PUERTO_HTTP=${PUERTO_HTTP:-80} PUERTO_HTTPS=${PUERTO_HTTPS:-443} (1-65535 y distintos)."
    [[ -z "${SSH_ORIGEN:-}" ]] || ssh_origen_valido "$SSH_ORIGEN" 2>/dev/null \
        || error "Valor no válido en la configuración: SSH_ORIGEN=$SSH_ORIGEN (IP o redes CIDR separadas por comas)."
}

conf_cargar() {
    local k
    for k in FQDN SUBIDA_MB REGISTROS_DIAS COPIAS COPIAS_DIAS COPIAS_DIR COPIAS_REMOTO SESION_HORAS SMTP_PUERTO SYSLOG_REMOTO SYSLOG_CA ANTIVIRUS \
             COLOR COLOR_ACENTO MODO_COLOR IDIOMA IDIOMAS SESION_MINUTOS SESIONES_SIMULTANEAS DPO_EMAIL POLITICA_PRIVACIDAD \
             SSH_ORIGEN SSH_ENDURECER CORTAFUEGOS PUERTO_HTTP PUERTO_HTTPS; do
        printf -v "$k" '%s' "$(conf_valor "$k")"
    done
    PUERTO_HTTP="${PUERTO_HTTP:-80}"; PUERTO_HTTPS="${PUERTO_HTTPS:-443}"
    SUBIDA_MB="${SUBIDA_MB:-1024}"; REGISTROS_DIAS="${REGISTROS_DIAS:-730}"
    COPIAS="${COPIAS:-si}"; COPIAS_DIAS="${COPIAS_DIAS:-30}"; COPIAS_DIR="${COPIAS_DIR:-/var/backups/aulasegura}"
    sesion_minutos_resolver
    SESION_MINUTOS="${SESION_MINUTOS:-60}"; SESIONES_SIMULTANEAS="${SESIONES_SIMULTANEAS:-2}"
    SSH_ENDURECER="${SSH_ENDURECER:-si}"
    conf_validar
}

# Los ficheros de versiones anteriores traen SESION_HORAS (sin límite): se traduce a minutos con un máximo de 4 h.
sesion_minutos_resolver() {
    local h
    [[ -z "${SESION_MINUTOS:-}" && -n "${SESION_HORAS:-}" ]] || return 0
    [[ "$SESION_HORAS" =~ ^[0-9]{1,2}$ ]] || error "Valor no válido en la configuración: SESION_HORAS=$SESION_HORAS"
    h=$(( 10#$SESION_HORAS ))
    (( h < 1 )) && h=1
    (( h > 4 )) && h=4
    SESION_MINUTOS=$(( h * 60 ))
    aviso "SESION_HORAS=$SESION_HORAS está obsoleta: se usa SESION_MINUTOS=$SESION_MINUTOS (de 30 min a 4 h)."
}

AS_SESION_OPCIONES=(30 60 120 180 240)

sesion_minutos_valido() {
    local v="$1"
    [[ "$v" =~ ^[1-5]$ ]] && return 0
    [[ " ${AS_SESION_OPCIONES[*]} " == *" $v "* && -n "$v" ]] && return 0
    aviso "Elige una opción del 1 al 5 (o 30, 60, 120, 180 o 240 minutos)."
    return 1
}

sesion_minutos_de() {
    if [[ "$1" =~ ^[1-5]$ ]]; then printf '%s' "${AS_SESION_OPCIONES[$1 - 1]}"; else printf '%s' "$1"; fi
}

sesion_opcion_de() {
    local i
    for i in "${!AS_SESION_OPCIONES[@]}"; do
        [[ "${AS_SESION_OPCIONES[i]}" == "$1" ]] && { printf '%s' $(( i + 1 )); return 0; }
    done
    printf '2'
}

sesion_texto() {
    case "$1" in
        30) printf '30 min' ;;
        *) printf '%s h' $(( $1 / 60 )) ;;
    esac
}

sesiones_simultaneas_valido() {
    [[ "$1" =~ ^[123]$ ]] && return 0
    aviso "Sesiones simultáneas por usuario: 1, 2 o 3."
    return 1
}

AS_RE_CORREO='^[A-Za-z0-9._%+-]+@[A-Za-z0-9]([A-Za-z0-9.-]*[A-Za-z0-9])?\.[A-Za-z]{2,}$'

correo_valido() {
    (( ${#1} <= 254 )) && [[ "$1" =~ $AS_RE_CORREO && "$1" != *..* ]] && return 0
    aviso "Correo no válido: «$1» (p. ej. dpo@empresa.es)."
    return 1
}

si_no_valido() {
    [[ "$1" =~ ^(si|no)$ ]] && return 0
    aviso "Responde «si» o «no»."
    return 1
}

# Entero entre $2 y $3 (sin ceros a la izquierda ni signos: se usa en aritmética de bash y en plantillas).
entero_valido() {
    [[ "$1" =~ ^[1-9][0-9]{0,5}$ ]] && (( $1 >= $2 && $1 <= $3 )) && return 0
    aviso "Indica un número entre $2 y $3."
    return 1
}
subida_valida() { entero_valido "$1" 1 99999; }
registros_dias_validos() { entero_valido "$1" 1 99999; }
# Días que se conservan los registros: los de REGISTROS_DIAS, con el mismo mínimo de 365 que aplica Moodle.
registros_dias_efectivos() {
    local d="${REGISTROS_DIAS:-730}"
    registros_dias_validos "$d" || d=730
    (( d < 365 )) && d=365
    printf '%s' "$d"
}
copias_dias_validos() { entero_valido "$1" 1 9999; }
puerto_valido() { entero_valido "$1" 1 65535; }

# Puertos de nginx: HTTP (sólo redirige a HTTPS) y HTTPS. Por defecto 80 y 443.
puertos_web_validos() {
    [[ "${1-}" =~ ^[1-9][0-9]{0,4}$ && "${2-}" =~ ^[1-9][0-9]{0,4}$ ]] || return 1
    (( 10#$1 >= 1 && 10#$1 <= 65535 && 10#$2 >= 1 && 10#$2 <= 65535 && 10#$1 != 10#$2 ))
}

# Dirección pública del sitio: https://FQDN, con «:puerto» sólo si HTTPS no usa el 443.
# shellcheck disable=SC2120  # sistema/aulasegura le pasa FQDN y puerto leídos de la configuración
url_sitio() {
    local fqdn="${1:-$FQDN}" puerto="${2:-${PUERTO_HTTPS:-443}}"
    [[ "$puerto" =~ ^[1-9][0-9]{0,4}$ ]] || error "Valor no válido en la configuración: PUERTO_HTTPS=$puerto"
    if [[ "$puerto" == 443 ]]; then printf 'https://%s' "$fqdn"; else printf 'https://%s:%s' "$fqdn" "$puerto"; fi
}

# Proceso que escucha en un puerto TCP (vacío si está libre; «?» si está ocupado y no se ve cuál).
puerto_ocupado_por() {
    local lineas proc
    command -v ss >/dev/null 2>&1 || return 0
    lineas="$(ss -Hltnp "( sport = :$1 )" 2>/dev/null || true)"
    [[ -n "$lineas" ]] || return 0
    proc="$(sed -n 's/.*users:(("\([^"]*\)".*/\1/p' <<<"$lineas" | sort -u | paste -sd, -)"
    printf '%s' "${proc:-?}"
}

smtp_seguridad_valida() {
    [[ "$1" =~ ^(tls|ssl|ninguna)$ ]] && return 0
    aviso "Responde «tls», «ssl» o «ninguna»."
    return 1
}

zona_horaria_valida() {
    [[ "$1" =~ ^[A-Za-z][A-Za-z0-9_+-]*(/[A-Za-z0-9_+-]+){0,2}$ && -f "/usr/share/zoneinfo/$1" ]] && return 0
    aviso "Zona horaria no válida: «$1» (p. ej. Europe/Madrid, Atlantic/Canary)."
    return 1
}

conf_quitar() {
    local clave="$1" fichero="${2:-$AS_CONF}" tmp
    [[ -f "$fichero" ]] || return 0
    tmp="$(mktemp)"
    K="$clave=" awk 'index($0, ENVIRON["K"]) != 1' "$fichero" > "$tmp"
    cat "$tmp" > "$fichero"
    rm -f "$tmp"
}

# Completa aulasegura.conf de versiones anteriores con las claves nuevas (sesiones, SSH y copias).
conf_migrar() {
    if [[ -z "$(conf_valor SESION_MINUTOS)" ]]; then
        SESION_MINUTOS="" SESION_HORAS="$(conf_valor SESION_HORAS)"
        sesion_minutos_resolver
        conf_poner SESION_MINUTOS "${SESION_MINUTOS:-60}"
    fi
    conf_quitar SESION_HORAS
    [[ -n "$(conf_valor SESIONES_SIMULTANEAS)" ]] || conf_poner SESIONES_SIMULTANEAS 2
    [[ -n "$(conf_valor SSH_ENDURECER)" ]] || conf_poner SSH_ENDURECER si
    [[ -n "$(conf_valor COPIAS)" ]] || conf_poner COPIAS si
    return 0
}

# Política de privacidad propia: HTML o Markdown de texto, hasta 200 KB.
AS_POLITICA_MAX_KB=200

politica_valida() {
    local ruta="$1" tam ext mime
    POLITICA_EXT=""
    if [[ "$ruta" != /* || -L "$ruta" || ! -f "$ruta" || ! -r "$ruta" ]]; then
        aviso "La política de privacidad «$ruta» debe ser un fichero regular legible con ruta absoluta."
        return 1
    fi
    ext="${ruta##*.}"; ext="${ext,,}"
    case "$ext" in
        html|htm) ext="html" ;;
        md) ;;
        *) aviso "La política de privacidad debe ser un fichero .html o .md (es «$ruta»)."; return 1 ;;
    esac
    tam="$(stat -L -c %s -- "$ruta")"
    if (( tam == 0 || tam > AS_POLITICA_MAX_KB * 1024 )); then
        aviso "La política de privacidad ocupa $(( (tam + 1023) / 1024 )) KB; debe tener contenido y un máximo de $AS_POLITICA_MAX_KB KB."
        return 1
    fi
    if command -v file >/dev/null 2>&1; then
        mime="$(file -b --mime-type -- "$ruta" 2>/dev/null || true)"
        if [[ "$mime" != text/* ]]; then
            aviso "La política de privacidad debe ser texto (HTML o Markdown); tipo real: ${mime:-desconocido}."
            return 1
        fi
    elif LC_ALL=C grep -qP '\x00' -- "$ruta" 2>/dev/null; then
        aviso "La política de privacidad debe ser texto (HTML o Markdown)."
        return 1
    fi
    POLITICA_EXT="$ext"
}

politica_instalar() {
    local origen="$1" destino e
    politica_valida "$origen" || return 1
    destino="${AS_ETC:?}/politica-privacidad.$POLITICA_EXT"
    if [[ "$(readlink -f -- "$origen")" != "$(readlink -f -- "$destino" 2>/dev/null || true)" ]]; then
        install -m 0640 -o root -g "$AS_USUARIO_WEB" -- "$origen" "$destino.nuevo"
        mv -f -- "$destino.nuevo" "$destino"
    else
        chown root:"$AS_USUARIO_WEB" -- "$destino"
        chmod 0640 -- "$destino"
    fi
    for e in html md; do
        [[ "$e" == "$POLITICA_EXT" ]] || rm -f -- "${AS_ETC:?}/politica-privacidad.$e"
    done
    POLITICA_DESTINO="$destino"
}

politica_guardar() {
    local e
    if [[ -n "${POLITICA_PRIVACIDAD:-}" ]]; then
        politica_instalar "$POLITICA_PRIVACIDAD" || error "No se pudo copiar la política de privacidad."
        POLITICA_PRIVACIDAD="$POLITICA_DESTINO"
    else
        for e in html md; do
            rm -f -- "${AS_ETC:?}/politica-privacidad.$e"
        done
    fi
}

preguntar_politica() {
    local defecto="${POLITICA_PRIVACIDAD:-}" ruta texto="Política de privacidad propia (.html o .md; vacío: la incluida)"
    [[ -n "$defecto" ]] && texto+=" («-» para quitarla)"
    while :; do
        POLITICA_PRIVACIDAD=""
        preguntar POLITICA_PRIVACIDAD "$texto" "$defecto"
        ruta="$POLITICA_PRIVACIDAD"
        [[ "$ruta" == "-" ]] && ruta=""
        if [[ -z "$ruta" ]]; then
            POLITICA_PRIVACIDAD=""
            return 0
        fi
        # shellcheck disable=SC2088
        [[ "$ruta" == "~/"* ]] && ruta="$HOME/${ruta:2}"
        [[ "$ruta" == /* && ! -L "$ruta" ]] && ruta="$(readlink -f -- "$ruta" 2>/dev/null || printf '%s' "$ruta")"
        if politica_valida "$ruta"; then
            POLITICA_PRIVACIDAD="$ruta"
            return 0
        fi
        [[ "${AS_NO_INTERACTIVO:-0}" == "1" ]] && error "POLITICA_PRIVACIDAD no válida: $ruta"
        [[ "$POLITICA_PRIVACIDAD" == "$defecto" ]] && defecto=""
    done
}

plantillas_aplicar() {
    local pl="$AS_REPO/sistema/plantillas" hijos memoria cron linea=""
    conf_validar
    memoria="$(awk '/MemTotal/ {print int($2/1024)}' /proc/meminfo)"
    hijos=$(( (memoria - 2500) / 200 ))
    (( hijos < 8 )) && hijos=8
    (( hijos > 60 )) && hijos=60
    sed -e "s|@HIJOS@|$hijos|" -e "s|@SUBIDA@|${SUBIDA_MB:-1024}|g" -e "s|@USUARIO_WEB@|$AS_USUARIO_WEB|g" \
        -e "s|@BASEDIR@|$AS_MOODLE/:$AS_DATOS/:$AS_ETC/:/tmp/:/usr/share/php/:/var/run/clamav/:/run/clamav/:/dev/log:/dev/urandom|" \
        "$pl/php-fpm.conf" > "/etc/php/$AS_PHPV/fpm/pool.d/aulasegura.conf"
    rm -f "/etc/php/$AS_PHPV/fpm/pool.d/www.conf"
    install -m 0644 "$pl/php-cli.ini" "/etc/php/$AS_PHPV/cli/conf.d/90-aulasegura.ini"
    nginx_sitio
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
    sed -e "s|@RETENCION@|$(registros_dias_efectivos)|g" "$pl/logrotate.conf" > /etc/logrotate.d/aulasegura
    permisos_registros
    sello_asegurar
    cron="$AS_MOODLE/admin/cli/cron.php"
    [[ -f "$cron" ]] || cron="$AS_MOODLE/public/admin/cli/cron.php"
    if con_systemd; then
        local u
        for u in aulasegura-cron.service aulasegura-cron.timer aulasegura-copia.service aulasegura-copia.timer aulasegura-red.service aulasegura-red.timer aulasegura-aviso@.service; do
            sed -e "s|@CRON@|$cron|g" -e "s|@USUARIO_WEB@|$AS_USUARIO_WEB|g" -e "s|@PHP@|$AS_PHP|g" -e "s|@REPO@|$AS_REPO|g" "$pl/$u" > "/etc/systemd/system/$u"
        done
        systemctl daemon-reload
    fi
    auditd_aplicar
    fail2ban_aplicar
    if [[ -n "$(conf_valor BD_PUERTO)" ]]; then
        postgresql_registro "$(conf_valor BD_PUERTO)" || aviso "No se pudo activar log_connections/log_disconnections en PostgreSQL."
    fi
    antivirus_ajustar
    nginx -t >/dev/null 2>&1 || { nginx -t; error "La configuración de nginx generada no es válida."; }
}

nginx_sitio() {
    local pl="$AS_REPO/sistema/plantillas" ocsp="" sitio=/etc/nginx/sites-available/aulasegura
    install -d -m 0750 -o root -g adm /var/log/nginx/aulasegura
    if tls_ocsp_posible "$AS_TLS/fullchain.pem"; then
        ocsp="    ssl_stapling on;\n    ssl_stapling_verify on;\n    ssl_trusted_certificate /etc/ssl/certs/ca-certificates.crt;\n    resolver $(resolutor_dns) valid=300s ipv6=$([[ -s /proc/net/if_inet6 ]] && echo on || echo off);\n    resolver_timeout 5s;\n"
    fi
    sed -e "s|@FQDN@|$FQDN|g" -e "s|@MOODLE@|$AS_MOODLE|g" -e "s|@TLS@|$AS_TLS|g" -e "s|@DATOS@|$AS_DATOS|g" \
        -e "s|@URL@|$(url_sitio)|g" -e "s|@PUERTO_HTTP@|${PUERTO_HTTP:-80}|g" -e "s|@PUERTO_HTTPS@|${PUERTO_HTTPS:-443}|g" \
        -e "s|@SUBIDA@|$(( ${SUBIDA_MB:-1024} + 16 ))|g" -e "s|^@OCSP@$|$ocsp|" "$pl/nginx.conf" > "$sitio"
    [[ -s /proc/net/if_inet6 ]] || sed -i '/listen \[::\]/d' "$sitio"
    install -m 0644 "$pl/nginx-php.conf" /etc/nginx/snippets/aulasegura-php.conf
    ln -sf "$sitio" /etc/nginx/sites-enabled/aulasegura
    rm -f /etc/nginx/sites-enabled/default
    nginx_global
}

nginx_global() {
    local f=/etc/nginx/nginx.conf
    [[ -f "$f" ]] || return 0
    sed -i -e 's/^\(\s*\)#\?\s*server_tokens .*/\1server_tokens off;/' \
        -e 's/^\(\s*\)ssl_protocols .*/\1ssl_protocols TLSv1.2 TLSv1.3;/' \
        -e 's/^\(\s*\)ssl_prefer_server_ciphers .*/\1ssl_prefer_server_ciphers off;/' "$f"
}

resolutor_dns() {
    local ns
    ns="$(awk '$1 == "nameserver" && $2 !~ /:/ {print $2; exit}' /etc/resolv.conf 2>/dev/null)"
    printf '%s' "${ns:-127.0.0.53}"
}

tls_ocsp_posible() {
    local cert="$1"
    [[ -r "$cert" ]] || return 1
    [[ "$(openssl x509 -in "$cert" -noout -subject -nameopt RFC2253 2>/dev/null | sed 's/^subject=//')" \
        != "$(openssl x509 -in "$cert" -noout -issuer -nameopt RFC2253 2>/dev/null | sed 's/^issuer=//')" ]] || return 1
    [[ -n "$(openssl x509 -in "$cert" -noout -ocsp_uri 2>/dev/null)" ]] || return 1
    openssl verify -untrusted "$cert" "$cert" >/dev/null 2>&1
}

postgresql_registro() {
    local puerto="${1:-}"
    [[ "$puerto" =~ ^[0-9]+$ ]] || return 1
    sudo -u postgres psql -p "$puerto" -qtA -v ON_ERROR_STOP=1 >/dev/null <<'EOF'
alter system set log_connections = on;
alter system set log_disconnections = on;
select pg_reload_conf();
EOF
}

fail2ban_aplicar() {
    local pl="$AS_REPO/sistema/plantillas"
    [[ -d /etc/fail2ban/jail.d && -d /etc/fail2ban/filter.d ]] || return 0
    install -m 0644 "$pl/fail2ban-filtro.conf" /etc/fail2ban/filter.d/aulasegura-acceso.conf
    sed "s|@PUERTOS_WEB@|${PUERTO_HTTP:-80},${PUERTO_HTTPS:-443}|g" "$pl/fail2ban-jail.conf" > /etc/fail2ban/jail.d/aulasegura.conf
    chmod 0644 /etc/fail2ban/jail.d/aulasegura.conf
    # fail2ban no arranca una cárcel cuyo logpath no existe (y la recarga falla): en una instalación nueva
    # nginx aún no ha creado su registro y rsyslog aún no ha escrito en el de auditoría.
    install -d -m 0750 -o root -g adm /var/log/nginx/aulasegura
    [[ -e /var/log/nginx/aulasegura/error.log ]] || install -m 0640 -o root -g adm /dev/null /var/log/nginx/aulasegura/error.log
    if [[ -d "$AS_LOG" && ! -e "$AS_LOG/auditoria.log" ]]; then
        install -m 0640 -o root -g adm /dev/null "$AS_LOG/auditoria.log"
        chown syslog:adm "$AS_LOG/auditoria.log" 2>/dev/null || true
    fi
    if servicio_activo fail2ban; then
        fail2ban-client reload >/dev/null 2>&1 || aviso "fail2ban no aceptó la configuración (fail2ban-client -t)."
    fi
}

auditd_conf_poner() {
    local f=/etc/audit/auditd.conf
    if grep -Eq "^\s*$1\s*=" "$f"; then
        sed -i -E "s|^\s*$1\s*=.*|$1 = $2|" "$f"
    else
        printf '%s = %s\n' "$1" "$2" >> "$f"
    fi
}

auditd_aplicar() {
    local pl="$AS_REPO/sistema/plantillas" reglas=/etc/audit/rules.d/aulasegura.rules tmp marca="" priv ejecutable
    command -v auditctl >/dev/null && [[ -d /etc/audit/rules.d ]] || return 0
    nucleo_con_auditoria || return 0
    [[ "$(uname -m)" == "x86_64" ]] && marca="x86"
    tmp="$(mktemp)"
    {
        sed -e "s|@MOODLE@|$AS_MOODLE|g" "$pl/auditd.rules" \
            | if [[ -n "$marca" ]]; then sed 's/^@X86@//'; else sed '/^@X86@/d'; fi
        for priv in kmod:modulos setfacl:perm_chng chacl:perm_chng chcon:perm_chng usermod:usermod; do
            ejecutable="$(command -v "${priv%%:*}" 2>/dev/null || true)"
            [[ "$ejecutable" == /* ]] || continue
            printf -- '-a always,exit -F path=%s -F perm=x -F auid>=1000 -F auid!=unset -k aulasegura_%s\n' "$ejecutable" "${priv#*:}"
        done
        while IFS= read -r priv; do
            printf -- '-a always,exit -F path=%s -F perm=x -F auid>=1000 -F auid!=unset -k aulasegura_privilegiados\n' "$priv"
        done < <(find /usr/bin /usr/sbin /usr/lib /usr/libexec -xdev -type f -perm /6000 2>/dev/null | sort)
    } > "$tmp"
    if [[ -f /etc/audit/auditd.conf ]]; then
        local antes
        antes="$(sha256sum < /etc/audit/auditd.conf)"
        auditd_conf_poner max_log_file_action keep_logs
        auditd_conf_poner space_left_action email
        auditd_conf_poner action_mail_acct root
        if [[ "$(sha256sum < /etc/audit/auditd.conf)" != "$antes" ]] && servicio_activo auditd; then
            servicio reload auditd || aviso "No se pudo recargar auditd: reinícialo para aplicar auditd.conf."
        fi
    fi
    install -m 0640 "$pl/auditd-final.rules" /etc/audit/rules.d/99-aulasegura-final.rules
    if cmp -s "$tmp" "$reglas" && auditctl -l 2>/dev/null | grep -q aulasegura_codigo; then
        rm -f "$tmp"
        return 0
    fi
    install -m 0640 "$tmp" "$reglas"
    rm -f "$tmp"
    if auditctl -s 2>/dev/null | grep -q '^enabled 2'; then
        aviso "Las reglas de auditd son inmutables hasta reiniciar: las nuevas se aplicarán en el próximo arranque."
    else
        augenrules --load >/dev/null 2>&1 || aviso "No se pudieron cargar las reglas de auditd (augenrules --load)."
    fi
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

registro_preparar() {
    local f="$1"
    if [[ -e "$f" ]]; then
        chown root:adm "$f" 2>/dev/null || true
        chmod 0640 "$f" 2>/dev/null || true
    else
        install -m 0640 -o root -g adm /dev/null "$f" 2>/dev/null || true
    fi
}

permisos_registros() {
    install -d -m 0751 -o root -g adm "$AS_LOG"
    chown root:adm "$AS_LOG"
    chmod 0751 "$AS_LOG"
    install -d -m 0750 -o "$AS_USUARIO_WEB" -g adm "$AS_LOG/php"
    local f
    for f in operaciones.log copias.log ordenes.log instalacion.log; do
        registro_preparar "$AS_LOG/$f"
    done
    if [[ -f "$AS_LOG/php-error.log" && ! -e "$AS_LOG/php/php-error.log" ]]; then
        chown -h "$AS_USUARIO_WEB":adm "$AS_LOG/php-error.log"
        sudo -u "$AS_USUARIO_WEB" mv -n "$AS_LOG/php-error.log" "$AS_LOG/php/php-error.log" 2>/dev/null || rm -f "$AS_LOG/php-error.log"
    fi
}

# Descarga exactamente el commit fijado desde la URL oficial (por commit; si el servidor no lo admite, por la
# referencia) y no da por buena la descarga si el HEAD no es ese commit o si git fsck encuentra objetos dañados.
git_fijado() {
    local url="$1" ref="$2" commit="$3" destino="$4"
    [[ "$commit" =~ ^[0-9a-f]{40}$ ]] || error "Commit no válido para $url: $commit"
    if [[ ! -d "$destino/.git" ]]; then
        rm -rf "$destino"
        git init -q "$destino"
        git -C "$destino" remote add origin "$url"
    fi
    git -C "$destino" remote set-url origin "$url"
    git -C "$destino" -c protocol.version=2 fetch -q --depth 1 origin "$commit" \
        || { [[ -n "$ref" ]] && git -C "$destino" -c protocol.version=2 fetch -q --depth 1 origin "$ref"; } \
        || error "No se pudo descargar $url (${ref:+$ref }$commit)."
    git -C "$destino" checkout -q --force --detach FETCH_HEAD
    [[ "$(git -C "$destino" rev-parse HEAD)" == "$commit" ]] \
        || error "$url: la versión descargada ($(git -C "$destino" rev-parse HEAD)) no es la esperada ($commit). No se instala."
    git -C "$destino" fsck --full --strict --no-dangling --no-progress >/dev/null 2>&1 \
        || error "$url: git fsck encuentra objetos dañados o no válidos en $destino. No se instala."
}

fuente_git_config_segura() {
    local dir="$1" clave
    while IFS= read -r clave; do
        [[ "$clave" =~ ^(core\.(repositoryformatversion|filemode|bare|logallrefupdates|ignorecase|precomposeunicode|symlinks)|remote\.[^.]+\.(url|fetch|tagopt|promisor|partialclonefilter)|branch\.[^.]+\.(remote|merge)|extensions\.(objectformat|partialclone)|gc\.auto)$ ]] \
            || { printf '%s' "$clave"; return 1; }
    done < <(git config --file "$dir/.git/config" --name-only --list 2>/dev/null | tr 'A-Z' 'a-z')
}

fuente_verificada() {
    local dir="$1" commit="$2" head extra clave
    local -a g=(env GIT_CONFIG_NOSYSTEM=1 GIT_CONFIG_GLOBAL=/dev/null GIT_NO_REPLACE_OBJECTS=1 GIT_ATTR_NOSYSTEM=1
        git -c safe.directory="$dir" -c core.fileMode=true -c core.fsmonitor=false -c core.hooksPath=/dev/null
        -c core.untrackedCache=false -c protocol.allow=never -C "$dir")
    [[ -d "$dir/.git" && ! -L "$dir/.git" ]] || error "$dir debe ser un clon de git para verificar la versión (ver docs/instalacion.md)."
    [[ ! -e "$dir/.git/objects/info/alternates" && ! -e "$dir/.git/commondir" ]] \
        || error "$dir usa objetos de otro repositorio (alternates o worktree enlazado). Usa un clon independiente."
    clave="$(fuente_git_config_segura "$dir")" \
        || error "$dir/.git/config contiene «$clave», que no se admite en un clon verificado (filtros, hooks u órdenes). Usa un clon recién hecho."
    head="$("${g[@]}" rev-parse --verify 'HEAD^{commit}' 2>/dev/null || true)"
    [[ "$head" == "$commit" ]] || error "$dir está en ${head:-ninguna versión} y la versión verificada es $commit. No se instala."
    "${g[@]}" fsck --full --strict --no-dangling --no-progress >/dev/null 2>&1 \
        || error "$dir: git fsck --full --strict encuentra objetos dañados o no válidos. No se instala."
    extra="$("${g[@]}" status --porcelain=v1 --ignored=matching --untracked-files=all 2>/dev/null | head -n 5 || true)"
    if [[ -n "$extra" ]] || ! "${g[@]}" diff --quiet --no-ext-diff --no-textconv HEAD -- 2>/dev/null; then
        error "$dir tiene ficheros modificados, añadidos o ignorados (vendor/ incluido) respecto al commit $commit (${extra//$'\n'/, }). Déjalo limpio con «git -C $dir clean -xdff && git -C $dir checkout -f $commit». No se instala."
    fi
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

idioma_codigo_ok() {
    [[ "$1" =~ ^[a-z]{2,3}(_[a-z]+)?$ ]]
}

idioma_valido() {
    idioma_codigo_ok "$1" || error "Código de idioma no válido: $1"
}

idioma_desde_zip() {
    local zip="$1" lang="$2" stage r=0
    idioma_valido "$lang"
    stage="$(mktemp -d)"
    chmod 0711 "$stage"
    install -d -m 0700 -o nobody -g nogroup "$stage/z"
    install -m 0400 -o nobody -g nogroup "$zip" "$stage/paquete.zip"
    if ! sudo -u nobody bash -c 'ulimit -f 204800 && unzip -q "$1" -d "$2"' _ "$stage/paquete.zip" "$stage/z" \
            || [[ ! -d "$stage/z/$lang" ]] \
            || [[ "$(find "$stage/z" -mindepth 1 -maxdepth 1 -printf '%f\n')" != "$lang" ]] \
            || find "$stage/z/$lang" ! -type f ! -type d | grep -q .; then
        rm -rf "$stage"
        return 1
    fi
    stage="$stage/z"
    chmod -R u=rwX,g=rX,o=rX "$stage/$lang"
    tar -C "$stage" -cf - "$lang" | sudo -u "$AS_USUARIO_WEB" sh -c '
        set -e; umask 007; d="$1"; l="$2"
        mkdir -p "$d"; rm -rf "$d/.$l.nuevo"; mkdir "$d/.$l.nuevo"
        tar -C "$d/.$l.nuevo" --no-same-owner --no-same-permissions -xf -
        rm -rf "$d/$l"; mv "$d/.$l.nuevo/$l" "$d/$l"; rmdir "$d/.$l.nuevo"' _ "$AS_DATOS/lang" "$lang" || r=1
    rm -rf "${stage%/z}"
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

# Nombre alternativo del certificado: IP:… para una dirección IPv4; DNS:… para un nombre (localhost también por 127.0.0.1).
tls_san() {
    if ipv4_valida "$1"; then
        printf 'IP:%s' "$1"
    elif [[ "${1,,}" == "localhost" ]]; then
        printf 'DNS:localhost,IP:127.0.0.1'
    else
        printf 'DNS:%s' "$1"
    fi
}

tls_autofirmado() {
    local fqdn="$1"
    install -d -m 0750 "$AS_TLS"
    openssl req -x509 -newkey rsa:3072 -sha256 -days 90 -nodes \
        -keyout "$AS_TLS/clave.pem" -out "$AS_TLS/fullchain.pem" \
        -subj "/CN=$fqdn" -addext "subjectAltName=$(tls_san "$fqdn")" >/dev/null 2>&1
    chmod 0600 "$AS_TLS/clave.pem"
    chmod 0644 "$AS_TLS/fullchain.pem"
}

tls_decidir() {
    if [[ "${AS_TLS_DIFERIDO:-0}" == "1" ]]; then
        AS_TLS_PENDIENTE=("$@")
    elif [[ "$1" == "autofirmado" ]]; then
        tls_autofirmado "$2"
    else
        tls_instalar "$@"
    fi
}

tls_aplicar() {
    local -a pendiente=("${AS_TLS_PENDIENTE[@]}")
    if [[ "${pendiente[0]:-}" == "autofirmado" ]]; then
        tls_autofirmado "${pendiente[1]}"
    else
        tls_instalar "${pendiente[@]}"
    fi
    if [[ -n "${AS_TLS_TEMPORAL:-}" ]]; then
        rm -rf "${AS_TLS_TEMPORAL:?}"
        AS_TLS_TEMPORAL=""
    fi
}

composer_instalar() {
    local cache="${1:-}"
    local -a entorno=(COMPOSER_ALLOW_SUPERUSER=1 COMPOSER_HOME=/root/.composer)
    if [[ -n "$cache" ]]; then
        [[ -d "$cache" ]] || { echo "No existe la caché de composer $cache."; return 1; }
        entorno+=(COMPOSER_CACHE_DIR="$cache" COMPOSER_DISABLE_NETWORK=1)
        echo "Dependencias tomadas de la caché $cache (sin red)."
    fi
    cd "$AS_MOODLE" || return 1
    env "${entorno[@]}" composer validate --no-check-all --no-check-publish --no-interaction || return 1
    rm -rf "${AS_MOODLE:?}/vendor"
    env "${entorno[@]}" composer install --no-dev --classmap-authoritative --no-interaction --no-plugins --no-scripts
}

composer_auditar() {
    cd "$AS_MOODLE" || return 1
    local extra=()
    # El composer de Ubuntu 24.04 (2.7) no conoce --abandoned: con la opción, la auditoría no llegaba a hacerse.
    COMPOSER_ALLOW_SUPERUSER=1 COMPOSER_HOME=/root/.composer composer audit --help 2>/dev/null \
        | grep -q -- '--abandoned' && extra+=(--abandoned=report)
    COMPOSER_ALLOW_SUPERUSER=1 COMPOSER_HOME=/root/.composer \
        composer audit --locked --no-dev --no-interaction --no-plugins "${extra[@]}" --format=plain
}

tls_asistente() {
    local fqdn="$1" opcion cert clave cadena pfx clave_pfx tmp r
    echo
    info "Certificado HTTPS para $fqdn"
    info "  1) Ya hay certificado: ficheros PEM (certificado, clave privada y cadena)"
    info "  2) Ya hay certificado: fichero PFX/P12 exportado de Windows"
    info "  3) No hay certificado: autofirmado temporal de 90 días (NO para producción)"
    while :; do
        opcion="${AS_TLS_OPCION:-}"
        if [[ -z "$opcion" ]]; then
            [[ "${AS_NO_INTERACTIVO:-0}" == "1" ]] && error "Falta AS_TLS_OPCION en el fichero de respuestas (1, 2 o 3)."
            read -r -p "  Opción [1]: " opcion </dev/tty || true
        fi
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
                tls_decidir "$cert" "$clave" "$cadena"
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
                tls_decidir "$tmp/cert.pem" "$tmp/clave.pem" "$tmp/cadena.pem"
                if [[ "${AS_TLS_DIFERIDO:-0}" == "1" ]]; then
                    AS_TLS_TEMPORAL="$tmp"
                else
                    rm -rf "${tmp:?}"
                fi
                AS_TLS_TIPO="organizacion"
                return 0
                ;;
            3)
                aviso "Se usará un certificado autofirmado: cámbialo con «aulasegura certificado»."
                tls_decidir autofirmado "$fqdn"
                AS_TLS_TIPO="autofirmado"
                return 0
                ;;
            *)
                [[ "${AS_NO_INTERACTIVO:-0}" == "1" ]] && error "AS_TLS_OPCION no válida: $opcion (1, 2 o 3)."
                AS_TLS_OPCION="" ;;
        esac
    done
}

# IPv4 en notación decimal con puntos (sin ceros a la izquierda).
ipv4_valida() {
    local o
    local -a octetos=()
    [[ "$1" =~ ^[0-9]{1,3}(\.[0-9]{1,3}){3}$ ]] || return 1
    IFS=. read -r -a octetos <<<"$1"
    for o in "${octetos[@]}"; do
        [[ "$o" =~ ^(0|[1-9][0-9]*)$ ]] && (( o <= 255 )) || return 1
    done
}

# «localhost» o una IPv4 en lugar del nombre DNS: sólo para instalaciones de prueba.
fqdn_de_prueba() {
    [[ "${1,,}" == "localhost" ]] || ipv4_valida "$1"
}

fqdn_valido() {
    local f="$1" etiqueta="" valida=0
    local -a etiquetas=()
    if fqdn_de_prueba "$f"; then
        [[ "$f" != "0.0.0.0" ]] && return 0
        aviso "0.0.0.0 no es una dirección válida para el servidor."
        return 1
    fi
    if (( ${#f} <= 253 )) && [[ "$f" == *.* && "$f" != *..* && "$f" != .* && "$f" != *. ]]; then
        IFS=. read -r -a etiquetas <<<"$f"
        valida=1
        for etiqueta in "${etiquetas[@]}"; do
            [[ "$etiqueta" =~ ^[A-Za-z0-9]([A-Za-z0-9-]{0,61}[A-Za-z0-9])?$ ]] || valida=0
        done
        [[ "${etiquetas[-1]}" =~ ^[0-9]+$ ]] && valida=0
    fi
    (( valida )) && return 0
    aviso "Nombre DNS no válido: «$1» (nombre completo con dominio; letras, números y guiones, sin guion al principio ni al final de cada parte). Para pruebas se admite «localhost» o una dirección IPv4."
    return 1
}

fqdn_aviso_prueba() {
    fqdn_de_prueba "$1" || return 0
    aviso "«$1» sólo sirve para pruebas, NO para producción: Entra ID, los correos y los certificados necesitan un nombre DNS de la organización."
}

usuario_valido() {
    [[ "$1" =~ ^[a-z0-9._-]{3,30}$ ]] && return 0
    aviso "Usuario no válido: «$1» (3 a 30 minúsculas, números, . _ -)."
    return 1
}

color_valido() {
    [[ "$1" =~ ^#[0-9A-Fa-f]{6}$ ]] && return 0
    aviso "Color no válido: «$1». Usa el formato #RRGGBB (p. ej. #111111)."
    return 1
}

modo_color_valido() {
    [[ "$1" =~ ^(claro|oscuro|auto)$ ]] && return 0
    aviso "Modo de color no válido: «$1». Usa claro, oscuro o auto."
    return 1
}

texto_corto_valido() {
    if (( ${#1} > 300 )); then
        aviso "El texto es demasiado largo (${#1} caracteres; máximo 300)."
        return 1
    fi
    if [[ "$1" == *[[:cntrl:]]* || "$1" == *'"'* || "$1" == *\\* ]]; then
        aviso "El texto no puede contener comillas dobles, barras invertidas ni caracteres de control."
        return 1
    fi
}

idioma_principal_valido() {
    idioma_codigo_ok "$1" && return 0
    aviso "Código de idioma no válido: «$1» (p. ej. es, en, ca, gl, eu, pt_br)."
    return 1
}

idiomas_lista() {
    local entrada="${1,,}" codigo
    local -a codigos
    read -r -a codigos <<<"${entrada//,/ }"
    for codigo in "${codigos[@]}"; do
        printf '%s\n' "$codigo"
    done
}

idiomas_validos() {
    local codigo n=0
    while IFS= read -r codigo; do
        n=$(( n + 1 ))
        idioma_principal_valido "$codigo" || return 1
    done < <(idiomas_lista "$1")
    (( n > 0 )) && return 0
    aviso "Indica al menos un idioma (p. ej. es,en)."
    return 1
}

idiomas_normalizar() {
    local lista="$1" principal="$2" codigo resultado=""
    while IFS= read -r codigo; do
        [[ ",$resultado," == *",$codigo,"* ]] || resultado+="${resultado:+,}$codigo"
    done < <(idiomas_lista "$principal,$lista")
    printf '%s' "$resultado"
}

imagen_tipo() {
    local ruta="$1" mime cabecera
    if command -v file >/dev/null 2>&1; then
        mime="$(file -b --mime-type -- "$ruta" 2>/dev/null || true)"
    else
        cabecera="$(od -An -tx1 -N12 -- "$ruta" 2>/dev/null | tr -d ' \n')"
        case "$cabecera" in
            89504e470d0a1a0a*) mime="image/png" ;;
            ffd8ff*) mime="image/jpeg" ;;
            52494646????????57454250) mime="image/webp" ;;
            00000100*) mime="image/vnd.microsoft.icon" ;;
            *) mime="desconocido" ;;
        esac
    fi
    IMAGEN_MIME="${mime:-desconocido}"
    case "$IMAGEN_MIME" in
        image/png) IMAGEN_EXT="png" ;;
        image/jpeg) IMAGEN_EXT="jpg" ;;
        image/webp) IMAGEN_EXT="webp" ;;
        image/vnd.microsoft.icon|image/x-icon) IMAGEN_EXT="ico" ;;
        *) IMAGEN_EXT=""; return 1 ;;
    esac
}

imagen_valida() {
    local ruta="$1" tipo="${2:-}" tam max=$(( AS_IMAGEN_MAX_MB * 1024 * 1024 )) admitidos="PNG, JPG o WebP"
    [[ "$tipo" == "ico" ]] && admitidos="PNG, JPG, WebP o ICO"
    IMAGEN_EXT=""
    if [[ "$ruta" != /* || ! -f "$ruta" || ! -r "$ruta" ]]; then
        aviso "No existe o no se puede leer la imagen «$ruta»."
        return 1
    fi
    tam="$(stat -L -c %s -- "$ruta")"
    if (( tam == 0 || tam > max )); then
        aviso "La imagen «$ruta» ocupa $(( (tam + 1023) / 1024 )) KB; el máximo es $AS_IMAGEN_MAX_MB MB."
        return 1
    fi
    imagen_tipo "$ruta" || true
    if [[ -z "$IMAGEN_EXT" || ( "$IMAGEN_EXT" == "ico" && "$tipo" != "ico" ) ]]; then
        aviso "«$ruta» no es una imagen $admitidos (tipo real: $IMAGEN_MIME)."
        IMAGEN_EXT=""
        return 1
    fi
}

imagen_instalar() {
    local origen="$1" nombre="$2" tipo="${3:-}" destino e
    imagen_valida "$origen" "$tipo" || return 1
    destino="${AS_ETC:?}/${nombre:?}.$IMAGEN_EXT"
    if [[ "$(readlink -f -- "$origen")" != "$(readlink -f -- "$destino" 2>/dev/null || true)" ]]; then
        install -m 0640 -o root -g "$AS_USUARIO_WEB" -- "$origen" "$destino.nuevo"
        mv -f -- "$destino.nuevo" "$destino"
    else
        chown root:"$AS_USUARIO_WEB" -- "$destino"
        chmod 0640 -- "$destino"
    fi
    for e in png jpg jpeg webp ico; do
        [[ "$e" == "$IMAGEN_EXT" ]] || rm -f -- "${AS_ETC:?}/${nombre:?}.$e"
    done
    IMAGEN_DESTINO="$destino"
}

AS_CLAVES_APARIENCIA=(COLOR COLOR_ACENTO MODO_COLOR LOGO IMAGEN_ACCESO FAVICON TEXTO_ACCESO TEXTO_ACCESO_EN PIE_TEXTO)

explicar() {
    [[ "${AS_NO_INTERACTIVO:-0}" == "1" ]] || nota "$*"
}

preguntas_apariencia() {
    titulo "Apariencia"
    explicar "Todo esto se puede cambiar después en la web (Panel de formación > Apariencia)"
    explicar "o con «aulasegura apariencia». Imágenes: PNG, JPG o WebP de hasta $AS_IMAGEN_MAX_MB MB."
    explicar "Color de la interfaz: blanco y negro por defecto, o el corporativo."
    preguntar_valido COLOR "Color principal (#RRGGBB)" "${COLOR:-#111111}" color_valido
    explicar "Botones y enlaces destacados; vacío para usar el principal."
    preguntar_valido COLOR_ACENTO "Color de acento (#RRGGBB)" "${COLOR_ACENTO:-}" color_valido opcional
    explicar "Modo inicial; cada usuario puede cambiarlo. «auto» sigue al sistema del usuario."
    preguntar_valido MODO_COLOR "Modo de color (claro/oscuro/auto)" "${MODO_COLOR:-auto}" modo_color_valido
    explicar "Logotipo de la organización en la cabecera y en los certificados."
    preguntar_imagen LOGO "Logotipo"
    explicar "Imagen de fondo de la pantalla de inicio de sesión."
    preguntar_imagen IMAGEN_ACCESO "Imagen de acceso"
    explicar "Icono de la pestaña del navegador (admite también ICO)."
    preguntar_imagen FAVICON "Icono del navegador" ico
    explicar "Mensaje de bienvenida en la pantalla de acceso (máx. 300 caracteres)."
    preguntar_valido TEXTO_ACCESO "Texto de acceso" "${TEXTO_ACCESO:-}" texto_corto_valido opcional
    explicar "El mismo mensaje en inglés, para quien use la plataforma en inglés (opcional)."
    preguntar_valido TEXTO_ACCESO_EN "Texto de acceso en inglés" "${TEXTO_ACCESO_EN:-}" texto_corto_valido opcional
    explicar "Pie de página, p. ej. aviso legal o contacto (máx. 300 caracteres)."
    preguntar_valido PIE_TEXTO "Pie de página" "${PIE_TEXTO:-}" texto_corto_valido opcional
}

preguntas_idiomas() {
    titulo "Idiomas"
    explicar "Cada usuario elige su idioma en sus preferencias; los cursos pueden tener una versión por idioma."
    explicar "Idioma por defecto del sitio y de los usuarios nuevos."
    preguntar_valido IDIOMA "Idioma principal (es, en, ca, gl, eu...)" "${IDIOMA:-es}" idioma_principal_valido
    explicar "Idiomas que se instalan y se ofrecen a los usuarios, separados por comas."
    preguntar_valido IDIOMAS "Idiomas disponibles" "${IDIOMAS:-es,en}" idiomas_validos
    IDIOMAS="$(idiomas_normalizar "$IDIOMAS" "$IDIOMA")"
}

apariencia_guardar() {
    local par clave nombre tipo k e
    for par in LOGO:logo IMAGEN_ACCESO:acceso FAVICON:favicon; do
        clave="${par%%:*}"; nombre="${par#*:}"; tipo=""
        [[ "$clave" == "FAVICON" ]] && tipo="ico"
        if [[ -n "${!clave:-}" ]]; then
            imagen_instalar "${!clave}" "$nombre" "$tipo" || error "No se pudo copiar la imagen de $clave."
            printf -v "$clave" '%s' "$IMAGEN_DESTINO"
        else
            for e in png jpg jpeg webp ico; do
                rm -f -- "${AS_ETC:?}/${nombre:?}.$e"
            done
        fi
    done
    for k in "${AS_CLAVES_APARIENCIA[@]}"; do
        conf_poner "$k" "${!k:-}" "$AS_CONF"
    done
}

idioma_instalar() {
    local lang="$1" fuentes="${2:-}" zip r=0
    idioma_valido "$lang"
    [[ "$lang" == "en" ]] && return 0
    zip="$(mktemp --suffix=.zip)"
    if [[ -n "$fuentes" && -f "$fuentes/idioma/$lang.zip" ]]; then
        echo "Paquete de idioma tomado de $fuentes/idioma/$lang.zip"
        cp -- "$fuentes/idioma/$lang.zip" "$zip"
    else
        [[ -z "$fuentes" ]] || echo "No existe $fuentes/idioma/$lang.zip; se intenta descargar."
        idioma_descargar "$lang" "$zip" || r=1
    fi
    if (( r == 0 )); then
        idioma_desde_zip "$zip" "$lang" || { echo "El paquete de idioma «$lang» no es válido."; r=1; }
    fi
    rm -f -- "$zip"
    return "$r"
}

AS_PLUGINS_PROPIOS=(
    "local_aulasegura:local/aulasegura:obligatorio"
    "quizaccess_aulasegura:mod/quiz/accessrule/aulasegura:obligatorio"
    "theme_aulasegura:theme/aulasegura:opcional"
)

plugins_copiar() {
    local pub="${AS_MOODLE:?}/public" p origen destino uso
    rm -rf "$pub/auth/oidc" "$pub/local/o365"
    cp -a "${AS_RAIZ:?}/o365/auth/oidc" "$pub/auth/oidc"
    cp -a "$AS_RAIZ/o365/local/o365" "$pub/local/o365"
    for p in "${AS_PLUGINS_PROPIOS[@]}"; do
        IFS=: read -r origen destino uso <<<"$p"
        origen="${AS_REPO:?}/plugins/${origen:?}"
        destino="$pub/${destino:?}"
        if [[ ! -d "$origen" ]]; then
            [[ "$uso" == "obligatorio" ]] && error "Falta el plugin $origen."
            aviso "No se encuentra $origen; se omite (se usará el tema por defecto de Moodle)."
            continue
        fi
        rm -rf "$destino"
        cp -a "$origen" "$destino"
    done
}

plugins_rutas() {
    local p destino
    printf '%s\n' public/auth/oidc public/local/o365
    for p in "${AS_PLUGINS_PROPIOS[@]}"; do
        destino="${p#*:}"
        printf 'public/%s\n' "${destino%%:*}"
    done
}

credenciales_borrar() {
    [[ -e "$AS_CREDENCIALES" ]] || { info "No existe $AS_CREDENCIALES."; return 0; }
    shred -u -z -n 3 -- "$AS_CREDENCIALES" 2>/dev/null || rm -f -- "$AS_CREDENCIALES"
    ok "$AS_CREDENCIALES sobrescrito y borrado."
}

fqdn_local_asegurar() {
    local fqdn="$1"
    [[ -n "$fqdn" ]] || return 0
    [[ -z "$(getent ahosts "$fqdn" 2>/dev/null)" ]] || return 0
    printf '127.0.1.1\t%s\t# Aula Segura: el servidor debe poder llegar a su propio nombre\n' "$fqdn" >> /etc/hosts
    aviso "$fqdn no resolvía desde el servidor: añadido a /etc/hosts (127.0.1.1). Dalo de alta también en el DNS."
}

# Vigilancia de la IP del servidor (aulasegura-red.timer): estado y aviso que muestra Ubuntu al iniciar sesión.
AS_RED_ESTADO="${AS_RED_ESTADO:-/var/lib/aulasegura/ip-servidor.conf}"
AS_RED_MOTD="${AS_RED_MOTD:-/run/motd.d/90-aulasegura-ip}"

# IPv4 de las interfaces, una por línea: «IP INTERFAZ dhcp|fija». El núcleo marca «dynamic» las que caducan (DHCP).
red_direcciones() {
    LC_ALL=C ip -4 -o addr show 2>/dev/null | awk '{
        split($4, ip, "/"); tipo = "fija"
        for (i = 5; i <= NF; i++) if ($i == "dynamic") tipo = "dhcp"
        print ip[1], $2, tipo}'
}

red_ip_local() {
    red_direcciones | awk -v ip="$1" '$1 == ip {e = 1} END {exit !e}'
}

# IP principal del servidor e interfaz («IP INTERFAZ»): la de la ruta por defecto con menor métrica. Sin ruta por
# defecto, la primera que no sea local, de contenedores, de máquinas virtuales ni de una VPN. Vacío si no hay red.
red_principal() {
    local ruta interfaz="" ip=""
    ruta="$(LC_ALL=C ip -4 -o route show default 2>/dev/null | awk '{
        dev = ""; src = "-"; m = 0
        for (i = 1; i < NF; i++) {
            if ($i == "dev") dev = $(i + 1)
            if ($i == "src") src = $(i + 1)
            if ($i == "metric") m = $(i + 1)
        }
        if (dev != "" && (mejor == "" || m + 0 < min)) {mejor = dev " " src; min = m + 0}
    } END {print mejor}')"
    if [[ -n "$ruta" ]]; then
        interfaz="${ruta%% *}"; ip="${ruta##* }"
        [[ "$ip" != "-" ]] || ip="$(red_direcciones | awk -v d="$interfaz" '$2 == d && !e {print $1; e = 1}')"
    else
        read -r ip interfaz < <(red_direcciones \
            | awk '$1 !~ /^127\./ && $2 !~ /^(docker|br-|veth|virbr|lxc|lxd|tun|tap|wg)/ && !e {print $1, $2; e = 1}') || true
    fi
    ipv4_valida "$ip" || return 0
    printf '%s %s\n' "$ip" "$interfaz"
}

# La IP la ha dado un servidor DHCP: dirección con caducidad o ruta por defecto recibida por DHCP para esa IP.
red_por_dhcp() {
    local ip="$1" interfaz tipo
    read -r interfaz tipo < <(red_direcciones | awk -v ip="$ip" '$1 == ip && !e {print $2, $3; e = 1}') || true
    [[ -n "$interfaz" ]] || return 1
    [[ "$tipo" == "dhcp" ]] && return 0
    LC_ALL=C ip -4 -o route show default dev "$interfaz" 2>/dev/null \
        | awk -v ip="$ip" '/ proto dhcp( |$)/ {src = ""; for (i = 1; i < NF; i++) if ($i == "src") src = $(i + 1)
            if (src == "" || src == ip) e = 1} END {exit !e}'
}

red_interfaz_de() {
    red_direcciones | awk -v ip="$1" '$1 == ip && !e {print $2; e = 1}'
}

# Estado de la IP para el instalador y «comprobar», como «estado|texto». Vacío si el sitio sólo es local.
red_diagnostico() {
    local fqdn="$1" ip="" interfaz mac
    [[ "${fqdn,,}" != "localhost" && "$fqdn" != 127.* ]] || return 0
    if ! command -v ip >/dev/null 2>&1; then
        printf 'aviso|no se puede comprobar si es fija (falta la orden «ip», paquete iproute2)\n'
        return 0
    fi
    read -r ip _ < <(red_principal) || true
    if ipv4_valida "$fqdn"; then
        if ! red_ip_local "$fqdn"; then
            printf 'aviso|%s no es de ninguna interfaz de este equipo%s: sólo es correcto si otro equipo se la redirige (NAT)\n' \
                "$fqdn" "${ip:+ (tiene $ip)}"
            return 0
        fi
        ip="$fqdn"
    fi
    if [[ -z "$ip" ]]; then
        printf 'aviso|no se encuentra ninguna IPv4 de red\n'
        return 0
    fi
    interfaz="$(red_interfaz_de "$ip")"
    if red_por_dhcp "$ip"; then
        mac="$(cat "/sys/class/net/$interfaz/address" 2>/dev/null || true)"
        printf 'dhcp|%s (%s) asignada por DHCP: puede cambiar y dejar el sitio inaccesible. Resérvala en el router o servidor DHCP%s o ponla fija; si ya está reservada, no hay que hacer nada\n' \
            "$ip" "$interfaz" "${mac:+ (MAC $mac)}"
    else
        printf 'ok|%s (%s), fija\n' "$ip" "$interfaz"
    fi
}

red_cambio_pasos() {
    local fqdn="$1" ip="$2"
    if ipv4_valida "$fqdn"; then
        printf 'Recupera la IP %s o cambia la dirección del sitio: pon FQDN="%s" en %s y ejecuta «sudo aulasegura configurar» y «sudo aulasegura certificado».' "$fqdn" "$ip" "$AS_CONF"
    else
        printf 'Comprueba que el DNS de %s apunta a %s y ejecuta «sudo aulasegura configurar» para dar por buena la IP nueva.' "$fqdn" "$ip"
    fi
}

red_estado_guardar() {
    install -d -m 0755 "$(dirname "$AS_RED_ESTADO")"
    conf_poner "$1" "$2" "$AS_RED_ESTADO"
}

# IP que tenía el servidor si ya no la tiene; vacío si no ha cambiado o no se sabe.
red_ip_perdida() {
    local ref
    [[ -f "$AS_RED_ESTADO" && "$(conf_valor NOMBRE "$AS_RED_ESTADO")" == "$1" ]] || return 0
    ref="$(conf_valor REFERENCIA "$AS_RED_ESTADO")"
    ipv4_valida "$ref" || return 0
    red_ip_local "$ref" || printf '%s' "$ref"
}

red_temporizador_aplicar() {
    con_systemd || return 0
    systemctl enable --now aulasegura-red.timer >/dev/null 2>&1
}

AS_ENTRA_DIR="$AS_ETC/entra"
AS_ENTRA_ENLACE_CLAVE="aulasegura-entra-clave.pem"
AS_ENTRA_ENLACE_CERT="aulasegura-entra-certificado.pem"

entra_metodo_valido() {
    [[ "$1" =~ ^(secreto|certificado)$ ]] && return 0
    aviso "Indica «secreto» o «certificado»."
    return 1
}

entra_huella() {
    openssl x509 -in "$1" -noout -fingerprint -sha1 2>/dev/null | sed 's/^[^=]*=//; s/://g'
}

entra_caducidad() {
    openssl x509 -in "$1" -noout -enddate 2>/dev/null | sed 's/^notAfter=//'
}

entra_par_valido() {
    local cert="$1" clave="$2" bits
    openssl x509 -in "$cert" -noout -checkend 2592000 >/dev/null 2>&1 \
        || { aviso "$cert no es un certificado X.509 PEM o caduca en menos de 30 días."; return 1; }
    openssl pkey -in "$clave" -noout -passin pass: >/dev/null 2>&1 \
        || { aviso "$clave no es una clave privada PEM sin contraseña."; return 1; }
    [[ "$(openssl x509 -in "$cert" -noout -pubkey | openssl sha256)" == "$(openssl pkey -in "$clave" -pubout -passin pass: | openssl sha256)" ]] \
        || { aviso "La clave privada no corresponde al certificado."; return 1; }
    bits="$(openssl x509 -in "$cert" -noout -text 2>/dev/null | sed -n 's/.*Public-Key: (\([0-9]*\) bit).*/\1/p' | head -n1)"
    openssl x509 -in "$cert" -noout -text 2>/dev/null | grep -q 'rsaEncryption' && [[ "${bits:-0}" -ge 2048 ]] \
        || { aviso "Entra ID necesita un certificado RSA de 2048 bits o más."; return 1; }
}

entra_certificado_guardar() {
    local cert="$1" clave="$2" sufijo="$3"
    install -d -m 0750 -o root -g "$AS_USUARIO_WEB" "$AS_ENTRA_DIR"
    (umask 077; openssl pkey -in "$clave" -passin pass: -out "$AS_ENTRA_DIR/.clave$sufijo.tmp") || return 1
    openssl x509 -in "$cert" -out "$AS_ENTRA_DIR/.certificado$sufijo.tmp" || return 1
    chown root:"$AS_USUARIO_WEB" "$AS_ENTRA_DIR/.clave$sufijo.tmp" "$AS_ENTRA_DIR/.certificado$sufijo.tmp"
    chmod 0440 "$AS_ENTRA_DIR/.clave$sufijo.tmp"
    chmod 0444 "$AS_ENTRA_DIR/.certificado$sufijo.tmp"
    mv -f "$AS_ENTRA_DIR/.clave$sufijo.tmp" "$AS_ENTRA_DIR/clave$sufijo.pem"
    mv -f "$AS_ENTRA_DIR/.certificado$sufijo.tmp" "$AS_ENTRA_DIR/certificado$sufijo.pem"
}

entra_certificado_crear() {
    local fqdn="$1" dias="${2:-730}" tmp r=0
    [[ "$dias" =~ ^[0-9]{1,4}$ ]] && (( dias >= 30 )) || { aviso "Días de validez no válidos: $dias."; return 1; }
    install -d -m 0750 -o root -g "$AS_USUARIO_WEB" "$AS_ENTRA_DIR"
    tmp="$(mktemp -d -p "$AS_ENTRA_DIR")"
    openssl req -x509 -newkey rsa:3072 -sha256 -days "$dias" -nodes -subj "/CN=Aula Segura $fqdn" \
        -keyout "$tmp/clave.pem" -out "$tmp/certificado.pem" >/dev/null 2>&1 \
        && entra_certificado_guardar "$tmp/certificado.pem" "$tmp/clave.pem" "-pendiente" || r=1
    shred -u -- "$tmp/clave.pem" 2>/dev/null || true
    rm -rf -- "$tmp"
    return "$r"
}

entra_certificado_importar() {
    local cert="$1" clave="$2"
    entra_par_valido "$cert" "$clave" || return 1
    entra_certificado_guardar "$cert" "$clave" "-pendiente"
}

entra_certificado_activar() {
    [[ -f "$AS_ENTRA_DIR/clave-pendiente.pem" && -f "$AS_ENTRA_DIR/certificado-pendiente.pem" ]] || return 0
    if [[ -f "$AS_ENTRA_DIR/certificado.pem" ]]; then
        mv -f "$AS_ENTRA_DIR/certificado.pem" "$AS_ENTRA_DIR/certificado-anterior.pem"
    fi
    [[ -f "$AS_ENTRA_DIR/clave.pem" ]] && { shred -u -- "$AS_ENTRA_DIR/clave.pem" 2>/dev/null || rm -f -- "$AS_ENTRA_DIR/clave.pem"; }
    mv -f "$AS_ENTRA_DIR/clave-pendiente.pem" "$AS_ENTRA_DIR/clave.pem"
    mv -f "$AS_ENTRA_DIR/certificado-pendiente.pem" "$AS_ENTRA_DIR/certificado.pem"
}

entra_certificado_publicar() {
    local d="$AS_DATOS/microsoft_certs"
    [[ -f "$AS_ENTRA_DIR/clave.pem" && -f "$AS_ENTRA_DIR/certificado.pem" ]] || return 0
    sudo -u "$AS_USUARIO_WEB" mkdir -p "$d"
    chmod 0750 "$d"
    ln -sfn "$AS_ENTRA_DIR/clave.pem" "$d/$AS_ENTRA_ENLACE_CLAVE"
    ln -sfn "$AS_ENTRA_DIR/certificado.pem" "$d/$AS_ENTRA_ENLACE_CERT"
}

servicio_activo() {
    if con_systemd; then
        systemctl is-active --quiet "$1"
    else
        service "$1" status >/dev/null 2>&1
    fi
}

ssh_ipv4_valida() {
    local o
    local -a p=()
    [[ "$1" =~ ^[0-9]{1,3}(\.[0-9]{1,3}){3}$ ]] || return 1
    IFS=. read -r -a p <<<"$1"
    for o in "${p[@]}"; do
        (( 10#$o <= 255 )) || return 1
    done
}

ssh_ipv6_valida() {
    local ip="$1" g n=0 sin
    local -a grupos=()
    [[ "$ip" =~ ^[0-9A-Fa-f:]+$ && "$ip" == *:* && "$ip" != *:::* ]] || return 1
    sin="${ip//::/}"
    (( ${#ip} - ${#sin} <= 2 )) || return 1
    [[ "$ip" == :* && "$ip" != ::* ]] && return 1
    [[ "$ip" == *: && "$ip" != *:: ]] && return 1
    IFS=: read -r -a grupos <<<"$ip"
    for g in "${grupos[@]}"; do
        [[ -z "$g" ]] && continue
        (( ${#g} <= 4 )) || return 1
        n=$(( n + 1 ))
    done
    if [[ "$ip" == *::* ]]; then (( n <= 7 )); else (( n == 8 )); fi
}

ssh_prefijo_ok() {
    [[ -z "$1" ]] && return 0
    [[ "$1" =~ ^[0-9]{1,3}$ ]] && (( 10#$1 >= 1 && 10#$1 <= $2 ))
}

ssh_origen_lista() {
    local v="${1//[[:space:]]/}"
    local -a partes=()
    IFS=, read -r -a partes <<<"$v"
    (( ${#partes[@]} )) && printf '%s\n' "${partes[@]}"
    [[ "$v" != *, ]] || printf '\n'
}

# Lista separada por comas de IP o redes CIDR (IPv4 o IPv6) desde las que se admite SSH.
ssh_origen_valido() {
    local o ip prefijo n=0
    while IFS= read -r o; do
        n=$(( n + 1 ))
        ip="${o%/*}"; prefijo=""
        [[ "$o" == */* ]] && prefijo="${o#*/}"
        if ssh_ipv4_valida "$ip"; then
            ssh_prefijo_ok "$prefijo" 32 && continue
        elif ssh_ipv6_valida "$ip"; then
            ssh_prefijo_ok "$prefijo" 128 && continue
        fi
        aviso "Origen SSH no válido: «$o» (IP o red CIDR IPv4/IPv6, p. ej. 10.0.0.0/24 o 2001:db8::/48; vacío = cualquiera)."
        return 1
    done < <(ssh_origen_lista "$1")
    (( n > 0 )) && return 0
    aviso "Indica al menos una IP o red, o déjalo vacío para admitir cualquier origen."
    return 1
}

ssh_origen_normalizar() {
    local v="${1//[[:space:]]/}"
    printf '%s' "${v//,,/,}"
}

AS_SSHD_DROPIN="${AS_SSHD_DROPIN:-/etc/ssh/sshd_config.d/00-aulasegura.conf}"
AS_SSH_RAIZ="${AS_SSH_RAIZ:-}"

ssh_passwd() {
    if [[ -n "$AS_SSH_RAIZ" ]]; then
        cat -- "$AS_SSH_RAIZ/etc/passwd" 2>/dev/null
    else
        getent passwd 2>/dev/null || cat /etc/passwd
    fi
}

ssh_tiene_claves() {
    local home="$1" f
    [[ -n "$home" ]] || return 1
    for f in "$AS_SSH_RAIZ$home/.ssh/authorized_keys" "$AS_SSH_RAIZ$home/.ssh/authorized_keys2"; do
        [[ -f "$f" && ! -L "$f" ]] && grep -Eq '^[[:space:]]*[^#[:space:]]' -- "$f" 2>/dev/null && return 0
    done
    return 1
}

ssh_es_sudo() {
    local usuario="$1" gid="$2" grupos f
    grupos="$(if [[ -n "$AS_SSH_RAIZ" ]]; then cat -- "$AS_SSH_RAIZ/etc/group" 2>/dev/null; else getent group sudo admin 2>/dev/null; fi)"
    awk -F: -v u="$usuario" -v g="$gid" '($1 == "sudo" || $1 == "admin") && ($3 == g || ("," $4 ",") ~ ("," u ",")) {e = 1}
        END {exit !e}' <<<"$grupos" && return 0
    for f in "$AS_SSH_RAIZ/etc/sudoers" "$AS_SSH_RAIZ"/etc/sudoers.d/*; do
        [[ -f "$f" ]] || continue
        awk -v u="$usuario" '$1 == u {e = 1} END {exit !e}' "$f" 2>/dev/null && return 0
    done
    return 1
}

# Decide cómo se entra por SSH sin dejar fuera a nadie: sólo se quitan las contraseñas si una cuenta de
# administración tiene clave y quien instala (SUDO_USER) no depende de su contraseña.
ssh_decidir() {
    local nombre uid gid home shell instalador="${SUDO_USER:-}" root_claves=0 hay_admin=0 instalador_claves=0
    local -a admin_claves=()
    while IFS=: read -r nombre _ uid gid _ home shell; do
        [[ "$uid" =~ ^[0-9]+$ ]] || continue
        [[ "$shell" == */nologin || "$shell" == */false ]] && continue
        if [[ "$nombre" == "root" ]]; then
            ssh_tiene_claves "$home" && root_claves=1
            continue
        fi
        (( uid >= 1000 || uid == 0 )) || continue
        if [[ "$nombre" == "$instalador" ]] && ssh_tiene_claves "$home"; then
            instalador_claves=1
        fi
        ssh_es_sudo "$nombre" "$gid" || continue
        hay_admin=1
        ssh_tiene_claves "$home" && admin_claves+=("$nombre")
    done < <(ssh_passwd)
    SSH_DEC_AVISO=""
    if (( ${#admin_claves[@]} )); then
        SSH_DEC_ROOT="no"; SSH_DEC_CLAVE="no"
        SSH_DEC_MOTIVO="Cuentas con sudo y clave SSH: ${admin_claves[*]}. Se desactivan el acceso directo de root y las contraseñas."
    elif (( root_claves )); then
        SSH_DEC_ROOT="prohibit-password"; SSH_DEC_CLAVE="no"
        SSH_DEC_MOTIVO="Sólo root tiene clave SSH: root entra sólo con clave y se desactivan las contraseñas."
        SSH_DEC_AVISO="Se recomienda una cuenta personal con sudo y clave SSH; después, «aulasegura configurar» desactivará el acceso directo de root."
    else
        SSH_DEC_CLAVE="yes"
        if (( hay_admin )); then SSH_DEC_ROOT="no"; else SSH_DEC_ROOT="prohibit-password"; fi
        SSH_DEC_MOTIVO="Ninguna cuenta de administración tiene clave SSH: se mantiene el acceso con contraseña$([[ "$SSH_DEC_ROOT" == "no" ]] && printf ' (root no entra directamente)')."
        SSH_DEC_AVISO="Añade una clave SSH a tu cuenta de administración (ssh-copy-id) y ejecuta «aulasegura configurar» para desactivar las contraseñas."
    fi
    if [[ "$SSH_DEC_CLAVE" == "no" && -n "$instalador" && "$instalador" != "root" ]] && (( ! instalador_claves )); then
        SSH_DEC_CLAVE="yes"
        SSH_DEC_MOTIVO+=" Pero la cuenta $instalador, que ejecuta esta orden, no tiene clave SSH: se mantienen las contraseñas."
        SSH_DEC_AVISO="Añade una clave SSH a $instalador (ssh-copy-id) y ejecuta «aulasegura configurar» para desactivar las contraseñas."
    fi
}

ssh_dropin() {
    cat <<DROPIN
# Aula Segura: endurecimiento de SSH. Lo genera «aulasegura configurar»; los cambios a mano se pierden.
# Prefijo 00: sshd usa el primer valor que encuentra, así prevalece sobre 50-cloud-init.conf.
# Para no aplicarlo: SSH_ENDURECER="no" en /etc/aulasegura/aulasegura.conf y «aulasegura configurar».
PermitRootLogin $SSH_DEC_ROOT
PasswordAuthentication $SSH_DEC_CLAVE
KbdInteractiveAuthentication no
PermitEmptyPasswords no
MaxAuthTries 4
LoginGraceTime 60
X11Forwarding no
AllowAgentForwarding no
AllowTcpForwarding no
DisableForwarding yes
PermitUserEnvironment no
ClientAliveInterval 300
ClientAliveCountMax 3
MaxStartups 10:30:60
MaxSessions 10
LogLevel VERBOSE
IgnoreRhosts yes
HostbasedAuthentication no
Ciphers chacha20-poly1305@openssh.com,aes256-gcm@openssh.com,aes128-gcm@openssh.com,aes256-ctr,aes192-ctr,aes128-ctr
MACs hmac-sha2-512-etm@openssh.com,hmac-sha2-256-etm@openssh.com,umac-128-etm@openssh.com
KexAlgorithms sntrup761x25519-sha512@openssh.com,curve25519-sha256,curve25519-sha256@libssh.org,ecdh-sha2-nistp521,ecdh-sha2-nistp384,ecdh-sha2-nistp256,diffie-hellman-group16-sha512,diffie-hellman-group18-sha512,diffie-hellman-group-exchange-sha256
DROPIN
}

ssh_recargar() {
    if systemctl is-active --quiet ssh.service 2>/dev/null; then
        systemctl reload ssh.service
    elif systemctl is-active --quiet sshd.service 2>/dev/null; then
        systemctl reload sshd.service
    fi
    # Con activación por socket (ssh.socket) sin conexiones, sshd leerá la configuración al arrancar.
}

# «sshd -t» y «sshd -T» fallan si no existe /run/sshd («Missing privilege separation directory»). Lo crea
# ssh.service al arrancar, pero con activación por socket (Ubuntu 24.04) no existe hasta la primera conexión:
# instalando desde la consola, el endurecimiento se descartaba y «comprobar» daba fallo.
sshd_dir_asegurar() {
    [[ -d /run/sshd ]] || install -d -m 0755 -o root -g root /run/sshd 2>/dev/null || true
}

# Escribe el drop-in, lo valida con «sshd -t» y, si no es válido, deja la configuración como estaba.
ssh_dropin_instalar() {
    sshd_dir_asegurar
    local f="$AS_SSHD_DROPIN" tmp anterior=""
    [[ -d "${f%/*}" ]] || { aviso "No existe ${f%/*}: no se endurece SSH."; return 1; }
    tmp="${f%/*}/.aulasegura.tmp"
    ssh_dropin > "$tmp"
    chmod 0644 "$tmp"
    if [[ -f "$f" ]]; then
        if cmp -s "$tmp" "$f"; then
            rm -f "$tmp"
            SSH_CAMBIADO=0
            return 0
        fi
        anterior="$(mktemp)"
        cp -p -- "$f" "$anterior"
    fi
    mv -f -- "$tmp" "$f"
    if ! sshd -t >/dev/null 2>&1; then
        if [[ -n "$anterior" ]]; then mv -f -- "$anterior" "$f"; else rm -f -- "$f"; fi
        aviso "sshd -t rechaza la configuración endurecida: se deja SSH como estaba ($(sshd -t 2>&1 | head -n1))."
        return 1
    fi
    [[ -z "$anterior" ]] || rm -f -- "$anterior"
    SSH_CAMBIADO=1
}

ssh_aplicar() {
    SSH_CAMBIADO=0
    if [[ "${SSH_ENDURECER:-si}" == "no" ]]; then
        if [[ -f "$AS_SSHD_DROPIN" ]]; then
            rm -f -- "$AS_SSHD_DROPIN"
            sshd_dir_asegurar
            if sshd -t >/dev/null 2>&1; then ssh_recargar || true; fi
            aviso "SSH_ENDURECER=no: se ha quitado $AS_SSHD_DROPIN."
        else
            nota "SSH sin endurecer (SSH_ENDURECER=no)."
        fi
        return 0
    fi
    if ! command -v sshd >/dev/null 2>&1; then
        nota "No hay servidor SSH (sshd): nada que endurecer."
        return 0
    fi
    if ! con_systemd; then
        nota "Sin systemd: no se cambia la configuración de SSH."
        return 0
    fi
    ssh_decidir
    ssh_dropin_instalar || return 0
    if (( SSH_CAMBIADO )); then
        ssh_recargar || aviso "No se pudo recargar ssh: la configuración se aplicará al reiniciarlo."
    fi
    ok "SSH endurecido ($AS_SSHD_DROPIN): PermitRootLogin $SSH_DEC_ROOT, PasswordAuthentication $SSH_DEC_CLAVE"
    nota "$SSH_DEC_MOTIVO"
    [[ -z "$SSH_DEC_AVISO" ]] || aviso "$SSH_DEC_AVISO"
}

# Revisa la salida de «sshd -T» (entrada estándar) y escribe lo que no cumple.
ssh_efectiva_revisar() {
    awk '
        BEGIN {
            n = split("kbdinteractiveauthentication=no permitemptypasswords=no x11forwarding=no allowagentforwarding=no allowtcpforwarding=no disableforwarding=yes permituserenvironment=no ignorerhosts=yes hostbasedauthentication=no loglevel=VERBOSE clientaliveinterval=300 clientalivecountmax=3 logingracetime=60 maxstartups=10:30:60 maxsessions=10", e, " ")
            for (i = 1; i <= n; i++) { split(e[i], kv, "="); esperado[kv[1]] = kv[2] }
        }
        { v[$1] = $2 }
        END {
            for (k in esperado) if (v[k] != esperado[k]) { printf "%s %s (esperado %s)\n", k, v[k], esperado[k]; m = 1 }
            if (v["maxauthtries"] == "" || v["maxauthtries"] + 0 > 4) { printf "maxauthtries %s\n", v["maxauthtries"]; m = 1 }
            if (v["permitrootlogin"] == "yes" || v["permitrootlogin"] == "") { print "permitrootlogin " v["permitrootlogin"]; m = 1 }
            if (v["ciphers"] ~ /cbc/) { print "ciphers con CBC"; m = 1 }
            if (v["macs"] ~ /(^|,)(hmac-sha1|umac-64|hmac-md5)/) { print "macs con SHA1 o de 64 bits"; m = 1 }
            if (v["kexalgorithms"] ~ /sha1/) { print "kexalgorithms con SHA1"; m = 1 }
            exit m
        }'
}

# Origen de una regla SSH de ufw («*» si es abierta); falla si la regla no es de SSH en ese puerto.
ufw_ssh_regla_origen() {
    local regla="$1" puerto="$2" o='[0-9A-Fa-f.:/]+'
    case "$regla" in
        "limit $puerto/tcp"|"allow $puerto/tcp"|"limit $puerto"|"allow $puerto"|"limit OpenSSH"|"allow OpenSSH") printf '*' ;;
        *)
            if [[ "$regla" =~ ^(limit|allow)\ from\ ($o)\ to\ any\ port\ $puerto\ proto\ tcp$ \
                    || "$regla" =~ ^(limit|allow)\ proto\ tcp\ from\ ($o)\ to\ any\ port\ $puerto$ ]]; then
                printf '%s' "${BASH_REMATCH[2]}"
            else
                return 1
            fi ;;
    esac
}

ufw_reglas_anadidas() {
    LC_ALL=C ufw show added 2>/dev/null | sed -n 's/^ufw //p' | sed 's/ comment .*//'
}

# Reglas de ufw para SSH: limitadas a SSH_ORIGEN o, si está vacío, abiertas con «limit». Quita las demás de SSH.
ufw_ssh_aplicar() {
    local puerto="$1" o regla origen
    local -a quieren=() sobran=()
    if [[ -n "${SSH_ORIGEN:-}" ]]; then
        while IFS= read -r o; do
            [[ -n "$o" ]] && quieren+=("$o")
        done < <(ssh_origen_lista "$SSH_ORIGEN")
        for o in "${quieren[@]}"; do
            ufw limit from "$o" to any port "$puerto" proto tcp comment 'SSH' >/dev/null || return 1
        done
    else
        quieren=("*")
        ufw limit "$puerto/tcp" comment 'SSH' >/dev/null || return 1
    fi
    while IFS= read -r regla; do
        origen="$(ufw_ssh_regla_origen "$regla" "$puerto")" || continue
        [[ "$regla" == limit* ]] && printf '%s\n' "${quieren[@]}" | grep -qxF -- "$origen" && continue
        sobran+=("$regla")
    done < <(ufw_reglas_anadidas)
    for regla in "${sobran[@]}"; do
        # shellcheck disable=SC2086
        ufw --force delete $regla >/dev/null || return 1
    done
}

# Tráfico local: el servidor se conecta a sí mismo (PHP a PostgreSQL en 127.0.0.1, comprobaciones a su propio
# nombre, que puede resolver a 127.0.1.1). ufw ya lo admite en before.rules, pero se fija también como regla propia.
ufw_local_aplicar() {
    ufw allow in on lo comment 'Local (loopback)' >/dev/null
}

# Conexión TCP con límite de tiempo (sin depender de nc).
tcp_responde() {
    timeout "${3:-5}" bash -c 'exec 3<>"/dev/tcp/$1/$2"' _ "$1" "$2" >/dev/null 2>&1
}

# Líneas como lista separada por comas.
lista_coma() {
    sed '/^$/d' <<<"$1" | paste -sd',' - | sed 's/,/, /g'
}

# Primera IPv4 a la que resuelve un nombre (la propia IP si ya lo es).
ipv4_de() {
    if ipv4_valida "$1"; then printf '%s' "$1"; return 0; fi
    getent ahostsv4 "$1" 2>/dev/null | awk 'NR == 1 {print $1}'
}

# Lista lo que no responde por la red local: PostgreSQL en 127.0.0.1 y HTTPS en la IP del nombre del servidor.
red_local_fallos() {
    local ip
    tcp_responde 127.0.0.1 "${BD_PUERTO:-5432}" || printf 'PostgreSQL (127.0.0.1:%s)\n' "${BD_PUERTO:-5432}"
    ip="$(ipv4_de "$FQDN")"
    [[ -z "$ip" ]] && ip=127.0.0.1
    tcp_responde "$ip" "${PUERTO_HTTPS:-443}" || printf 'HTTPS (%s → %s:%s)\n' "$FQDN" "$ip" "${PUERTO_HTTPS:-443}"
}

# Reglas de ufw para la web: abre PUERTO_HTTP y PUERTO_HTTPS y quita las que el instalador abrió en otros puertos.
ufw_web_aplicar() {
    local http="$1" https="$2" linea p regla
    local -a sobran=()
    ufw allow "$http/tcp" comment 'HTTP (redirige a HTTPS)' >/dev/null || return 1
    ufw allow "$https/tcp" comment 'HTTPS' >/dev/null || return 1
    while IFS= read -r linea; do
        [[ "$linea" =~ ^allow\ ([0-9]+)/tcp\ comment\ \'(HTTP\ \(redirige\ a\ HTTPS\)|HTTPS)\'$ ]] || continue
        p="${BASH_REMATCH[1]}"
        [[ "$p" == "$http" || "$p" == "$https" ]] && continue
        sobran+=("allow $p/tcp")
    done < <(LC_ALL=C ufw show added 2>/dev/null | sed -n 's/^ufw //p')
    for regla in "${sobran[@]}"; do
        # shellcheck disable=SC2086
        ufw --force delete $regla >/dev/null || return 1
    done
}

ufw_ssh_limitado() {
    local puerto="$1" regla origen abierta=0 limitada=0
    while IFS= read -r regla; do
        origen="$(ufw_ssh_regla_origen "$regla" "$puerto")" || continue
        if [[ "$origen" == "*" ]]; then abierta=1; else limitada=1; fi
    done < <(ufw_reglas_anadidas)
    (( limitada && ! abierta ))
}

ssh_puerto() {
    local p
    sshd_dir_asegurar
    p="$(sshd -T 2>/dev/null | awk '$1 == "port" {print $2; exit}')"
    printf '%s' "${p:-22}"
}

AS_COPIAS_FIRMA_CLAVE="$AS_ETC/copias-firma.key"
AS_COPIAS_FIRMA_PUB="$AS_ETC/copias-firma.pub"

# Clave Ed25519 propia del servidor para firmar las copias (la pública se guarda también fuera, para verificarlas).
copias_firma_asegurar() {
    local clave="$AS_COPIAS_FIRMA_CLAVE" pub="$AS_COPIAS_FIRMA_PUB"
    if [[ ! -s "$clave" ]]; then
        (umask 077; openssl genpkey -algorithm ed25519 -out "$clave.nuevo" 2>/dev/null) || return 1
        mv -f -- "$clave.nuevo" "$clave"
    fi
    if [[ ! -s "$pub" ]] || ! cmp -s <(openssl pkey -in "$clave" -pubout 2>/dev/null) "$pub"; then
        openssl pkey -in "$clave" -pubout -out "$pub.nuevo" 2>/dev/null || return 1
        mv -f -- "$pub.nuevo" "$pub"
    fi
    if (( EUID == 0 )); then
        chown root:root -- "$clave" "$pub"
    fi
    chmod 0600 -- "$clave"
    chmod 0644 -- "$pub"
}

copias_firma_huella() {
    openssl pkey -pubin -in "$1" -outform DER 2>/dev/null | sha256sum | cut -c1-32
}

copias_clave_publica_valida() {
    [[ -f "$1" && -r "$1" ]] && openssl pkey -pubin -in "$1" -noout -text 2>/dev/null | grep -q '^ED25519 Public-Key'
}

copias_firmar() {
    openssl pkeyutl -sign -inkey "$AS_COPIAS_FIRMA_CLAVE" -rawin -in "$1/SHA256SUMS" -out "$1/SHA256SUMS.sig" 2>/dev/null
}

copias_firma_verificar() {
    local dir="$1" pub="$2"
    [[ -f "$dir/SHA256SUMS" && -f "$dir/SHA256SUMS.sig" ]] && copias_clave_publica_valida "$pub" \
        && openssl pkeyutl -verify -pubin -inkey "$pub" -rawin -in "$dir/SHA256SUMS" -sigfile "$dir/SHA256SUMS.sig" >/dev/null 2>&1
}

# Comprueba una copia antes de restaurarla: ficheros esperados, firma Ed25519 de SHA256SUMS y sumas.
copia_verificar() {
    local origen="$1" pub="$2" sin_firma="${3:-0}" f nombre
    [[ -f "$origen/SHA256SUMS" ]] || error "No parece una copia de Aula Segura."
    for nombre in basedatos.dump.gpg moodledata.tar.gz.gpg; do
        [[ -f "$origen/$nombre" ]] || error "La copia no contiene $nombre: sólo se restauran copias cifradas con GPG."
    done
    for f in "$origen"/*; do
        nombre="$(basename "$f")"
        [[ "$nombre" == SHA256SUMS ]] && continue
        if [[ "$nombre" == versiones.txt ]]; then
            [[ -f "$f" && ! -L "$f" ]] || error "versiones.txt no es un fichero regular. No se restaura."
            grep -qE "^[0-9a-f]{64}  (\./)?versiones\.txt\$" "$origen/SHA256SUMS" || error "versiones.txt no figura en SHA256SUMS. No se restaura."
            continue
        fi
        if [[ "$nombre" == SHA256SUMS.sig ]]; then
            [[ -f "$f" && ! -L "$f" ]] || error "SHA256SUMS.sig no es un fichero regular. No se restaura."
            continue
        fi
        [[ "$nombre" =~ ^(basedatos\.dump|moodledata\.tar\.gz|configuracion\.tar\.gz)\.gpg$ && -f "$f" && ! -L "$f" ]] \
            || error "La copia contiene un fichero inesperado: $nombre. No se restaura."
        grep -qE "^[0-9a-f]{64}  (\./)?$nombre\$" "$origen/SHA256SUMS" || error "$nombre no figura en SHA256SUMS. No se restaura."
    done
    if ! copias_clave_publica_valida "$pub"; then
        (( sin_firma )) || error "No hay una clave pública Ed25519 válida para verificar la firma ($pub). Indica la del servidor de origen con --clave-publica RUTA."
        aviso "--sin-firma: no se verifica la firma de la copia (no hay clave pública válida en $pub)."
    elif [[ ! -f "$origen/SHA256SUMS.sig" ]]; then
        (( sin_firma )) || error "La copia no está firmada (falta SHA256SUMS.sig). Si es de una versión anterior y confías en ella: --sin-firma."
        aviso "--sin-firma: la copia no está firmada; se restaura sin verificar su origen."
    elif copias_firma_verificar "$origen" "$pub"; then
        ok "Firma de la copia verificada (clave $(copias_firma_huella "$pub"))."
    else
        (( sin_firma )) || error "La firma de la copia no es válida con la clave $pub: puede estar manipulada o venir de otro servidor (--clave-publica RUTA). No se restaura."
        aviso "--sin-firma: la firma de la copia NO es válida con $pub; se restaura igualmente."
    fi
    (cd "$origen" && sha256sum -c --quiet --strict SHA256SUMS) || error "La copia no supera la verificación de integridad."
}

# Comprueba que ninguna versión de la copia es más nueva que la del código instalado (Moodle no admite bajar de
# versión: el sitio quedaría con una actualización pendiente imposible y sin cron). Devuelve 1 y lista las que no.
copia_versiones_compatibles() {
    local fichero="$1" codigo
    codigo="$(as_cli versiones_codigo.php 2>/dev/null)" || { aviso "No se pudieron leer las versiones del código instalado."; return 1; }
    awk 'NR == FNR { if ($1 ~ /^[a-z0-9_]+$/ && $2 ~ /^[0-9.]+$/) disco[$1] = $2; next }
         $1 ~ /^[a-z0-9_]+$/ && $2 ~ /^[0-9.]+$/ && ($1 in disco) && $2 + 0 > disco[$1] + 0 {
             printf "    %s: copia %s, código instalado %s\n", $1, $2, disco[$1]; malo = 1 }
         END { exit malo }' <(printf '%s\n' "$codigo") "$fichero"
}

# Copias de Aula Segura (COPIAS=si) o herramienta externa de la organización (COPIAS=no).
copias_activas() {
    [[ "$(conf_valor COPIAS)" != "no" ]]
}

copias_temporizador_aplicar() {
    con_systemd || return 0
    if [[ "${COPIAS:-si}" == "no" ]]; then
        systemctl disable --now aulasegura-copia.timer >/dev/null 2>&1 || true
    else
        systemctl enable --now aulasegura-copia.timer >/dev/null 2>&1
    fi
}

preguntas_copias() {
    explicar "Copias de seguridad de Aula Segura: diarias, cifradas con GPG y firmadas. Responde «no» sólo si la"
    explicar "organización ya tiene su propia herramienta de copias; entonces debe incluir la base de datos PostgreSQL"
    explicar "(base «aulasegura»), $AS_DATOS y $AS_ETC."
    COPIAS="${COPIAS:-}"; COPIAS="${COPIAS,,}"; COPIAS="${COPIAS/sí/si}"
    preguntar_valido COPIAS "Copias de Aula Segura (si/no)" "${COPIAS:-si}" si_no_valido
    if [[ "$COPIAS" == "no" ]]; then
        [[ -z "${COPIAS_REMOTO:-}" ]] || aviso "COPIAS=no: se ignora COPIAS_REMOTO ($COPIAS_REMOTO)."
        COPIAS_DIR="${COPIAS_DIR:-/var/backups/aulasegura}"; COPIAS_DIAS="${COPIAS_DIAS:-30}"
        COPIAS_REMOTO=""; COPIAS_GPG=""; COPIAS_GPG_ORIGEN=""
        return 0
    fi
    preguntar COPIAS_DIR "Directorio de copias de seguridad" "/var/backups/aulasegura"
    preguntar_valido COPIAS_DIAS "Días de retención de copias" "${COPIAS_DIAS:-30}" copias_dias_validos
    explicar "Opcional: copia diaria también fuera del servidor por SSH (rsync). Prepara antes la clave SSH de root y known_hosts."
    preguntar COPIAS_REMOTO "Destino remoto de las copias usuario@servidor:/ruta (vacío para ninguno)" ""
    explicar "Las copias se cifran siempre con una clave pública GPG cuya clave privada se guarda fuera del servidor."
    while :; do
        explicar "Indica la ruta a un fichero .asc o la huella de una clave ya importada."
        preguntar COPIAS_GPG "Clave pública GPG de las copias" ""
        COPIAS_GPG_ORIGEN="$COPIAS_GPG"
        copias_gpg_preparar "$COPIAS_GPG" validar && break
        [[ "${AS_NO_INTERACTIVO:-0}" == "1" ]] && error "COPIAS_GPG no es una clave pública GPG válida."
        COPIAS_GPG=""
    done
}

# Versiones de Moodle y de los plugins de Microsoft: las de esta versión de Aula Segura (AS_REF_*, AS_COMMIT_*) o
# las que fije el administrador en versiones.conf. Las URL de origen son siempre las oficiales (AS_URL_*).
version_ref_valida() {
    case "$1" in
        moodle) [[ "$2" =~ ^v[0-9]{1,2}\.[0-9]{1,2}\.[0-9]{1,3}$ || "$2" =~ ^MOODLE_[0-9]{2,3}_STABLE$ ]] ;;
        o365) [[ "$2" =~ ^v20[0-9]{6}_m[0-9]{3}$ || "$2" =~ ^MOODLE_[0-9]{2,3}_STABLE$ ]] ;;
        *) return 1 ;;
    esac
}

version_commit_valido() {
    [[ "$1" =~ ^[0-9a-f]{40}$ ]]
}

# Rama mayor de una referencia: v5.3.2, MOODLE_503_STABLE y v20261214_m503 son de la 5.3.
version_rama() {
    local n
    if [[ "$1" =~ ^v([0-9]+)\.([0-9]+)\.[0-9]+$ ]]; then
        printf '%s.%s' "${BASH_REMATCH[1]}" "${BASH_REMATCH[2]}"
    elif [[ "$1" =~ ^MOODLE_([0-9]{2,3})_STABLE$ || "$1" =~ ^v[0-9]{8}_m([0-9]{3})$ ]]; then
        n="${BASH_REMATCH[1]}"
        if (( ${#n} == 3 )); then printf '%s.%s' "${n:0:1}" "$(( 10#${n:1} ))"; else printf '%s.%s' "${n:0:1}" "${n:1}"; fi
    else
        return 1
    fi
}

version_url() {
    case "$1" in
        moodle) printf '%s' "$AS_URL_MOODLE" ;;
        o365) printf '%s' "$AS_URL_O365" ;;
        *) return 1 ;;
    esac
}

version_nombre() {
    case "$1" in
        moodle) printf 'Moodle' ;;
        *) printf 'Plugins de Microsoft (auth_oidc, local_o365)' ;;
    esac
}

versiones_fichero_seguro() {
    local f="$1" uid modo
    [[ -f "$f" && ! -L "$f" ]] || { aviso "$f no es un fichero regular."; return 1; }
    uid="$(stat -c %u "$f")"; modo="$(stat -c %a "$f")"
    [[ "$uid" == "0" || "$uid" == "$EUID" ]] && (( (8#$modo & 8#022) == 0 )) \
        || { aviso "$f debe ser de root y no modificable por otros (chown root:root; chmod 600)."; return 1; }
}

# Deja en AS_V_{MOODLE,O365}_{REF,COMMIT} las versiones a instalar y en AS_V_*_FIJADA si vienen de versiones.conf.
versiones_cargar() {
    local f="$AS_VERSIONES" t T ref commit
    AS_V_MOODLE_REF="$AS_REF_MOODLE"; AS_V_MOODLE_COMMIT="$AS_COMMIT_MOODLE"; AS_V_MOODLE_FIJADA=0
    AS_V_O365_REF="$AS_REF_O365"; AS_V_O365_COMMIT="$AS_COMMIT_O365"; AS_V_O365_FIJADA=0
    [[ -e "$f" ]] || return 0
    versiones_fichero_seguro "$f" || error "No se usa $f."
    for t in moodle o365; do
        T="${t^^}"
        ref="$(conf_valor "${T}_REF" "$f")"; commit="$(conf_valor "${T}_COMMIT" "$f")"
        [[ -z "$ref" ]] || version_ref_valida "$t" "$ref" \
            || error "Valor no válido en $f: ${T}_REF=$ref ($( [[ $t == moodle ]] && echo 'vX.Y.Z o MOODLE_XYZ_STABLE' || echo 'vAAAAMMDD_mXYZ o MOODLE_XYZ_STABLE'))."
        [[ -z "$commit" ]] || version_commit_valido "$commit" || error "Valor no válido en $f: ${T}_COMMIT=$commit (40 caracteres hexadecimales)."
        if [[ -n "$commit" ]]; then
            printf -v "AS_V_${T}_REF" '%s' "$ref"
            printf -v "AS_V_${T}_COMMIT" '%s' "$commit"
            printf -v "AS_V_${T}_FIJADA" '%s' 1
        elif [[ -n "$ref" ]]; then
            aviso "$f: ${T}_REF=$ref sin ${T}_COMMIT; se usa la versión de Aula Segura (fíjala con «aulasegura versiones fijar»)."
        fi
    done
}

versiones_guardar() {
    local t="$1" ref="$2" commit="$3" T="${1^^}"
    version_ref_valida "$t" "$ref" && version_commit_valido "$commit" || error "Versión no válida: $t $ref $commit"
    if [[ ! -e "$AS_VERSIONES" ]]; then
        (umask 077; : > "$AS_VERSIONES")
        printf '# Versiones fijadas con «aulasegura versiones». Vacío: las de Aula Segura.\n' > "$AS_VERSIONES"
    fi
    versiones_fichero_seguro "$AS_VERSIONES" || error "No se cambia $AS_VERSIONES."
    conf_poner "${T}_REF" "$ref" "$AS_VERSIONES"
    conf_poner "${T}_COMMIT" "$commit" "$AS_VERSIONES"
    chmod 0600 "$AS_VERSIONES"
    if (( EUID == 0 )); then chown root:root "$AS_VERSIONES"; fi
}

versiones_quitar() {
    local t T
    [[ -e "$AS_VERSIONES" ]] || return 0
    for t in "$@"; do
        T="${t^^}"
        conf_quitar "${T}_REF" "$AS_VERSIONES"
        conf_quitar "${T}_COMMIT" "$AS_VERSIONES"
    done
    grep -q '^[A-Z]' "$AS_VERSIONES" || rm -f -- "$AS_VERSIONES"
}

# Etiquetas publicadas en la URL oficial: «etiqueta commit», con las anotadas desreferenciadas (^{}).
versiones_remotas() {
    local t="$1" url
    url="$(version_url "$t")" || return 1
    GIT_TERMINAL_PROMPT=0 git -c protocol.version=2 ls-remote --tags "$url" \
        | awk '{r = $2; sub(/^refs\/tags\//, "", r)
                if (r ~ /\^\{\}$/) {sub(/\^\{\}$/, "", r); p[r] = $1} else if (!(r in e)) e[r] = $1}
               END {for (r in e) print r, ((r in p) ? p[r] : e[r])}' \
        | while read -r ref commit; do
            version_ref_valida "$t" "$ref" && [[ "$ref" == v* ]] && version_commit_valido "$commit" && printf '%s %s\n' "$ref" "$commit"
        done | sort -V
    return "${PIPESTATUS[0]}"
}

# Commit de una etiqueta (o rama MOODLE_XYZ_STABLE) en la URL oficial.
version_resolver() {
    local t="$1" ref="$2" url salida commit=""
    version_ref_valida "$t" "$ref" || return 1
    url="$(version_url "$t")"
    if [[ "$ref" == MOODLE_* ]]; then
        salida="$(GIT_TERMINAL_PROMPT=0 git -c protocol.version=2 ls-remote --heads "$url" "refs/heads/$ref")" || return 1
        commit="$(awk -v r="refs/heads/$ref" '$2 == r {print $1}' <<<"$salida")"
    else
        salida="$(GIT_TERMINAL_PROMPT=0 git -c protocol.version=2 ls-remote --tags "$url" "refs/tags/$ref" "refs/tags/$ref^{}")" || return 1
        commit="$(awk -v r="refs/tags/$ref" '$2 == r "^{}" {p = $1} $2 == r {e = $1} END {print (p != "" ? p : e)}' <<<"$salida")"
    fi
    version_commit_valido "$commit" || return 1
    printf '%s' "$commit"
}

# Filtra «etiqueta commit» (entrada) y deja las posteriores a DESDE (5.3.2 para Moodle, AAAAMMDD para o365),
# con «misma» si son de la rama RAMA y «otra» si son de una rama mayor posterior.
versiones_nuevas() {
    local t="$1" rama="$2" desde="$3" ref commit r v
    while read -r ref commit; do
        r="$(version_rama "$ref")" || continue
        if [[ "$t" == moodle ]]; then
            v="${ref#v}"
            [[ "$v" != "$desde" && "$(printf '%s\n%s\n' "$desde" "$v" | sort -V | tail -n1)" == "$v" ]] || continue
        else
            v="${ref#v}"; v="${v%%_*}"
            [[ "$desde" =~ ^[0-9]{8}$ ]] && (( 10#$v > 10#$desde )) || continue
        fi
        if [[ "$r" == "$rama" ]]; then
            printf '%s %s misma\n' "$ref" "$commit"
        elif [[ "$(printf '%s\n%s\n' "$rama" "$r" | sort -V | tail -n1)" == "$r" ]]; then
            printf '%s %s otra\n' "$ref" "$commit"
        fi
    done
}

# Versión de Moodle del código (version.php): «5.3.2 (Build: 20261207)».
moodle_release() {
    local f="${1:-$AS_MOODLE}/public/version.php"
    [[ -f "$f" ]] || f="${1:-$AS_MOODLE}/version.php"
    [[ -f "$f" ]] || return 0
    sed -n "s/^\$release *= *'\([^']*\)'.*/\1/p" "$f" | head -n1
}

git_commit() {
    [[ -d "$1/.git" ]] || return 0
    git -c safe.directory="$1" -C "$1" rev-parse --verify -q 'HEAD^{commit}' 2>/dev/null || true
}

git_fecha() {
    [[ -d "$1/.git" ]] || return 0
    git -c safe.directory="$1" -C "$1" log -1 --format=%cd --date=format:%Y%m%d 2>/dev/null || true
}

# Referencia conocida de un commit instalado (la fijada o la de Aula Segura).
version_ref_de() {
    local t="$1" commit="$2" T="${1^^}" v
    [[ -n "$commit" ]] || return 0
    v="AS_V_${T}_COMMIT"
    if [[ "$commit" == "${!v:-}" ]]; then v="AS_V_${T}_REF"; printf '%s' "${!v:-}"; return 0; fi
    v="AS_COMMIT_${T}"
    if [[ "$commit" == "${!v}" ]]; then v="AS_REF_${T}"; printf '%s' "${!v}"; fi
}
