#!/usr/bin/env bash
set -euo pipefail

DIR_REPO="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
# shellcheck source=sistema/comun.sh
source "$DIR_REPO/sistema/comun.sh"

AS_VERSION="$(cat "$DIR_REPO/VERSION")"
CONFIG_ENTRADA=""
FUENTES=""
SIN_CURSOS=0
SIN_CORTAFUEGOS=0
SOLO_COMPROBAR=0
PRUEBAS=0
AS_SI=0
AS_MOTIVO_SI="--si"
AS_NO_INTERACTIVO="${AS_NO_INTERACTIVO:-0}"
AS_TLS_DIFERIDO=1
AS_TLS_PENDIENTE=()
AS_TLS_TEMPORAL=""
AS_TLS_TIPO=""
ADMIN_CLAVE=""
COPIAS_GPG_ORIGEN=""
INSTALACION_TERMINADA=0
PG_REPO_NECESARIO=0
PAQUETES=()
PAQUETES_FALTAN=()
COMP_FALLOS=0
COMP_AVISOS=0
COMP_LISTA_FALLOS=()
UI_PASOS_TOTAL=16

uso() {
    cat <<EOF
Aula Segura $AS_VERSION - instalador para Ubuntu Server 24.04 LTS

Uso: sudo ./instalar.sh [opciones]

  --comprobar          sólo comprueba requisitos y dependencias; no cambia nada
                       (código 0: se puede instalar; 1: falta algo obligatorio)
  --config FICHERO     instalación desatendida con un fichero de respuestas
                       (ver aulasegura.conf.ejemplo); implica --si
  --si                 no pedir la confirmación final (se sigue preguntando
                       lo que falte)
  --fuentes DIR        instalar sin Internet usando copias locales de Moodle,
                       de los plugins de Microsoft y de los idiomas
                       (ver docs/instalacion.md)
  --sin-cursos         no importar los cursos incluidos
  --sin-cortafuegos    no configurar ufw
  --pruebas            permite instalar sin systemd (contenedores de pruebas):
                       sin ufw, fail2ban, auditd ni temporizadores. NO para
                       producción
  -h, --ayuda          esta ayuda

Registro detallado de la instalación: $AS_LOG/instalacion.log
EOF
}

while [[ $# -gt 0 ]]; do
    case "$1" in
        --config|--fuentes)
            [[ $# -ge 2 && -n "$2" ]] || { uso >&2; exit 1; }
            if [[ "$1" == "--config" ]]; then CONFIG_ENTRADA="$2"; else FUENTES="$2"; fi
            shift 2 ;;
        --comprobar) SOLO_COMPROBAR=1; shift ;;
        --si) AS_SI=1; shift ;;
        --sin-cursos) SIN_CURSOS=1; shift ;;
        --sin-cortafuegos) SIN_CORTAFUEGOS=1; shift ;;
        --pruebas) PRUEBAS=1; shift ;;
        -h|--ayuda) uso; exit 0 ;;
        *) uso >&2; exit 1 ;;
    esac
done

al_salir() {
    local rc=$?
    if [[ -n "${AS_TLS_TEMPORAL:-}" ]]; then
        rm -rf "${AS_TLS_TEMPORAL:?}"
    fi
    if (( rc != 0 && ! INSTALACION_TERMINADA && ! SOLO_COMPROBAR )); then
        printf '\n' >&2
        aviso "La instalación no terminó (código $rc). Revisa los mensajes anteriores; corrige y vuelve a ejecutar el instalador."
        [[ -n "${UI_REGISTRO:-}" ]] && aviso "Registro detallado: $UI_REGISTRO"
    fi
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
        # shellcheck source=/dev/null
        source "$CONFIG_ENTRADA"
        AS_NO_INTERACTIVO=1
        AS_MOTIVO_SI="--config"
    fi
}

comp() {
    case "$1" in
        fallo) COMP_FALLOS=$(( COMP_FALLOS + 1 )); COMP_LISTA_FALLOS+=("$2: ${3:-}") ;;
        aviso) COMP_AVISOS=$(( COMP_AVISOS + 1 )) ;;
    esac
    ui_fila "$@"
}

so_dato() {
    [[ -r /etc/os-release ]] || return 0
    # shellcheck source=/dev/null
    (. /etc/os-release && printf '%s' "${!1:-}")
}

lista_paquetes() {
    PAQUETES=(nginx "php$AS_PHPV-fpm" "php$AS_PHPV-cli" "php$AS_PHPV-pgsql" "php$AS_PHPV-curl" "php$AS_PHPV-gd"
        "php$AS_PHPV-intl" "php$AS_PHPV-mbstring" "php$AS_PHPV-xml" "php$AS_PHPV-zip" "php$AS_PHPV-soap"
        "php$AS_PHPV-bcmath" "php$AS_PHPV-readline" "php$AS_PHPV-opcache" "postgresql-$AS_PG" "postgresql-client-$AS_PG" git unzip
        composer ghostscript openssl ca-certificates sudo iproute2 rsyslog logrotate unattended-upgrades file curl gnupg)
    if [[ "${ANTIVIRUS:-si}" =~ ^([Ss][IiÍí]|[Yy][Ee][Ss])$ ]]; then
        PAQUETES+=(clamav clamav-daemon)
    fi
    [[ -z "${SYSLOG_CA:-}" ]] || PAQUETES+=(rsyslog-gnutls)
    if con_systemd; then
        PAQUETES+=(ufw fail2ban auditd chrony)
    fi
    [[ -z "${COPIAS_REMOTO:-}" || "${COPIAS:-si}" == "no" ]] || PAQUETES+=(rsync openssh-client)
}

paquetes_pendientes() {
    local p e
    local -A estado=()
    lista_paquetes
    while read -r p e; do
        estado["$p"]="$e"
    done < <(dpkg-query -W -f='${Package} ${db:Status-Status}\n' "${PAQUETES[@]}" 2>/dev/null || true)
    PAQUETES_FALTAN=()
    for p in "${PAQUETES[@]}"; do
        [[ "${estado[$p]:-}" == "installed" ]] || PAQUETES_FALTAN+=("$p")
    done
    PG_REPO_NECESARIO=0
    if [[ "${estado[postgresql-$AS_PG]:-}" != "installed" ]] \
            && ! LC_ALL=C apt-cache policy "postgresql-$AS_PG" 2>/dev/null | grep -qE 'Candidate: [0-9]'; then
        PG_REPO_NECESARIO=1
    fi
}

# Una copia clonada de main (o de cualquier commit sin etiqueta) es código aún no publicado: se avisa.
comprobar_version_publicada() {
    local etiqueta commit
    if [[ ! -e "$DIR_REPO/.git" ]] || ! command -v git >/dev/null 2>&1; then
        comp info "Aula Segura" "versión $AS_VERSION"
        return 0
    fi
    etiqueta="$(git -c safe.directory="$DIR_REPO" -C "$DIR_REPO" describe --tags --exact-match HEAD 2>/dev/null || true)"
    if [[ -n "$etiqueta" ]]; then
        comp ok "Aula Segura" "release $etiqueta"
    else
        commit="$(git -c safe.directory="$DIR_REPO" -C "$DIR_REPO" rev-parse --short=12 HEAD 2>/dev/null || echo desconocido)"
        comp aviso "Aula Segura" "versión en desarrollo (commit $commit, sin release publicada): para producción clona una release (git clone --branch vX.Y.Z)"
    fi
}

