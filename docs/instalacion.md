# Instalación

## Requisitos

| | Mínimo | Recomendado |
|---|---|---|
| Sistema | Ubuntu Server 24.04 LTS, instalación mínima | — |
| CPU / RAM | 2 vCPU / 4 GB | 4 vCPU / 8 GB |
| Disco | 20 GB en `/var` | 50 GB o más si se suben vídeos (más copias) |
| Red | Salida HTTPS a `github.com`, `download.moodle.org` y `packaging.moodle.org` (paquetes de idioma), `apt.postgresql.org` y `www.postgresql.org` (clave del repositorio), `login.microsoftonline.com`, `graph.microsoft.com` y repositorios de Ubuntu | Entrada 443 desde la red de usuarios |

Antes de empezar, ten preparado:

- **Nombre DNS** del servidor (p. ej. `formacion.empresa.local`) resolviendo a su IP.
- **Certificado HTTPS** para ese nombre si la organización lo tiene (PEM con clave y cadena, o PFX exportado de Windows con su contraseña). Puede ser de una CA interna.
- **Relé SMTP** para enviar avisos y notificaciones de finalización.
- **Aplicación en Entra ID** (puede hacerse después): ver [entra-id.md](entra-id.md).
- **Apariencia** (opcional, se puede cambiar después): logotipo, imagen para la pantalla de acceso e icono del navegador en PNG, JPG o WebP (máximo 5 MB; el icono admite también ICO) y, si se quiere, el color corporativo. Por defecto la plataforma es en blanco y negro.
- **Idiomas** que se ofrecerán a los usuarios (por defecto español e inglés).

Moodle 5.3 exige PostgreSQL 17. Ubuntu 24.04 trae la 16, así que el instalador añade el repositorio oficial `apt.postgresql.org` si no hay ya un PostgreSQL 17 disponible. Comprueba la huella de su clave de firma (`B97B 0AFC AA1A 47F0 44F2 44A0 7FCC 7D46 ACCC 4CF8`) y lo incluye en las actualizaciones automáticas de seguridad.

## Comprobar antes de instalar

```bash
sudo ./instalar.sh --comprobar
```

Sólo lee el sistema y muestra una tabla con lo que se cumple (✔), los avisos (!) y lo que impide instalar (✘). No cambia nada. Termina con código 0 si se puede instalar (aunque haya avisos) y 1 si falta algo obligatorio, así que sirve también en scripts. Con `--config` usa además los datos del fichero de respuestas (p. ej. el nombre DNS) y con `--fuentes` omite las descargas que no harán falta.

Comprueba:

| Grupo | Qué |
|---|---|
| Sistema | Ubuntu 24.04 (otra versión de Ubuntu es aviso; otro sistema, fallo), root, arquitectura, systemd (sin él no se configuran ufw, fail2ban, auditd ni temporizadores), memoria (fallo por debajo de 1 GB, aviso por debajo de 4 GB), disco libre en `/var` y `/opt` (fallo por debajo de 5 GB, aviso por debajo de 20 GB), instalación previa y herramientas básicas (`apt-get`, `gpg`, `openssl`...) |
| Paquetes y versiones | Lista exacta de paquetes apt que faltan frente a los ya instalados, si tienen candidato en apt, si hace falta el repositorio de PostgreSQL, y versiones detectadas de PHP, PostgreSQL (clústeres y puertos) y nginx |
| Red | Puertos 80 y 443 libres o ya usados por nginx, resolución del nombre DNS y salida HTTPS a `github.com`, `download.moodle.org` y `packaging.moodle.org` (no con `--fuentes`) y a `apt.postgresql.org` y `www.postgresql.org` (sólo si hace falta PostgreSQL 17) |

## Instalación interactiva

```bash
sudo ./instalar.sh
```

El instalador muestra en cada momento el paso y una barra de progreso global (`Paso 5/16 ▕█████░░░░░▏ Base de datos`). Las órdenes largas (apt, descargas, composer, creación de la base de datos) muestran un indicador de actividad y guardan su salida en `/var/log/aulasegura/instalacion.log`; si una falla, se muestran sus últimas líneas y la ruta del registro. Los colores sólo se usan en un terminal y se desactivan con `NO_COLOR=1`; si la salida se redirige a un fichero queda texto limpio.

Pasos que realiza:

