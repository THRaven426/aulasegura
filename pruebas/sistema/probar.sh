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
for v in formacion "" formacion..local -a.com a-.com 1.2.3.4 formacion.local. sub_dom.es "a b.com"; do
    falso "FQDN no válido: «$v»" fqdn_valido "$v"
done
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

seccion "Instalador y orden aulasegura"
salida="$(bash "$RAIZ/instalar.sh" --ayuda 2>&1)"; rc=$?
igual "instalar.sh --ayuda termina bien" "$rc" "0"
[[ "$salida" == *"--pruebas"* && "$salida" == *"--comprobar"* ]] && bien "la ayuda describe --comprobar y --pruebas" \
    || mal "la ayuda describe --comprobar y --pruebas"
bash "$RAIZ/instalar.sh" --opcion-que-no-existe >/dev/null 2>&1; rc=$?
igual "instalar.sh rechaza opciones desconocidas" "$rc" "1"
salida="$(bash "$RAIZ/sistema/aulasegura" --ayuda 2>&1)"; rc=$?
igual "aulasegura --ayuda termina bien" "$rc" "0"
[[ "$salida" == *"comprobar"* && "$salida" == *"entra-certificado"* ]] && bien "la ayuda de aulasegura lista las órdenes" \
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