comprobar_sistema() {
    local id version nombre arq mem cpus herr c faltan=() opcionales=()
    id="$(so_dato ID)"; version="$(so_dato VERSION_ID)"; nombre="$(so_dato PRETTY_NAME)"
    if [[ "$id" == "ubuntu" && "$version" == "24.04" ]]; then
        comp ok "Sistema" "$nombre"
    elif [[ "$id" == "ubuntu" ]]; then
        comp aviso "Sistema" "$nombre (probado en Ubuntu Server 24.04 LTS)"
    else
        comp fallo "Sistema" "${nombre:-desconocido}: se requiere Ubuntu Server 24.04 LTS"
    fi
    comprobar_version_publicada
    if (( EUID == 0 )); then
        comp ok "Usuario" "root"
    else
        comp fallo "Usuario" "$(id -un): ejecuta el instalador como root (sudo)"
    fi
    arq="$(uname -m)"
    case "$arq" in
        x86_64|aarch64) comp ok "Arquitectura" "$arq" ;;
        *) comp aviso "Arquitectura" "$arq (probado en x86_64 y aarch64)" ;;
    esac
    if con_systemd; then
        comp ok "systemd" "activo"
    elif (( PRUEBAS )); then
        comp aviso "systemd" "no disponible (--pruebas): sin ufw, fail2ban, auditd ni temporizadores; NO apto para producción"
    else
        comp fallo "systemd" "no disponible: sin él no hay cortafuegos, fail2ban, auditd ni tareas programadas (sólo para pruebas: --pruebas)"
    fi
    if con_systemd && ! nucleo_con_auditoria; then
        comp aviso "Auditoría del núcleo" "$(nucleo_sin_auditoria_texto)"
    fi
    mem="$(awk '/MemTotal/ {print int($2/1024)}' /proc/meminfo)"
    cpus="$(nproc 2>/dev/null || echo 1)"
    if (( mem >= 3800 )); then
        comp ok "Memoria" "$mem MB, $cpus CPU"
    elif (( mem >= 1000 )); then
        comp aviso "Memoria" "$mem MB, $cpus CPU (se recomiendan 4 GB o más)"
    else
        comp fallo "Memoria" "$mem MB: se necesita al menos 1 GB (recomendado 4 GB)"
    fi
    comprobar_disco
    if [[ -f "$AS_CONF" && -f "$AS_MOODLE/config.php" ]]; then
        comp fallo "Instalación previa" "ya instalada: usa «aulasegura actualizar» o «aulasegura configurar»"
    elif [[ -e "$AS_CONF" || -e "$AS_MOODLE" ]]; then
        comp aviso "Instalación previa" "hay restos en $AS_ETC o $AS_RAIZ; se sobrescribirán"
    else
        comp ok "Instalación previa" "ninguna"
    fi
    for herr in apt-get dpkg-query awk sed grep stat install mktemp df getent gpg openssl readlink; do
        command -v "$herr" >/dev/null 2>&1 || faltan+=("$herr")
    done
    for c in curl file ss; do
        command -v "$c" >/dev/null 2>&1 || opcionales+=("$c")
    done
    if (( ${#faltan[@]} )); then
        comp fallo "Herramientas básicas" "faltan: ${faltan[*]}"
    elif (( ${#opcionales[@]} )); then
        comp ok "Herramientas básicas" "disponibles (se instalarán: ${opcionales[*]})"
    else
        comp ok "Herramientas básicas" "disponibles"
    fi
}

comprobar_disco() {
    local d linea montaje libre vistos=" "
    for d in /var /opt; do
        linea="$( (df -Pm "$d" 2>/dev/null || true) | awk 'NR==2 {print $6, $4}')"
        [[ -n "$linea" ]] || continue
        montaje="${linea% *}"; libre="${linea##* }"
        [[ "$vistos" == *" $montaje "* ]] && continue
        vistos+="$montaje "
        if (( libre >= 20000 )); then
            comp ok "Disco ($montaje)" "$(( libre / 1024 )) GB libres"
        elif (( libre >= 5000 )); then
            comp aviso "Disco ($montaje)" "$(( libre / 1024 )) GB libres (se recomiendan 20 GB o más)"
        else
            comp fallo "Disco ($montaje)" "$libre MB libres: se necesitan al menos 5 GB"
        fi
    done
}

comprobar_paquetes() {
    local p c sin=() pg_sin=()
    local -A candidato=()
    paquetes_pendientes
    if (( ${#PAQUETES_FALTAN[@]} == 0 )); then
        comp ok "Paquetes apt" "los ${#PAQUETES[@]} necesarios ya están instalados"
    else
        while read -r p c; do
            candidato["$p"]="$c"
        done < <(LC_ALL=C apt-cache policy "${PAQUETES_FALTAN[@]}" 2>/dev/null \
            | awk '/^[^ ].*:$/ {p=substr($0, 1, length($0)-1)} /^  Candidate:/ {print p, $2}')
        for p in "${PAQUETES_FALTAN[@]}"; do
            c="${candidato[$p]:-(none)}"
            [[ "$c" == "(none)" ]] || continue
            if [[ "$p" == "postgresql-$AS_PG" || "$p" == "postgresql-client-$AS_PG" ]]; then
                pg_sin+=("$p")
            else
                sin+=("$p")
            fi
        done
        comp info "Paquetes apt" "$(( ${#PAQUETES[@]} - ${#PAQUETES_FALTAN[@]} )) presentes, ${#PAQUETES_FALTAN[@]} por instalar: ${PAQUETES_FALTAN[*]}"
        if (( ${#sin[@]} )) && [[ " ${sin[*]} " == *" php$AS_PHPV-fpm "* && "$(so_dato VERSION_ID)" != "24.04" ]]; then
            # Otras versiones de Ubuntu traen otro PHP (26.04: 8.5, que Moodle aún no admite): apt-get update no lo arregla.
            local otro
            otro="$(LC_ALL=C apt-cache policy php 2>/dev/null | awk '/^  Candidate:/ {print $2; exit}' | sed -n 's/^\([0-9]*:\)\{0,1\}\([0-9]\+\.[0-9]\+\).*/\2/p')"
            comp fallo "PHP $AS_PHPV" "$(so_dato PRETTY_NAME) no lo ofrece${otro:+ (trae PHP $otro)} y no tiene soporte por ahora: instala en Ubuntu Server 24.04 LTS"
        elif (( ${#sin[@]} )); then
            comp aviso "Sin candidato en apt" "${sin[*]} (se ejecutará apt-get update; si sigue, revisa los repositorios)"
        fi
    fi
    if (( PG_REPO_NECESARIO )); then
        comp info "PostgreSQL $AS_PG" "se añadirá el repositorio oficial apt.postgresql.org (clave verificada)"
    fi
}

comprobar_versiones() {
    local v clusters
    if command -v php >/dev/null 2>&1; then
        v="$(php -r 'echo PHP_VERSION;' 2>/dev/null || echo desconocida)"
        if [[ "$v" == "$AS_PHPV".* ]]; then
            comp ok "PHP" "$v"
        else
            comp aviso "PHP" "$v por defecto; se instalará $AS_PHPV (revisa update-alternatives --config php)"
        fi
    else
        comp info "PHP" "no instalado (se instalará $AS_PHPV)"
    fi
    if command -v pg_lsclusters >/dev/null 2>&1; then
        clusters="$(pg_lsclusters -h 2>/dev/null | awk '{printf "%s%s/%s puerto %s (%s)", (NR>1 ? ", " : ""), $1, $2, $3, $4}')"
        if pg_lsclusters -h 2>/dev/null | awk -v v="$AS_PG" '$1==v {e=1} END {exit !e}'; then
            comp ok "PostgreSQL" "$clusters"
        else
            comp info "PostgreSQL" "${clusters:-sin clústeres}; se creará el $AS_PG en un puerto libre"
        fi
    elif command -v psql >/dev/null 2>&1; then
        comp info "PostgreSQL" "$(psql --version 2>/dev/null | awk '{print $NF}') (cliente); se instalará el $AS_PG"
    else
        comp info "PostgreSQL" "no instalado (se instalará el $AS_PG)"
    fi
    if command -v nginx >/dev/null 2>&1; then
        comp ok "nginx" "$(nginx -v 2>&1 | sed 's|.*nginx/||')"
    else
        comp info "nginx" "no instalado (se instalará)"
    fi
}

# Con fichero de respuestas los puertos ya están decididos: uno ocupado impide instalar. Sin él, el puerto por
# defecto ocupado es un aviso: en las preguntas se puede elegir otro (PUERTO_HTTP / PUERTO_HTTPS).
comprobar_puertos() {
    local p proc nombre http="${PUERTO_HTTP:-80}" https="${PUERTO_HTTPS:-443}"
    if ! puertos_web_validos "$http" "$https"; then
        comp fallo "Puertos web" "PUERTO_HTTP=$http PUERTO_HTTPS=$https: deben ser 1-65535 y distintos"
        return 0
    fi
    if ! command -v ss >/dev/null 2>&1; then
        comp aviso "Puertos $http y $https" "no se pueden comprobar (falta ss)"
        return 0
    fi
    for p in "$http" "$https"; do
        nombre="Puerto $p"
        [[ "$p" == "$http" ]] && nombre+=" (HTTP)" || nombre+=" (HTTPS)"
        proc="$(puerto_ocupado_por "$p")"
        if [[ -z "$proc" ]]; then
            comp ok "$nombre" "libre"
        elif [[ "$proc" == "nginx" ]]; then
            comp ok "$nombre" "en uso por nginx (se reutiliza)"
        elif [[ "$proc" == "?" ]] && (( EUID != 0 )); then
            comp aviso "$nombre" "en uso (ejecuta como root para ver qué proceso)"
        elif [[ "${AS_NO_INTERACTIVO:-0}" != "1" ]]; then
            comp aviso "$nombre" "ocupado por ${proc/#\?/otro proceso}: libéralo o elige otro puerto en las preguntas"
        else
            comp fallo "$nombre" "ocupado por ${proc/#\?/otro proceso}: libéralo o cambia PUERTO_HTTP/PUERTO_HTTPS"
        fi
    done
}

comprobar_fqdn() {
    local fqdn="$1" origen="${2:-}" ips
    if [[ -z "$fqdn" ]]; then
        comp info "Nombre DNS" "se comprobará tras las preguntas"
        return 0
    fi
    ips="$( (getent ahosts "$fqdn" 2>/dev/null || true) | awk '{print $1}' | sort -u | head -n 3 | paste -sd' ' -)"
    if fqdn_de_prueba "$fqdn"; then
        comp aviso "Nombre DNS" "$fqdn${origen:+ ($origen)}: sólo para pruebas, NO para producción"
    elif [[ -n "$ips" ]]; then
        comp ok "Nombre DNS" "$fqdn → $ips${origen:+ ($origen)}"
    else
        comp aviso "Nombre DNS" "$fqdn no resuelve${origen:+ ($origen)}: dalo de alta en el DNS"
    fi
}

# IP fija o por DHCP. Con una IP como dirección del sitio se comprueba ésa; si no, la principal del equipo.
comprobar_ip() {
    local linea
    linea="$(red_diagnostico "${1:-}")"
    case "$linea" in
        '') ;;
        ok*) comp ok "Dirección IP" "${linea#*|}" ;;
        *) comp aviso "Dirección IP" "${linea#*|}" ;;
    esac
}

probar_hosts() {
    local dir="$1" h
    shift
    for h in "$@"; do
        (
            r=0
            curl -sS -o /dev/null -I --proto '=https' --connect-timeout 6 --max-time 12 "https://$h/" >/dev/null 2>&1 || r=$?
            printf '%s' "$r" > "$dir/$h"
        ) &
    done
    wait
}

comprobar_conexiones() {
    local dir h nombre motivo gravedad pid
    local -a hosts=() nombres=()
    if [[ -z "$FUENTES" ]]; then
        hosts+=("github.com|Moodle y plugins de Microsoft|fallo"
                "download.moodle.org|paquetes de idioma|aviso"
                "packaging.moodle.org|paquetes de idioma|aviso"
                "repo.packagist.org|auditoría de dependencias con composer audit|aviso")
    fi
    if (( PG_REPO_NECESARIO )); then
        hosts+=("apt.postgresql.org|repositorio de PostgreSQL $AS_PG|fallo"
                "www.postgresql.org|clave del repositorio de PostgreSQL|fallo")
    fi
    if (( ${#hosts[@]} == 0 )); then
        comp ok "Conexiones HTTPS" "no hacen falta (--fuentes y PostgreSQL $AS_PG disponible)"
        return 0
    fi
    if ! command -v curl >/dev/null 2>&1; then
        comp aviso "Conexiones HTTPS" "no se pueden comprobar (falta curl)"
        return 0
    fi
    for h in "${hosts[@]}"; do
        nombres+=("${h%%|*}")
    done
    dir="$(mktemp -d)"
    probar_hosts "$dir" "${nombres[@]}" &
    pid=$!
    (( UI_TTY )) && ui_girar "$pid" "Comprobando conexiones HTTPS..."
    wait "$pid" || true
    for h in "${hosts[@]}"; do
        IFS='|' read -r nombre motivo gravedad <<<"$h"
        if [[ "$(cat "$dir/$nombre" 2>/dev/null)" == "0" ]]; then
            comp ok "$nombre" "accesible ($motivo)"
        else
            comp "$gravedad" "$nombre" "sin conexión HTTPS ($motivo)"
        fi
    done
    rm -rf "${dir:?}"
}

comprobacion_previa() {
    COMP_FALLOS=0; COMP_AVISOS=0; COMP_LISTA_FALLOS=()
    titulo "Sistema"
    comprobar_sistema
    titulo "Paquetes y versiones"
    comprobar_paquetes
    comprobar_versiones
    titulo "Red"
    comprobar_puertos
    if [[ -n "${FQDN:-}" ]]; then
        comprobar_fqdn "$FQDN" "fichero de respuestas"
    else
        comprobar_fqdn "$(hostname -f 2>/dev/null || hostname)" "nombre del equipo"
    fi
    comprobar_ip "${FQDN:-}"
    comprobar_conexiones
    echo
    if (( COMP_FALLOS )); then
        fallo "No se cumple$( (( COMP_FALLOS == 1 )) || printf n) $(plural "$COMP_FALLOS" "requisito obligatorio" "requisitos obligatorios") ($(plural "$COMP_AVISOS" aviso avisos)). No se ha cambiado nada."
        return 1
    fi
    if (( COMP_AVISOS )); then
        if (( COMP_AVISOS == 1 )); then ok "Se puede instalar (1 aviso: revísalo)."; else ok "Se puede instalar ($COMP_AVISOS avisos: revísalos)."; fi
    else
        ok "Se puede instalar: todos los requisitos se cumplen."
    fi
}

preguntas() {
    titulo "Datos de la organización"
    explicar "Pulsa Intro para aceptar el valor entre corchetes."
    explicar "Para una instalación de prueba se admite «localhost» o una dirección IPv4 (NO para producción)."
    preguntar_valido FQDN "Nombre DNS del servidor (p. ej. formacion.empresa.local)" \
        "${FQDN:-$(hostname -f 2>/dev/null || hostname)}" fqdn_valido
    fqdn_aviso_prueba "$FQDN"
    # Dominio de los correos propuestos: el del nombre DNS, o el nombre entero si sólo tiene dos partes
    # (con «formacion.local» se proponía «seguridad@local», que no es un correo válido). Con «localhost» o
    # una IP no hay dominio: se propone uno de ejemplo que hay que cambiar.
    local dominio="${FQDN#*.}"
    [[ "$dominio" == *.* ]] || dominio="$FQDN"
    fqdn_de_prueba "$FQDN" && dominio="empresa.local"
    preguntas_puertos
    preguntar ORGANIZACION "Nombre de la organización" "Mi organización"
    preguntar NOMBRE_CORTO "Nombre corto de la plataforma" "Formacion"
    preguntar FIRMANTE_NOMBRE "Nombre de quien firma los certificados (vacío para ninguno)" ""
    preguntar FIRMANTE_CARGO "Cargo del firmante" "Responsable de Seguridad de la Información"

    preguntas_apariencia
    preguntas_idiomas

    titulo "Cuenta local de seguridad"
    explicar "Es la única cuenta que no entra por Entra ID. Se usa para administrar y en caso de emergencia."
    explicar "Su contraseña (32 caracteres) se genera ahora y se le exigirá TOTP en el primer inicio de sesión."
    preguntar_valido ADMIN_USUARIO "Nombre de usuario" "${ADMIN_USUARIO:-seguridad}" usuario_valido
    preguntar_valido ADMIN_EMAIL "Correo de la cuenta de seguridad" "${ADMIN_EMAIL:-seguridad@$dominio}" correo_valido
    preguntar_valido EMAIL_SOPORTE "Correo de soporte que verán los usuarios" "${EMAIL_SOPORTE:-$ADMIN_EMAIL}" correo_valido

    titulo "Privacidad"
    explicar "Los usuarios aceptan un aviso de privacidad en su primer acceso; en él figura el contacto del delegado"
    explicar "de protección de datos (DPO). Si lo dejas vacío, se muestra el correo de soporte."
    preguntar_valido DPO_EMAIL "Correo del DPO" "${DPO_EMAIL:-}" correo_valido opcional
    explicar "Puedes aportar vuestra política de privacidad (HTML o Markdown, hasta $AS_POLITICA_MAX_KB KB); se copia a $AS_ETC."
    preguntar_politica

    titulo "Correo saliente (SMTP)"
    explicar "Necesario para los avisos y para que los usuarios notifiquen la finalización."
    preguntar SMTP_HOST "Servidor SMTP (vacío para configurarlo después)" ""
    if [[ -n "$SMTP_HOST" ]]; then
        preguntar_valido SMTP_PUERTO "Puerto" "${SMTP_PUERTO:-587}" puerto_valido
        SMTP_SEGURIDAD="${SMTP_SEGURIDAD:-}"; SMTP_SEGURIDAD="${SMTP_SEGURIDAD,,}"
        preguntar_valido SMTP_SEGURIDAD "Seguridad (tls/ssl/ninguna)" "${SMTP_SEGURIDAD:-tls}" smtp_seguridad_valida
        preguntar SMTP_USUARIO "Usuario SMTP (vacío si es relé sin autenticación)" ""
        if [[ -n "$SMTP_USUARIO" ]]; then
            preguntar_secreto SMTP_CLAVE "Contraseña SMTP"
        fi
    fi
    preguntar_valido NOREPLY "Remitente de los correos" "${NOREPLY:-formacion@$dominio}" correo_valido

    titulo "Microsoft Entra ID"
    explicar "Registra antes la aplicación (docs/entra-id.md o entra/registrar-aplicacion.ps1)."
    explicar "URI de redirección: $(url_sitio)/auth/oidc/"
    preguntar ENTRA_TENANT "ID del inquilino (tenant) (vacío para configurarlo después)" ""
    if [[ -n "$ENTRA_TENANT" ]]; then
        preguntar ENTRA_CLIENTE "ID de la aplicación (cliente)"
        preguntar_secreto ENTRA_SECRETO "Secreto de la aplicación"
    fi

    titulo "Sesiones"
    explicar "Tiempo máximo de inactividad antes de cerrar la sesión. El administrador puede cambiarlo después en la web"
    explicar "(Administración del sitio > Plugins > Aula Segura > Ajustes) dentro de estos mismos valores."
    sesion_minutos_resolver
    info "  1) 30 min   2) 1 h (recomendado)   3) 2 h   4) 3 h   5) 4 h"
    preguntar_valido SESION_MINUTOS "Duración máxima de la sesión inactiva (1-5)" "$(sesion_opcion_de "${SESION_MINUTOS:-60}")" sesion_minutos_valido
    SESION_MINUTOS="$(sesion_minutos_de "$SESION_MINUTOS")"
    explicar "Sesiones abiertas a la vez por usuario; al superar el límite se cierra la más antigua."
    preguntar_valido SESIONES_SIMULTANEAS "Sesiones simultáneas por usuario (1-3)" "${SESIONES_SIMULTANEAS:-2}" sesiones_simultaneas_valido

    titulo "Acceso SSH"
    explicar "Endurece sshd (cifrados modernos, sin reenvíos, 4 intentos) sin dejar fuera a quien administra:"
    explicar "sólo desactiva las contraseñas si hay una cuenta de administración con clave SSH."
    SSH_ENDURECER="${SSH_ENDURECER:-}"; SSH_ENDURECER="${SSH_ENDURECER,,}"; SSH_ENDURECER="${SSH_ENDURECER/sí/si}"
    preguntar_valido SSH_ENDURECER "Endurecer SSH (si/no)" "${SSH_ENDURECER:-si}" si_no_valido
    explicar "IP o redes de administración desde las que se admite SSH, separadas por comas (p. ej. 10.0.0.0/24)."
    explicar "Vacío: desde cualquier origen (no recomendado). Comprueba que incluye la IP desde la que te conectas."
    preguntar_valido SSH_ORIGEN "Orígenes SSH permitidos" "${SSH_ORIGEN:-}" ssh_origen_valido opcional
    SSH_ORIGEN="$(ssh_origen_normalizar "${SSH_ORIGEN:-}")"

    titulo "Operación"
    preguntar_valido REGISTROS_DIAS "Días de retención de registros" "${REGISTROS_DIAS:-730}" registros_dias_validos
    preguntar SYSLOG_REMOTO "Servidor syslog/SIEM remoto host:puerto (vacío para ninguno)" ""
    if [[ -n "$SYSLOG_REMOTO" ]]; then
        preguntar SYSLOG_CA "Certificado de la CA del SIEM para enviar por TLS (PEM; vacío: TCP sin cifrar, no recomendado)" ""
    fi
    preguntas_copias
    preguntar_valido SUBIDA_MB "Tamaño máximo de subida en MB (vídeos)" "${SUBIDA_MB:-1024}" subida_valida
    ANTIVIRUS="${ANTIVIRUS:-}"; ANTIVIRUS="${ANTIVIRUS,,}"; ANTIVIRUS="${ANTIVIRUS/sí/si}"; ANTIVIRUS="${ANTIVIRUS/yes/si}"
    preguntar_valido ANTIVIRUS "Analizar ficheros subidos con ClamAV (si/no)" "${ANTIVIRUS:-si}" si_no_valido
    preguntar_valido ZONA_HORARIA "Zona horaria" "${ZONA_HORARIA:-Europe/Madrid}" zona_horaria_valida
    conf_validar
    valores_guardables

    AS_TLS_DIFERIDO=1
    titulo "Certificado HTTPS"
    tls_asistente "$FQDN"
}

# Puertos de nginx. Se rechaza uno ocupado por otro programa, el de SSH o el mismo para HTTP y HTTPS.
puerto_web_libre() {
    local proc
    puerto_valido "$1" || return 1
    if [[ "$1" == "${PREG_SSH_PUERTO:-}" ]]; then
        aviso "El puerto $1 es el de SSH: elige otro."
        return 1
    fi
    proc="$(puerto_ocupado_por "$1")"
    if [[ -n "$proc" && "$proc" != "nginx" ]]; then
        aviso "El puerto $1 está ocupado por ${proc/#\?/otro proceso}: libéralo o elige otro."
        return 1
    fi
}

puerto_https_libre() { puerto_web_libre "$1"; }
puerto_http_libre() {
    puerto_valido "$1" || return 1
    if [[ "$1" == "$PUERTO_HTTPS" ]]; then
        aviso "HTTP y HTTPS no pueden usar el mismo puerto ($1)."
        return 1
    fi
    puerto_web_libre "$1"
}

preguntas_puertos() {
    local https_defecto="${PUERTO_HTTPS:-443}" http_defecto="${PUERTO_HTTP:-80}"
    PREG_SSH_PUERTO="$(ssh_puerto 2>/dev/null || true)"
    explicar "Puertos web: HTTPS para el sitio y HTTP sólo para redirigir a HTTPS. Por defecto 443 y 80;"
    explicar "con otro puerto HTTPS la dirección será https://${FQDN}:PUERTO/."
    preguntar_valido PUERTO_HTTPS "Puerto HTTPS" "$https_defecto" puerto_https_libre
    [[ "$http_defecto" != "$PUERTO_HTTPS" ]] || http_defecto=""
    preguntar_valido PUERTO_HTTP "Puerto HTTP (redirige a HTTPS)" "$http_defecto" puerto_http_libre
}

si_no() {
    if [[ -n "$1" ]]; then printf '%s' "$2"; else printf '%s' "$3"; fi
}

plan_mostrar() {
    local tls servicios=() ficheros=() ncursos=0 d
    case "${AS_TLS_PENDIENTE[0]:-}" in
        autofirmado) tls="autofirmado temporal (90 días, sólo pruebas)" ;;
        *) tls="de la organización" ;;
    esac
    titulo "Configuración elegida"
    ui_fila info "Dirección" "$(url_sitio)/"
    ui_fila info "Organización" "$ORGANIZACION ($NOMBRE_CORTO)"
    ui_fila info "Cuenta local" "$ADMIN_USUARIO <$ADMIN_EMAIL>"
    ui_fila info "Apariencia" "color $COLOR${COLOR_ACENTO:+, acento $COLOR_ACENTO}, modo $MODO_COLOR"
    ui_fila info "Imágenes" "logotipo: $(si_no "$LOGO" sí no), acceso: $(si_no "$IMAGEN_ACCESO" sí no), icono: $(si_no "$FAVICON" sí no)"
    ui_fila info "Idiomas" "$IDIOMA por defecto; disponibles: $IDIOMAS"
    ui_fila info "Correo (SMTP)" "$(si_no "$SMTP_HOST" "$SMTP_HOST" "se configurará después")"
    ui_fila info "Entra ID" "$(si_no "$ENTRA_TENANT" "inquilino $ENTRA_TENANT" "se configurará después («aulasegura entra»)")"
    ui_fila info "Certificado HTTPS" "$tls"
    if [[ "$COPIAS" == "no" ]]; then
        ui_fila aviso "Copias" "las de Aula Segura, desactivadas (COPIAS=no): la herramienta externa debe copiar la base de datos, $AS_DATOS y $AS_ETC"
    else
        ui_fila info "Copias" "$COPIAS_DIR, $COPIAS_DIAS días, cifradas con ${COPIAS_GPG:0:16}…${COPIAS_REMOTO:+; también en $COPIAS_REMOTO}"
    fi
    ui_fila info "Antivirus" "$ANTIVIRUS"
    ui_fila info "Sesiones" "cierre tras $(sesion_texto "$SESION_MINUTOS") de inactividad; hasta $SESIONES_SIMULTANEAS simultáneas por usuario"
    ui_fila info "Privacidad" "DPO: ${DPO_EMAIL:-$EMAIL_SOPORTE (correo de soporte)}; política: $(si_no "$POLITICA_PRIVACIDAD" "${POLITICA_PRIVACIDAD##*/}" "la incluida")"
    if [[ "$SSH_ENDURECER" == "si" ]]; then
        ui_fila info "SSH" "endurecido (PermitRootLogin y contraseñas según las claves SSH presentes)"
    else
        ui_fila aviso "SSH" "sin endurecer (SSH_ENDURECER=no)"
    fi
    if [[ -n "$SSH_ORIGEN" ]]; then
        ui_fila info "Origen SSH" "$SSH_ORIGEN"
    else
        ui_fila aviso "Origen SSH" "CUALQUIERA: SSH queda abierto a todo Internet o a toda la red. Indica SSH_ORIGEN con la red de administración."
    fi
    comprobar_fqdn "$FQDN"
    comprobar_ip "$FQDN"

    paquetes_pendientes
    servicios=(nginx "php$AS_PHPV-fpm" "postgresql (clúster $AS_PG)" rsyslog)
    [[ "${ANTIVIRUS,,}" =~ ^(si|sí|yes)$ ]] && servicios+=(clamav-daemon clamav-freshclam)
    con_systemd && servicios+=(fail2ban chrony aulasegura-cron.timer aulasegura-red.timer)
    con_systemd && nucleo_con_auditoria && servicios+=(auditd)
    con_systemd && [[ "$COPIAS" != "no" ]] && servicios+=(aulasegura-copia.timer)
    ficheros=("$AS_ETC/" "/etc/nginx/sites-available/aulasegura (quita default)"
        "/etc/php/$AS_PHPV/fpm/pool.d/aulasegura.conf (sin www)" "/etc/php/$AS_PHPV/cli/conf.d/90-aulasegura.ini"
        "/etc/rsyslog.d/30-aulasegura.conf" "/etc/logrotate.d/aulasegura" "/etc/apt/apt.conf.d/20auto-upgrades")
    (( PG_REPO_NECESARIO )) && ficheros+=("/etc/apt/sources.list.d/pgdg.list" "/etc/apt/apt.conf.d/51aulasegura-pgdg")
    ficheros+=("/etc/nginx/nginx.conf (server_tokens, ssl_protocols)" "postgresql.auto.conf (log_connections, log_disconnections)")
    con_systemd && [[ "$SSH_ENDURECER" == "si" ]] && command -v sshd >/dev/null 2>&1 \
        && ficheros+=("$AS_SSHD_DROPIN (endurecimiento de SSH, validado con sshd -t)")
    con_systemd && ficheros+=("/etc/systemd/system/aulasegura-*" "/etc/audit/rules.d/aulasegura.rules y 99-aulasegura-final.rules (-e 2)"
        "/etc/audit/auditd.conf (keep_logs, space_left_action)" "/etc/fail2ban/jail.d/aulasegura.conf, filter.d/aulasegura-acceso.conf")
    [[ -z "$(getent ahosts "$FQDN" 2>/dev/null)" ]] && ficheros+=("/etc/hosts (127.0.1.1 $FQDN: no resuelve)")
    [[ "${ANTIVIRUS,,}" =~ ^(si|sí|yes)$ ]] && ficheros+=("/etc/clamav/clamd.conf (límites de tamaño)")
    for d in "$DIR_REPO"/cursos/*/; do
        [[ -f "$d/curso.md" && "$(basename "$d")" != "plantilla" ]] && ncursos=$(( ncursos + 1 ))
    done

    titulo "Se va a instalar y modificar"
    if (( ${#PAQUETES_FALTAN[@]} )); then
        ui_fila info "Paquetes (${#PAQUETES_FALTAN[@]})" "${PAQUETES_FALTAN[*]}"
    else
        ui_fila info "Paquetes" "ninguno nuevo (ya están todos)"
    fi
    (( PG_REPO_NECESARIO )) && ui_fila info "Repositorio apt" "apt.postgresql.org (PostgreSQL $AS_PG, clave verificada)"
    ui_fila info "Servicios" "${servicios[*]}"
    if (( SIN_CORTAFUEGOS )); then
        ui_fila info "Cortafuegos" "no se toca (--sin-cortafuegos)"
    elif con_systemd; then
        ui_fila info "Cortafuegos" "ufw: entrada denegada salvo SSH (${SSH_ORIGEN:-cualquier origen}), $PUERTO_HTTP y $PUERTO_HTTPS"
    else
        ui_fila info "Cortafuegos" "no se configura (sin systemd)"
    fi
    ui_fila info "Ficheros en /etc" "${ficheros[0]}"
    for d in "${ficheros[@]:1}"; do
        info "                         $d"
    done
    ui_fila info "Aplicación" "$AS_RAIZ/ y $AS_DATOS/"
    if [[ "$COPIAS" == "no" ]]; then
        ui_fila info "Registros" "$AS_LOG/"
    else
        ui_fila info "Registros y copias" "$AS_LOG/, $COPIAS_DIR/"
    fi
    ui_fila info "Otros" "/usr/local/sbin/aulasegura, $AS_CREDENCIALES (temporal)"
    ui_fila info "Base de datos" "rol y base «aulasegura» en PostgreSQL $AS_PG"
    if (( SIN_CURSOS )); then
        ui_fila info "Cursos" "no se importan (--sin-cursos)"
    else
        ui_fila info "Cursos" "se importan los $ncursos cursos incluidos"
    fi
}

preparar_registro() {
    permisos_registros
    UI_REGISTRO="$AS_LOG/instalacion.log"
    registro_preparar "$UI_REGISTRO"
    printf '\n===== Aula Segura %s: instalación %s =====\n' "$AS_VERSION" "$(date -Is)" >> "$UI_REGISTRO"
    nota "Registro detallado: $UI_REGISTRO"
}

CLAVES_CONF=(FQDN ORGANIZACION NOMBRE_CORTO FIRMANTE_NOMBRE FIRMANTE_CARGO ADMIN_USUARIO ADMIN_EMAIL
    EMAIL_SOPORTE NOREPLY SMTP_HOST SMTP_PUERTO SMTP_SEGURIDAD SMTP_USUARIO ENTRA_TENANT ENTRA_CLIENTE
    PUERTO_HTTP PUERTO_HTTPS SESION_MINUTOS SESIONES_SIMULTANEAS DPO_EMAIL POLITICA_PRIVACIDAD SSH_ORIGEN SSH_ENDURECER REGISTROS_DIAS SYSLOG_REMOTO SYSLOG_CA COPIAS COPIAS_DIR COPIAS_DIAS COPIAS_REMOTO COPIAS_GPG SUBIDA_MB ANTIVIRUS
    IDIOMA IDIOMAS ZONA_HORARIA)
CLAVES_SECRETOS=(SMTP_CLAVE ENTRA_SECRETO)

valores_guardables() {
    local k malas=()
    for k in "${CLAVES_CONF[@]}" "${AS_CLAVES_APARIENCIA[@]}" "${CLAVES_SECRETOS[@]}" AUDIENCIA_AUTH; do
        conf_valor_admisible "${!k:-}" || malas+=("$k")
    done
    (( ${#malas[@]} == 0 )) || error "No se pueden guardar ${malas[*]}: cada valor $(conf_valor_motivo)."
}

guardar_configuracion() {
    install -d -m 0750 -o root -g "$AS_USUARIO_WEB" "$AS_ETC"
    : > "$AS_CONF"
    : > "$AS_SECRETOS"
    chmod 0640 "$AS_CONF" "$AS_SECRETOS"
    chgrp "$AS_USUARIO_WEB" "$AS_CONF" "$AS_SECRETOS"
    if [[ "$COPIAS" != "no" ]]; then
        copias_gpg_preparar "${COPIAS_GPG_ORIGEN:-$COPIAS_GPG}" || error "No se pudo importar la clave GPG de las copias."
    fi
    apariencia_guardar
    politica_guardar
    local k
    for k in "${CLAVES_CONF[@]}"; do
        conf_poner "$k" "${!k:-}" "$AS_CONF"
    done
    conf_poner AUDIENCIA_AUTH "${AUDIENCIA_AUTH:-oidc}" "$AS_CONF"
    conf_poner CORTAFUEGOS "$( (( SIN_CORTAFUEGOS )) && echo no || echo si)" "$AS_CONF"
    conf_poner AUDITORIA_SYSLOG "si" "$AS_CONF"
    conf_poner VERIFICACION_PUBLICA "${VERIFICACION_PUBLICA:-si}" "$AS_CONF"
    conf_poner AVISO_DIAS "${AVISO_DIAS:-30}" "$AS_CONF"
    conf_poner VERSION "$AS_VERSION" "$AS_CONF"
    for k in "${CLAVES_SECRETOS[@]}"; do
        conf_poner "$k" "${!k:-}" "$AS_SECRETOS"
    done
    ok "Configuración en $AS_CONF (secretos en $AS_SECRETOS)"
    fqdn_local_asegurar "$FQDN"
    [[ -n "$LOGO$IMAGEN_ACCESO$FAVICON" ]] && ok "Imágenes copiadas en $AS_ETC (root:$AS_USUARIO_WEB 0640)"
    [[ -n "$POLITICA_PRIVACIDAD" ]] && ok "Política de privacidad copiada en $POLITICA_PRIVACIDAD (root:$AS_USUARIO_WEB 0640)"
    return 0
}

pgdg_clave() {
    local destino=/usr/share/postgresql-common/pgdg/apt.postgresql.org.asc huella claves
    install -d /usr/share/postgresql-common/pgdg
    curl -fsSL --proto '=https' https://www.postgresql.org/media/keys/ACCC4CF8.asc -o "$destino" \
        || { echo "No se pudo descargar la clave del repositorio de PostgreSQL."; return 1; }
    claves="$(gpg --batch --show-keys --with-colons "$destino" 2>/dev/null | awk -F: '$1 == "pub" || $1 == "sec" {n++} END {print n+0}')"
    huella="$(gpg --batch --show-keys --with-colons "$destino" 2>/dev/null | awk -F: '$1 == "fpr" {print $10; exit}')"
    if [[ "$claves" != "1" || "$huella" != "$AS_HUELLA_PGDG" ]]; then
        rm -f "$destino"
        echo "La clave descargada del repositorio de PostgreSQL debe ser exactamente una, con la huella $AS_HUELLA_PGDG (hay $claves; huella ${huella:-ninguna})."
        return 1
    fi
}

repositorio_postgresql() {
    (( PG_REPO_NECESARIO )) || return 0
    ui_ejecutar "Preparando la descarga del repositorio de PostgreSQL" \
        apt-get install -y -q --no-install-recommends curl ca-certificates gnupg \
        || error "No se pudieron instalar curl, ca-certificates y gnupg."
    ui_ejecutar "Clave del repositorio apt.postgresql.org (huella verificada)" pgdg_clave \
        || error "No se pudo verificar la clave del repositorio de PostgreSQL."
    local codigo
    codigo="$(so_dato VERSION_CODENAME)"
    echo "deb [signed-by=/usr/share/postgresql-common/pgdg/apt.postgresql.org.asc] https://apt.postgresql.org/pub/repos/apt ${codigo}-pgdg main" \
        > /etc/apt/sources.list.d/pgdg.list
    cat > /etc/apt/apt.conf.d/51aulasegura-pgdg <<EOF
Unattended-Upgrade::Origins-Pattern {
    "origin=apt.postgresql.org,codename=${codigo}-pgdg";
};
EOF
    ui_ejecutar "Actualizando la lista de paquetes con el repositorio de PostgreSQL" apt-get update -q \
        || error "apt-get update falló."
}

paquetes() {
    export DEBIAN_FRONTEND=noninteractive
    ui_ejecutar "Actualizando la lista de paquetes (apt-get update)" apt-get update -q || error "apt-get update falló."
    paquetes_pendientes
    repositorio_postgresql
    paquetes_pendientes
    if (( ${#PAQUETES_FALTAN[@]} )); then
        ui_ejecutar "Instalando ${#PAQUETES_FALTAN[@]} paquetes (puede tardar varios minutos)" \
            apt-get install -y -q --no-install-recommends "${PAQUETES[@]}" \
            || error "No se pudieron instalar los paquetes."
    else
        ok "Todos los paquetes ya estaban instalados"
    fi
    ok "nginx, PHP $AS_PHPV, PostgreSQL $AS_PG y utilidades"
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
    tls_aplicar
    conf_poner TLS_TIPO "$AS_TLS_TIPO" "$AS_CONF"
    if [[ "$AS_TLS_TIPO" == "autofirmado" ]]; then
        aviso "Certificado autofirmado de 90 días: sustitúyelo con «aulasegura certificado» antes de producción."
    else
        ok "Certificado de la organización instalado en $AS_TLS"
    fi
}

base_de_datos() {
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
    BD_PUERTO="$PGPORT"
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
    postgresql_registro "$PGPORT" || error "No se pudo activar el registro de conexiones de PostgreSQL."
    ok "PostgreSQL registra conexiones y desconexiones (log_connections, log_disconnections)"
    conf_poner BD_CLAVE "$BD_CLAVE" "$AS_SECRETOS"
    conf_poner BD_PUERTO "$BD_PUERTO" "$AS_CONF"
    ok "PostgreSQL $AS_PG (puerto $BD_PUERTO): base de datos $BD_NOMBRE, usuario $BD_USUARIO (clave aleatoria de 40 caracteres)"
}

copiar_fuentes() {
    rm -rf "${AS_MOODLE:?}" "${AS_RAIZ:?}/o365"
    install -d "$AS_MOODLE" "$AS_RAIZ/o365"
    cp -a "$FUENTES/moodle/." "$AS_MOODLE/"
    cp -a "$FUENTES/o365/." "$AS_RAIZ/o365/"
}

codigo() {
    versiones_cargar
    (( AS_V_MOODLE_FIJADA || AS_V_O365_FIJADA )) && aviso "Se instalan las versiones fijadas en $AS_VERSIONES."
    [[ "$(readlink -f "$DIR_REPO")" != "$(readlink -f "$AS_REPO")" ]] \
        || error "Ejecuta el instalador desde una copia del repositorio fuera de $AS_REPO."
    install -d -m 0755 "$AS_RAIZ"
    rm -rf "${AS_REPO:?}"
    install -d -m 0755 "$AS_REPO"
    cp -a "$DIR_REPO/." "$AS_REPO/"
    rm -rf "${AS_REPO:?}/.git"
    chown -R root:root "$AS_REPO"
    chmod -R go-w "$AS_REPO"
    ok "Aula Segura $AS_VERSION copiada en $AS_REPO"
    if [[ -n "$FUENTES" ]]; then
        [[ -d "$FUENTES/moodle" && -d "$FUENTES/o365" ]] || error "En $FUENTES deben existir moodle/ y o365/."
        fuente_verificada "$FUENTES/moodle" "$AS_V_MOODLE_COMMIT"
        fuente_verificada "$FUENTES/o365" "$AS_V_O365_COMMIT"
        ui_ejecutar "Copiando Moodle y plugins de Microsoft desde $FUENTES" copiar_fuentes \
            || error "No se pudieron copiar las fuentes."
    else
        ui_ejecutar "Descargando Moodle ${AS_V_MOODLE_REF:-} (commit ${AS_V_MOODLE_COMMIT:0:12}, verificado)" \
            git_fijado "$AS_URL_MOODLE" "$AS_V_MOODLE_REF" "$AS_V_MOODLE_COMMIT" "$AS_MOODLE" \
            || error "No se pudo descargar Moodle."
        rm -rf "${AS_RAIZ:?}/o365"
        ui_ejecutar "Descargando plugins de Microsoft 365 (commit ${AS_V_O365_COMMIT:0:12}, verificado)" \
            git_fijado "$AS_URL_O365" "$AS_V_O365_REF" "$AS_V_O365_COMMIT" "$AS_RAIZ/o365" \
            || error "No se pudieron descargar los plugins de Microsoft 365."
    fi
    instalar_plugins
    local cache=""
    if [[ -n "$FUENTES" ]]; then
        cache="$FUENTES/composer-cache"
        [[ -d "$cache" ]] || error "Falta $cache: prepara la caché de composer en el equipo con conexión (ver docs/instalacion.md)."
    fi
    ui_ejecutar "Instalando dependencias PHP de Moodle (composer.lock fijado)" composer_instalar "$cache" \
        || error "composer install falló."
    if [[ -z "$FUENTES" ]]; then
        ui_ejecutar --opcional "Auditoría de dependencias (composer audit)" composer_auditar \
            || aviso "composer audit: hay avisos de seguridad en las dependencias de Moodle o no se pudo consultar (detalles en $UI_REGISTRO)."
    fi
    permisos_codigo
    ok "Código en $AS_MOODLE (root:$AS_USUARIO_WEB, sólo lectura para la web)"
}

instalar_plugins() {
    plugins_copiar
    ok "Plugins: auth_oidc, local_o365, local_aulasegura, quizaccess_aulasegura$([[ -d "$AS_REPO/plugins/theme_aulasegura" ]] && printf ', theme_aulasegura')"
}

datos_y_config() {
    install -d -m 2770 -o "$AS_USUARIO_WEB" -g "$AS_USUARIO_WEB" "$AS_DATOS"
    permisos_registros
    sello_asegurar
    local clave_act
    clave_act="$(clave_aleatoria 32 alfanumerica)"
    (umask 077; sed -e "s|@BD_NOMBRE@|$BD_NOMBRE|" -e "s|@BD_USUARIO@|$BD_USUARIO|" -e "s|@BD_CLAVE@|$BD_CLAVE|" -e "s|@BD_PUERTO@|$BD_PUERTO|" \
        -e "s|@URL@|$(url_sitio)|" -e "s|@DATOS@|$AS_DATOS|" -e "s|@CLAVE_ACTUALIZACION@|$clave_act|" \
        "$AS_REPO/sistema/plantillas/config.php" > "$AS_MOODLE/config.php")
    chown root:"$AS_USUARIO_WEB" "$AS_MOODLE/config.php"
    chmod 0440 "$AS_MOODLE/config.php"
    conf_poner CLAVE_ACTUALIZACION "$clave_act" "$AS_SECRETOS"
    install -m 0644 "$AS_REPO/sistema/plantillas/php-cli.ini" "/etc/php/$AS_PHPV/cli/conf.d/90-aulasegura.ini"
    ok "Datos en $AS_DATOS; config.php creado (sólo lectura para el servidor web)"
}

idioma_es_minimo() {
    local destino="$AS_DATOS/lang"
    sudo -u "$AS_USUARIO_WEB" mkdir -p "$destino/es"
    sudo -u "$AS_USUARIO_WEB" tee "$destino/es/langconfig.php" >/dev/null <<EOF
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
}

idiomas() {
    local lang
    sudo -u "$AS_USUARIO_WEB" mkdir -p "$AS_DATOS/lang"
    while IFS= read -r lang; do
        if [[ "$lang" == "en" ]]; then
            ok "Inglés (en): incluido en Moodle"
            continue
        fi
        if ui_ejecutar --opcional "Paquete de idioma «$lang»" idioma_instalar "$lang" "$FUENTES"; then
            continue
        fi
        if [[ "$lang" == "es" ]]; then
            idioma_es_minimo
            aviso "Se instala un español mínimo: Aula Segura aparecerá en español y parte de Moodle en inglés."
        fi
        aviso "Cuando haya conexión: «aulasegura idioma $lang»."
    done < <(idiomas_lista "$IDIOMAS")
}

instalar_moodle() {
    ADMIN_CLAVE="$(clave_aleatoria 32)"
    local lang="${IDIOMA:-es}"
    [[ -f "$AS_DATOS/lang/$lang/langconfig.php" || "$lang" == "en" ]] || lang="en"
    ui_ejecutar "Creando la base de datos de Moodle (tarda unos minutos)" \
        moodle_cli admin/cli/install_database.php --agree-license --lang="$lang" \
        --adminuser="$ADMIN_USUARIO" --adminpass="$(clave_aleatoria 32)" --adminemail="$ADMIN_EMAIL" \
        --fullname="$ORGANIZACION" --shortname="$NOMBRE_CORTO" --supportemail="$EMAIL_SOPORTE" \
        || error "Falló la instalación de Moodle."
    printf '%s\n' "$ADMIN_CLAVE" | moodle_cli admin/cli/reset_password.php --username="$ADMIN_USUARIO" --ignore-password-policy >/dev/null \
        || error "No se pudo fijar la contraseña de la cuenta local de seguridad."
    ok "Cuenta local «$ADMIN_USUARIO» creada"
    info "Aplicando configuración de seguridad, apariencia e idiomas..."
    # ClamAV arranca más tarde (paso de tareas), que vuelve a aplicar la configuración con el antivirus.
    as_cli configurar.php --antivirus-pendiente
    if [[ "$lang" != "en" ]]; then
        moodle_cli admin/cli/cfg.php --name=lang --set="$lang" >/dev/null
    fi
}

web() {
    touch "$AS_LOG/auditoria.log"
    chown syslog:adm "$AS_LOG/auditoria.log" 2>/dev/null || true
    chmod 0640 "$AS_LOG/auditoria.log"
    rm -f /etc/nginx/sites-enabled/default
    plantillas_aplicar
    nginx -t >/dev/null 2>&1 || { nginx -t; error "Configuración de nginx no válida."; }
    servicio enable "php$AS_PHPV-fpm" || true
    servicio restart "php$AS_PHPV-fpm" || error "No arranca php-fpm."
    servicio enable nginx || true
    servicio restart nginx || error "No arranca nginx."
    ok "nginx (TLS 1.2/1.3, HSTS, CSP, cabeceras de seguridad) y PHP-FPM (open_basedir) en marcha"
}

esperar_clamd() {
    local _
    for _ in $(seq 1 60); do
        [[ -S /var/run/clamav/clamd.ctl ]] && return 0
        sleep 1
    done
    return 1
}

tareas() {
    install -m 0750 "$AS_REPO/sistema/aulasegura" /usr/local/sbin/aulasegura
    install -d -m 0755 "$AS_RAIZ/lib"
    install -m 0644 "$AS_REPO/sistema/comun.sh" "$AS_RAIZ/lib/comun.sh"
    [[ "$COPIAS" == "no" ]] || install -d -m 0750 "${COPIAS_DIR:-/var/backups/aulasegura}"
    ok "Orden de gestión instalada: aulasegura"
    copias_firma_asegurar || error "No se pudo generar la clave de firma de las copias."
    ok "Clave de firma de las copias (Ed25519): $AS_COPIAS_FIRMA_PUB, huella $(copias_firma_huella "$AS_COPIAS_FIRMA_PUB")"
    servicio restart rsyslog || aviso "No se pudo reiniciar rsyslog."
    if con_systemd; then
        systemctl enable --now aulasegura-cron.timer >/dev/null 2>&1
        copias_temporizador_aplicar || aviso "No se pudo activar aulasegura-copia.timer."
        red_temporizador_aplicar || aviso "No se pudo activar aulasegura-red.timer."
        if [[ "$COPIAS" == "no" ]]; then
            ok "Cron cada minuto con systemd (copias de Aula Segura desactivadas: COPIAS=no)"
        else
            ok "Cron cada minuto y copia diaria (02:40) con systemd"
        fi
        if ! nucleo_con_auditoria; then
            aviso "auditd sin arrancar: $(nucleo_sin_auditoria_texto)."
        elif auditctl -l 2>/dev/null | grep -q aulasegura_codigo; then
            ok "auditd vigila configuración, código, sistema y ejecuciones del servidor web"
        elif command -v auditctl >/dev/null; then
            aviso "auditd no tiene cargadas las reglas de Aula Segura (¿núcleo sin auditoría?): revisa «systemctl status auditd»."
        fi
        systemctl enable --now fail2ban >/dev/null 2>&1 || true
        systemctl enable --now chrony >/dev/null 2>&1 || true
    else
        local cron="$AS_MOODLE/admin/cli/cron.php"
        [[ -f "$cron" ]] || cron="$AS_MOODLE/public/admin/cli/cron.php"
        aviso "Sin systemd: programa «php $cron --keep-alive=0» cada minuto$([[ "$COPIAS" == "no" ]] || printf ' y «aulasegura copia» a diario')."
    fi
    if [[ "${ANTIVIRUS,,}" =~ ^(si|sí|yes)$ ]]; then
        servicio stop clamav-freshclam || true
        ui_ejecutar --opcional "Descargando firmas de ClamAV" freshclam --quiet \
            || aviso "Se reintentará automáticamente con clamav-freshclam."
        servicio enable clamav-freshclam || true
        servicio start clamav-freshclam || true
        servicio enable clamav-daemon || true
        antivirus_ajustar
        servicio restart clamav-daemon || aviso "clamav-daemon no arrancó (necesita firmas)."
        ui_ejecutar --opcional "Esperando a que arranque el antivirus" esperar_clamd || true
        as_cli configurar.php >/dev/null || aviso "No se pudo volver a aplicar la configuración tras arrancar ClamAV."
    fi
    ok "Auditoría en $AS_LOG/auditoria.log (retención $(registros_dias_efectivos) días)${SYSLOG_REMOTO:+ y reenvío a $SYSLOG_REMOTO}"
}

cortafuegos() {
    ssh_aplicar
    if (( SIN_CORTAFUEGOS )); then
        nota "Cortafuegos omitido (--sin-cortafuegos)."
        return 0
    fi
    if ! con_systemd || ! command -v ufw >/dev/null; then
        nota "Cortafuegos omitido (sin systemd o sin ufw)."
        return 0
    fi
    local ssh_puerto
    ssh_puerto="$(ssh_puerto)"
    ufw default deny incoming >/dev/null
    ufw default allow outgoing >/dev/null
    ufw_local_aplicar || error "No se pudo crear la regla de ufw para el tráfico local (lo)."
    ufw_ssh_aplicar "$ssh_puerto" || error "No se pudieron crear las reglas de ufw para SSH."
    ufw_web_aplicar "$PUERTO_HTTP" "$PUERTO_HTTPS" || error "No se pudieron crear las reglas de ufw para la web."
    ufw --force enable >/dev/null
    cortafuegos_red_local
    if [[ -n "$SSH_ORIGEN" ]]; then
        ok "ufw: entrada denegada salvo SSH ($ssh_puerto, sólo desde $SSH_ORIGEN), $PUERTO_HTTP y $PUERTO_HTTPS"
    else
        ok "ufw: entrada denegada salvo SSH ($ssh_puerto), $PUERTO_HTTP y $PUERTO_HTTPS"
        aviso "SSH admite conexiones desde cualquier origen: limita SSH_ORIGEN a la red de administración y ejecuta «aulasegura configurar»."
    fi
}

# Tras activar ufw, el servidor debe seguir llegando a sí mismo (PostgreSQL y su propio HTTPS).
cortafuegos_red_local() {
    local fallos
    fallos="$(red_local_fallos)"
    [[ -z "$fallos" ]] && return 0
    aviso "Con ufw activo no responde desde el propio servidor: $(lista_coma "$fallos"). Revisa «ufw status verbose» e «iptables -S»: debe admitirse la entrada por la interfaz lo."
    # Reglas de nftables que no son de ufw (otro programa o el propio sistema) pueden bloquear lo aunque ufw lo admita.
    if iptables -S 2>&1 | grep -qi 'incompatible'; then
        aviso "Hay reglas de nftables ajenas a ufw en la tabla filter («iptables -S» las da por incompatibles): revísalas con «nft list ruleset». ufw no puede corregirlas."
    fi
}

cursos() {
    if (( SIN_CURSOS )); then
        nota "Omitido (--sin-cursos)."
        return 0
    fi
    local d registro
    if ! tcp_responde 127.0.0.1 "${BD_PUERTO:-5432}"; then
        aviso "PostgreSQL no responde en 127.0.0.1:${BD_PUERTO:-5432}: no se importan los cursos. Cuando responda: sudo aulasegura importar-curso $AS_REPO/cursos/NOMBRE"
        return 0
    fi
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
        cat "$registro" >> "$UI_REGISTRO" 2>/dev/null || true
    done
    rm -f "$registro"
}

credenciales() {
    local f="$AS_CREDENCIALES"
    (umask 077
    cat > "$f" <<EOF
Aula Segura $AS_VERSION - credenciales iniciales ($(date '+%Y-%m-%d %H:%M'))

URL:                 $(url_sitio)/
Cuenta local:        $ADMIN_USUARIO
Contraseña:          $ADMIN_CLAVE

Guarda esta contraseña en el gestor de contraseñas de la organización y borra este fichero:
    sudo aulasegura credenciales-borrar
En el primer inicio de sesión se pedirá registrar una app TOTP (MFA).
Para entrar con la cuenta local cuando Entra ID está activo: $(url_sitio)/login/index.php?noredirect=1
EOF
    )
    chmod 0600 "$f"
}

VERIF_FALLOS=0

verif() {
    [[ "$1" == "fallo" ]] && VERIF_FALLOS=$(( VERIF_FALLOS + 1 ))
    ui_fila "$@"
}

verificacion_final() {
    local e modulos faltan=() s version codigo
    local -a servicios=(nginx "php$AS_PHPV-fpm")
    VERIF_FALLOS=0
    modulos="$("$AS_PHP" -m 2>/dev/null | tr '[:upper:]' '[:lower:]')"
    for e in pgsql curl gd intl mbstring xml dom simplexml zip soap bcmath openssl sodium fileinfo iconv "zend opcache"; do
        grep -qx "$e" <<<"$modulos" || faltan+=("$e")
    done
    if (( ${#faltan[@]} )); then
        verif fallo "Extensiones PHP" "faltan: ${faltan[*]}"
    else
        verif ok "Extensiones PHP" "$("$AS_PHP" -r 'echo PHP_VERSION;' 2>/dev/null): todas las necesarias cargadas"
    fi
    [[ "${ANTIVIRUS:-no}" =~ ^([Ss][IiÍí]|[Yy][Ee][Ss])$ ]] && servicios+=(clamav-daemon)
    con_systemd && servicios+=(rsyslog aulasegura-cron.timer aulasegura-red.timer fail2ban)
    if con_systemd; then
        if nucleo_con_auditoria; then
            servicios+=(auditd)
        else
            verif aviso "auditd" "$(nucleo_sin_auditoria_texto)"
        fi
    fi
    con_systemd && [[ "${COPIAS:-si}" != "no" ]] && servicios+=(aulasegura-copia.timer)
    for s in "${servicios[@]}"; do
        if servicio_activo "$s"; then
            verif ok "$s" "activo"
        else
            verif fallo "$s" "no está activo"
        fi
    done
    version="$(sudo -u postgres psql -p "${BD_PUERTO:-5432}" -qtAc 'show server_version_num' 2>/dev/null || true)"
    if [[ "$version" =~ ^[0-9]+$ ]] && (( version >= AS_PG * 10000 )); then
        verif ok "PostgreSQL" "$(( version / 10000 )).$(( version % 100 )) activo en el puerto ${BD_PUERTO:-5432}"
    else
        verif fallo "PostgreSQL" "no responde en el puerto ${BD_PUERTO:-5432} o es anterior a $AS_PG"
    fi
    if nginx -t >/dev/null 2>&1; then
        verif ok "nginx -t" "configuración válida"
    else
        verif fallo "nginx -t" "configuración no válida (ejecuta nginx -t)"
    fi
    local local_fallos
    local_fallos="$(red_local_fallos)"
    if [[ -z "$local_fallos" ]]; then
        verif ok "Red local" "PostgreSQL en 127.0.0.1 y HTTPS en $FQDN accesibles desde el propio servidor"
    else
        verif fallo "Red local" "no responde: $(lista_coma "$local_fallos")"
    fi
    codigo="$(curl -sk --noproxy '*' --max-time 30 --resolve "$FQDN:$PUERTO_HTTPS:127.0.0.1" -o /dev/null -w '%{http_code}' \
        "$(url_sitio)/login/index.php" 2>/dev/null || true)"
    if [[ "$codigo" =~ ^(200|30[0-9])$ ]]; then
        verif ok "$(url_sitio)/" "responde (HTTP $codigo)"
    else
        verif fallo "$(url_sitio)/" "no responde correctamente (HTTP ${codigo:-sin respuesta})"
    fi
    if (( VERIF_FALLOS )); then
        fallo "La verificación encontró $(plural "$VERIF_FALLOS" problema problemas)."
    else
        ok "Verificación correcta."
    fi
    titulo "Controles de seguridad"
    nota "Es normal que fallen Entra ID (hasta configurarlo) y el TOTP del administrador (primer inicio de sesión)."
    as_cli comprobar.php || true
}

resumen() {
    local red
    echo
    ui_cabecera "Instalación completada"
    ui_fila info "Dirección" "$(url_sitio)/"
    ui_fila info "Cuenta local" "$ADMIN_USUARIO"
    ui_fila info "Contraseña" "$ADMIN_CLAVE"
    ui_fila info "" "(también en $AS_CREDENCIALES, sólo root)"
    ui_fila info "Registro" "$UI_REGISTRO"
    titulo "Siguientes pasos"
    info "1. Entra con la cuenta local y registra el TOTP (Preferencias > Autenticación multifactor)."
    if [[ -z "${ENTRA_TENANT:-}" ]]; then
        info "2. Registra la aplicación en Entra ID y ejecuta «aulasegura entra» (docs/entra-id.md)."
    else
        info "2. Completa el consentimiento de Microsoft 365 en el sitio (docs/entra-id.md, apartado 4)."
    fi
    info "3. Crea la directiva de acceso condicional con MFA para la aplicación (docs/entra-id.md)."
    info "4. Nombra gestores de formación: aulasegura gestor --anadir correo@dominio"
    info "5. Ajusta colores, logotipo e imágenes: Panel de formación > Apariencia, o «aulasegura apariencia»."
    if [[ "${COPIAS:-si}" == "no" ]]; then
        info "6. Incluye en vuestra herramienta de copias la base de datos PostgreSQL «aulasegura», $AS_DATOS y $AS_ETC."
    else
        info "6. Guarda fuera del servidor la clave pública de las copias ($AS_COPIAS_FIRMA_PUB): permite verificarlas al restaurar en otro equipo."
    fi
    if [[ "${AS_TLS_TIPO:-}" == "autofirmado" ]]; then
        info "7. Sustituye el certificado autofirmado: aulasegura certificado"
    fi
    if [[ -z "${SSH_ORIGEN:-}" ]]; then
        aviso "SSH admite conexiones desde cualquier origen: fija SSH_ORIGEN en $AS_CONF y ejecuta «aulasegura configurar»."
    fi
    red="$(red_diagnostico "$FQDN")"
    if [[ "$red" == dhcp* ]]; then
        aviso "IP del servidor: ${red#*|}. Si cambia, se avisará a los administradores."
    fi
    echo
    nota "Comprobación de los controles de seguridad en cualquier momento: aulasegura comprobar"
}

credenciales_final() {
    echo
    aviso "IMPORTANTE: la contraseña de la cuenta local está en $AS_CREDENCIALES. Guárdala en el gestor de contraseñas de la organización y borra el fichero con «sudo aulasegura credenciales-borrar» (lo sobrescribe con shred antes de borrarlo; equivale a «shred -u $AS_CREDENCIALES»). «aulasegura comprobar» lo marca como fallo mientras exista."
    if [[ "$AS_NO_INTERACTIVO" != "1" && -t 0 ]] && preguntar_si "¿Ya la has guardado en el gestor de contraseñas? Si respondes «s», se borra ahora el fichero" n; then
        credenciales_borrar
    fi
}

main() {
    ui_cabecera "Instalador para Ubuntu Server 24.04 LTS"
    cargar_respuestas
    if (( SOLO_COMPROBAR )); then
        nota "Modo de sólo comprobación: no se cambia nada."
        comprobacion_previa
        exit $?
    fi
    paso "Comprobación previa"
    comprobacion_previa || error "Corrige lo marcado con $M_ER y vuelve a ejecutar el instalador (o «./instalar.sh --comprobar»)."
    trap al_salir EXIT

    paso "Datos de la instalación"
    preguntas

    paso "Resumen y confirmación"
    plan_mostrar
    echo
    confirmar "¿Instalar Aula Segura con esta configuración?" \
        || { info "Instalación cancelada. No se ha cambiado nada."; exit 0; }
    preparar_registro

    paso "Paquetes del sistema"
    paquetes
    paso "Configuración"
    guardar_configuracion
    paso "Certificado HTTPS"
    certificado_https
    paso "Base de datos"
    base_de_datos
    paso "Código de la aplicación"
    codigo
    paso "Datos y config.php"
    datos_y_config
    paso "Idiomas"
    idiomas
    paso "Instalación de Moodle"
    instalar_moodle
    paso "Servidor web"
    web
    paso "Tareas programadas, copias y auditoría"
    tareas
    paso "SSH y cortafuegos"
    cortafuegos
    paso "Cursos incluidos"
    cursos
    if ! con_systemd; then
        moodle_cli admin/cli/cron.php --keep-alive=0 >/dev/null 2>&1 || true
    else
        systemctl start aulasegura-cron.service >/dev/null 2>&1 || true
    fi
    credenciales
    # Fecha de instalación: «comprobar» no cuenta como fallo la falta de copias hasta la primera nocturna.
    install -d -m 0755 -o root -g root "$(dirname "$AS_INSTALADO")"
    rm -f "$AS_INSTALADO"
    install -m 0644 -o root -g root /dev/null "$AS_INSTALADO"
    INSTALACION_TERMINADA=1
    paso "Verificación final"
    verificacion_final
    resumen
    credenciales_final
    if (( VERIF_FALLOS )); then
        aviso "Instalación completada, pero la verificación encontró $(plural "$VERIF_FALLOS" problema problemas) (ver arriba)."
        exit 1
    fi
}

main "$@"