1. **Comprobación previa**: la misma tabla que `--comprobar`. Si algo obligatorio falla se detiene sin cambiar nada.
2. **Preguntas**, agrupadas y con valores por defecto (Intro acepta el valor entre corchetes; si un valor no es válido se explica por qué y se vuelve a preguntar):
   - **Organización**: nombre DNS, nombre, nombre corto y firmante de los certificados.
   - **Apariencia**: color principal (`#111111` por defecto), color de acento (opcional), modo de color inicial (`claro`, `oscuro` o `auto`, por defecto `auto`; cada usuario puede cambiarlo), logotipo, imagen de la pantalla de acceso, icono del navegador, texto de bienvenida y texto del pie de página. Todo es opcional salvo el color y el modo, y se puede cambiar después en la web (**Panel de formación > Apariencia**) o con `sudo aulasegura apariencia`. Las imágenes se aceptan sólo si su contenido real es PNG, JPG o WebP (el icono también ICO) y ocupan como máximo 5 MB; se copian a `/etc/aulasegura` como `logo.<ext>`, `acceso.<ext>` y `favicon.<ext>` (root:www-data, 0640).
   - **Idiomas**: idioma principal (por defecto `es`) e idiomas disponibles (por defecto `es,en`). Cada usuario elige el suyo en sus preferencias y los cursos pueden tener una versión por idioma.
   - **Cuenta local de seguridad**, **SMTP**, **Entra ID** (puede hacerse después), **operación**: retención de registros, SIEM, copias (**clave pública GPG obligatoria**: prepara antes el fichero `.asc`), tamaño máximo de subida, antivirus y zona horaria.
   - **Certificado HTTPS**. Pregunta si la organización ya tiene uno:
     1. PEM: certificado, clave privada y cadena.
     2. PFX/P12 exportado de Windows (pide la contraseña y lo convierte).
     3. Si no hay ninguno: autofirmado temporal de 90 días, sólo para pruebas.

     En las opciones 1 y 2 comprueba que la clave corresponde al certificado, que cubre el nombre DNS (CN/SAN o comodín), que no está caducado (avisa si le quedan menos de 30 días) y que la cadena es de confianza (también con CA interna). El certificado se instala más tarde, en el paso 6.
3. **Resumen y confirmación**: muestra la configuración elegida y **todo lo que se va a instalar y modificar** (paquetes que faltan, repositorio de PostgreSQL si hace falta, servicios, reglas de cortafuegos, ficheros en `/etc`, `/opt/aulasegura`, `/var/lib/aulasegura`, `/var/log/aulasegura`, copias, base de datos y cursos). Hasta aquí no se ha cambiado nada; hay que responder `s` para continuar.
4. **Paquetes**: nginx, PHP 8.3 (FPM), PostgreSQL 17, ClamAV, ufw, fail2ban, auditd, chrony, actualizaciones automáticas de seguridad.
5. **Configuración**: `/etc/aulasegura/aulasegura.conf`, secretos e imágenes.
6. **Certificado HTTPS** elegido en las preguntas.
7. **Base de datos**: usuario y base de datos propios con contraseña aleatoria de 40 caracteres.
8. **Código**: Moodle 5.3 LTS y plugins oficiales de Microsoft 365 (`auth_oidc`, `local_o365`) en los commits fijados y verificados, y los plugins de Aula Segura (incluido el tema `theme_aulasegura`). El código queda en `/opt/aulasegura/moodle`, propiedad de root y **de sólo lectura para el servidor web**.
9. **Datos y `config.php`**.
10. **Idiomas**: descarga y comprueba (con la suma publicada por Moodle) el paquete de cada idioma disponible salvo `en`, que viene con Moodle. Si no se puede descargar, avisa y sigue; para el español instala uno mínimo.
11. **Moodle**: instalación por línea de órdenes y aplicación de la configuración de seguridad, apariencia e idiomas (ver [seguridad.md](seguridad.md)).
12. **Servidor web**: nginx con TLS 1.2/1.3, HSTS, cabeceras de seguridad, límites de peticiones en el inicio de sesión y en la verificación, y bloqueo de rutas internas.
13. **Tareas**: cron cada minuto y copia diaria (systemd), auditoría a `/var/log/aulasegura/auditoria.log` (y a un SIEM si se indica), reglas de auditd, logrotate con la retención elegida.
14. **Cortafuegos**: sólo SSH (puerto detectado, con límite de conexiones), 80 (redirige) y 443.
15. **Cursos incluidos**: importa los de `cursos/`.
16. **Verificación final**: extensiones PHP cargadas, servicios activos, PostgreSQL 17 o superior respondiendo, `nginx -t` y que la URL responde (se consulta en local, aunque el DNS aún no exista). Después ejecuta la comprobación de controles de seguridad (es normal que fallen Entra ID, si aún no se ha configurado, y el TOTP del administrador, que se registra en el primer inicio de sesión).

Al final muestra un resumen con la URL, la cuenta local, su contraseña (guardada también en `/root/aulasegura-credenciales.txt`, sólo root: guárdala en el gestor de secretos y **borra el fichero**) y los siguientes pasos. Si la verificación final encuentra problemas, lo indica y termina con código 1.

