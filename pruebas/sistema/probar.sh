#!/usr/bin/env bash
# Pruebas automáticas de los scripts de sistema de Aula Segura (sistema/comun.sh, instalar.sh y
# sistema/aulasegura). Sólo necesitan bash y las utilidades básicas; lo que dependa de php, git,
# openssl o root se salta con un aviso si no está disponible. Código de salida 0 sólo si todo pasa.
set -uo pipefail

RAIZ="$(cd "$(dirname "$(readlink -f "${BASH_SOURCE[0]}")")/../.." && pwd)"
TMP="$(mktemp -d)"
trap 'rm -rf -- "$TMP"' EXIT
export NO_COLOR=1 LC_ALL=C.UTF-8
# shellcheck source=../../sistema/comun.sh
source "$RAIZ/sistema/comun.sh"

PASADAS=0
FALLIDAS=0
SALTADAS=0

bien() { PASADAS=$(( PASADAS + 1 )); printf '  ok     %s\n' "$1"; }
mal() { FALLIDAS=$(( FALLIDAS + 1 )); printf '  FALLO  %s\n' "$1"; [[ -z "${2:-}" ]] || printf '         %s\n' "$2"; }
saltar() { SALTADAS=$(( SALTADAS + 1 )); printf '  --     %s (se salta: %s)\n' "$1" "$2"; }
igual() {
    if [[ "$2" == "$3" ]]; then bien "$1"; else mal "$1" "esperado [$3], obtenido [$2]"; fi
}
cierto() {
    local texto="$1"
    shift
    if "$@" >/dev/null 2>&1; then bien "$texto"; else mal "$texto" "falla: $*"; fi
}
falso() {
    local texto="$1"
    shift
    if "$@" >/dev/null 2>&1; then mal "$texto" "debía fallar: $*"; else bien "$texto"; fi
}
seccion() { printf '\n%s\n' "$1"; }

