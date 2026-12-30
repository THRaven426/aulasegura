# Operación

## Comando `aulasegura`

Todas las órdenes se ejecutan como root (`sudo aulasegura ...`) y quedan registradas en `/var/log/aulasegura/operaciones.log` y en la auditoría (syslog). La salida detallada de las tareas largas (descargas de idiomas, composer) va a `/var/log/aulasegura/ordenes.log`; si fallan, se muestran sus últimas líneas. Los colores se desactivan con `NO_COLOR=1`.

| Orden | Para qué |
|---|---|
| `estado` | Versión, usuarios, cursos, certificados, servicios, certificado HTTPS y última copia |
| `comprobar` | Revisión de controles de seguridad (ver [seguridad.md](seguridad.md)): configuración de Moodle, sello de todos los certificados, copias recientes, cifradas y firmadas, permisos de la clave de firma, permisos del código, certificado HTTPS, cortafuegos, SSH (fichero de endurecimiento, valores efectivos con `sshd -T` y origen limitado o aviso), auditd, fail2ban, tareas y antivirus. Incluye el informe de seguridad de Moodle y un apartado «Servidor» con recuento final. Devuelve código 1 si alguno falla, apto para monitorización |
| `registros [n]` | Últimas líneas de la auditoría |
| `configurar` | Reaplica `/etc/aulasegura/aulasegura.conf` tras editarlo: Moodle, nginx, PHP, rsyslog, logrotate, endurecimiento de SSH y reglas de ufw para SSH (`SSH_ORIGEN`). Completa los ficheros de versiones anteriores (`SESION_HORAS` → `SESION_MINUTOS`) |
| `entra` | Cambia los datos de Entra ID: inquilino, aplicación y método (certificado o secreto) |
| `entra-certificado [--dias N] [--importar CERT CLAVE]` | Prepara un certificado para que la aplicación se autentique ante Entra ID (ver [entra-id.md](entra-id.md)). La clave privada queda en `/etc/aulasegura/entra/` |
| `credenciales-borrar [--si]` | Sobrescribe y borra `/root/aulasegura-credenciales.txt` cuando ya has guardado las credenciales en vuestro gestor de contraseñas. Mientras exista, `comprobar` lo marca como fallo |
| `certificado` | Sustituye el certificado HTTPS con las mismas validaciones del instalador. Guarda el anterior y recarga nginx |
| `apariencia` | Vuelve a preguntar la apariencia (colores, modo claro/oscuro/auto, logotipo, imagen de acceso, icono, texto de acceso y pie) con los valores actuales por defecto, pide confirmación, la guarda y la aplica. Las imágenes se validan igual que en el instalador (PNG, JPG o WebP reales, máximo 5 MB) y se copian a `/etc/aulasegura`. También se puede hacer en la web: *Panel de formación > Apariencia* |
| `idioma es [ca ...]` | Instala o actualiza uno o varios paquetes de idioma (descarga verificada con la suma publicada por Moodle) y los añade a `IDIOMAS` |
| `gestor --anadir/--quitar/--listar` | Rol «Gestor de formación» |
| `clave-local` | Nueva contraseña aleatoria (32) para la cuenta local de seguridad |
| `mfa-restablecer USUARIO` | Borra el TOTP de una cuenta local para que lo registre de nuevo |
| `importar-curso RUTA` | Importa un paquete (`--validar`, `--modo=nueva_version`, `--modo=reemplazar`) |
| `exportar-plantilla DIR` | Copia la plantilla de curso y su documentación |
| `copia` | Copia de seguridad inmediata, cifrada y firmada. Con `COPIAS=no` sigue funcionando a mano (avisa de que las diarias están desactivadas) |
| `restaurar DIR [--si] [--clave-publica RUTA] [--sin-firma]` | Restaura una copia (antes hace otra del estado actual). Verifica la firma de la copia con la clave pública de este servidor o con la indicada en `--clave-publica` (copia de otro servidor); sin firma o con firma no válida no restaura salvo `--sin-firma`, que avisa. Sólo acepta copias cifradas; rechaza las que tengan ficheros de más, no superen la suma de comprobación o contengan enlaces o ficheros especiales; descifra en un directorio privado que borra al terminar; la base de datos se restaura con el usuario de la aplicación, no como superusuario. Antes de cambiar nada compara las versiones de la copia (`versiones.txt`) con el código instalado y no restaura una copia de versiones más nuevas (Moodle no puede volver atrás); si la copia es más antigua, pone al día la base de datos con `upgrade.php` y, si no puede, deja el sitio en mantenimiento |
| `copia-clave FICHERO.asc` | Cambia la clave pública GPG con la que se cifran las copias |
| `actualizar [--repo DIR] [--simular] [--si] [--sin-prueba]` | Actualiza Moodle, los plugins de Microsoft y de Aula Segura (incluido el tema) y, con `--repo`, Aula Segura. Antes hace una instantánea de vuelta atrás y, con `COPIAS=si`, una copia completa; después comprueba `upgrade.php`, la prueba de aceptación y HTTPS. **Si algo falla, vuelve atrás sola**. `--simular` sólo muestra el plan. Ver [Actualizaciones](#actualizaciones) |
| `actualizar --deshacer [--si]` | Vuelve a la última instantánea de vuelta atrás (código y base de datos), con confirmación |
| `versiones` | Versiones de Moodle y de los plugins de Microsoft: instalada, fijada por el administrador y la de esta versión de Aula Segura |
| `versiones disponibles` | Versiones publicadas más nuevas que la instalada (consulta los repositorios oficiales con `git ls-remote`) |
| `versiones fijar moodle\|o365 ETIQUETA [--si] [--otra-rama]` | Fija la versión que instalará `actualizar` en `/etc/aulasegura/versiones.conf` |
| `versiones restablecer [moodle\|o365] [--si]` | Vuelve a las versiones de esta versión de Aula Segura |
| `mantenimiento on/off` | Modo mantenimiento |
| `cron` | Ejecuta las tareas programadas ahora |
| `vigilar-ip` | Comprueba si ha cambiado la IP del servidor y avisa. La ejecuta un temporizador cada dos minutos (ver [Cambio de IP](#cambio-de-ip-del-servidor)) |
| `prueba` | Prueba de aceptación: crea dos usuarios temporales, simula aprobar, suspender, notificar, caducar, repetir y revocar, y los borra |

## Roles

| Rol | Quién | Puede |
|---|---|---|
| Administrador del sitio | Cuenta local de seguridad (y quien designéis) | Todo, incluida la configuración de Moodle |
| Gestor de formación | Personal de formación o seguridad (`aulasegura gestor --anadir`) | Panel, crear cursos con el asistente, importar y exportar paquetes, ver los cursos y previsualizar las evaluaciones, revocar certificados y reiniciar progreso. Es un rol con una lista cerrada de permisos: **no** puede editar actividades con las herramientas de Moodle, cambiar notas, leer mensajes de otras personas, cambiar la configuración, los roles o los datos de los usuarios, suplantar ni hacer copias con datos de usuarios |
| Usuario | Todo el personal sincronizado desde Entra ID | Hacer sus cursos, descargar sus certificados y notificar la finalización |

## Tareas habituales

Guía paso a paso del panel en el [manual de uso](manual/README.md).

**Ver quién tiene formación pendiente**: Panel > Usuarios > filtro de estado «Con formación pendiente» y, si hace falta, por departamento o curso. Exporta a Excel o CSV.

**Una persona solicita un acceso**: le pedís que pulse «Notificar finalización» en *Mi formación*. Recibiréis un correo con el certificado en PDF y un enlace de verificación. También podéis comprobar cualquier código en `https://<fqdn>/local/aulasegura/verificar.php`. Sin iniciar sesión, la página sólo muestra las iniciales del titular (minimización de datos); con sesión iniciada muestra el nombre completo.

**Una persona agota los intentos**: en la evaluación del curso, *Excepciones de usuario* para darle más intentos, o Panel > Usuarios > ficha > *Reiniciar progreso*.

**Un certificado se emitió por error o hubo fraude**: Panel > Certificados > *Revocar*, con motivo. Queda registrado y la verificación lo muestra como revocado.

**Recordar a quien tiene cursos pendientes**: Panel > Usuarios, marca a las personas y *Enviar recordatorio*, o en el curso, pestaña Personas, *Recordar a todos los pendientes*. Llega como notificación y correo, como mucho uno cada 24 horas por persona.

**Una persona sin Entra ID necesita un curso**: en el curso, pestaña Personas, *Matricular a una persona*; o marca *Cuentas manuales* en *A quién se publica*.

## Copias de seguridad

- `COPIAS=si` (por defecto): Aula Segura hace las copias como se describe aquí. `COPIAS=no`: la organización usa su propia herramienta (ver [Copias con una herramienta externa](#copias-con-una-herramienta-externa)).
- Diarias a las 02:40 (timer `aulasegura-copia.timer`) en `COPIAS_DIR` (por defecto `/var/backups/aulasegura`), con retención `COPIAS_DIAS`.
- Contenido: volcado de PostgreSQL, ficheros de `moodledata` (sin cachés) y configuración (`/etc/aulasegura`, que incluye la clave de sellado de certificados, y `config.php`), con `SHA256SUMS` y `versiones.txt` (versión de Moodle y de cada plugin en la base de datos, en claro y firmada con el resto).
- **Siempre cifradas** con la clave pública GPG de `COPIAS_GPG`. Se cifran al vuelo: nunca se escribe en disco una copia sin cifrar. Si no hay clave válida, la copia falla y `aulasegura comprobar` lo marca. La clave privada se guarda **fuera del servidor** (custodia del responsable de seguridad); sólo se importa temporalmente para restaurar.
- Cambiar la clave: `sudo aulasegura copia-clave /ruta/clave-publica.asc` (o la huella de una clave ya importada).
- **Firmadas**: cada copia firma su `SHA256SUMS` con una clave Ed25519 propia del servidor (`SHA256SUMS.sig`). La clave privada (`/etc/aulasegura/copias-firma.key`, 0600 root) se genera una vez y no sale del servidor salvo dentro de las copias cifradas; la pública (`/etc/aulasegura/copias-firma.pub`) **guárdala también fuera del servidor**, junto a la clave privada GPG, para poder verificar las copias en otro equipo. `COPIAS_REMOTO` envía el directorio completo, firma incluida.
- **Restaurar** verifica, en este orden, que sólo están los ficheros esperados, la firma con la clave pública, las sumas de `SHA256SUMS` y el contenido de los `.gpg` al descifrar:
  - en el mismo servidor: `sudo aulasegura restaurar /var/backups/aulasegura/AAAAMMDD-HHMMSS`;
  - en un servidor nuevo o distinto: `sudo aulasegura restaurar DIR --clave-publica /ruta/copias-firma.pub` con la pública del servidor que hizo la copia;
  - copias anteriores a la firma, o si se ha perdido la clave pública: `--sin-firma`. Úsalo sólo con copias de origen conocido: la restauración avisa y no puede asegurar que la copia no se haya sustituido.
- `aulasegura comprobar` sólo da por buena una copia reciente si su firma es válida.
- La restauración repone también la clave de sellado de la copia, para que los certificados sigan verificándose en un servidor nuevo.
- **Saca las copias del servidor** con `COPIAS_REMOTO` (ver [instalacion.md](instalacion.md#copias-fuera-del-servidor)) o con vuestro sistema de copias, y **prueba la restauración** periódicamente en un servidor de preproducción: `aulasegura restaurar DIR`.

### Copias con una herramienta externa

Con `COPIAS=no` (instalador o `aulasegura.conf` y `sudo aulasegura configurar`):

- `aulasegura-copia.timer` queda parado y desactivado; `COPIAS_REMOTO` se ignora con un aviso.
- `aulasegura comprobar` muestra las copias como aviso informativo («desactivadas: herramienta externa»), no como fallo.
- `aulasegura copia` sigue funcionando a mano si hay clave GPG (`COPIAS_GPG`).
- `actualizar` no hace copia previa: pide confirmar que hay una copia externa reciente (o `--si`) y sigue haciendo la instantánea de vuelta atrás, que **no sustituye a una copia** (no incluye `moodledata` y sólo se guardan las dos últimas).

La herramienta externa debe copiar, de forma coherente y con la frecuencia que necesitéis:

| Qué | Dónde | Cómo |
|---|---|---|
| Base de datos | PostgreSQL, base `aulasegura` (puerto `BD_PUERTO` de `aulasegura.conf`) | `sudo -u postgres pg_dump -p PUERTO -Fc aulasegura`, o copia del clúster con su herramienta |
| Ficheros de Moodle | `/var/lib/aulasegura/moodledata` | Se pueden excluir `cache`, `localcache`, `sessions`, `temp`, `trashdir` y `lock` |
| Configuración y secretos | `/etc/aulasegura` (incluye `secretos.conf`, `sello.key` de los certificados y, si se usa, la clave de Entra ID) y `/opt/aulasegura/moodle/config.php` | Contiene secretos: la copia debe ir cifrada y con acceso restringido |

El código (`/opt/aulasegura`) se puede volver a instalar con el instalador y no hace falta copiarlo. Prueba la restauración en preproducción.

## Actualizaciones

- **Sistema operativo**: actualizaciones de seguridad automáticas (`unattended-upgrades`).
- **Moodle y plugins de Microsoft**: cada versión de Aula Segura trae fijadas por commit las versiones con las que se ha probado (`AS_REF_MOODLE`/`AS_COMMIT_MOODLE` y `AS_REF_O365`/`AS_COMMIT_O365` en `sistema/comun.sh`). El administrador puede fijar otras sin esperar a una versión nueva de Aula Segura con `aulasegura versiones` (ver abajo). Se descargan siempre de los repositorios oficiales (`github.com/moodle/moodle` y `github.com/microsoft/o365-moodle`, no configurables) y, si el código recibido no es exactamente el commit fijado o `git fsck` encuentra objetos dañados, no se instala. Los paquetes de idioma se comprueban con las sumas que publica Moodle.
- **Aula Segura**: `sudo aulasegura actualizar --repo /ruta/al/repositorio/nuevo`. Las claves nuevas de `aulasegura.conf` toman su valor por defecto (`COPIAS=si`, por ejemplo) y se guardan en el fichero.
- Tras actualizar: `sudo aulasegura configurar` (aplica el endurecimiento de SSH y las reglas de `SSH_ORIGEN`, que `actualizar` no toca). `actualizar` ya comprueba la prueba de aceptación y HTTPS, y muestra `aulasegura comprobar` al final (informativo).

### Versiones de Moodle y de los plugins de Microsoft

```bash
sudo aulasegura versiones                       # instalada, fijada y la de Aula Segura
sudo aulasegura versiones disponibles           # publicadas más nuevas que la instalada
sudo aulasegura versiones fijar moodle v5.3.3   # resuelve la etiqueta a su commit y pide confirmación
sudo aulasegura versiones fijar o365 v20261214_m503
sudo aulasegura actualizar --simular            # qué cambiaría
sudo aulasegura actualizar                      # aplicarlo
sudo aulasegura versiones restablecer           # volver a las de Aula Segura
```

- `fijar` consulta la etiqueta en el repositorio oficial con `git ls-remote` (las anotadas se desreferencian), muestra etiqueta y commit y, tras confirmar (o `--si`), escribe `MOODLE_REF`/`MOODLE_COMMIT` u `O365_REF`/`O365_COMMIT` en `/etc/aulasegura/versiones.conf` (root, 0600). Etiquetas admitidas: Moodle `vX.Y.Z` o `MOODLE_XYZ_STABLE`; Microsoft `vAAAAMMDD_mXYZ` (`m503` = Moodle 5.3) o `MOODLE_XYZ_STABLE`. Una rama `MOODLE_XYZ_STABLE` se fija en el commit que tenga en ese momento.
- Variable vacía o fichero ausente: se usa la versión de Aula Segura. Una referencia sin commit se ignora con un aviso. Un valor con formato no válido, o un fichero que no sea de root o que otros puedan modificar, detiene `actualizar`.
- **Cambiar de rama mayor** (por ejemplo, de 5.3 a 5.4) exige `--otra-rama`: los plugins de Aula Segura sólo se han probado con la rama de la versión instalada de Aula Segura. Pruébalo antes en preproducción y fija Moodle y Microsoft de la misma rama (`versiones` y `actualizar --simular` avisan si no coinciden). Moodle no admite volver a una versión anterior: `fijar` lo rechaza.
- `versiones disponibles` marca las de una rama mayor posterior como «requiere --otra-rama» (sólo la última de cada rama).

### Cómo funciona `actualizar`

1. **Comprobaciones previas** (no cambian nada): espacio libre para la instantánea, HTTPS local y prueba de aceptación. Si la prueba de aceptación ya falla antes (por ejemplo, una instalación con `--sin-cursos`), `actualizar` se detiene; `--sin-prueba` la omite antes y después.
2. **Copia**: con `COPIAS=si`, copia completa, cifrada y firmada (`aulasegura copia`). Con `COPIAS=no`, confirmación de que hay copia externa reciente.
3. **Instantánea de vuelta atrás** en `/var/lib/aulasegura/vuelta-atras/AAAAMMDD-HHMMSS` (root, 0700): copia del código de Moodle completo (incluidos `config.php`, `vendor` y los plugins), del clon de los plugins de Microsoft y, con `--repo`, de `/opt/aulasegura/repo`; después, con el sitio ya en mantenimiento y las tareas programadas paradas, `pg_dump -Fc` de la base de datos y `estado.conf` con las versiones (incluida la de Moodle registrada en la base de datos). `moodledata` no se copia: la actualización no lo cambia. Se conservan las **dos últimas** instantáneas.
4. **Actualización**: Aula Segura (con `--repo`; la anterior queda en `/opt/aulasegura/repo.anterior`), descarga verificada de Moodle y Microsoft, plugins, composer, plantillas del sistema, `upgrade.php` y configuración.
5. **Comprobación**: `upgrade.php` sin errores, prueba de aceptación con «Fallos: 0» y `https://FQDN/login/index.php` con HTTP 200 desde el propio servidor (contra 127.0.0.1, con el almacén de certificados del sistema o, si el certificado no está en él, verificándolo contra el instalado). Al final muestra `aulasegura comprobar` como información; no lo usa como condición porque algunos controles dependen del entorno.
6. Si todo va bien, sale del mantenimiento y reanuda las tareas.

`sudo aulasegura actualizar --simular` muestra el plan (Aula Segura, Moodle y Microsoft: actual → destino; copia; instantánea y espacio; pasos) sin tocar nada ni activar el mantenimiento.

### Vuelta atrás

Si falla cualquier paso desde la instantánea (descarga, composer, `upgrade.php`, prueba de aceptación o HTTPS), `actualizar` vuelve atrás sola:

1. Bloquea la web (`climaintenance.html` en `moodledata`), activa el mantenimiento y para las tareas.
2. Restaura el código: copia la instantánea junto al destino y la intercambia, de modo que si la copia falla no se toca lo que hay; con `--repo`, también `/opt/aulasegura/repo` y las órdenes instaladas (`/usr/local/sbin/aulasegura`, `/opt/aulasegura/lib/comun.sh`).
3. Restaura la base de datos en una base nueva con `pg_restore` (propietario y permisos del volcado), la cambia de nombre por la actual y conserva la fallida como `aulasegura_fallida_FECHA` hasta comprobar la vuelta atrás. Así no quedan tablas creadas por la versión nueva.
4. Purga las cachés, reaplica plantillas y configuración, repite la prueba de aceptación y HTTPS y, sólo si todo va bien, sale del mantenimiento y borra la base fallida.

Si la vuelta atrás también falla, el sitio **queda en mantenimiento** con las tareas paradas, y la orden indica la instantánea, el registro y los pasos: reintentar con `sudo bash /var/lib/aulasegura/vuelta-atras/FECHA/orden/aulasegura actualizar --deshacer` (copia de la orden que se estaba usando), restaurar la copia previa con `aulasegura restaurar` y, cuando funcione, `rm -f /var/lib/aulasegura/moodledata/climaintenance.html`, `aulasegura mantenimiento off` y arrancar `aulasegura-cron.timer`.

`sudo aulasegura actualizar --deshacer` aplica a mano la última instantánea (por ejemplo, si se detecta un problema días después). Muestra su fecha y versiones y pide confirmación: **se pierde lo hecho en la plataforma desde esa fecha** (la base de datos vuelve a la de la instantánea). Con `COPIAS=si` hace antes una copia del estado actual.

Cada paso queda en `operaciones.log` (y en la auditoría por syslog) y la salida detallada, en `ordenes.log`.

## Actualizar desde la 1.1.0

La 1.1.1 no cambia Moodle (sigue en la 5.3.2) y se actualiza con la orden `actualizar` de la 1.1.0, con instantánea y vuelta atrás automática. En cada servidor, **antes en preproducción**:

```bash
# 1. Descargar la versión nueva
sudo git clone --branch v1.1.1 --depth 1 https://github.com/THRaven426/aulasegura.git /root/aulasegura-1.1.1

# 2. Revisar el plan sin cambiar nada y actualizar
sudo aulasegura actualizar --repo /root/aulasegura-1.1.1 --simular
sudo aulasegura actualizar --repo /root/aulasegura-1.1.1

# 3. Reaplicar la configuración y comprobar
sudo aulasegura configurar
sudo aulasegura comprobar
```

`actualizar` instala también el comando `aulasegura` nuevo, rellena la sección General de los cursos ya importados que la tengan vacía y desactiva *Mostrar calificaciones* en la portada. `configurar` añade la regla de ufw para la interfaz local (`ufw allow in on lo`). La nueva política de contraseñas (mínimo de 8 caracteres) sólo se aplica a las contraseñas que se pongan a partir de ahora.

## Actualizar desde la 1.0.1

La 1.1.0 cambia Moodle a la 5.3.2 y trae una orden `actualizar` nueva, con instantánea y vuelta atrás automática. El comando `aulasegura` de la 1.0.1 no la tiene, así que primero se instala el nuevo. Una sola vez, en cada servidor con la 1.0.1, y **antes en preproducción**:

```bash
# 1. Descargar la versión nueva
sudo git clone --branch v1.1.0 --depth 1 https://github.com/THRaven426/aulasegura.git /root/aulasegura-1.1.0

# 2. Instalar el comando nuevo y sus funciones comunes
sudo install -m 0750 /root/aulasegura-1.1.0/sistema/aulasegura /usr/local/sbin/aulasegura
sudo install -m 0644 /root/aulasegura-1.1.0/sistema/comun.sh /opt/aulasegura/lib/comun.sh

# 3. Revisar el plan sin cambiar nada y actualizar
sudo aulasegura actualizar --repo /root/aulasegura-1.1.0 --simular
sudo aulasegura actualizar --repo /root/aulasegura-1.1.0

# 4. Completar la configuración nueva, reaplicarla y comprobar
sudo aulasegura configurar
sudo aulasegura comprobar
sudo aulasegura prueba
```

`actualizar` hace la copia previa cifrada, comprueba que el sitio responde y pasa la prueba de aceptación antes de tocar nada. Si algo falla después, vuelve solo al estado anterior. `configurar` completa `aulasegura.conf`: traduce `SESION_HORAS` a `SESION_MINUTOS` (con un máximo de 4 horas) y añade `SESIONES_SIMULTANEAS`, `SSH_ENDURECER` y `COPIAS` con sus valores por defecto. Los puertos web siguen en 443 y 80 mientras no se indique otra cosa (`PUERTO_HTTPS`, `PUERTO_HTTP`). Revisa `SSH_ORIGEN` antes de `configurar`: con `SSH_ENDURECER="si"` se endurece sshd, pero las contraseñas solo se desactivan si hay una cuenta de administración con clave SSH (ver [instalacion.md](instalacion.md#ssh)).

## Actualizar desde la 1.0.0

El comando `aulasegura` de la 1.0.0 no sabe preparar la clave de sellado de certificados ni descargar Moodle
por commit fijado, así que la primera actualización se hace con el comando nuevo. Una sola vez, en cada
servidor con la 1.0.0:

```bash
# 1. Descargar la versión nueva (o descomprimir el .tar.gz de la release)
sudo git clone --branch v1.0.1 --depth 1 https://github.com/THRaven426/aulasegura.git /root/aulasegura-1.0.1

# 2. Instalar el comando nuevo y sus funciones comunes
sudo install -m 0750 /root/aulasegura-1.0.1/sistema/aulasegura /usr/local/sbin/aulasegura
sudo install -m 0644 /root/aulasegura-1.0.1/sistema/comun.sh /opt/aulasegura/lib/comun.sh

# 3. Clave pública GPG de las copias (ahora obligatoria; sáltalo si ya tenías COPIAS_GPG)
sudo aulasegura copia-clave /ruta/clave-publica.asc

# 4. Actualizar (copia previa cifrada, Moodle y plugins en sus commits fijados, migración de certificados)
sudo aulasegura actualizar --repo /root/aulasegura-1.0.1

# 5. Reaplicar la configuración y comprobar
sudo aulasegura configurar
sudo aulasegura comprobar
sudo aulasegura prueba
```

No ejecutes `aulasegura actualizar` con el comando de la 1.0.0: se detendría en la migración de certificados
por falta de la clave de sellado. Si ya ha pasado, haz los pasos 2, 3 y 4: la migración se puede repetir.
La clave de sellado queda en `/etc/aulasegura/sello.key` y entra en las copias; los certificados emitidos
con la 1.0.0 que tenían un sello válido se vuelven a sellar con ella.


## Registros

| Registro | Contenido |
|---|---|
| `/var/log/aulasegura/auditoria.log` | Una línea JSON por evento: inicios de sesión (correctos y fallidos), MFA, cambios de configuración, altas y cambios de usuarios, roles, cursos, certificados emitidos/revocados/descargados, notificaciones, consultas al panel |
| `/var/log/aulasegura/operaciones.log` | Órdenes `aulasegura` ejecutadas y por quién. Este registro, `copias.log`, `ordenes.log` e `instalacion.log` tienen permisos 0640 root:adm |
| `/var/log/nginx/aulasegura/*.log` | Accesos y errores web |
| `/var/log/aulasegura/php/` | Errores de PHP |
| Registros de Moodle | *Administración > Informes > Registros*, retención configurable (730 días por defecto) |
| auditd | Cambios en `/etc/aulasegura` y `config.php` (`ausearch -k aulasegura_config`), en el código (`aulasegura_codigo`), nginx y PHP (`aulasegura_web`), systemd, sudoers, cuentas y SSH; órdenes ejecutadas por el servidor web (`aulasegura_exec_web`); además hora, red, sesiones, cambios de permisos, accesos denegados, montajes, borrados, módulos del kernel, órdenes privilegiadas y suplantación (`aulasegura_hora`, `_red`, `_sesion`, `_perm_mod`, `_acceso`, `_montajes`, `_borrado`, `_modulos`, `_privilegiados`, `_suplantacion`). Las reglas son inmutables (`-e 2`): para cambiarlas hay que reiniciar. Si el disco se llena, auditd conserva los registros y avisa (`keep_logs`, `space_left_action=email`) |
| fail2ban | Jaulas `aulasegura-acceso` (fallos de inicio de sesión) y `nginx-limit-req`, además de SSH. Añade las IP de proxy o NAT corporativo a `ignoreip` en `/etc/fail2ban/jail.d/aulasegura.local` para no bloquear a toda la oficina |
| PostgreSQL | Registra conexiones y desconexiones |

Para enviarlo todo a un SIEM: pon `SYSLOG_REMOTO="siem.empresa.local:514"` en `/etc/aulasegura/aulasegura.conf` y ejecuta `sudo aulasegura configurar`. El reenvío usa TCP con cola en disco (máximo 1 GB). Para cifrarlo con TLS, añade `SYSLOG_CA="/ruta/ca-siem.pem"` con la CA que firma el certificado del SIEM: rsyslog verificará el nombre del servidor. No edites `30-aulasegura.conf`: se regenera con cada `configurar`.

## Servidor web y PHP

- nginx limita el tamaño de las peticiones a 8 MB salvo en los puntos de subida de ficheros de Moodle (`repository_ajax.php` y `course/dndupload.php`), que admiten `SUBIDA_MB`. Los límites de peticiones se aplican sólo a los envíos (POST) de inicio de sesión y de verificación. Envía una cabecera CSP (`frame-ancestors 'self'; object-src 'none'; base-uri 'self'`) y deniega los `.php` internos (`classes`, `lang`, `db`, `tests`, `amd`, `lib/phpunit`).
- PHP-FPM funciona con `open_basedir` (código, `moodledata`, `/etc/aulasegura` y temporales), sin funciones de ejecución de procesos y con `allow_url_fopen` desactivado. Lo que necesita ejecutar programas (por ejemplo Ghostscript) sólo funciona en las tareas programadas, que van por línea de órdenes.

- La compresión gzip está desactivada en las respuestas de la aplicación (evita ataques de tipo BREACH contra páginas con datos de la sesión) y sólo se usa en recursos sin datos de usuario: CSS, JavaScript, SVG y fuentes estáticos, y los PHP de Moodle que los sirven (`theme/styles.php`, `theme/yui_combo.php`, `theme/font.php`, `theme/image.php`, `lib/javascript.php` y `lib/requirejs.php`, incluida su caché en `localcache`).

## Sesiones

- La sesión se cierra tras `SESION_MINUTOS` de inactividad: 30 min, 1 h (por defecto), 2 h, 3 h o 4 h. El administrador lo cambia en *Administración del sitio > Plugins > Aula Segura > Ajustes* o en `aulasegura.conf` (después, `sudo aulasegura configurar`).
- Cada usuario puede tener `SESIONES_SIMULTANEAS` sesiones abiertas a la vez (1, 2 o 3; por defecto 2). Se ajusta en el mismo sitio.
- Cada persona ve en **Mis dispositivos** sus accesos de los últimos 90 días y sus sesiones abiertas, y puede cerrar las que no reconozca.
- En el primer acceso se muestra el aviso de privacidad, que hay que aceptar para continuar. Incluye el contacto del DPO (`DPO_EMAIL`, o el correo de soporte si está vacío) y la política propia si se aportó (`POLITICA_PRIVACIDAD`).

## SSH

- `/etc/ssh/sshd_config.d/00-aulasegura.conf` lo genera `aulasegura configurar`; no lo edites a mano. Qué contiene y cómo decide si se admiten contraseñas o el acceso de root: [instalacion.md](instalacion.md#ssh).
- Para desactivar las contraseñas cuando ya tengas clave: `ssh-copy-id usuario@servidor`, comprueba que entras con la clave en otra sesión y ejecuta `sudo aulasegura configurar`.
- Para limitar SSH a la red de administración: `SSH_ORIGEN="10.0.0.0/24"` en `aulasegura.conf` y `sudo aulasegura configurar`. Mantén abierta la sesión actual hasta comprobar que puedes entrar desde una nueva.
- Si una configuración no supera `sshd -t`, no se aplica y se conserva la anterior.

## Certificado HTTPS

`aulasegura estado` muestra su caducidad. Para renovarlo: `sudo aulasegura certificado`, con el PEM o PFX nuevo. Si nginx rechazara el nuevo, el anterior queda en `/etc/aulasegura/tls/*.pem.<fecha>`.

## Cuentas locales sin segundo factor

Una cuenta local tiene **24 horas desde su primer acceso** para registrar el TOTP. Mientras tanto ve un aviso fijo con el tiempo que queda y no puede usar el resto de la plataforma. Si no lo registra, una tarea que se ejecuta cada cinco minutos la suspende, cierra sus sesiones y lo deja en la auditoría.

- **Reactivarla**: *Administración del sitio > Usuarios > Examinar lista de usuarios*, icono del ojo. El plazo empieza de nuevo en su siguiente acceso.
- `aulasegura mfa-restablecer` también da un plazo nuevo.
- No se suspenden las cuentas de Entra ID, las que nunca han entrado, las que tienen una llave de seguridad ni los administradores del sitio.

## Cambio de IP del servidor

`aulasegura-red.timer` ejecuta `aulasegura vigilar-ip` cada dos minutos y compara la IP con la que tenía el servidor al instalar o en el último `configurar`. Si el sitio usa una IP como dirección, vigila esa IP. Si ya no la tiene:

1. Lo registra en `operaciones.log` y en la auditoría (y en el syslog remoto, si lo hay).
2. Muestra un mensaje al iniciar sesión en el servidor, por consola o SSH.
3. Si el cambio sigue en la comprobación siguiente, avisa a los administradores del sitio por notificación y correo (necesita SMTP), como mucho una vez por hora. Si el correo falla no se reintenta; la notificación queda en la plataforma.
4. `aulasegura comprobar` y `aulasegura estado` lo marcan como fallo.

Cómo resolverlo:

- **El sitio usa un nombre DNS**: cambia el registro DNS a la IP nueva y ejecuta `sudo aulasegura configurar` para darla por buena.
- **El sitio usa una IP**: recupera la anterior (reserva DHCP o IP fija). Para usar la nueva, ponla en `FQDN` en `/etc/aulasegura/aulasegura.conf` y ejecuta `sudo aulasegura configurar` y `sudo aulasegura certificado`. Cambia también la URI de redirección en Entra ID si lo usas.

Si el servidor recupera su IP, el aviso se retira solo. No se vigila una IP que nunca ha sido del equipo (NAT) ni `localhost`.

## Incidencias frecuentes

| Síntoma | Causa probable | Solución |
|---|---|---|
| «No se pudo enviar el correo» al notificar | SMTP | Revisa `SMTP_*` y `aulasegura configurar`; *Administración > Servidor > Correo saliente* tiene prueba de envío |
| Usuarios no aparecen | Sincronización con Entra ID | Paso 3 de [entra-id.md](entra-id.md); tarea «Sync users with Microsoft Entra ID» |
| No se matriculan en los cursos | Audiencia | Revisa *A quién se publica* del curso (departamentos y tipos de cuenta) y que el departamento de Entra ID coincida (no distingue mayúsculas). Panel > Usuarios > estado «No reciben cursos» lista las cuentas afectadas |
| Subida de vídeo falla | Tamaño | Sube `SUBIDA_MB` en la configuración y `aulasegura configurar`, o publícalo en Stream y enlázalo |
| La cuenta local no puede entrar | Redirección a Microsoft | Usa `/login/index.php?noredirect=1` |
| `restaurar` dice que la copia es de versiones más nuevas | La copia se hizo con otras versiones de Moodle o de los plugins de Microsoft (p. ej. antes de un `actualizar --deshacer`) | Instala esas versiones con `aulasegura versiones fijar` y `aulasegura actualizar`, y vuelve a restaurar |
| `restaurar` dice que la firma no es válida | Copia de otro servidor o manipulada | Con la pública del servidor de origen: `--clave-publica RUTA`. Si la copia es anterior a la firma: `--sin-firma` |
| `actualizar` se detiene en las comprobaciones previas | Prueba de aceptación que ya fallaba, sitio que no responde o falta de espacio | Corrige la causa (no se ha cambiado nada) o usa `--sin-prueba` si la instalación no tiene los cursos incluidos |
| El sitio sigue en mantenimiento tras una actualización fallida | Falló también la vuelta atrás | Sigue las instrucciones que mostró la orden ([Vuelta atrás](#vuelta-atrás)) |
| El sitio deja de abrirse tras reiniciar el servidor o el router | IP por DHCP | [Cambio de IP del servidor](#cambio-de-ip-del-servidor) |
| No puedo entrar por SSH desde una IP nueva | `SSH_ORIGEN` | Desde la consola del servidor, añade la red a `SSH_ORIGEN` y `sudo aulasegura configurar` |