## Instalación desatendida

Copia `aulasegura.conf.ejemplo`, rellénalo y ejecuta:

```bash
sudo install -m 600 -o root aulasegura.conf.ejemplo /root/respuestas.conf   # y edítalo
sudo ./instalar.sh --comprobar --config /root/respuestas.conf
sudo ./instalar.sh --config /root/respuestas.conf
```

Con `--config` no se pregunta nada y la confirmación final se da por aceptada; si un valor obligatorio falta o no es válido (color, imagen, idioma, certificado, clave GPG...), el instalador se detiene con un mensaje que lo indica. El fichero debe ser de root y no modificable por otros (se carga como script de bash). Los ficheros de respuestas de versiones anteriores siguen valiendo: las claves nuevas (`COLOR_ACENTO`, `MODO_COLOR`, `IMAGEN_ACCESO`, `TEXTO_ACCESO`, `PIE_TEXTO`, `IDIOMAS`) toman su valor por defecto.

`--si` hace lo mismo con la confirmación final en una instalación interactiva (se siguen preguntando los datos que falten).

El fichero contiene secretos (SMTP, Entra ID, PFX): bórralo después.

## Instalación sin acceso a Internet

En un equipo con conexión, prepara una carpeta:

```bash
. sistema/comun.sh
mkdir fuentes && cd fuentes
for r in "moodle $AS_URL_MOODLE $AS_COMMIT_MOODLE" "o365 $AS_URL_O365 $AS_COMMIT_O365"; do
    set -- $r
    git init -q "$1" && git -C "$1" fetch -q --depth 1 "$2" "$3" && git -C "$1" checkout -q --detach FETCH_HEAD
done
(cd moodle && composer install --no-dev --classmap-authoritative --no-plugins --no-scripts)
mkdir idioma
curl -fsSLo idioma/languages.md5 https://download.moodle.org/langpack/5.3/languages.md5
for l in es ca; do   # los idiomas de IDIOMAS, salvo en
    curl -fsSLo "idioma/$l.zip" "https://download.moodle.org/download.php/direct/langpack/5.3/$l.zip"
    [ "$(md5sum < "idioma/$l.zip" | cut -d' ' -f1)" = "$(awk -F, -v l="$l" '$1==l {print $2}' idioma/languages.md5)" ] \
        && echo "$l: suma correcta" || echo "$l: SUMA INCORRECTA, vuelve a descargarlo"
done
```

Para los idiomas, el instalador busca `idioma/<código>.zip` en la carpeta de fuentes para cada código de `IDIOMAS` distinto de `en` y comprueba que el zip contiene un paquete de idioma de Moodle. Si falta alguno, intenta descargarlo; si tampoco puede, avisa y sigue (se puede instalar más tarde con `aulasegura idioma <código>`). La suma de comprobación se verifica en el equipo con conexión, como en el ejemplo.

El instalador comprueba que `moodle/` y `o365/` son clones de git recién hechos en los commits fijados: `git fsck --full --strict`, sin ficheros modificados, añadidos ni ignorados (tampoco `vendor/`: lo genera siempre composer en el servidor), sin `alternates` ni worktrees enlazados y con un `.git/config` que sólo tenga claves básicas. Git se ejecuta sin la configuración global ni ganchos. Si algo no cuadra, se detiene. Si el clon tiene restos, límpialo antes con `git clean -xdff`. Para que composer funcione sin Internet, incluye su caché en `fuentes/composer-cache` (la que deja `composer install` con `COMPOSER_CACHE_DIR=fuentes/composer-cache`).

Cópiala al servidor (junto con los paquetes de Ubuntu y PostgreSQL 17 desde un réplica interna) y ejecuta:

```bash
sudo ./instalar.sh --fuentes /ruta/fuentes
```

## Opciones del instalador

| Opción | Efecto |
|---|---|
| `--comprobar` | Sólo comprueba requisitos y dependencias; no cambia nada (código 0 si se puede instalar) |
| `--config FICHERO` | Respuestas desde fichero, sin preguntas ni confirmación |
| `--si` | No pide la confirmación final |
| `--fuentes DIR` | Usa copias locales de Moodle, plugins e idiomas |
| `--sin-cursos` | No importa los cursos incluidos |
| `--sin-cortafuegos` | No configura ufw (si lo gestiona otro sistema) |
| `--pruebas` | Permite instalar sin systemd (contenedores de pruebas). Sin él, la falta de systemd impide instalar, porque no habría cortafuegos, fail2ban, auditd ni tareas programadas. No es para producción |

## Valores del fichero de configuración

