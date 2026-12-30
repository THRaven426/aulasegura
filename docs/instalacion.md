# Instalación

## Requisitos

| | Mínimo | Recomendado |
|---|---|---|
| Sistema | Ubuntu Server 24.04 LTS, instalación mínima (Ubuntu 26.04 no tiene soporte por ahora: sólo trae PHP 8.5, que Moodle 5.3 aún no admite) | — |
| CPU / RAM | 2 vCPU / 4 GB | 4 vCPU / 8 GB |
| Disco | 20 GB en `/var` | 50 GB o más si se suben vídeos (más copias) |
| Red | Salida HTTPS a `github.com`, `download.moodle.org` y `packaging.moodle.org` (paquetes de idioma), `apt.postgresql.org` y `www.postgresql.org` (clave del repositorio), `login.microsoftonline.com`, `graph.microsoft.com` y repositorios de Ubuntu | Entrada al puerto HTTPS (443 por defecto) desde la red de usuarios |

Antes de empezar, ten preparado:

- **Nombre DNS** del servidor (p. ej. `formacion.empresa.local`) resolviendo a su IP. Para una instalación de prueba se admite `localhost` o una dirección IPv4 (el instalador avisa de que no es para producción: Entra ID, el correo y los certificados necesitan un nombre de la organización).
- **Certificado HTTPS** para ese nombre si la organización lo tiene (PEM con clave y cadena, o PFX exportado de Windows con su contraseña). Puede ser de una CA interna.
- **Relé SMTP** para enviar avisos y notificaciones de finalización.
- **Aplicación en Entra ID** (puede hacerse después): ver [entra-id.md](entra-id.md).
- **Apariencia** (opcional, se puede cambiar después): logotipo, imagen para la pantalla de acceso e icono del navegador en PNG, JPG o WebP (máximo 5 MB; el icono admite también ICO) y, si se quiere, el color corporativo. Por defecto la plataforma es en blanco y negro.
- **Idiomas** que se ofrecerán a los usuarios (por defecto español e inglés).
- **Privacidad**: correo del delegado de protección de datos (DPO) y, si la tenéis, vuestra política de privacidad en HTML o Markdown (hasta 200 KB).
- **Acceso SSH**: una clave SSH en tu cuenta de administración (`ssh-copy-id`) y la IP o red desde la que administras. Con clave, el instalador desactiva las contraseñas de SSH; sin ella, las mantiene (ver [SSH](#ssh)).

Moodle 5.3 exige PostgreSQL 17. Ubuntu 24.04 trae la 16, así que el instalador añade el repositorio oficial `apt.postgresql.org` si no hay ya un PostgreSQL 17 disponible. Comprueba la huella de su clave de firma (`B97B 0AFC AA1A 47F0 44F2 44A0 7FCC 7D46 ACCC 4CF8`) y lo incluye en las actualizaciones automáticas de seguridad.

## Comprobar antes de instalar

```bash
sudo ./instalar.sh --comprobar
```

Sólo lee el sistema y muestra una tabla con lo que se cumple (✔), los avisos (!) y lo que impide instalar (✘). No cambia nada. Termina con código 0 si se puede instalar (aunque haya avisos) y 1 si falta algo obligatorio, así que sirve también en scripts. Con `--config` usa además los datos del fichero de respuestas (p. ej. el nombre DNS) y con `--fuentes` omite las descargas que no harán falta.

Comprueba:

| Grupo | Qué |
|---|---|
| Sistema | Versión de Aula Segura (aviso si la copia no es una release publicada, p. ej. `main`), Ubuntu 24.04 (otra versión de Ubuntu es aviso; otro sistema, fallo; si esa versión no ofrece PHP 8.3, como Ubuntu 26.04 con PHP 8.5, fallo), root, arquitectura, systemd (sin él no se configuran ufw, fail2ban, auditd ni temporizadores), núcleo sin auditoría (aviso: auditd no puede arrancar, como en WSL o en contenedores; la verificación final lo muestra como aviso con la causa y `aulasegura comprobar` como fallo de op.exp.8 con la causa), memoria (fallo por debajo de 1 GB, aviso por debajo de 4 GB), disco libre en `/var` y `/opt` (fallo por debajo de 5 GB, aviso por debajo de 20 GB), instalación previa y herramientas básicas (`apt-get`, `gpg`, `openssl`...) |
| Paquetes y versiones | Lista exacta de paquetes apt que faltan frente a los ya instalados, si tienen candidato en apt, si hace falta el repositorio de PostgreSQL, y versiones detectadas de PHP, PostgreSQL (clústeres y puertos) y nginx |
| Red | Puertos HTTP y HTTPS (`PUERTO_HTTP` y `PUERTO_HTTPS`, por defecto 80 y 443) libres o ya usados por nginx; sin fichero de respuestas, uno ocupado es aviso porque en las preguntas se puede elegir otro, resolución del nombre DNS y salida HTTPS a `github.com`, `download.moodle.org` y `packaging.moodle.org` (no con `--fuentes`) y a `apt.postgresql.org` y `www.postgresql.org` (sólo si hace falta PostgreSQL 17) |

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
   - **Cuenta local de seguridad** y correos de la cuenta y de soporte.
   - **Privacidad**: correo del DPO (`DPO_EMAIL`, opcional; si se deja vacío el aviso muestra el correo de soporte) y política de privacidad propia (`POLITICA_PRIVACIDAD`, opcional): fichero `.html` o `.md` de texto, regular, de hasta 200 KB; se copia a `/etc/aulasegura/politica-privacidad.<ext>` (root:www-data, 0640). Los usuarios aceptan el aviso de privacidad en su primer acceso.
   - **Sesiones**: tiempo máximo de inactividad (`SESION_MINUTOS`), a elegir en un menú: 30 min, **1 h (por defecto)**, 2 h, 3 h o 4 h; y sesiones simultáneas por usuario (`SESIONES_SIMULTANEAS`: 1, 2 o 3; por defecto 2). El administrador puede cambiar los dos valores después en la web (*Administración del sitio > Plugins > Aula Segura > Ajustes*), dentro de los mismos límites.
   - **Acceso SSH**: endurecer SSH (`SSH_ENDURECER`, por defecto `si`) y orígenes permitidos (`SSH_ORIGEN`: IP o redes CIDR IPv4/IPv6 separadas por comas; vacío = cualquier origen, con aviso). Ver [SSH](#ssh).
   - **SMTP**, **Entra ID** (puede hacerse después), **operación**: retención de registros, SIEM, copias (ver [Copias](#copias-de-aula-segura-o-herramienta-externa); con `COPIAS=si` la **clave pública GPG es obligatoria**: prepara antes el fichero `.asc`), tamaño máximo de subida, antivirus y zona horaria.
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
13. **Tareas**: cron cada minuto y, con `COPIAS=si`, copia diaria (systemd), clave Ed25519 con la que se firman las copias (`/etc/aulasegura/copias-firma.key`, sólo root; la pública en `copias-firma.pub`), auditoría a `/var/log/aulasegura/auditoria.log` (y a un SIEM si se indica), reglas de auditd, logrotate con la retención elegida.
14. **SSH y cortafuegos**: endurecimiento de SSH (ver [SSH](#ssh)) y ufw con entrada sólo a SSH (puerto detectado, con límite de conexiones y, si se indica `SSH_ORIGEN`, sólo desde esos orígenes), `PUERTO_HTTP` (redirige; 80 por defecto) y `PUERTO_HTTPS` (443 por defecto). La entrada por la interfaz local (`lo`) se admite siempre (`ufw allow in on lo`): el servidor se conecta a sí mismo (PHP a PostgreSQL en 127.0.0.1, comprobaciones a su propio nombre). Tras activar ufw se comprueba que PostgreSQL y el HTTPS del propio nombre siguen respondiendo; si no es así, se avisa de qué falla.
15. **Cursos incluidos**: importa los de `cursos/`. Si PostgreSQL no responde en 127.0.0.1, lo avisa y explica cómo importarlos después (`aulasegura importar-curso`).
16. **Verificación final**: extensiones PHP cargadas, servicios activos, PostgreSQL 17 o superior respondiendo, `nginx -t`, que el servidor llega a sí mismo (PostgreSQL en 127.0.0.1 y HTTPS en la IP de su nombre) y que la URL responde (se consulta en local, aunque el DNS aún no exista). Después ejecuta la comprobación de controles de seguridad (es normal que fallen Entra ID, si aún no se ha configurado, y el TOTP del administrador, que se registra en el primer inicio de sesión).

Al final muestra un resumen con la URL, la cuenta local, su contraseña (guardada también en `/root/aulasegura-credenciales.txt`, sólo root: guárdala en el gestor de secretos y **borra el fichero**) y los siguientes pasos. Si la verificación final encuentra problemas, lo indica y termina con código 1.

## Instalación desatendida

Copia `aulasegura.conf.ejemplo`, rellénalo y ejecuta:

```bash
sudo install -m 600 -o root aulasegura.conf.ejemplo /root/respuestas.conf   # y edítalo
sudo ./instalar.sh --comprobar --config /root/respuestas.conf
sudo ./instalar.sh --config /root/respuestas.conf
```

Con `--config` no se pregunta nada y la confirmación final se da por aceptada; si un valor obligatorio falta o no es válido (color, imagen, idioma, certificado, clave GPG...), el instalador se detiene con un mensaje que lo indica. El fichero debe ser de root y no modificable por otros (se carga como script de bash). Los ficheros de respuestas de versiones anteriores siguen valiendo: las claves nuevas (`COLOR_ACENTO`, `MODO_COLOR`, `IMAGEN_ACCESO`, `TEXTO_ACCESO`, `PIE_TEXTO`, `IDIOMAS`, `SESION_MINUTOS`, `SESIONES_SIMULTANEAS`, `DPO_EMAIL`, `POLITICA_PRIVACIDAD`, `SSH_ORIGEN`, `SSH_ENDURECER`, `PUERTO_HTTPS`, `PUERTO_HTTP`) toman su valor por defecto. `SESION_HORAS` se sustituye por `SESION_MINUTOS`: si el fichero sólo trae `SESION_HORAS`, se traduce a minutos con un máximo de 4 h (por ejemplo, `SESION_HORAS="8"` pasa a `SESION_MINUTOS="240"`) y se avisa.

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

Si `/etc/aulasegura/versiones.conf` fija otras versiones (`aulasegura versiones`), las fuentes deben estar en esos commits.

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

## Copias de Aula Segura o herramienta externa

El instalador pregunta `COPIAS` (por defecto `si`):

- `si`: Aula Segura hace una copia diaria (02:40) de la base de datos, `moodledata` y la configuración, cifrada con GPG y firmada. Pregunta después `COPIAS_DIR`, `COPIAS_DIAS`, `COPIAS_REMOTO` y `COPIAS_GPG`.
- `no`: para quien ya tiene su propia herramienta de copias. No se pregunta nada más de copias, no se activa `aulasegura-copia.timer` y `COPIAS_REMOTO` se ignora. **La herramienta externa debe incluir la base de datos PostgreSQL `aulasegura`, `/var/lib/aulasegura/moodledata` y `/etc/aulasegura`** (detalle en [operacion.md](operacion.md#copias-con-una-herramienta-externa)).

Se puede cambiar después en `aulasegura.conf` y aplicar con `sudo aulasegura configurar`, que activa o para el temporizador. Las instalaciones anteriores pasan a `COPIAS="si"`.

## Copias fuera del servidor

Con `COPIAS_REMOTO="usuario@servidor:/ruta"` cada copia cifrada se envía también por SSH con rsync. Prepara antes la clave SSH de root y `known_hosts`; si el servidor usa otro puerto, configúralo en `/root/.ssh/config`. La retención en el destino la gestiona el destino. Si el envío falla, la copia local se conserva y la orden termina con error.

## Variables nuevas

| Variable | Valores | Por defecto | Uso |
|---|---|---|---|
| `SESION_MINUTOS` | 30, 60, 120, 180 o 240 | 60 | Minutos de inactividad hasta cerrar la sesión. Sustituye a `SESION_HORAS` |
| `SESIONES_SIMULTANEAS` | 1, 2 o 3 | 2 | Sesiones abiertas a la vez por usuario |
| `DPO_EMAIL` | correo | vacío (se usa `EMAIL_SOPORTE`) | Contacto del DPO en el aviso de privacidad |
| `POLITICA_PRIVACIDAD` | ruta a un `.html` o `.md` (≤ 200 KB) | vacío (texto incluido) | Se copia a `/etc/aulasegura/politica-privacidad.<ext>`; en `aulasegura.conf` queda la ruta copiada |
| `SSH_ENDURECER` | `si` o `no` | `si` | Endurecimiento de SSH |
| `SSH_ORIGEN` | IP o redes CIDR IPv4/IPv6 separadas por comas | vacío (cualquier origen, con aviso) | Orígenes permitidos para SSH en ufw |
| `COPIAS` | `si` o `no` | `si` | Copias de Aula Segura o herramienta externa de la organización |
| `PUERTO_HTTPS` | 1-65535 | 443 | Puerto del sitio. Con otro distinto de 443 la dirección es `https://FQDN:PUERTO/` (también la URI de redirección de Entra ID) |
| `PUERTO_HTTP` | 1-65535, distinto de `PUERTO_HTTPS` | 80 | Puerto que sólo redirige a HTTPS |

Los puertos se pueden cambiar después en `aulasegura.conf` y aplicar con `sudo aulasegura configurar`: comprueba que estén libres y no sean el de SSH, regenera nginx y fail2ban, ajusta ufw (cierra los puertos web anteriores) y la dirección de Moodle (`$CFG->wwwroot`). Si cambia el puerto HTTPS, actualiza también la URI de redirección en Entra ID.

`aulasegura configurar` completa un `aulasegura.conf` anterior: traduce `SESION_HORAS` a `SESION_MINUTOS` (y la quita) y añade `SESIONES_SIMULTANEAS="2"`, `SSH_ENDURECER="si"` y `COPIAS="si"` si faltan.

## SSH

Con `SSH_ENDURECER="si"` (por defecto), y si hay systemd y servidor SSH, el instalador y `aulasegura configurar` escriben `/etc/ssh/sshd_config.d/00-aulasegura.conf` siguiendo las recomendaciones habituales para Ubuntu 24.04. Lleva el prefijo `00` porque sshd usa el primer valor que encuentra: así prevalece sobre `50-cloud-init.conf` y sobre `sshd_config`.

| Ajuste | Valor |
|---|---|
| Autenticación | `KbdInteractiveAuthentication no`, `PermitEmptyPasswords no`, `HostbasedAuthentication no`, `IgnoreRhosts yes`, `MaxAuthTries 4`, `LoginGraceTime 60` |
| Reenvíos y entorno | `DisableForwarding yes`, `X11Forwarding no`, `AllowAgentForwarding no`, `AllowTcpForwarding no`, `PermitUserEnvironment no` |
| Sesiones y conexiones | `ClientAliveInterval 300`, `ClientAliveCountMax 3`, `MaxStartups 10:30:60`, `MaxSessions 10` |
| Registro | `LogLevel VERBOSE` (huella de la clave usada en cada acceso) |
| Algoritmos | `Ciphers`, `MACs` y `KexAlgorithms` modernos, sin CBC ni SHA-1 (compatibles con OpenSSH 9.6) |

`PermitRootLogin` y `PasswordAuthentication` dependen de las claves SSH que haya, para no dejar a nadie fuera. Se miran `~/.ssh/authorized_keys` y `authorized_keys2` de root y de las cuentas con shell de inicio de sesión, y quién tiene sudo (grupos `sudo`/`admin` o `sudoers`):

| Situación | `PermitRootLogin` | `PasswordAuthentication` |
|---|---|---|
| Alguna cuenta no root con sudo tiene clave | `no` | `no` |
| Sólo root tiene clave | `prohibit-password` (avisa: se recomienda una cuenta personal con sudo y clave) | `no` |
| Ninguna cuenta de administración tiene clave | `no` si existe una cuenta no root con sudo; si no, `prohibit-password` | `yes` (avisa) |

Además, si la cuenta que ejecuta la orden con sudo (`SUDO_USER`) no tiene clave, se mantienen las contraseñas aunque otra cuenta tenga clave. La salida explica la decisión. Cuando añadas claves, ejecuta `sudo aulasegura configurar` para desactivar las contraseñas.

Antes de recargar, la configuración se valida con `sshd -t`; si no es válida, se deja la anterior (o se borra el fichero nuevo) y se avisa: SSH nunca queda roto. Se recarga `ssh.service` si está activo; con activación por socket (`ssh.socket`, lo habitual en 24.04) sin conexiones, sshd lee la configuración nueva al arrancar con la siguiente conexión. Para no aplicar nada, `SSH_ENDURECER="no"` y `sudo aulasegura configurar` (quita el fichero).

**Orígenes.** Con `SSH_ORIGEN="10.0.0.0/24,2001:db8::/48"` ufw sólo admite SSH desde esas redes (`ufw limit from <origen> to any port <puerto> proto tcp`) y se quita la regla abierta. Con `SSH_ORIGEN` vacío, SSH queda abierto a cualquier origen con límite de conexiones; el resumen del instalador y `aulasegura comprobar` lo avisan. Al cambiarlo, `sudo aulasegura configurar` ajusta las reglas (si el cortafuegos está activo y no se instaló con `--sin-cortafuegos`). Antes de limitarlo, comprueba que incluye la IP desde la que te conectas: las conexiones abiertas se mantienen, pero las nuevas desde otra IP se rechazan.

## Nombre del servidor

Si el nombre (`FQDN`) no resuelve desde el propio servidor, `configurar` lo añade a `/etc/hosts` y lo avisa. Moodle lo necesita para sus comprobaciones internas de seguridad.

## IP del servidor

La IP debe ser siempre la misma: si cambia, el DNS (o la propia dirección, si el sitio usa una IP) deja de llevar al servidor. El instalador comprueba si la ha dado un servidor DHCP y lo avisa. No la cambia, porque un error en la red del servidor puede dejarlo sin conexión. Para fijarla, elige una:

- **Reserva en el router o servidor DHCP** (recomendada): asocia la IP actual a la MAC que muestra el instalador. No hay que tocar el servidor. El aviso seguirá apareciendo, porque desde el servidor no se puede saber si hay una reserva.
- **IP fija en el servidor** con netplan (`/etc/netplan/`). Usa `sudo netplan try`, que deshace el cambio si pierdes la conexión, y una IP fuera del rango que reparte el DHCP.

Después de instalar, `aulasegura-red.timer` comprueba la IP cada dos minutos. Qué ocurre si cambia, en [operacion.md](operacion.md#cambio-de-ip-del-servidor).

## Dónde queda cada cosa

| Ruta | Contenido |
|---|---|
| `/opt/aulasegura/moodle` | Código (sólo lectura para `www-data`) |
| `/opt/aulasegura/repo` | Copia de este repositorio (cursos, plantillas, pruebas) |
| `/var/lib/aulasegura/moodledata` | Ficheros subidos, cachés, idioma |
| `/etc/aulasegura/aulasegura.conf` | Configuración (se reaplica con `aulasegura configurar`) |
| `/etc/aulasegura/logo.*`, `acceso.*`, `favicon.*` | Imágenes de la apariencia (0640 root:www-data) |
| `/etc/aulasegura/politica-privacidad.html` o `.md` | Política de privacidad propia, si se aporta (0640 root:www-data) |
| `/etc/aulasegura/copias-firma.key`, `copias-firma.pub` | Clave Ed25519 que firma las copias (privada 0600 root) y su pública (0644). **Guarda la pública también fuera del servidor** |
| `/etc/ssh/sshd_config.d/00-aulasegura.conf` | Endurecimiento de SSH (se regenera con `aulasegura configurar`) |
| `/etc/aulasegura/secretos.conf` | Contraseñas de BD, SMTP y Entra ID (0640 root:www-data) |
| `/etc/aulasegura/sello.key` | Clave de sellado de certificados (0440 root:www-data). Sin ella no se pueden verificar los certificados: va en las copias cifradas |
| `/etc/aulasegura/tls/` | Certificado y clave HTTPS (y versiones anteriores al renovar) |
| `/var/log/aulasegura/` | Auditoría, operaciones, copias y registro detallado de la instalación (`instalacion.log`) y de las órdenes (`ordenes.log`). Propiedad de root; el servidor web no puede escribir aquí. Errores PHP en `php/` |
| `/var/backups/aulasegura/` | Copias diarias (por defecto; con `COPIAS=si`) |
| `/etc/aulasegura/versiones.conf` | Versiones de Moodle y de los plugins de Microsoft fijadas por el administrador (0600 root; sólo si se usa `aulasegura versiones fijar`) |
| `/var/lib/aulasegura/vuelta-atras/` | Instantáneas de vuelta atrás de `aulasegura actualizar` (0700 root; las dos últimas) |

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
3. Cada cuenta local registra su TOTP en el primer inicio de sesión, igual que la de seguridad. Si no lo hace en una hora, se suspende.

En producción deja `AUDIENCIA_AUTH="oidc"` para que sólo la plantilla sincronizada desde Entra ID reciba los cursos.
