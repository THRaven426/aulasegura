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
# Versiones verificadas, rutas de ejecución y usuario web: valores fijos que no se toman del entorno.
# shellcheck disable=SC2034
if ! [[ "$(declare -p AS_COMMIT_MOODLE 2>/dev/null)" =~ ^declare\ -[a-zA-Z]*r ]]; then
    readonly AS_REF_MOODLE=""
    readonly AS_COMMIT_MOODLE="5fdb0b5b1abfd8d1d084c616fd35d141db8ab27a"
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
    local var="$1" texto="$2" defecto="${3:-}" respuesta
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
        [SMTP_PUERTO]='^([0-9]{1,5})?$'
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
}

conf_cargar() {
    local k
    for k in FQDN SUBIDA_MB REGISTROS_DIAS COPIAS_DIAS COPIAS_DIR COPIAS_REMOTO SESION_HORAS SMTP_PUERTO SYSLOG_REMOTO SYSLOG_CA ANTIVIRUS \
             COLOR COLOR_ACENTO MODO_COLOR IDIOMA IDIOMAS; do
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
    install -m 0644 "$pl/fail2ban-jail.conf" /etc/fail2ban/jail.d/aulasegura.conf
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

tls_autofirmado() {
    local fqdn="$1"
    install -d -m 0750 "$AS_TLS"
    openssl req -x509 -newkey rsa:3072 -sha256 -days 90 -nodes \
        -keyout "$AS_TLS/clave.pem" -out "$AS_TLS/fullchain.pem" \
        -subj "/CN=$fqdn" -addext "subjectAltName=DNS:$fqdn" >/dev/null 2>&1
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
    COMPOSER_ALLOW_SUPERUSER=1 COMPOSER_HOME=/root/.composer \
        composer audit --locked --no-dev --no-interaction --no-plugins --abandoned=report --format=plain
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

fqdn_valido() {
    local f="$1" etiqueta="" valida=0
    local -a etiquetas=()
    if (( ${#f} <= 253 )) && [[ "$f" == *.* && "$f" != *..* && "$f" != .* && "$f" != *. ]]; then
        IFS=. read -r -a etiquetas <<<"$f"
        valida=1
        for etiqueta in "${etiquetas[@]}"; do
            [[ "$etiqueta" =~ ^[A-Za-z0-9]([A-Za-z0-9-]{0,61}[A-Za-z0-9])?$ ]] || valida=0
        done
        [[ "${etiquetas[-1]}" =~ ^[0-9]+$ ]] && valida=0
    fi
    (( valida )) && return 0
    aviso "Nombre DNS no válido: «$1» (nombre completo con dominio; letras, números y guiones, sin guion al principio ni al final de cada parte)."
    return 1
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