`aulasegura.conf` y `secretos.conf` se leen desde bash y desde PHP, así que los valores se guardan con reglas que ambos entienden igual: entre comillas dobles si no contienen `$`, `` ` ``, `\` ni `"`; si los contienen, entre comillas simples. No se admiten valores que empiecen o terminen con espacio o comilla, saltos de línea, tabuladores, ni que mezclen `'` o `;` con `$`, `` ` ``, `\` o `"`. El instalador lo comprueba antes de cambiar nada y avisa sin mostrar el valor (útil para contraseñas SMTP).

## Copias fuera del servidor

Con `COPIAS_REMOTO="usuario@servidor:/ruta"` cada copia cifrada se envía también por SSH con rsync. Prepara antes la clave SSH de root y `known_hosts`; si el servidor usa otro puerto, configúralo en `/root/.ssh/config`. La retención en el destino la gestiona el destino. Si el envío falla, la copia local se conserva y la orden termina con error.

## Nombre del servidor

Si el nombre (`FQDN`) no resuelve desde el propio servidor, `configurar` lo añade a `/etc/hosts` y lo avisa. Moodle lo necesita para sus comprobaciones internas de seguridad.

## Dónde queda cada cosa

| Ruta | Contenido |
|---|---|
| `/opt/aulasegura/moodle` | Código (sólo lectura para `www-data`) |
| `/opt/aulasegura/repo` | Copia de este repositorio (cursos, plantillas, pruebas) |
| `/var/lib/aulasegura/moodledata` | Ficheros subidos, cachés, idioma |
| `/etc/aulasegura/aulasegura.conf` | Configuración (se reaplica con `aulasegura configurar`) |
| `/etc/aulasegura/logo.*`, `acceso.*`, `favicon.*` | Imágenes de la apariencia (0640 root:www-data) |
| `/etc/aulasegura/secretos.conf` | Contraseñas de BD, SMTP y Entra ID (0640 root:www-data) |
| `/etc/aulasegura/sello.key` | Clave de sellado de certificados (0440 root:www-data). Sin ella no se pueden verificar los certificados: va en las copias cifradas |
| `/etc/aulasegura/tls/` | Certificado y clave HTTPS (y versiones anteriores al renovar) |
| `/var/log/aulasegura/` | Auditoría, operaciones, copias y registro detallado de la instalación (`instalacion.log`) y de las órdenes (`ordenes.log`). Propiedad de root; el servidor web no puede escribir aquí. Errores PHP en `php/` |
| `/var/backups/aulasegura/` | Copias diarias (por defecto) |

## Idiomas

Si el servidor no pudo descargar algún paquete de idioma durante la instalación, avisa y sigue. Para el español instala uno mínimo: la plataforma Aula Segura aparece en español y algunos textos de Moodle en inglés. Para completarlos o añadir otros:

```bash
sudo aulasegura idioma es ca      # uno o varios códigos (también «es,ca»)
```

Los idiomas instalados se añaden a `IDIOMAS` en `/etc/aulasegura/aulasegura.conf` y se ofrecen a los usuarios.

## Apariencia

Colores, modo claro/oscuro, logotipo, imagen de acceso, icono y textos se cambian en la web (**Panel de formación > Apariencia**) o en el servidor:

```bash
sudo aulasegura apariencia
```

Vuelve a hacer sólo las preguntas de apariencia con los valores actuales por defecto (Intro los mantiene, `-` quita un valor opcional), muestra un resumen, pide confirmación, guarda en `/etc/aulasegura/aulasegura.conf` y lo aplica.

## Desinstalar

No hay desinstalador automático para evitar borrados accidentales de evidencias. Haz una copia final (`aulasegura copia`), guárdala según la política de retención y elimina manualmente: los timers `aulasegura-*`, el sitio de nginx, el pool de PHP, la base de datos `aulasegura`, `/opt/aulasegura`, `/var/lib/aulasegura`, `/etc/aulasegura` y `/usr/local/sbin/aulasegura`.

## Probar sin Entra ID

Entra ID no es necesario para instalar ni para revisar la plataforma: sin él sólo existe la cuenta local de seguridad, que ve el panel completo. Para recorrer también la vista de alumno en una máquina de pruebas:

1. Crea cuentas locales en Administración del sitio > Usuarios > Añadir usuario (rellena el departamento si usas audiencias por departamento).
2. Añade a `/etc/aulasegura/aulasegura.conf` la línea `AUDIENCIA_AUTH="oidc,manual"` y ejecuta `sudo aulasegura configurar`: las cuentas locales pasan a recibir los cursos obligatorios.
3. Cada cuenta local registra su TOTP en el primer inicio de sesión, igual que la de seguridad.

En producción deja `AUDIENCIA_AUTH="oidc"` para que sólo la plantilla sincronizada desde Entra ID reciba los cursos.