php_lee() {
    php -r '$d = parse_ini_file($argv[1], false, INI_SCANNER_RAW);
        echo trim((string) ($d[$argv[2]] ?? "<ausente>"), " \t\"'"'"'");' "$1" "$2"
}

seccion "conf_poner y lectura (conf_valor, source de bash y parse_ini_file de PHP)"
HAY_PHP=0
command -v php >/dev/null 2>&1 && HAY_PHP=1
(( HAY_PHP )) || saltar "lectura con PHP" "no hay php"
valores=(
    "sencillo"
    "con espacios en medio"
    "it's"
    'comillas "dobles" dentro'
    'pa$$w0rd'
    'con `acentos graves`'
    'barra\invertida\'
    'almohadilla # y punto y coma ; juntos'
    'a=b [c] {d} !e &f |g ~h (i) ^j %k *l ?m'
    'ñandú €'
    'dolar $HOME y ${PATH}'
    'mezcla "dobles" con $dolar'
    ''
)
f="$TMP/conf"
for v in "${valores[@]}"; do
    : > "$f"
    if ! (conf_poner CLAVE "$v" "$f") >/dev/null 2>&1; then
        mal "guardar «$v»" "conf_poner lo rechazó"
        continue
    fi
    igual "conf_valor lee «$v»" "$(conf_valor CLAVE "$f")" "$v"
    igual "source lee «$v»" "$(bash -c 'source "$1"; printf %s "$CLAVE"' _ "$f")" "$v"
    if (( HAY_PHP )); then
        igual "PHP lee «$v»" "$(php_lee "$f" CLAVE)" "$v"
    fi
done
for v in " empieza con espacio" "termina con espacio " "'entre simples'" '"entre dobles"' \
         "simple ' con \$dolar" "simple ' con \"doble\"" 'punto y coma ; con $dolar' $'salto\nde línea' $'tab\tulador'; do
    printf 'OTRA="x"\n' > "$f"
    if (conf_poner CLAVE "$v" "$f") >/dev/null 2>&1; then
        mal "rechazar «${v//$'\n'/\\n}»" "conf_poner lo aceptó"
    else
        igual "rechazar «${v//$'\n'/\\n}» sin tocar el fichero" "$(cat "$f")" 'OTRA="x"'
    fi
done
printf 'A="1"\nCLAVE="viejo"\nB="2"\nCLAVE="duplicado"\n' > "$f"
conf_poner CLAVE "nuevo" "$f"
igual "sustituye la clave, conserva las demás y quita duplicados" "$(cat "$f")" $'A="1"\nCLAVE="nuevo"\nB="2"'
conf_poner NUEVA 'x$y' "$f"
igual "añade una clave nueva al final" "$(tail -n1 "$f")" "NUEVA='x\$y'"
printf 'SIN_COMILLAS=valor  \nSIMPLE='"'"'a"b'"'"'\n' > "$f"
igual "lee valores sin comillas (escritos a mano)" "$(conf_valor SIN_COMILLAS "$f")" "valor"
igual "lee valores entre comillas simples" "$(conf_valor SIMPLE "$f")" 'a"b'
igual "clave ausente: vacío" "$(conf_valor NO_EXISTE "$f")" ""
igual "fichero ausente: vacío" "$(conf_valor CLAVE "$TMP/no-existe")" ""
falso "rechaza nombres de clave no válidos" bash -c 'source "$1"; conf_poner "a b" x "$2"' _ "$RAIZ/sistema/comun.sh" "$f"
clave="$(clave_aleatoria 40)"
igual "clave_aleatoria da 40 caracteres" "${#clave}" "40"
cierto "las claves aleatorias se pueden guardar siempre" conf_valor_admisible "$clave"

seccion "Validadores"
for v in formacion.empresa.local a.b sub-dominio.ejemplo.es; do cierto "FQDN válido: $v" fqdn_valido "$v"; done
for v in formacion "" formacion..local -a.com a-.com 1.2.3 formacion.local. sub_dom.es "a b.com" 0.0.0.0 256.1.1.1 \
    01.2.3.4 1.2.3.4.5 "localhost.local." ::1; do
    falso "FQDN no válido: «$v»" fqdn_valido "$v"
done
for v in localhost LocalHost 127.0.0.1 192.168.1.20 1.2.3.4; do
    cierto "nombre de prueba admitido: $v" fqdn_valido "$v"
    cierto "nombre de prueba detectado: $v" fqdn_de_prueba "$v"
done
falso "un FQDN no es de prueba" fqdn_de_prueba formacion.empresa.local
igual "aviso de nombre de prueba" "$(fqdn_aviso_prueba localhost 2>&1 | grep -c 'NO para producción')" "1"
igual "sin aviso para un FQDN" "$(fqdn_aviso_prueba formacion.empresa.local 2>&1)" ""
igual "SAN para IP" "$(tls_san 10.0.0.5)" "IP:10.0.0.5"
igual "SAN para localhost" "$(tls_san localhost)" "DNS:localhost,IP:127.0.0.1"
igual "SAN para FQDN" "$(tls_san formacion.empresa.local)" "DNS:formacion.empresa.local"
igual "lista_coma" "$(lista_coma $'a\nb\n')" "a, b"
if command -v openssl >/dev/null 2>&1; then
    for v in localhost 10.0.0.5; do
        (
            AS_TLS="$TMP/tls-$v"
            tls_autofirmado "$v" || exit 1
            # 2: el nombre coincide, pero un autofirmado no tiene cadena.
            r=0; tls_validar "$AS_TLS/fullchain.pem" "$AS_TLS/clave.pem" "$v" >/dev/null 2>&1 || r=$?
            (( r == 0 || r == 2 ))
        ) && bien "certificado autofirmado válido para $v" || mal "certificado autofirmado válido para $v" "tls_validar falla"
    done
fi
for v in "#111111" "#A1b2C3"; do cierto "color válido: $v" color_valido "$v"; done
for v in "111111" "#1111" "#GGGGGG" "#1111111" "red"; do falso "color no válido: $v" color_valido "$v"; done
for v in claro oscuro auto; do cierto "modo de color: $v" modo_color_valido "$v"; done
falso "modo de color no válido" modo_color_valido "noche"
for v in es en ca pt_br; do cierto "idioma válido: $v" idioma_principal_valido "$v"; done
for v in ES e español "es-ES" "../es"; do falso "idioma no válido: $v" idioma_principal_valido "$v"; done
cierto "lista de idiomas válida" idiomas_validos "es,en,ca"
falso "lista de idiomas con un código no válido" idiomas_validos "es,xx-YY"
falso "lista de idiomas vacía" idiomas_validos ""
igual "idiomas_normalizar pone el principal primero y quita repetidos" "$(idiomas_normalizar "en,ES,ca,en" "es")" "es,en,ca"
cierto "usuario válido" usuario_valido "seguridad"
falso "usuario no válido" usuario_valido "Seguridad Admin"
cierto "texto corto válido" texto_corto_valido "Bienvenida a la formación"
falso "texto corto con comillas dobles" texto_corto_valido 'di "hola"'
falso "texto corto de más de 300 caracteres" texto_corto_valido "$(printf 'x%.0s' {1..301})"
cierto "método de Entra: certificado" entra_metodo_valido certificado
falso "método de Entra no válido" entra_metodo_valido clave
for v in 1 587 65535; do cierto "puerto válido: $v" puerto_valido "$v"; done
for v in 0 65536 "" abc 0587 "-1" "1+1" 'a[$(id)]'; do falso "puerto no válido: «$v»" puerto_valido "$v"; done
cierto "puertos web por defecto" puertos_web_validos 80 443
cierto "puertos web propios" puertos_web_validos 8080 8443
for v in "443 443" "0 443" "80 65536" "080 443" "80 " "abc 443" '80 1$(id)'; do
    # shellcheck disable=SC2086
    falso "puertos web no válidos: «$v»" puertos_web_validos $v
done
igual "url_sitio con 443 no lleva puerto" "$(url_sitio formacion.local 443)" "https://formacion.local"
igual "url_sitio con otro puerto lo añade" "$(url_sitio formacion.local 8443)" "https://formacion.local:8443"
igual "url_sitio toma FQDN y PUERTO_HTTPS" "$(FQDN=a.b PUERTO_HTTPS=9443 url_sitio)" "https://a.b:9443"
igual "url_sitio sin PUERTO_HTTPS usa 443" "$(unset PUERTO_HTTPS; FQDN=a.b url_sitio)" "https://a.b"
cierto "conf_validar acepta puertos web propios" bash -c 'source "$1"; FQDN=a.b COPIAS_DIR=/var/backups PUERTO_HTTP=8080 PUERTO_HTTPS=8443 conf_validar' _ "$RAIZ/sistema/comun.sh"
falso "conf_validar rechaza HTTP y HTTPS en el mismo puerto" bash -c 'source "$1"; FQDN=a.b COPIAS_DIR=/var/backups PUERTO_HTTP=8443 PUERTO_HTTPS=8443 conf_validar' _ "$RAIZ/sistema/comun.sh"
falso "conf_validar rechaza un puerto web no numérico" bash -c 'source "$1"; FQDN=a.b COPIAS_DIR=/var/backups PUERTO_HTTPS="443;id" conf_validar' _ "$RAIZ/sistema/comun.sh"
for v in 1 1024 99999; do cierto "subida válida: $v MB" subida_valida "$v"; done
for v in 0 100000 mucho "1024MB" "1e3"; do falso "subida no válida: «$v»" subida_valida "$v"; done
cierto "días de registros válidos" registros_dias_validos 730
falso "días de registros no válidos" registros_dias_validos "dos años"
cierto "días de copias válidos" copias_dias_validos 30
falso "días de copias no válidos" copias_dias_validos 0
for v in tls ssl ninguna; do cierto "seguridad SMTP: $v" smtp_seguridad_valida "$v"; done
for v in TSL starttls ""; do falso "seguridad SMTP no válida: «$v»" smtp_seguridad_valida "$v"; done
if [[ -f /usr/share/zoneinfo/Europe/Madrid ]]; then
    for v in Europe/Madrid Atlantic/Canary UTC America/Argentina/Buenos_Aires; do cierto "zona horaria: $v" zona_horaria_valida "$v"; done
    for v in Marte/Olympus "Europe/Madrid " ../../etc/passwd "" "/Europe/Madrid"; do falso "zona horaria no válida: «$v»" zona_horaria_valida "$v"; done
else
    saltar "zonas horarias" "sin /usr/share/zoneinfo"
fi
for v in seguridad@empresa.es a.b+c@sub.empresa.local; do cierto "correo válido: $v" correo_valido "$v"; done
for v in "no-es-correo" "a@b" "a@@b.es" "a b@c.es" "a..b@c.es"; do falso "correo no válido: «$v»" correo_valido "$v"; done

seccion "Imágenes"
printf '\x89PNG\r\n\x1a\n\0\0\0\rIHDR' > "$TMP/logo.png"
printf '\xff\xd8\xff\xe0\0\x10JFIF' > "$TMP/foto.jpg"
printf 'RIFF\0\0\0\0WEBPVP8 ' > "$TMP/fondo.webp"
{ printf '\0\0\1\0\1\0\x10\x10\0\0\1\0\x20\0\x68\x04\0\0\x16\0\0\0'; head -c 1128 /dev/zero; } > "$TMP/icono.ico"
printf '<?php echo 1;' > "$TMP/falsa.png"
cierto "PNG válido" imagen_valida "$TMP/logo.png"
cierto "JPG válido" imagen_valida "$TMP/foto.jpg"
cierto "WebP válido" imagen_valida "$TMP/fondo.webp"
cierto "ICO admitido como icono" imagen_valida "$TMP/icono.ico" ico
falso "ICO no admitido como logotipo" imagen_valida "$TMP/icono.ico"
falso "PHP con extensión .png" imagen_valida "$TMP/falsa.png"
falso "ruta relativa" imagen_valida "logo.png"
falso "imagen inexistente" imagen_valida "$TMP/no-existe.png"
head -c $(( AS_IMAGEN_MAX_MB * 1024 * 1024 + 1 )) /dev/zero > "$TMP/grande.png"
printf '\x89PNG\r\n\x1a\n' | dd of="$TMP/grande.png" conv=notrunc status=none
falso "imagen de más de $AS_IMAGEN_MAX_MB MB" imagen_valida "$TMP/grande.png"

seccion "Interfaz"
igual "ui_rellenar cuenta caracteres con acentos" "$(ui_rellenar "Año ñú" 10)|" "Año ñú    |"
igual "ui_rellenar no recorta textos largos" "$(ui_rellenar "Configuración" 4)" "Configuración"
igual "plural en singular" "$(plural 1 fallo fallos)" "1 fallo"
igual "plural en plural" "$(plural 3 fallo fallos)" "3 fallos"
igual "plural con cero" "$(plural 0 aviso avisos)" "0 avisos"

seccion "Variables fijas"
igual "AS_USUARIO_WEB no se toma del entorno" \
    "$(env AS_USUARIO_WEB=root bash -c 'source "$1"; printf %s "$AS_USUARIO_WEB"' _ "$RAIZ/sistema/comun.sh")" "www-data"
igual "AS_COMMIT_MOODLE no se toma del entorno" \
    "$(env AS_COMMIT_MOODLE=0000 bash -c 'source "$1"; printf %s "$AS_COMMIT_MOODLE"' _ "$RAIZ/sistema/comun.sh")" "$AS_COMMIT_MOODLE"
cierto "comun.sh se puede cargar dos veces" bash -c 'source "$1"; source "$1"' _ "$RAIZ/sistema/comun.sh"

seccion "Fuentes locales verificadas (git)"
if command -v git >/dev/null 2>&1; then
    r="$TMP/repo"
    git init -q "$r" && printf 'a\n' > "$r/a.txt" && printf 'vendor/\n' > "$r/.gitignore"
    git -C "$r" add . && git -C "$r" -c user.email=p@p -c user.name=p commit -qm inicial
    commit="$(git -C "$r" rev-parse HEAD)"
    fv() { (fuente_verificada "$r" "$1") >/dev/null 2>&1; }
    cierto "clon limpio en el commit esperado" fv "$commit"
    falso "otro commit" fv "0000000000000000000000000000000000000000"
    mkdir -p "$r/vendor" && touch "$r/vendor/x.php"
    falso "con ficheros ignorados (vendor/)" fv "$commit"
    rm -rf "$r/vendor"
    printf 'b\n' >> "$r/a.txt"
    falso "con un fichero modificado" fv "$commit"
    git -C "$r" checkout -q a.txt
    git -C "$r" config core.fsmonitor "touch $TMP/ejecutado"
    falso "con core.fsmonitor en .git/config" fv "$commit"
    [[ ! -e "$TMP/ejecutado" ]] && bien "no ejecuta órdenes del .git/config" || mal "no ejecuta órdenes del .git/config"
    git -C "$r" config --unset core.fsmonitor
    cierto "vuelve a pasar al quedar limpio" fv "$commit"
else
    saltar "fuentes locales" "no hay git"
fi

seccion "Sesiones, privacidad y correo"
for v in 1 2 3 4 5 30 60 120 180 240; do cierto "sesión válida: $v" sesion_minutos_valido "$v"; done
for v in 0 6 45 90 300 480 "" "1h" "-1"; do falso "sesión no válida: «$v»" sesion_minutos_valido "$v"; done
igual "opción 1 = 30 min" "$(sesion_minutos_de 1)" "30"
igual "opción 2 = 60 min (por defecto)" "$(sesion_minutos_de 2)" "60"
igual "opción 5 = 240 min" "$(sesion_minutos_de 5)" "240"
igual "los minutos se mantienen" "$(sesion_minutos_de 180)" "180"
igual "60 min es la opción 2" "$(sesion_opcion_de 60)" "2"
igual "texto de 30 min" "$(sesion_texto 30)" "30 min"
igual "texto de 240 min" "$(sesion_texto 240)" "4 h"
traducir() { (SESION_MINUTOS="$1" SESION_HORAS="$2"; sesion_minutos_resolver 2>/dev/null; printf '%s' "$SESION_MINUTOS"); }
igual "SESION_HORAS=8 se traduce a 240" "$(traducir "" 8)" "240"
igual "SESION_HORAS=2 se traduce a 120" "$(traducir "" 2)" "120"
igual "SESION_HORAS=1 se traduce a 60" "$(traducir "" 1)" "60"
igual "SESION_HORAS=0 se traduce a 60" "$(traducir "" 0)" "60"
igual "SESION_MINUTOS tiene prioridad sobre SESION_HORAS" "$(traducir 30 8)" "30"
igual "sin ninguna de las dos no se fija nada" "$(traducir "" "")" ""
salida="$( (SESION_MINUTOS="" SESION_HORAS=8; sesion_minutos_resolver) 2>&1 >/dev/null)"
[[ "$salida" == *"SESION_HORAS=8"*"SESION_MINUTOS=240"* ]] && bien "la traducción de SESION_HORAS avisa" || mal "la traducción de SESION_HORAS avisa" "$salida"
c="$TMP/aulasegura.conf"
printf 'FQDN="formacion.ejemplo.es"\nSESION_HORAS="8"\n' > "$c"
igual "conf_cargar traduce SESION_HORAS de un fichero antiguo" \
    "$( (AS_CONF="$c"; conf_cargar 2>/dev/null; printf '%s %s %s' "$SESION_MINUTOS" "$SESIONES_SIMULTANEAS" "$SSH_ENDURECER") )" "240 2 si"
printf 'FQDN="formacion.ejemplo.es"\nSESION_HORAS="3"\nOTRA="x"\n' > "$c"
(AS_CONF="$c"; conf_migrar 2>/dev/null)
igual "conf_migrar guarda SESION_MINUTOS y quita SESION_HORAS" "$(grep -c SESION_HORAS "$c") $(conf_valor SESION_MINUTOS "$c")" "0 180"
igual "conf_migrar añade los valores por defecto" "$(conf_valor SESIONES_SIMULTANEAS "$c") $(conf_valor SSH_ENDURECER "$c") $(conf_valor OTRA "$c")" "2 si x"
cp "$c" "$c.antes"
(AS_CONF="$c"; conf_migrar 2>/dev/null)
cierto "conf_migrar no cambia nada la segunda vez" cmp -s "$c" "$c.antes"
validar() { (FQDN=formacion.ejemplo.es COPIAS_DIR=/var/backups/aulasegura; eval "$1"; conf_validar) >/dev/null 2>&1; }
cierto "conf_validar acepta los valores nuevos" validar 'SESION_MINUTOS=120 SESIONES_SIMULTANEAS=3 DPO_EMAIL=dpo@ejemplo.es SSH_ORIGEN=10.0.0.0/8,2001:db8::/48 SSH_ENDURECER=no'
cierto "conf_validar acepta DPO_EMAIL y SSH_ORIGEN vacíos" validar 'DPO_EMAIL= SSH_ORIGEN='
falso "conf_validar rechaza SESION_MINUTOS=90" validar 'SESION_MINUTOS=90'
falso "conf_validar rechaza SESION_MINUTOS=480" validar 'SESION_MINUTOS=480'
falso "conf_validar rechaza SESIONES_SIMULTANEAS=4" validar 'SESIONES_SIMULTANEAS=4'
falso "conf_validar rechaza SESIONES_SIMULTANEAS=0" validar 'SESIONES_SIMULTANEAS=0'
falso "conf_validar rechaza un DPO_EMAIL sin dominio" validar 'DPO_EMAIL=dpo@'
falso "conf_validar rechaza SSH_ORIGEN no válido" validar 'SSH_ORIGEN=10.0.0.0/33'
falso "conf_validar rechaza SSH_ENDURECER=quizá" validar 'SSH_ENDURECER=quiza'
for v in 1 2 3; do cierto "sesiones simultáneas: $v" sesiones_simultaneas_valido "$v"; done
for v in 0 4 "" dos; do falso "sesiones simultáneas no válidas: «$v»" sesiones_simultaneas_valido "$v"; done
for v in dpo@ejemplo.es protecciondatos@sub.ejemplo.gob.es "nombre.apellido+dpo@ejemplo.com"; do cierto "correo válido: $v" correo_valido "$v"; done
for v in dpo "dpo@" "@ejemplo.es" "dpo@ejemplo" "dpo ejemplo@x.es" "dpo@ejemplo..es" 'dpo@ejemplo.es"' "dpo@-ejemplo.es"; do
    falso "correo no válido: «$v»" correo_valido "$v"
done

seccion "Orígenes SSH (SSH_ORIGEN)"
for v in 10.0.0.1 10.0.0.0/24 "10.0.0.0/8, 192.168.1.5" 2001:db8::/48 ::1 fe80::1 2001:db8:0:0:0:0:0:1 "192.168.0.0/16,2001:db8::1/128"; do
    cierto "origen válido: «$v»" ssh_origen_valido "$v"
done
for v in 256.1.1.1 10.0.0.0/33 10.0.0.0/0 ::/0 "10.0.0.1,,10.0.0.2" "10.0.0.1," a.b.c.d 2001:db8:::1 1::2::3 "10.0.0.1;rm" 2001:db8::/129 12345::1 \
         1:2:3:4:5:6:7:8:9 10.0.0 "10.0.0.1 10.0.0.2" "" any; do
    falso "origen no válido: «$v»" ssh_origen_valido "$v"
done
igual "ssh_origen_normalizar quita espacios" "$(ssh_origen_normalizar " 10.0.0.1 , 2001:db8::/48 ")" "10.0.0.1,2001:db8::/48"

seccion "Política de privacidad"
printf '<h1>Política de privacidad</h1>\n<p>Responsable: Organización.</p>\n' > "$TMP/politica.html"
printf '# Política de privacidad\n\nResponsable: Organización.\n' > "$TMP/politica.md"
printf 'texto\n' > "$TMP/politica.txt"
cp "$TMP/logo.png" "$TMP/imagen.html"
{ printf '<p>'; head -c $(( AS_POLITICA_MAX_KB * 1024 )) /dev/zero | tr '\0' 'a'; printf '</p>\n'; } > "$TMP/grande.html"
ln -s "$TMP/politica.html" "$TMP/enlace.html"
cierto "política HTML válida" politica_valida "$TMP/politica.html"
cierto "política Markdown válida" politica_valida "$TMP/politica.md"
falso "política .txt" politica_valida "$TMP/politica.txt"
falso "política binaria con extensión .html" politica_valida "$TMP/imagen.html"
falso "política de más de $AS_POLITICA_MAX_KB KB" politica_valida "$TMP/grande.html"
falso "política enlazada (no fichero regular)" politica_valida "$TMP/enlace.html"
falso "política con ruta relativa" politica_valida "politica.html"
falso "política inexistente" politica_valida "$TMP/no-existe.md"
falso "política que es un directorio" politica_valida "$TMP"
if (( EUID == 0 )) && getent group "$AS_USUARIO_WEB" >/dev/null 2>&1; then
    etc="$TMP/etc"; mkdir -p "$etc"
    (AS_ETC="$etc"; POLITICA_PRIVACIDAD="$TMP/politica.md"; politica_guardar; printf '%s' "$POLITICA_PRIVACIDAD" > "$TMP/destino") >/dev/null 2>&1
    igual "la política se copia a politica-privacidad.md" "$(cat "$TMP/destino" 2>/dev/null)" "$etc/politica-privacidad.md"
    igual "la política copiada es root:$AS_USUARIO_WEB 0640" "$(stat -c '%U:%G %a' "$etc/politica-privacidad.md" 2>/dev/null)" "root:$AS_USUARIO_WEB 640"
    (AS_ETC="$etc"; POLITICA_PRIVACIDAD="$TMP/politica.html"; politica_guardar) >/dev/null 2>&1
    igual "al cambiar a HTML se borra la copia .md" "$(ls "$etc")" "politica-privacidad.html"
    (AS_ETC="$etc"; POLITICA_PRIVACIDAD="$etc/politica-privacidad.html"; politica_guardar) >/dev/null 2>&1
    cierto "volver a guardar la política ya copiada la conserva" test -s "$etc/politica-privacidad.html"
    (AS_ETC="$etc"; POLITICA_PRIVACIDAD=""; politica_guardar) >/dev/null 2>&1
    igual "sin política se borra la copia" "$(ls "$etc")" ""
else
    saltar "copia de la política" "hace falta root y el grupo $AS_USUARIO_WEB"
fi

seccion "Endurecimiento de SSH"
raiz="$TMP/raiz"
mkdir -p "$raiz/etc/sudoers.d" "$raiz/root/.ssh" "$raiz/home/ana/.ssh" "$raiz/home/pepe/.ssh" "$raiz/home/svc/.ssh" "$raiz/home/luis/.ssh"
cat > "$raiz/etc/passwd" <<'PASSWD'
root:x:0:0:root:/root:/bin/bash
daemon:x:1:1:daemon:/usr/sbin:/usr/sbin/nologin
ana:x:1000:1000:Ana:/home/ana:/bin/bash
pepe:x:1001:1001:Pepe:/home/pepe:/bin/bash
svc:x:1002:1002:Servicio:/home/svc:/usr/sbin/nologin
luis:x:1003:1003:Luis:/home/luis:/bin/bash
PASSWD
printf 'root:x:0:\nsudo:x:27:\nana:x:1000:\n' > "$raiz/etc/group"
: > "$raiz/etc/sudoers"
clave_ssh='ssh-ed25519 AAAAC3NzaC1lZDI1NTE5AAAAIExampleExampleExampleExampleExampleExample prueba'
decision() { (AS_SSH_RAIZ="$raiz"; SUDO_USER="${1:-}"; ssh_decidir; printf '%s %s' "$SSH_DEC_ROOT" "$SSH_DEC_CLAVE"); }
igual "nadie con claves ni cuentas con sudo: contraseñas sí, root sólo con clave" "$(decision)" "prohibit-password yes"
printf 'root:x:0:\nsudo:x:27:ana\nana:x:1000:\n' > "$raiz/etc/group"
igual "nadie con claves y una cuenta con sudo: contraseñas sí, root no" "$(decision)" "no yes"
printf '# sólo un comentario\n\n' > "$raiz/home/ana/.ssh/authorized_keys"
igual "authorized_keys sólo con comentarios no cuenta como clave" "$(decision)" "no yes"
printf '%s\n' "$clave_ssh" > "$raiz/root/.ssh/authorized_keys"
igual "sólo root con claves: root sólo con clave, sin contraseñas" "$(decision)" "prohibit-password no"
salida="$( (AS_SSH_RAIZ="$raiz"; ssh_decidir; printf '%s' "$SSH_DEC_AVISO") )"
[[ "$salida" == *"cuenta personal"* ]] && bien "sólo root con claves: recomienda una cuenta personal" || mal "sólo root con claves: recomienda una cuenta personal" "$salida"
printf '%s\n' "$clave_ssh" > "$raiz/home/ana/.ssh/authorized_keys"
igual "cuenta con sudo y claves: root no, sin contraseñas" "$(decision)" "no no"
igual "quien instala (SUDO_USER) tiene claves: sin contraseñas" "$(decision ana)" "no no"
printf '%s\n' "$clave_ssh" > "$raiz/home/svc/.ssh/authorized_keys"
printf 'pepe ALL=(ALL:ALL) ALL\n' > "$raiz/etc/sudoers.d/pepe"
igual "quien instala no tiene claves: se mantienen las contraseñas" "$(decision pepe)" "no yes"
rm -f "$raiz/home/ana/.ssh/authorized_keys" "$raiz/root/.ssh/authorized_keys"
igual "una cuenta con shell nologin y claves no cuenta" "$(decision)" "no yes"
printf '%s\n' "$clave_ssh" > "$raiz/home/luis/.ssh/authorized_keys"
igual "una cuenta sin sudo con claves no basta para quitar contraseñas" "$(decision)" "no yes"
printf '%s\n' "$clave_ssh" > "$raiz/home/pepe/.ssh/authorized_keys2"
igual "sudo por sudoers.d y authorized_keys2" "$(decision pepe)" "no no"

dropin="$( (SSH_DEC_ROOT=no SSH_DEC_CLAVE=no; ssh_dropin) )"
for d in "PermitRootLogin no" "PasswordAuthentication no" "KbdInteractiveAuthentication no" "PermitEmptyPasswords no" "MaxAuthTries 4" \
         "LoginGraceTime 60" "X11Forwarding no" "AllowAgentForwarding no" "AllowTcpForwarding no" "PermitUserEnvironment no" \
         "ClientAliveInterval 300" "ClientAliveCountMax 3" "MaxStartups 10:30:60" "MaxSessions 10" "LogLevel VERBOSE" \
         "IgnoreRhosts yes" "HostbasedAuthentication no" "DisableForwarding yes"; do
    grep -qx "$d" <<<"$dropin" && bien "drop-in: $d" || mal "drop-in: $d"
done
grep -Ei '^(Ciphers|MACs|KexAlgorithms) ' <<<"$dropin" | grep -Eiq 'cbc|sha1|md5|umac-64' \
    && mal "drop-in sin CBC ni SHA1" || bien "drop-in sin CBC ni SHA1"
igual "el nombre del drop-in empieza por 00 (gana a 50-cloud-init.conf)" "$(basename "$AS_SSHD_DROPIN")" "00-aulasegura.conf"
sshd_t_bueno="$(printf '%s\n' "$dropin" | grep -v '^#' | awk '{print tolower($1), $2}' | sed 's/^permitrootlogin no$/permitrootlogin no/')"
cierto "ssh_efectiva_revisar acepta la configuración endurecida" bash -c 'source "$1"; ssh_efectiva_revisar <<<"$2"' _ "$RAIZ/sistema/comun.sh" "$sshd_t_bueno"
falso "ssh_efectiva_revisar detecta X11Forwarding yes" bash -c 'source "$1"; ssh_efectiva_revisar <<<"$2"' _ "$RAIZ/sistema/comun.sh" "${sshd_t_bueno/x11forwarding no/x11forwarding yes}"
falso "ssh_efectiva_revisar detecta MACs con SHA1" bash -c 'source "$1"; ssh_efectiva_revisar <<<"$2"' _ "$RAIZ/sistema/comun.sh" "${sshd_t_bueno/macs /macs hmac-sha1,}"
falso "ssh_efectiva_revisar detecta PermitRootLogin yes" bash -c 'source "$1"; ssh_efectiva_revisar <<<"$2"' _ "$RAIZ/sistema/comun.sh" "${sshd_t_bueno/permitrootlogin no/permitrootlogin yes}"

d="$TMP/sshd_config.d"; mkdir -p "$d"
instalar_dropin() {
    (AS_SSHD_DROPIN="$d/00-aulasegura.conf"; SSH_DEC_ROOT=no SSH_DEC_CLAVE="$1" rc="$2"; sshd() { return "$rc"; }; ssh_dropin_instalar) >/dev/null 2>&1
}
instalar_dropin no 0
cierto "drop-in instalado si sshd -t lo acepta" grep -qx "PasswordAuthentication no" "$d/00-aulasegura.conf"
igual "drop-in con permisos 0644" "$(stat -c %a "$d/00-aulasegura.conf")" "644"
instalar_dropin yes 1
cierto "si sshd -t falla se recupera el drop-in anterior" grep -qx "PasswordAuthentication no" "$d/00-aulasegura.conf"
rm -f "$d/00-aulasegura.conf"
instalar_dropin no 1
falso "si sshd -t falla y no había drop-in, no queda ninguno" test -e "$d/00-aulasegura.conf"
igual "no quedan ficheros temporales en sshd_config.d" "$(ls -A "$d")" ""

if command -v sshd >/dev/null 2>&1 && command -v ssh-keygen >/dev/null 2>&1; then
    s="$TMP/sshd"; mkdir -p "$s"
    ssh-keygen -q -t ed25519 -N '' -f "$s/clave_host" >/dev/null 2>&1
    printf 'HostKey %s\n' "$s/clave_host" > "$s/base.conf"
    if sshd -t -f "$s/base.conf" >/dev/null 2>&1; then
        printf '%s\n' "$dropin" > "$s/00-aulasegura.conf"
        { printf 'Include %s\nHostKey %s\n' "$s/00-aulasegura.conf" "$s/clave_host"
          [[ -r /etc/ssh/sshd_config ]] && grep -Ev '^[[:space:]]*(Include|HostKey)[[:space:]]' /etc/ssh/sshd_config
          printf 'X11Forwarding yes\nPasswordAuthentication yes\n'; } > "$s/sshd_config"
        cierto "sshd -t acepta el drop-in ($(sshd -V 2>&1 | cut -d, -f1))" sshd -t -f "$s/sshd_config"
        cierto "sshd -T aplica el drop-in aunque después haya valores contrarios" \
            bash -c 'source "$1"; sshd -T -f "$2" -C user=root,host=prueba,addr=127.0.0.1 2>/dev/null | ssh_efectiva_revisar' _ "$RAIZ/sistema/comun.sh" "$s/sshd_config"
        igual "sshd -T: contraseñas desactivadas" "$(sshd -T -f "$s/sshd_config" -C user=root,host=prueba,addr=127.0.0.1 2>/dev/null | awk '$1 == "passwordauthentication" {print $2}')" "no"
        printf 'Include %s\nHostKey %s\n' "$s/00-aulasegura.conf" "$s/clave_host" > "$s/sshd_config_solo"
        (SSH_DEC_ROOT=prohibit-password SSH_DEC_CLAVE=yes; ssh_dropin) > "$s/00-aulasegura.conf"
        cierto "sshd -t acepta el drop-in con root sólo con clave y contraseñas" sshd -t -f "$s/sshd_config_solo"
    else
        saltar "sshd -t con el drop-in" "sshd -t no funciona en este entorno"
    fi
else
    saltar "sshd -t con el drop-in" "no hay sshd"
fi

seccion "Reglas de ufw para SSH (simuladas)"
ufw_simular() {
    (
        ufw() {
            if [[ "$*" == "show added" ]]; then
                printf 'Added user rules (see '"'"'ufw status'"'"' for running firewall):\n'
                cat "$TMP/ufw-anadidas"
                return 0
            fi
            printf '%s\n' "$*" >> "$TMP/ufw.log"
        }
        SSH_ORIGEN="$1"
        ufw_ssh_aplicar 22
    )
}
printf "%s\n" "ufw limit 22/tcp comment 'SSH'" "ufw allow 443/tcp comment 'HTTPS'" \
    "ufw limit from 192.168.9.0/24 to any port 22 proto tcp comment 'SSH'" \
    "ufw limit from 10.0.0.0/24 to any port 22 proto tcp comment 'SSH'" "ufw allow 2222/tcp" > "$TMP/ufw-anadidas"
: > "$TMP/ufw.log"
ufw_simular "10.0.0.0/24, 2001:db8::/48"
igual "ufw con SSH_ORIGEN: limita por origen y quita la regla abierta y los orígenes antiguos" "$(cat "$TMP/ufw.log")" \
"limit from 10.0.0.0/24 to any port 22 proto tcp comment SSH
limit from 2001:db8::/48 to any port 22 proto tcp comment SSH
--force delete limit 22/tcp
--force delete limit from 192.168.9.0/24 to any port 22 proto tcp"
printf "%s\n" "ufw limit from 10.0.0.0/24 to any port 22 proto tcp comment 'SSH'" "ufw allow 22/tcp" "ufw allow 80/tcp" > "$TMP/ufw-anadidas"
: > "$TMP/ufw.log"
ufw_simular ""
igual "ufw sin SSH_ORIGEN: regla abierta con limit y sin reglas por origen" "$(cat "$TMP/ufw.log")" \
"limit 22/tcp comment SSH
--force delete limit from 10.0.0.0/24 to any port 22 proto tcp
--force delete allow 22/tcp"
limitado() { ( ufw() { [[ "$*" == "show added" ]] && cat "$TMP/ufw-anadidas"; }; ufw_ssh_limitado 22 ); }
printf "%s\n" "ufw limit from 10.0.0.0/24 to any port 22 proto tcp comment 'SSH'" "ufw allow 443/tcp" > "$TMP/ufw-anadidas"
cierto "ufw_ssh_limitado: sólo reglas por origen" limitado
printf "%s\n" "ufw limit from 10.0.0.0/24 to any port 22 proto tcp" "ufw limit 22/tcp comment 'SSH'" > "$TMP/ufw-anadidas"
falso "ufw_ssh_limitado: queda la regla abierta" limitado
printf "%s\n" "ufw allow 443/tcp" > "$TMP/ufw-anadidas"
falso "ufw_ssh_limitado: sin reglas de SSH" limitado

seccion "Tráfico local con ufw (simulado)"
igual "ufw_local_aplicar admite la entrada por lo" "$( ( ufw() { printf '%s\n' "$*" >> "$TMP/ufw-lo.log"; }; ufw_local_aplicar ); cat "$TMP/ufw-lo.log" )" \
    "allow in on lo comment Local (loopback)"
printf "%s\n" "ufw allow in on lo comment 'Local (loopback)'" "ufw limit 22/tcp comment 'SSH'" > "$TMP/ufw-anadidas"
: > "$TMP/ufw.log"
ufw_simular ""
igual "ufw_ssh_aplicar no toca la regla de lo" "$(grep -c 'delete' "$TMP/ufw.log")" "0"
( tcp_responde 127.0.0.1 1 1 ) && mal "tcp_responde: puerto cerrado" "responde" || bien "tcp_responde: puerto cerrado"

seccion "Reglas de ufw para la web (simuladas)"
ufw_web_simular() {
    (
        ufw() {
            if [[ "$*" == "show added" ]]; then
                printf 'Added user rules (see '"'"'ufw status'"'"' for running firewall):\n'
                cat "$TMP/ufw-anadidas"
                return 0
            fi
            printf '%s\n' "$*" >> "$TMP/ufw.log"
        }
        ufw_web_aplicar "$1" "$2"
    )
}
printf "%s\n" "ufw limit 22/tcp comment 'SSH'" "ufw allow 80/tcp comment 'HTTP (redirige a HTTPS)'" "ufw allow 443/tcp comment 'HTTPS'" \
    "ufw allow 443/tcp" "ufw allow 5432/tcp comment 'Otro'" > "$TMP/ufw-anadidas"
: > "$TMP/ufw.log"
ufw_web_simular 8080 8443
igual "ufw web: abre los puertos nuevos y cierra sólo los que abrió Aula Segura" "$(cat "$TMP/ufw.log")" \
"allow 8080/tcp comment HTTP (redirige a HTTPS)
allow 8443/tcp comment HTTPS
--force delete allow 80/tcp
--force delete allow 443/tcp"
: > "$TMP/ufw.log"
ufw_web_simular 80 443
igual "ufw web con los puertos por defecto no quita nada" "$(cat "$TMP/ufw.log")" \
"allow 80/tcp comment HTTP (redirige a HTTPS)
allow 443/tcp comment HTTPS"

seccion "Firma de las copias"
if command -v openssl >/dev/null 2>&1 && openssl genpkey -algorithm ed25519 -out "$TMP/prueba-ed25519.key" >/dev/null 2>&1; then
    AS_COPIAS_FIRMA_CLAVE="$TMP/firma/copias-firma.key"
    AS_COPIAS_FIRMA_PUB="$TMP/firma/copias-firma.pub"
    mkdir -p "$TMP/firma"
    cierto "copias_firma_asegurar genera la clave" copias_firma_asegurar
    igual "clave privada 0600 y pública 0644" "$(stat -c %a "$AS_COPIAS_FIRMA_CLAVE") $(stat -c %a "$AS_COPIAS_FIRMA_PUB")" "600 644"
    cierto "la clave pública es Ed25519" copias_clave_publica_valida "$AS_COPIAS_FIRMA_PUB"
    huella="$(copias_firma_huella "$AS_COPIAS_FIRMA_PUB")"
    copias_firma_asegurar
    igual "copias_firma_asegurar no cambia la clave existente" "$(copias_firma_huella "$AS_COPIAS_FIRMA_PUB")" "$huella"
    if (( EUID == 0 )); then
        igual "clave privada de root" "$(stat -c %U:%G "$AS_COPIAS_FIRMA_CLAVE")" "root:root"
    fi
    nueva_copia() {
        rm -rf "$TMP/copia"; mkdir -p "$TMP/copia"
        printf 'bd' > "$TMP/copia/basedatos.dump.gpg"; printf 'datos' > "$TMP/copia/moodledata.tar.gz.gpg"
        printf 'conf' > "$TMP/copia/configuracion.tar.gz.gpg"
        (cd "$TMP/copia" && sha256sum ./* > SHA256SUMS)
        copias_firmar "$TMP/copia"
    }
    verificar() { (copia_verificar "$TMP/copia" "${1:-$AS_COPIAS_FIRMA_PUB}" "${2:-0}") >/dev/null 2>&1; }
    nueva_copia
    cierto "se crea SHA256SUMS.sig" test -s "$TMP/copia/SHA256SUMS.sig"
    cierto "copia firmada: se acepta" verificar
    cierto "copias_firma_verificar: firma buena" copias_firma_verificar "$TMP/copia" "$AS_COPIAS_FIRMA_PUB"
    printf 'otro' > "$TMP/copia/basedatos.dump.gpg"
    (cd "$TMP/copia" && sha256sum ./*.gpg > SHA256SUMS)
    falso "copia manipulada (SHA256SUMS recalculado): firma no válida" verificar
    cierto "copia manipulada con --sin-firma: se restaura con aviso" verificar "" 1
    nueva_copia
    printf 'otro' > "$TMP/copia/moodledata.tar.gz.gpg"
    falso "fichero cambiado sin tocar SHA256SUMS: no supera las sumas" verificar
    falso "fichero cambiado sin tocar SHA256SUMS: ni con --sin-firma" verificar "" 1
    nueva_copia
    rm -f "$TMP/copia/SHA256SUMS.sig"
    falso "copia sin firma: se rechaza" verificar
    cierto "copia sin firma con --sin-firma: se acepta con aviso" verificar "" 1
    salida="$( (copia_verificar "$TMP/copia" "$AS_COPIAS_FIRMA_PUB" 1) 2>&1 >/dev/null)"
    [[ "$salida" == *"--sin-firma"* ]] && bien "--sin-firma avisa" || mal "--sin-firma avisa" "$salida"
    nueva_copia
    printf 'x' > "$TMP/copia/otro.txt"
    falso "copia con un fichero inesperado: se rechaza" verificar
    nueva_copia
    printf 'core 2026100502\nauth_oidc 2026100502\n' > "$TMP/copia/versiones.txt"
    falso "versiones.txt fuera de SHA256SUMS: se rechaza" verificar
    (cd "$TMP/copia" && sha256sum ./* > SHA256SUMS.nuevo && grep -v 'SHA256SUMS' SHA256SUMS.nuevo > SHA256SUMS; rm -f SHA256SUMS.nuevo)
    copias_firmar "$TMP/copia"
    cierto "copia con versiones.txt firmado: se acepta" verificar
    printf 'core 2099010100\n' >> "$TMP/copia/versiones.txt"
    falso "versiones.txt manipulado: no supera las sumas" verificar
    nueva_copia
    openssl pkey -in "$TMP/prueba-ed25519.key" -pubout -out "$TMP/otro-servidor.pub" 2>/dev/null
    falso "copia firmada por otro servidor con la clave local: se rechaza" verificar "$TMP/otro-servidor.pub"
    cierto "--clave-publica con la clave del servidor de origen: se acepta" verificar "$AS_COPIAS_FIRMA_PUB"
    (AS_COPIAS_FIRMA_CLAVE="$TMP/prueba-ed25519.key"; copias_firmar "$TMP/copia")
    cierto "--clave-publica del otro servidor verifica su copia" verificar "$TMP/otro-servidor.pub"
    falso "la clave local no verifica la copia del otro servidor" verificar "$AS_COPIAS_FIRMA_PUB"
    openssl genpkey -algorithm rsa -pkeyopt rsa_keygen_bits:2048 2>/dev/null | openssl pkey -pubout -out "$TMP/rsa.pub" 2>/dev/null
    falso "una clave pública RSA no se admite" copias_clave_publica_valida "$TMP/rsa.pub"
    falso "sin clave pública válida: se rechaza" verificar "$TMP/no-existe.pub"
    cierto "sin clave pública válida con --sin-firma: se acepta con aviso" verificar "$TMP/no-existe.pub" 1
else
    saltar "firma de las copias" "openssl sin Ed25519"
fi

seccion "Versiones de la copia frente al código instalado"
compatibles() {
    (
        as_cli() { printf 'core 2026100502\nauth_oidc 2026100502\nlocal_aulasegura 2026121701\n'; }
        printf '%b' "$1" > "$TMP/versiones.txt"
        copia_versiones_compatibles "$TMP/versiones.txt"
    ) 2>/dev/null
}
cierto "mismas versiones: compatible" compatibles 'core 2026100502\nauth_oidc 2026100502\n'
cierto "copia más antigua: compatible (se pone al día al restaurar)" compatibles 'core 2025100500\nauth_oidc 2025100500\n'
cierto "plugin de la copia que ya no está en el código: no impide restaurar" compatibles 'core 2026100502\nmod_viejo 2030010100\n'
falso "plugin más nuevo en la copia: incompatible" compatibles 'core 2026100502\nauth_oidc 2026100503\n'
igual "se indica qué componente y qué versiones" "$(compatibles 'auth_oidc 2026100503\n')" "    auth_oidc: copia 2026100503, código instalado 2026100502"
falso "Moodle más nuevo en la copia: incompatible" compatibles 'core 2026100502.01\n'

seccion "Versiones fijadas (versiones.conf)"
for v in v5.3.2 v5.4.0 v10.0.12 MOODLE_503_STABLE MOODLE_39_STABLE; do cierto "referencia de Moodle válida: $v" version_ref_valida moodle "$v"; done
for v in 5.3.2 v5.3 v5.3.2-rc1 "v5.3.2;x" MOODLE_503 main HEAD "" v20261214_m503; do falso "referencia de Moodle no válida: «$v»" version_ref_valida moodle "$v"; done
for v in v20261214_m503 MOODLE_503_STABLE; do cierto "referencia de Microsoft válida: $v" version_ref_valida o365 "$v"; done
for v in v5.3.2 v2026121_m503 v20261214_m53 v20261214 master; do falso "referencia de Microsoft no válida: «$v»" version_ref_valida o365 "$v"; done
igual "rama de v5.3.2" "$(version_rama v5.3.2)" "5.3"
igual "rama de MOODLE_503_STABLE" "$(version_rama MOODLE_503_STABLE)" "5.3"
igual "rama de MOODLE_405_STABLE" "$(version_rama MOODLE_405_STABLE)" "4.5"
igual "rama de MOODLE_39_STABLE" "$(version_rama MOODLE_39_STABLE)" "3.9"
igual "rama de v20261214_m510" "$(version_rama v20261214_m510)" "5.10"
cierto "commit de 40 hex" version_commit_valido "$AS_COMMIT_MOODLE"
falso "commit corto" version_commit_valido "07e0b772dd71"
falso "commit en mayúsculas" version_commit_valido "07E0B772DD712500FB508B6C0515DA33F323B1F6"
igual "las versiones por defecto de Moodle y Microsoft son de la misma rama" "$(version_rama "$AS_REF_MOODLE") $(version_rama "$AS_REF_O365")" "5.3 5.3"
cargar_v() { (AS_VERSIONES="$1"; versiones_cargar; printf '%s %s %s|%s %s %s' "$AS_V_MOODLE_REF" "$AS_V_MOODLE_COMMIT" "$AS_V_MOODLE_FIJADA" "$AS_V_O365_REF" "$AS_V_O365_COMMIT" "$AS_V_O365_FIJADA") 2>/dev/null; }
pordefecto="$AS_REF_MOODLE $AS_COMMIT_MOODLE 0|$AS_REF_O365 $AS_COMMIT_O365 0"
igual "sin versiones.conf: las de Aula Segura" "$(cargar_v "$TMP/no-existe.conf")" "$pordefecto"
vc="$TMP/versiones.conf"
c1="1111111111111111111111111111111111111111"; c2="2222222222222222222222222222222222222222"
printf 'MOODLE_REF="v5.3.3"\nMOODLE_COMMIT="%s"\n' "$c1" > "$vc"; chmod 600 "$vc"
igual "MOODLE fijada; O365 vacía: la de Aula Segura" "$(cargar_v "$vc")" "v5.3.3 $c1 1|$AS_REF_O365 $AS_COMMIT_O365 0"
printf 'MOODLE_REF=""\nMOODLE_COMMIT=""\nO365_REF="v20261214_m503"\nO365_COMMIT="%s"\n' "$c2" > "$vc"
igual "variables vacías: las de Aula Segura" "$(cargar_v "$vc")" "$AS_REF_MOODLE $AS_COMMIT_MOODLE 0|v20261214_m503 $c2 1"
printf 'MOODLE_REF="v5.3.3"\n' > "$vc"
igual "referencia sin commit: se ignora (las de Aula Segura)" "$(cargar_v "$vc")" "$pordefecto"
for malo in 'MOODLE_COMMIT="07e0b77"' 'MOODLE_COMMIT="$(id)"' "MOODLE_REF=\"main\"\nMOODLE_COMMIT=\"$c1\"" "O365_REF=\"v5.3.2\"\nO365_COMMIT=\"$c1\"" "MOODLE_REF=\"v5.3.3 \"\nMOODLE_COMMIT=\"$c1\""; do
    printf "$malo\n" > "$vc"
    falso "versiones.conf no válido: ${malo//\\n/ }" bash -c 'source "$1"; AS_VERSIONES="$2"; versiones_cargar' _ "$RAIZ/sistema/comun.sh" "$vc"
done
printf 'MOODLE_REF="v5.3.3"\nMOODLE_COMMIT="%s"\n' "$c1" > "$vc"; chmod 666 "$vc"
falso "versiones.conf modificable por otros: se rechaza" bash -c 'source "$1"; AS_VERSIONES="$2"; versiones_cargar' _ "$RAIZ/sistema/comun.sh" "$vc"
rm -f "$vc"
(AS_VERSIONES="$vc"; versiones_guardar moodle v5.3.3 "$c1"; versiones_guardar o365 v20261214_m503 "$c2") >/dev/null 2>&1
igual "versiones_guardar escribe las cuatro variables" "$(conf_valor MOODLE_REF "$vc") $(conf_valor MOODLE_COMMIT "$vc") $(conf_valor O365_REF "$vc") $(conf_valor O365_COMMIT "$vc")" "v5.3.3 $c1 v20261214_m503 $c2"
igual "versiones.conf con permisos 0600" "$(stat -c %a "$vc")" "600"
falso "versiones_guardar rechaza un commit no válido" bash -c 'source "$1"; AS_VERSIONES="$2"; versiones_guardar moodle v5.3.3 abc' _ "$RAIZ/sistema/comun.sh" "$vc"
(AS_VERSIONES="$vc"; versiones_quitar moodle)
igual "restablecer moodle deja sólo o365" "$(grep -c MOODLE_ "$vc") $(conf_valor O365_REF "$vc")" "0 v20261214_m503"
(AS_VERSIONES="$vc"; versiones_quitar o365)
falso "restablecer todo borra versiones.conf" test -e "$vc"

seccion "Versiones publicadas (git ls-remote simulado)"
FIX="$TMP/ls-remote"; mkdir -p "$FIX"
cat > "$FIX/moodle" <<'LS'
d3ae3f3a367b936e38dcc06adfd6bf954302101d	refs/tags/v5.3.0
42622298fe06f9626d988d60b2bf589bd8f850e8	refs/tags/v5.3.0^{}
7f77cada9394475e095bc4ea64b41661ad609287	refs/tags/v5.3.2
07e0b772dd712500fb508b6c0515da33f323b1f6	refs/tags/v5.3.2^{}
aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa	refs/tags/v5.3.3
3333333333333333333333333333333333333333	refs/tags/v5.3.3^{}
4444444444444444444444444444444444444444	refs/tags/v5.3.10
e79692b1c573d19b1486e73aee08000247a92831	refs/tags/v5.3.4-rc1
bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb	refs/tags/v5.4.0
5555555555555555555555555555555555555555	refs/tags/v5.4.0^{}
6666666666666666666666666666666666666666	refs/tags/v5.4.1
7777777777777777777777777777777777777777	refs/tags/v5.2.9
8888888888888888888888888888888888888888	refs/heads/MOODLE_503_STABLE
LS
cat > "$FIX/o365" <<'LS'
ce8dbe4df4ed68e533f9e10b99236cf232a5c85a	refs/tags/v20261105_m503
4d070420921f7b65e3bf6626343dd7cc8f549065	refs/tags/v20261210_m503
bf90eef501dd0fc7008951872fb48f9a1e45f60d	refs/tags/v20261214_m503
9999999999999999999999999999999999999999	refs/tags/v20261214_m502
cccccccccccccccccccccccccccccccccccccccc	refs/tags/v20270110_m504
dddddddddddddddddddddddddddddddddddddddd	refs/tags/v20270120_m504
LS
cat > "$TMP/git-simulado.sh" <<'MOCK'
git() {
    [[ " $* " == *" ls-remote "* ]] || { command git "$@"; return; }
    local a url="" tipo="" f c r p ok
    local -a pat=()
    for a in "$@"; do
        case "$a" in https://*) url="$a" ;; refs/*) pat+=("$a") ;; --tags) tipo=tags ;; --heads) tipo=heads ;; esac
    done
    case "$url" in https://github.com/moodle/moodle.git) f="$FIX/moodle" ;; https://github.com/microsoft/o365-moodle.git) f="$FIX/o365" ;; *) return 128 ;; esac
    [[ -e "$FIX/caido" ]] && return 128
    while read -r c r; do
        [[ -z "$tipo" || "$r" == refs/$tipo/* ]] || continue
        if (( ${#pat[@]} )); then ok=0; for p in "${pat[@]}"; do [[ "$r" == "$p" ]] && ok=1; done; (( ok )) || continue; fi
        printf '%s\t%s\n' "$c" "$r"
    done < "$f"
}
MOCK
export FIX
# shellcheck source=/dev/null
remoto() { (source "$TMP/git-simulado.sh"; "$@") 2>/dev/null; }
igual "ls-remote de Moodle: etiquetas vX.Y.Z desreferenciadas y ordenadas (sin -rc)" "$(remoto versiones_remotas moodle)" \
"v5.2.9 7777777777777777777777777777777777777777
v5.3.0 42622298fe06f9626d988d60b2bf589bd8f850e8
v5.3.2 07e0b772dd712500fb508b6c0515da33f323b1f6
v5.3.3 3333333333333333333333333333333333333333
v5.3.10 4444444444444444444444444444444444444444
v5.4.0 5555555555555555555555555555555555555555
v5.4.1 6666666666666666666666666666666666666666"
igual "resolver una etiqueta anotada: commit desreferenciado (^{})" "$(remoto version_resolver moodle v5.3.2)" "07e0b772dd712500fb508b6c0515da33f323b1f6"
igual "resolver una etiqueta ligera" "$(remoto version_resolver moodle v5.3.10)" "4444444444444444444444444444444444444444"
igual "resolver una rama MOODLE_XYZ_STABLE" "$(remoto version_resolver moodle MOODLE_503_STABLE)" "8888888888888888888888888888888888888888"
igual "resolver una etiqueta de Microsoft" "$(remoto version_resolver o365 v20261214_m503)" "bf90eef501dd0fc7008951872fb48f9a1e45f60d"
falso "resolver una etiqueta inexistente" remoto version_resolver moodle v5.3.9
falso "resolver una etiqueta con formato no válido" remoto version_resolver moodle "v5.3.2^{}"
touch "$FIX/caido"
falso "sin conexión: versiones_remotas falla" remoto versiones_remotas moodle
rm -f "$FIX/caido"
igual "más nuevas que 5.3.2: misma rama y rama posterior (no la 5.2)" "$(remoto versiones_remotas moodle | versiones_nuevas moodle 5.3 5.3.2)" \
"v5.3.3 3333333333333333333333333333333333333333 misma
v5.3.10 4444444444444444444444444444444444444444 misma
v5.4.0 5555555555555555555555555555555555555555 otra
v5.4.1 6666666666666666666666666666666666666666 otra"
igual "Microsoft más nuevas que el 20261209 (rama 5.3)" "$(remoto versiones_remotas o365 | versiones_nuevas o365 5.3 20261209)" \
"v20261210_m503 4d070420921f7b65e3bf6626343dd7cc8f549065 misma
v20261214_m503 bf90eef501dd0fc7008951872fb48f9a1e45f60d misma
v20270110_m504 cccccccccccccccccccccccccccccccccccccccc otra
v20270120_m504 dddddddddddddddddddddddddddddddddddddddd otra"

seccion "Orden aulasegura: versiones y actualizar (simulado)"
A="$TMP/act"
rutas_originales="$(declare -p AS_RAIZ AS_MOODLE AS_REPO AS_ETC AS_LOG AS_DATOS AS_VUELTA_ATRAS)"
export AS_RAIZ="$A/opt" AS_MOODLE="$A/opt/moodle" AS_REPO="$A/opt/repo" AS_ETC="$A/etc" AS_LOG="$A/log" AS_DATOS="$A/datos" AS_VUELTA_ATRAS="$A/vuelta-atras" A
mkdir -p "$AS_MOODLE/public" "$AS_RAIZ/o365" "$AS_REPO" "$AS_ETC" "$AS_LOG" "$AS_DATOS"
printf "<?php\n\$release  = '5.3.2 (Build: 20261207)';\n" > "$AS_MOODLE/public/version.php"
printf 'v1' > "$AS_MOODLE/codigo.txt"; printf 'v1' > "$AS_RAIZ/o365/codigo.txt"; printf '1.0.0\n' > "$AS_REPO/VERSION"
printf 'FQDN="formacion.ejemplo.es"\nBD_PUERTO="5433"\nCOPIAS="si"\n' > "$AS_ETC/aulasegura.conf"
cat > "$A/simulado.sh" <<'MOCK'
registrar() { printf '%s\n' "$*" >> "$AS_LOG/operaciones.log"; }
con_systemd() { return 1; }
servicio() { return 0; }
moodle_cli() {
    printf '%s\n' "$*" >> "$AS_LOG/moodle_cli.log"
    case "$*" in
        *maintenance.php*--enable*) echo on > "$AS_LOG/mantenimiento" ;;
        *maintenance.php*--disable*) echo off > "$AS_LOG/mantenimiento" ;;
        *upgrade.php*) [[ ! -e "$A/fallo-upgrade" ]] ;;
        *cfg.php*) echo "5.3.2 (Build: 20261207)" ;;
    esac
}
git_fijado() { cp "$A/destino" "$4/codigo.txt"; }
plugins_copiar() { :; }; composer_instalar() { :; }; composer_auditar() { :; }; permisos_codigo() { :; }
conf_migrar() { :; }; plantillas_aplicar() { :; }; aplicar_configuracion() { :; }; copias_temporizador_aplicar() { :; }
act_prueba() { [[ ! -e "$A/fallo-prueba" ]]; }
act_http() { [[ ! -e "$A/fallo-http" ]]; }
bd_tamano() { echo 1000; }
bd_volcar() { cat "$A/bd" > "$1"; }
bd_restaurar() { [[ ! -e "$A/fallo-bd" ]] && cat "$1" > "$A/bd"; }
bd_borrar_fallidas() { :; }
orden_copia() { COPIA_ULTIMA="$A/copia"; echo copia >> "$AS_LOG/copias.log"; }
orden_comprobar() { :; }
act_reaplicar() { :; }
act_binarios_instalar() { :; }
MOCK
cat > "$A/ejecutar.sh" <<'RUN'
# shellcheck source=/dev/null
source "$RAIZ/sistema/aulasegura"
# shellcheck source=/dev/null
source "$A/simulado.sh"
[[ -z "${SIMULAR_GIT:-}" ]] || source "$TMP/git-simulado.sh"
"$@"
RUN
export RAIZ TMP
as_orden() { AS_NO_INTERACTIVO=1 bash "$A/ejecutar.sh" "$@" > "$A/salida" 2>&1; }
estado_arbol() { (cd "$A" && find opt etc vuelta-atras datos -type f 2>/dev/null | sort | xargs -r md5sum; cat log/mantenimiento 2>/dev/null) | md5sum; }
if command -v git >/dev/null 2>&1; then
    git init -q "$AS_MOODLE" && git -C "$AS_MOODLE" add -A && git -C "$AS_MOODLE" -c user.email=p@p -c user.name=p commit -qm v1
    git init -q "$AS_RAIZ/o365" && git -C "$AS_RAIZ/o365" add -A && git -C "$AS_RAIZ/o365" -c user.email=p@p -c user.name=p commit -qm v1
    printf 'bd1' > "$A/bd"

    SIMULAR_GIT=1 as_orden versiones_fijar moodle v5.4.0 --si; rc=$?
    igual "fijar otra rama sin --otra-rama: se rechaza" "$rc $(test -e "$AS_ETC/versiones.conf" && echo existe || echo no)" "1 no"
    grep -q "otra-rama" "$A/salida" && bien "el rechazo explica --otra-rama" || mal "el rechazo explica --otra-rama" "$(cat "$A/salida")"
    SIMULAR_GIT=1 as_orden versiones_fijar moodle v5.3.0 --si; rc=$?
    igual "fijar una versión anterior a la instalada: se rechaza" "$rc" "1"
    SIMULAR_GIT=1 as_orden versiones_fijar moodle v5.3.3 --si
    igual "fijar v5.3.3 guarda la etiqueta y el commit desreferenciado" "$(conf_valor MOODLE_REF "$AS_ETC/versiones.conf") $(conf_valor MOODLE_COMMIT "$AS_ETC/versiones.conf")" \
        "v5.3.3 3333333333333333333333333333333333333333"
    SIMULAR_GIT=1 as_orden versiones_fijar moodle v5.4.0 --si --otra-rama; rc=$?
    igual "fijar otra rama con --otra-rama: se guarda" "$rc $(conf_valor MOODLE_REF "$AS_ETC/versiones.conf")" "0 v5.4.0"
    grep -q "sólo se han probado con la rama 5.3" "$A/salida" && bien "--otra-rama avisa de que los plugins sólo se han probado con la 5.3" || mal "--otra-rama avisa" "$(cat "$A/salida")"
    grep -q "versiones fijar moodle v5.4.0 5555555555555555555555555555555555555555 otra-rama" "$AS_LOG/operaciones.log" && bien "fijar queda en el registro de auditoría" || mal "fijar queda en el registro de auditoría"
    SIMULAR_GIT=1 as_orden versiones_disponibles
    grep -q "v5.3.3 .*3333333333333333333333333333333333333333" "$A/salida" && grep -q "v5.4.1 .*requiere --otra-rama" "$A/salida" && ! grep -q "v5.4.0 " "$A/salida" \
        && bien "versiones disponibles: misma rama y la última de la rama siguiente con --otra-rama" || mal "versiones disponibles" "$(cat "$A/salida")"
    as_orden versiones_restablecer --si
    falso "restablecer: vuelve a las de Aula Segura (sin versiones.conf)" test -e "$AS_ETC/versiones.conf"

    printf 'v2' > "$A/destino"
    antes="$(estado_arbol)"
    as_orden orden_actualizar --simular; rc=$?
    igual "--simular termina bien" "$rc" "0"
    igual "--simular no cambia nada (código, instantáneas, mantenimiento)" "$(estado_arbol)" "$antes"
    falso "--simular no llama a Moodle ni activa el mantenimiento" grep -q maintenance "$AS_LOG/moodle_cli.log"
    grep -q "Plan de actualización" "$A/salida" && grep -q "Copia previa" "$A/salida" && bien "--simular muestra el plan y la copia" || mal "--simular muestra el plan" "$(cat "$A/salida")"

    as_orden orden_actualizar --si; rc=$?
    igual "actualización correcta: código 0 y código nuevo" "$rc $(cat "$AS_MOODLE/codigo.txt")" "0 v2"
    igual "actualización correcta: sin mantenimiento" "$(cat "$AS_LOG/mantenimiento")" "off"
    snap="$(find "$AS_VUELTA_ATRAS" -mindepth 1 -maxdepth 1 -type d | sort | tail -n1)"
    igual "instantánea completa con el código anterior y la base de datos" "$(cat "$snap/moodle/codigo.txt") $(cat "$snap/basedatos.dump") $(conf_valor COMPLETA "$snap/estado.conf")" "v1 bd1 si"
    igual "instantánea en un directorio 0700" "$(stat -c %a "$snap") $(stat -c %a "$AS_VUELTA_ATRAS")" "700 700"
    grep -q "actualizar correcta" "$AS_LOG/operaciones.log" && grep -q 'actualizar paso="upgrade.php"' "$AS_LOG/operaciones.log" \
        && bien "cada paso queda en el registro de auditoría" || mal "cada paso queda en el registro de auditoría"
    igual "con COPIAS=si se hace la copia previa" "$(grep -c copia "$AS_LOG/copias.log")" "1"

    printf 'bd2' > "$A/bd"; printf 'v3' > "$A/destino"; touch "$A/fallo-upgrade"
    as_orden orden_actualizar --si; rc=$?
    igual "fallo en upgrade: termina con error" "$rc" "1"
    igual "fallo en upgrade: se restaura el código" "$(cat "$AS_MOODLE/codigo.txt") $(cat "$AS_RAIZ/o365/codigo.txt")" "v2 v2"
    igual "fallo en upgrade: se restaura la base de datos de la instantánea" "$(cat "$A/bd")" "bd2"
    igual "fallo en upgrade: el sitio sale del mantenimiento tras la vuelta atrás" "$(cat "$AS_LOG/mantenimiento")" "off"
    falso "fallo en upgrade: no queda climaintenance.html" test -e "$AS_DATOS/climaintenance.html"
    grep -q "vuelta-atras correcta" "$AS_LOG/operaciones.log" && bien "la vuelta atrás queda registrada" || mal "la vuelta atrás queda registrada"
    rm -f "$A/fallo-upgrade"; touch "$A/fallo-prueba"
    as_orden orden_actualizar --si; rc=$?
    igual "fallo en la prueba de aceptación previa: no se cambia nada" "$rc $(cat "$AS_MOODLE/codigo.txt") $(cat "$AS_LOG/mantenimiento")" "1 v2 off"
    rm -f "$A/fallo-prueba"; touch "$A/fallo-upgrade" "$A/fallo-bd"
    as_orden orden_actualizar --si; rc=$?
    igual "fallo en la vuelta atrás: queda en mantenimiento" "$rc $(cat "$AS_LOG/mantenimiento")" "1 on"
    cierto "fallo en la vuelta atrás: climaintenance.html bloquea la web" test -e "$AS_DATOS/climaintenance.html"
    grep -q "vuelta-atras fallida" "$AS_LOG/operaciones.log" && grep -q "actualizar --deshacer" "$A/salida" && grep -q "mantenimiento off" "$A/salida" \
        && bien "fallo en la vuelta atrás: registrado y con instrucciones" || mal "fallo en la vuelta atrás: instrucciones" "$(tail -n 8 "$A/salida")"
    rm -f "$A/fallo-upgrade" "$A/fallo-bd" "$AS_DATOS/climaintenance.html"
    igual "se conservan las 2 últimas instantáneas" "$(find "$AS_VUELTA_ATRAS" -mindepth 1 -maxdepth 1 -type d | wc -l)" "2"

    printf 'v4' > "$A/destino"; printf 'bd4' > "$A/bd"
    as_orden orden_actualizar --si
    igual "nueva actualización correcta" "$(cat "$AS_MOODLE/codigo.txt")" "v4"
    printf 'bd5' > "$A/bd"
    as_orden orden_actualizar --deshacer --si; rc=$?
    igual "--deshacer vuelve a la última instantánea (código y base de datos)" "$rc $(cat "$AS_MOODLE/codigo.txt") $(cat "$A/bd") $(cat "$AS_LOG/mantenimiento")" "0 v2 bd4 off"
    as_orden orden_actualizar --deshacer; rc=$?
    igual "--deshacer sin --si en modo no interactivo pide confirmación (asumida)" "$rc" "0"

    mkdir -p "$AS_VUELTA_ATRAS/20200101-000000" "$AS_VUELTA_ATRAS/20200101-000001/moodle" "$AS_VUELTA_ATRAS/otro"
    (source "$RAIZ/sistema/aulasegura"; act_retener 2) >/dev/null 2>&1
    igual "act_retener borra las incompletas y las antiguas, y no toca otros nombres" "$(ls "$AS_VUELTA_ATRAS" | wc -l) $(test -e "$AS_VUELTA_ATRAS/otro" && echo otro)" "3 otro"
    rmdir "$AS_VUELTA_ATRAS/otro"

    printf 'COPIAS="no"\n' >> "$AS_ETC/aulasegura.conf"; printf 'v5' > "$A/destino"
    copias_antes="$(grep -c copia "$AS_LOG/copias.log")"
    as_orden orden_actualizar --si; rc=$?
    igual "COPIAS=no: actualiza sin copia de Aula Segura" "$rc $(cat "$AS_MOODLE/codigo.txt") $(grep -c copia "$AS_LOG/copias.log")" "0 v5 $copias_antes"
    grep -q "copia externa confirmada" "$AS_LOG/operaciones.log" && grep -q "COPIAS=no" "$A/salida" \
        && bien "COPIAS=no: avisa y registra la confirmación de copia externa" || mal "COPIAS=no: avisa y registra" "$(cat "$A/salida")"
else
    saltar "versiones y actualizar simulados" "no hay git"
fi
export -n AS_RAIZ AS_MOODLE AS_REPO AS_ETC AS_LOG AS_DATOS AS_VUELTA_ATRAS
eval "$rutas_originales"

seccion "Copias opcionales (COPIAS)"
cc="$TMP/copias.conf"
printf 'FQDN="formacion.ejemplo.es"\n' > "$cc"
(AS_CONF="$cc"; conf_migrar 2>/dev/null)
igual "conf_migrar añade COPIAS=si" "$(conf_valor COPIAS "$cc")" "si"
falso "conf_validar rechaza COPIAS=quiza" validar 'COPIAS=quiza'
cierto "conf_validar acepta COPIAS=no" validar 'COPIAS=no'
temporizador() { (con_systemd() { return 0; }; systemctl() { printf '%s\n' "$*" > "$TMP/systemctl"; }; COPIAS="$1"; copias_temporizador_aplicar; cat "$TMP/systemctl"); }
igual "COPIAS=no: se para y desactiva aulasegura-copia.timer" "$(temporizador no)" "disable --now aulasegura-copia.timer"
igual "COPIAS=si: se activa aulasegura-copia.timer" "$(temporizador si)" "enable --now aulasegura-copia.timer"
preguntas_c() { (AS_NO_INTERACTIVO=1; COPIAS="$1"; COPIAS_REMOTO="${2:-}"; COPIAS_GPG=""; COPIAS_DIR=""; COPIAS_DIAS=""; preguntas_copias; printf '%s|%s|%s|%s' "$COPIAS" "$COPIAS_GPG" "$COPIAS_REMOTO" "$COPIAS_DIR") 2>/dev/null; }
igual "preguntas con COPIAS=no: no pide la clave GPG ni el destino remoto" "$(preguntas_c no)" "no|||/var/backups/aulasegura"
igual "preguntas con COPIAS=no: COPIAS_REMOTO se ignora" "$(preguntas_c no usuario@copias:/srv)" "no|||/var/backups/aulasegura"
salida="$( (AS_NO_INTERACTIVO=1; COPIAS=no; COPIAS_REMOTO=usuario@copias:/srv; preguntas_copias) 2>&1)"
[[ "$salida" == *"se ignora COPIAS_REMOTO"* ]] && bien "COPIAS_REMOTO con COPIAS=no avisa" || mal "COPIAS_REMOTO con COPIAS=no avisa" "$salida"
falso "preguntas con COPIAS=si: sin clave GPG válida no se puede seguir" preguntas_c si
falso "preguntas: COPIAS no válido en modo no interactivo" preguntas_c quiza
cc="$TMP/aulasegura-copias.conf"
printf 'FQDN="formacion.ejemplo.es"\nCOPIAS="no"\nCOPIAS_REMOTO="usuario@copias:/srv"\nCOPIAS_DIR="%s/copias"\n' "$TMP" > "$cc"
salida="$(AS_CONF_PRUEBA="$cc" bash -c 'source "$1"; AS_CONF="$AS_CONF_PRUEBA"; COMPROBAR_AVISOS=0 COMPROBAR_FALLOS=0 COMPROBAR_R=0; comprobar_copias; echo "fallos=$COMPROBAR_FALLOS"' _ "$RAIZ/sistema/aulasegura" 2>&1)"
[[ "$salida" == *"[AVISO]"*"desactivadas: herramienta externa"* && "$salida" == *"fallos=0"* && "$salida" != *"Copia completa"* ]] \
    && bien "comprobar con COPIAS=no: aviso informativo, sin fallos de copias" || mal "comprobar con COPIAS=no" "$salida"
salida="$(AS_CONF_PRUEBA="$cc" bash -c 'source "$1"; AS_CONF="$AS_CONF_PRUEBA"; rsync() { echo RSYNC; }; copia_remota /tmp/copia' _ "$RAIZ/sistema/aulasegura" 2>&1)"; rc=$?
[[ "$rc" == 0 && "$salida" == *"se ignora COPIAS_REMOTO"* && "$salida" != *RSYNC* ]] && bien "COPIAS=no: COPIAS_REMOTO se ignora con aviso" || mal "COPIAS=no: COPIAS_REMOTO se ignora" "$salida"
activos() { AS_CONF_PRUEBA="$1" bash -c 'source "$1"; AS_CONF="$AS_CONF_PRUEBA"; con_systemd() { return 0; }; systemctl() { [[ "$*" == *cron* || "$*" == *red.timer* ]]; }; temporizadores_activos' _ "$RAIZ/sistema/aulasegura"; }
cierto "COPIAS=no: basta el temporizador de cron" activos "$cc"
printf 'COPIAS="si"\n' >> "$cc"
falso "COPIAS=si: hace falta también el de copias" activos "$cc"

seccion "Primera copia tras instalar y retención de registros"
cd2="$TMP/copias-nuevas"; mkdir -p "$cd2"
marca="$TMP/instalado"
cc="$TMP/aulasegura-primera.conf"
printf 'FQDN="formacion.ejemplo.es"\nCOPIAS="si"\nCOPIAS_DIR="%s"\nCOPIAS_REMOTO="usuario@copias:/srv"\n' "$cd2" > "$cc"
copias_c() { AS_CONF_PRUEBA="$cc" AS_INSTALADO="$marca" bash -c 'source "$1"; AS_CONF="$AS_CONF_PRUEBA"; COMPROBAR_AVISOS=0 COMPROBAR_FALLOS=0 COMPROBAR_R=0; gpg() { return 1; }; comprobar_copias; echo "fallos=$COMPROBAR_FALLOS"' _ "$RAIZ/sistema/aulasegura" 2>&1; }
rm -f "$marca"
salida="$(copias_c)"
[[ "$salida" == *"[FALLA]"*"Copia completa y firmada en las últimas 48 horas"* && "$salida" == *"[FALLA]"*"fuera del servidor en las últimas 48 horas"* ]] \
    && bien "sin marca de instalación: la falta de copias es un fallo" || mal "sin marca de instalación" "$salida"
: > "$marca"
salida="$(copias_c)"
[[ "$salida" == *"[ OK ]"*"menos de 48 horas, la primera se hace con la copia nocturna"* && "$salida" == *"[ OK ]"*"se envía con la primera copia nocturna"* \
    && "$salida" != *"Copia completa y firmada en las últimas 48 horas"* ]] \
    && bien "instalación reciente sin copias: no se avisa" || mal "instalación reciente sin copias" "$salida"
touch -d '-3 days' "$marca"
salida="$(copias_c)"
[[ "$salida" == *"[FALLA]"*"Copia completa y firmada en las últimas 48 horas"* ]] \
    && bien "instalación de hace más de 48 horas sin copias: fallo" || mal "instalación antigua sin copias" "$salida"
touch -d '-1 hour' "$marca"; mkdir -p "$cd2/aulasegura-1"; : > "$cd2/aulasegura-1/SHA256SUMS"
salida="$(copias_c)"
[[ "$salida" == *"[FALLA]"*"Copia completa y firmada en las últimas 48 horas"* ]] \
    && bien "copia hecha tras instalar que no verifica: fallo" || mal "copia posterior sin verificar" "$salida"
rm -rf "$cd2/aulasegura-1"; ln -sf /dev/null "$TMP/instalado-enlace"
salida="$(AS_INSTALADO="$TMP/instalado-enlace" bash -c 'source "$1"; copias_primera_pendiente "$2" && echo PENDIENTE' _ "$RAIZ/sistema/aulasegura" "$cd2" 2>&1)"
[[ "$salida" != *PENDIENTE* ]] && bien "la marca de instalación no puede ser un enlace" || mal "marca como enlace" "$salida"
ret() { (REGISTROS_DIAS="$1"; registros_dias_efectivos); }
igual "retención de registros: 730 se mantiene" "$(ret 730)" "730"
igual "retención de registros: mínimo 365 como Moodle" "$(ret 90)" "365"
igual "retención de registros: valor no válido, 730" "$(ret abc)" "730"
igual "retención de registros: sin valor, 730" "$(ret '')" "730"

seccion "Plantilla de nginx (gzip)"
pl="$RAIZ/sistema/plantillas/nginx.conf"
sitio="$TMP/nginx-sitio.conf"
sed -e "s|@FQDN@|formacion.ejemplo.es|g" -e "s|@MOODLE@|/opt/aulasegura/moodle|g" -e "s|@TLS@|$TMP/tls|g" -e "s|@DATOS@|/var/lib/aulasegura/moodledata|g" \
    -e "s|@URL@|https://formacion.ejemplo.es|g" -e "s|@PUERTO_HTTP@|80|g" -e "s|@PUERTO_HTTPS@|443|g" \
    -e "s|@SUBIDA@|1040|g" -e "s|^@OCSP@$||" "$pl" > "$sitio"
igual "nginx con los puertos por defecto: 80 y 443" "$(grep -E '^    listen' "$sitio" | tr -s ' ')" \
" listen 80;
 listen [::]:80;
 listen 443 ssl http2;
 listen [::]:443 ssl http2;"
grep -q '@[A-Z_]*@' "$sitio" && mal "la plantilla de nginx no deja marcadores sin sustituir" "$(grep -o '@[A-Z_]*@' "$sitio" | sort -u | paste -sd' ')" \
    || bien "la plantilla de nginx no deja marcadores sin sustituir"
grep -q '@[A-Z_]*@' "$RAIZ/sistema/plantillas/fail2ban-jail.conf" && [[ "$(grep -o '@[A-Z_]*@' "$RAIZ/sistema/plantillas/fail2ban-jail.conf" | sort -u)" == "@PUERTOS_WEB@" ]] \
    && bien "fail2ban usa los puertos web de la configuración" || mal "fail2ban usa los puertos web de la configuración"
grep -q "wwwroot = '@URL@'" "$RAIZ/sistema/plantillas/config.php" && bien "config.php toma la dirección con puerto (@URL@)" || mal "config.php toma la dirección con puerto (@URL@)"
(
    FQDN=formacion.ejemplo.es PUERTO_HTTP=8080 PUERTO_HTTPS=8443 AS_REPO="$RAIZ" AS_MOODLE=/opt/aulasegura/moodle AS_TLS="$TMP/tls" AS_DATOS=/d
    sed -e "s|@FQDN@|$FQDN|g" -e "s|@URL@|$(url_sitio)|g" -e "s|@PUERTO_HTTP@|$PUERTO_HTTP|g" -e "s|@PUERTO_HTTPS@|$PUERTO_HTTPS|g" \
        -e "s|@MOODLE@|/m|g" -e "s|@TLS@|/t|g" -e "s|@DATOS@|/d|g" -e "s|@SUBIDA@|1040|g" -e "s|^@OCSP@$||" "$pl"
) > "$TMP/nginx-puertos.conf"
igual "nginx con puertos propios: escucha en 8080 y 8443" "$(grep -E '^    listen' "$TMP/nginx-puertos.conf" | tr -s ' ')" \
" listen 8080;
 listen [::]:8080;
 listen 8443 ssl http2;
 listen [::]:8443 ssl http2;"
igual "nginx con puertos propios: la redirección lleva el puerto HTTPS" "$(grep -o 'return 301 [^;]*' "$TMP/nginx-puertos.conf")" \
    'return 301 https://formacion.ejemplo.es:8443$request_uri'
gzip_en="$(awk '/^    location / {loc = $0} /^    }/ {loc = ""} /gzip on;/ {sub(/^ +/, "", loc); print loc}' "$sitio")"
igual "gzip sólo en estáticos, CSS/JS de Moodle y su caché" "$gzip_en" \
'location ^~ /dataroot/localcache/ {
location ~ ^/(?:theme/(?:styles|yui_combo|font|image)|lib/(?:javascript|requirejs))\.php(?:/|$) {
location ~* \.(?:css|js|mjs|svg|ttf|otf|eot)$ {'
igual "gzip off a nivel de server" "$(grep -c '^    gzip off;' "$sitio")" "1"
grep -E '^\s*gzip_types' "$sitio" | grep -q 'text/html' && mal "gzip_types sin text/html" || bien "gzip_types sin text/html"
linea() { grep -nE -- "^    $1" "$sitio" | tail -n1 | cut -d: -f1; }
l_moodle="$(linea 'location ~ \^/\(\?:theme')"; l_php="$(linea 'location ~ \[\^/\]')"
l_est="$(linea 'location ~\* ')"; l_raiz="$(linea 'location / \{')"; l_denegar="$(linea 'location ~ \(/vendor/')"
(( l_denegar < l_moodle && l_moodle < l_php && l_php < l_est && l_est < l_raiz )) \
    && bien "orden de los location: denegaciones, PHP con gzip, PHP, estáticos" || mal "orden de los location" "$l_denegar $l_moodle $l_php $l_est $l_raiz"
for loc in "location = /login/index.php" "location = /repository/repository_ajax.php" "location ^~ /dataroot/ {"; do
    bloque="$(sed -n "\|$loc|,/^    }/p" "$sitio")"
    [[ -n "$bloque" && "$bloque" != *gzip* ]] && bien "sin gzip en «$loc»" || mal "sin gzip en «$loc»"
done
igual "se mantienen los límites de subida" "$(grep -c 'client_max_body_size 1040m;' "$sitio")" "2"
if command -v nginx >/dev/null 2>&1 && command -v openssl >/dev/null 2>&1; then
    n="$TMP/nginx"; mkdir -p "$n/snippets" "$TMP/tls" "$n/logs"
    openssl req -x509 -newkey ed25519 -nodes -days 1 -subj /CN=prueba -keyout "$TMP/tls/clave.pem" -out "$TMP/tls/fullchain.pem" >/dev/null 2>&1
    cp "$RAIZ/sistema/plantillas/nginx-php.conf" "$n/snippets/aulasegura-php.conf"
    cp /etc/nginx/fastcgi_params "$n/fastcgi_params" 2>/dev/null || : > "$n/fastcgi_params"
    sed -e "s|/var/log/nginx/aulasegura/|$n/logs/|g" -e 's/listen 80;/listen 127.0.0.1:18080;/' \
        -e 's/listen 443 ssl/listen 127.0.0.1:18443 ssl/' -e '/listen \[::\]/d' "$sitio" > "$n/sitio.conf"
    printf 'pid %s/nginx.pid;\nerror_log %s/logs/error.log;\nevents {}\nhttp {\n    gzip on;\n    include %s/sitio.conf;\n}\n' "$n" "$n" "$n" > "$n/nginx.conf"
    cierto "nginx -t acepta la plantilla" nginx -t -q -p "$n" -c "$n/nginx.conf" -e "$n/logs/error.log"
else
    saltar "nginx -t con la plantilla" "no hay nginx"
fi

seccion "Servicio de cron, composer audit y syslog"
if grep -q 'directorypermissions = 02' "$RAIZ/sistema/plantillas/config.php"; then
    grep -q '^RestrictSUIDSGID=true' "$RAIZ/sistema/plantillas/aulasegura-cron.service" \
        && mal "el cron no usa RestrictSUIDSGID (Moodle crea directorios setgid)" \
        || bien "el cron no usa RestrictSUIDSGID (Moodle crea directorios setgid)"
fi
auditar_args() {
    (
        AS_MOODLE="$TMP"
        composer() {
            if [[ "$1 $2" == "audit --help" ]]; then
                [[ "$SIMULAR_ABANDONED" == 1 ]] && printf '  --abandoned=ABANDONED  Behavior on abandoned packages\n'
                printf '  --locked  Audit based on the lock file\n'
                return 0
            fi
            printf '%s\n' "$*"
        }
        SIMULAR_ABANDONED="$1" composer_auditar
    ) 2>/dev/null
}
case "$(auditar_args 1)" in *--abandoned=report*) bien "composer audit con --abandoned si composer lo admite" ;;
    *) mal "composer audit con --abandoned si composer lo admite" "$(auditar_args 1)" ;; esac
case "$(auditar_args 0)" in *--abandoned*) mal "composer audit sin --abandoned en composer 2.7 (Ubuntu 24.04)" "$(auditar_args 0)" ;;
    *) bien "composer audit sin --abandoned en composer 2.7 (Ubuntu 24.04)" ;; esac
if command -v php >/dev/null 2>&1; then
    disponible="$(php -r 'define("MOODLE_INTERNAL", 1); require $argv[1];
        echo \local_aulasegura\auditoria::syslog_disponible() ? "si" : "no";' "$RAIZ/plugins/local_aulasegura/classes/auditoria.php" 2>/dev/null)"
    if [[ -S /dev/log ]]; then
        igual "syslog disponible si /dev/log es un socket (o enlace a uno, como con systemd)" "$disponible" "si"
    else
        igual "syslog no disponible sin /dev/log" "$disponible" "no"
    fi
else
    saltar "detección de /dev/log" "no hay php"
fi

seccion "Preguntas del instalador en modo interactivo (sin fichero de respuestas)"
# Sin terminal (setsid: sin /dev/tty), cada pregunta toma su valor por defecto. Con set -u, una variable sin valor previo hacía
# abortar la instalación interactiva («SSH_ENDURECER: unbound variable»).
interactivo() {
    (
        set -u
        AS_NO_INTERACTIVO=0; FQDN=formacion.local
        copias_gpg_preparar() { COPIAS_GPG=ABCDEF; return 0; }
        tls_asistente() { :; }; valores_guardables() { :; }; preguntar_politica() { :; }
        puerto_ocupado_por() { :; }
        for fn in preguntas preguntas_puertos puerto_web_libre puerto_https_libre puerto_http_libre; do
            eval "$(sed -n "/^$fn() {/,/^}/p" "$RAIZ/instalar.sh")"
        done
        preguntas </dev/null >/dev/null 2>&1 || exit 1
        printf '%s|%s|%s|%s|%s|%s|%s|%s' "$SSH_ENDURECER" "$ANTIVIRUS" "$COPIAS" "$ADMIN_EMAIL" "$NOREPLY" "$ZONA_HORARIA" "$PUERTO_HTTP" "$PUERTO_HTTPS"
    ) 2>/dev/null
}
if [[ -f /usr/share/zoneinfo/Europe/Madrid ]]; then
    igual "las preguntas terminan con los valores por defecto" "$(timeout 60 setsid -w bash -c "$(declare -f interactivo); RAIZ='$RAIZ'; source '$RAIZ/sistema/comun.sh'; interactivo" 2>/dev/null </dev/null)" \
        "si|si|si|seguridad@formacion.local|formacion@formacion.local|Europe/Madrid|80|443"
else
    saltar "preguntas en modo interactivo" "sin /usr/share/zoneinfo"
fi

seccion "Instalador y orden aulasegura"
if command -v git >/dev/null 2>&1; then
    version_publicada() {
        (
            DIR_REPO="$1"; AS_VERSION=9.9.9
            comp() { printf '%s|%s|%s' "$1" "$2" "${3:-}"; }
            eval "$(sed -n '/^comprobar_version_publicada() {/,/^}/p' "$RAIZ/instalar.sh")"
            comprobar_version_publicada
        )
    }
    r="$TMP/repo-version"; mkdir -p "$r"
    git -C "$r" init -q && git -C "$r" -c user.name=p -c user.email=p@p commit -q --allow-empty -m uno && git -C "$r" tag v9.9.9
    igual "copia en una release: se indica la etiqueta" "$(version_publicada "$r")" "ok|Aula Segura|release v9.9.9"
    git -C "$r" -c user.name=p -c user.email=p@p commit -q --allow-empty -m dos
    [[ "$(version_publicada "$r")" == "aviso|Aula Segura|versión en desarrollo (commit "* ]] \
        && bien "copia de main (sin etiqueta): aviso de versión en desarrollo" || mal "copia de main (sin etiqueta): aviso de versión en desarrollo" "$(version_publicada "$r")"
    mkdir -p "$TMP/sin-git"
    igual "copia sin .git (tarball de la release): sólo informa" "$(version_publicada "$TMP/sin-git")" "info|Aula Segura|versión 9.9.9"
else
    saltar "versión publicada" "no hay git"
fi
seccion "IP del servidor: DHCP y aviso de cambios (ip y Moodle simulados)"
cat > "$TMP/red.sh" <<'EOF'
source "$RAIZ/sistema/aulasegura"
set +eE; trap - ERR
COMPROBAR_R=0 COMPROBAR_FALLOS=0 COMPROBAR_AVISOS=0
AS_CONF="$RED/c.conf" AS_RED_ESTADO="$RED/estado.conf" AS_RED_MOTD="$RED/motd.d/aviso"
ip() {
    case "$*" in
        *"addr show"*) cat "$RED/addr" ;;
        *"route show default dev "*) grep "dev ${*: -1} " "$RED/route" ;;
        *"route show default"*) cat "$RED/route" ;;
    esac
}
registrar() { echo "$*" >> "$RED/registro"; }
as_cli() { [[ ! -e "$RED/fallo-moodle" ]] || return 1; echo "$*" >> "$RED/avisos"; }
"$@"
EOF
red() { RED="$TMP/red" RAIZ="$RAIZ" bash "$TMP/red.sh" "$@"; }
red_poner() { # IP dhcp|fija
    local din=""; [[ "$2" == dhcp ]] && din="dynamic "
    printf '1: lo    inet 127.0.0.1/8 scope host lo\\       valid_lft forever preferred_lft forever\n2: eth0    inet %s/24 brd 192.168.1.255 scope global %seth0\\       valid_lft 86000sec preferred_lft 86000sec\n' "$1" "$din" > "$TMP/red/addr"
    printf 'default via 192.168.1.1 dev eth0 metric 100 \n' > "$TMP/red/route"
}
red_limpiar() { rm -rf "$TMP/red"; mkdir -p "$TMP/red"; printf 'FQDN="%s"\n' "$1" > "$TMP/red/c.conf"; }
lineas() { if [[ -f "$1" ]]; then wc -l < "$1"; else echo 0; fi; }
if command -v ip >/dev/null 2>&1; then
    red_limpiar formacion.local
    red_poner 192.168.1.50 fija
    igual "IP principal e interfaz" "$(red red_principal)" "192.168.1.50 eth0"
    igual "IP fija" "$(red red_diagnostico formacion.local)" "ok|192.168.1.50 (eth0), fija"
    red_poner 192.168.1.50 dhcp
    [[ "$(red red_diagnostico formacion.local)" == "dhcp|192.168.1.50 (eth0) asignada por DHCP"* ]] && bien "IP por DHCP (dirección con caducidad)" || mal "IP por DHCP (dirección con caducidad)"
    [[ "$(red red_diagnostico 192.168.1.50)" == "dhcp|"* ]] && bien "IP por DHCP cuando el sitio usa la IP" || mal "IP por DHCP cuando el sitio usa la IP"
    [[ "$(red red_diagnostico 203.0.113.9)" == "aviso|203.0.113.9 no es de ninguna interfaz"*"(tiene 192.168.1.50)"* ]] && bien "IP que no es del equipo: aviso" || mal "IP que no es del equipo: aviso"
    igual "localhost: nada que comprobar" "$(red red_diagnostico localhost)" ""
    red_poner 192.168.1.50 fija
    printf 'default via 192.168.1.1 dev eth0 proto dhcp src 192.168.1.50 metric 100 \n' > "$TMP/red/route"
    [[ "$(red red_diagnostico formacion.local)" == "dhcp|"* ]] && bien "IP por DHCP sin caducidad (ruta proto dhcp)" || mal "IP por DHCP sin caducidad (ruta proto dhcp)"
    printf 'default via 192.168.1.1 dev eth0 proto dhcp src 192.168.1.77 metric 100 \n' > "$TMP/red/route"
    printf '3: eth0    inet 192.168.1.77/24 scope global secondary dynamic eth0\n' >> "$TMP/red/addr"
    [[ "$(red red_diagnostico 192.168.1.50)" == "ok|"* ]] && bien "IP fija con otra por DHCP en la misma interfaz" || mal "IP fija con otra por DHCP en la misma interfaz"
    printf '3: wlan0    inet 10.0.0.7/24 scope global dynamic wlan0\n' >> "$TMP/red/addr"
    printf 'default via 10.0.0.1 dev wlan0 proto dhcp src 10.0.0.7 metric 600 \ndefault via 192.168.1.1 dev eth0 proto static metric 100 \n' > "$TMP/red/route"
    igual "varias rutas: la de menor métrica" "$(red red_principal)" "192.168.1.50 eth0"
    : > "$TMP/red/route"
    printf '1: lo    inet 127.0.0.1/8 scope host lo\n2: docker0    inet 172.17.0.1/16 scope global docker0\n3: eth0    inet 192.168.1.50/24 scope global eth0\n' > "$TMP/red/addr"
    igual "sin ruta por defecto: ni local ni de contenedores" "$(red red_principal)" "192.168.1.50 eth0"
    : > "$TMP/red/addr"
    igual "sin red: vacío" "$(red red_principal)" ""

    for caso in formacion.local 192.168.1.50; do
        red_limpiar "$caso"
        red_poner 192.168.1.50 dhcp
        red orden_vigilar_ip
        igual "$caso: guarda la IP de referencia" "$(conf_valor REFERENCIA "$TMP/red/estado.conf")" "192.168.1.50"
        : > "$TMP/red/addr"; : > "$TMP/red/route"
        red orden_vigilar_ip
        igual "$caso: sin red no hay cambio" "$(lineas "$TMP/red/registro")" "0"
        red_poner 192.168.1.61 dhcp
        red orden_vigilar_ip
        igual "$caso: el cambio se registra al verlo" "$(cat "$TMP/red/registro")" "ip-servidor cambio anterior=192.168.1.50 nueva=192.168.1.61 nombre=$caso"
        igual "$caso: todavía sin aviso" "$(lineas "$TMP/red/avisos")" "0"
        grep -q 'de 192.168.1.50 a 192.168.1.61' "$TMP/red/motd.d/aviso" && bien "$caso: mensaje al iniciar sesión" || mal "$caso: mensaje al iniciar sesión"
        touch "$TMP/red/fallo-moodle"
        falso "$caso: si Moodle falla, la orden falla" red orden_vigilar_ip
        rm "$TMP/red/fallo-moodle"
        red orden_vigilar_ip; red orden_vigilar_ip
        igual "$caso: avisa una sola vez" "$(cat "$TMP/red/avisos")" "avisar_ip.php --anterior=192.168.1.50 --actual=192.168.1.61 --nombre=$caso"
        salida="$(red comprobar_ip_servidor)"
        [[ "$salida" == *"[FALLA]"*"era 192.168.1.50 y ahora es 192.168.1.61"* ]] && bien "$caso: comprobar lo marca como fallo" || mal "$caso: comprobar lo marca como fallo" "$salida"
        red_poner 192.168.1.62 dhcp
        red orden_vigilar_ip; red orden_vigilar_ip
        igual "$caso: como mucho un aviso por hora" "$(lineas "$TMP/red/avisos")" "1"
        conf_poner AVISO_FECHA 1 "$TMP/red/estado.conf"
        red orden_vigilar_ip
        igual "$caso: pasada la hora avisa del cambio pendiente" "$(lineas "$TMP/red/avisos")" "2"
        red_poner 192.168.1.50 dhcp
        red orden_vigilar_ip
        [[ ! -e "$TMP/red/motd.d/aviso" && "$(tail -n1 "$TMP/red/registro")" == "ip-servidor recuperada=192.168.1.50 nombre=$caso" ]] \
            && bien "$caso: al recuperar la IP se retira el aviso" || mal "$caso: al recuperar la IP se retira el aviso"
    done
    red_poner 192.168.1.70 fija
    red orden_vigilar_ip
    printf 'FQDN="192.168.1.70"\n' > "$TMP/red/c.conf"
    red red_vigilancia_reiniciar
    igual "configurar da por buena la IP nueva" "$(conf_valor REFERENCIA "$TMP/red/estado.conf") $(ls "$TMP/red/motd.d")" "192.168.1.70 "
    red_limpiar 203.0.113.9
    red_poner 192.168.1.50 dhcp
    red orden_vigilar_ip
    cierto "IP detrás de NAT: no se vigila" test ! -e "$TMP/red/estado.conf"
else
    saltar "IP del servidor" "no hay ip (iproute2)"
fi

salida="$(bash "$RAIZ/instalar.sh" --ayuda 2>&1)"; rc=$?
igual "instalar.sh --ayuda termina bien" "$rc" "0"
[[ "$salida" == *"--pruebas"* && "$salida" == *"--comprobar"* ]] && bien "la ayuda describe --comprobar y --pruebas" \
    || mal "la ayuda describe --comprobar y --pruebas"
bash "$RAIZ/instalar.sh" --opcion-que-no-existe >/dev/null 2>&1; rc=$?
igual "instalar.sh rechaza opciones desconocidas" "$rc" "1"
salida="$(bash "$RAIZ/sistema/aulasegura" --ayuda 2>&1)"; rc=$?
igual "aulasegura --ayuda termina bien" "$rc" "0"
[[ "$salida" == *"comprobar"* && "$salida" == *"entra-certificado"* && "$salida" == *"versiones fijar"* && "$salida" == *"--deshacer"* ]] && bien "la ayuda de aulasegura lista las órdenes" \
    || mal "la ayuda de aulasegura lista las órdenes"
if (( EUID == 0 )) && command -v apt-get >/dev/null 2>&1; then
    antes="$(ls -la --time-style=+%s /etc/aulasegura "$AS_RAIZ" 2>/dev/null | sha256sum)"
    salida="$(AS_NO_INTERACTIVO=1 timeout 300 bash "$RAIZ/instalar.sh" --comprobar --pruebas 2>&1)"; rc=$?
    [[ "$rc" == "0" || "$rc" == "1" ]] && bien "instalar.sh --comprobar llega al final (código $rc)" \
        || mal "instalar.sh --comprobar llega al final" "código $rc"
    [[ "$salida" == *"Se puede instalar"* || "$salida" == *"No se ha cambiado nada"* ]] \
        && bien "instalar.sh --comprobar muestra el resultado" || mal "instalar.sh --comprobar muestra el resultado"
    igual "instalar.sh --comprobar no cambia nada" "$(ls -la --time-style=+%s /etc/aulasegura "$AS_RAIZ" 2>/dev/null | sha256sum)" "$antes"
else
    saltar "instalar.sh --comprobar" "hace falta root y apt-get"
fi
if (( EUID == 0 )); then
    registro_preparar "$TMP/registro.log"
    igual "registro_preparar crea registros root:adm 0640" "$(stat -c '%U:%G %a' "$TMP/registro.log")" "root:adm 640"
else
    saltar "permisos de registros" "hace falta root"
fi

printf '\nPasadas: %d  Fallidas: %d  Saltadas: %d\n' "$PASADAS" "$FALLIDAS" "$SALTADAS"
(( FALLIDAS == 0 ))
