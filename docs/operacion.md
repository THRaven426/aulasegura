# Operación

## Comando `aulasegura`

Todas las órdenes se ejecutan como root (`sudo aulasegura ...`) y quedan registradas en `/var/log/aulasegura/operaciones.log` y en la auditoría (syslog). La salida detallada de las tareas largas (descargas de idiomas, composer) va a `/var/log/aulasegura/ordenes.log`; si fallan, se muestran sus últimas líneas. Los colores se desactivan con `NO_COLOR=1`.

| Orden | Para qué |
|---|---|
| `estado` | Versión, usuarios, cursos, certificados, servicios, certificado HTTPS y última copia |
| `comprobar` | Revisión de controles ENS (ver [ENS-ALTA.md](ENS-ALTA.md)): configuración de Moodle, sello de todos los certificados, copias recientes y cifradas, permisos del código, certificado HTTPS, cortafuegos, auditd, fail2ban, tareas y antivirus. Devuelve código 1 si alguno falla, apto para monitorización |
| `registros [n]` | Últimas líneas de la auditoría |
| `configurar` | Reaplica `/etc/aulasegura/aulasegura.conf` tras editarlo: Moodle, nginx, PHP, rsyslog y logrotate |
| `entra` | Cambia los datos de Entra ID (p. ej. secreto renovado) |
| `certificado` | Sustituye el certificado HTTPS con las mismas validaciones del instalador. Guarda el anterior y recarga nginx |
| `apariencia` | Vuelve a preguntar la apariencia (colores, modo claro/oscuro/auto, logotipo, imagen de acceso, icono, texto de acceso y pie) con los valores actuales por defecto, pide confirmación, la guarda y la aplica. Las imágenes se validan igual que en el instalador (PNG, JPG o WebP reales, máximo 5 MB) y se copian a `/etc/aulasegura`. También se puede hacer en la web: *Panel de formación > Apariencia* |
| `idioma es [ca ...]` | Instala o actualiza uno o varios paquetes de idioma (descarga verificada con la suma publicada por Moodle) y los añade a `IDIOMAS` |
| `gestor --anadir/--quitar/--listar` | Rol «Gestor de formación» |
| `clave-local` | Nueva contraseña aleatoria (32) para la cuenta local de seguridad |
| `mfa-restablecer USUARIO` | Borra el TOTP de una cuenta local para que lo registre de nuevo |
| `importar-curso RUTA` | Importa un paquete (`--validar`, `--modo=nueva_version`, `--modo=reemplazar`) |
| `exportar-plantilla DIR` | Copia la plantilla de curso y su documentación |
| `copia` | Copia de seguridad inmediata |
| `restaurar DIR` | Restaura una copia (antes hace otra del estado actual). Rechaza copias que no superen la suma de comprobación o que contengan enlaces o ficheros especiales; la base de datos se restaura con el usuario de la aplicación, no como superusuario |
| `copia-clave FICHERO.asc` | Cambia la clave pública GPG con la que se cifran las copias |
| `actualizar [--repo DIR]` | Copia previa, mantenimiento, actualización de Moodle, plugins (incluido el tema `theme_aulasegura`) y Aula Segura, y salida de mantenimiento. Si falla, sale del modo mantenimiento y reactiva el cron |
| `mantenimiento on/off` | Modo mantenimiento |
| `cron` | Ejecuta las tareas programadas ahora |
| `prueba` | Prueba de aceptación: crea dos usuarios temporales, simula aprobar, suspender, notificar, caducar, repetir y revocar, y los borra |

## Roles

| Rol | Quién | Puede |
|---|---|---|
| Administrador del sitio | Cuenta local de seguridad (y quien designéis) | Todo, incluida la configuración de Moodle |
| Gestor de formación | Personal de formación o seguridad (`aulasegura gestor --anadir`) | Panel, preparar e importar cursos, revocar, reiniciar progreso. **No** puede cambiar la configuración del sitio, los roles, las cohortes ni los datos de los usuarios, suplantar, borrar cursos ni restaurar copias de Moodle |
| Usuario | Todo el personal sincronizado desde Entra ID | Hacer sus cursos, descargar sus certificados y notificar la finalización |

## Tareas habituales

**Ver quién tiene formación pendiente**: Panel > Usuarios > filtro «Con formación pendiente» y, si hace falta, por departamento. Exporta a Excel o CSV.

**Una persona solicita un acceso**: le pedís que pulse «Notificar finalización» en *Mi formación*. Recibiréis un correo con el certificado en PDF y un enlace de verificación. También podéis comprobar cualquier código en `https://<fqdn>/local/aulasegura/verificar.php`. Sin iniciar sesión, la página sólo muestra las iniciales del titular (minimización de datos); con sesión iniciada muestra el nombre completo.

**Una persona agota los intentos**: en la evaluación del curso, *Excepciones de usuario* para darle más intentos, o Panel > Usuarios > ficha > *Reiniciar progreso*.

**Un certificado se emitió por error o hubo fraude**: Panel > Certificados > *Revocar*, con motivo. Queda registrado y la verificación lo muestra como revocado.

**Recordar a quien tiene cursos pendientes**: exporta la lista filtrada y envía un recordatorio por vuestros canales.

## Copias de seguridad

- Diarias a las 02:40 (timer `aulasegura-copia.timer`) en `COPIAS_DIR` (por defecto `/var/backups/aulasegura`), con retención `COPIAS_DIAS`.
- Contenido: volcado de PostgreSQL, ficheros de `moodledata` (sin cachés) y configuración (`/etc/aulasegura`, que incluye la clave de sellado de certificados, y `config.php`), con `SHA256SUMS`.
- **Siempre cifradas** con la clave pública GPG de `COPIAS_GPG`. Se cifran al vuelo: nunca se escribe en disco una copia sin cifrar. Si no hay clave válida, la copia falla y `aulasegura comprobar` lo marca. La clave privada se guarda **fuera del servidor** (custodia del responsable de seguridad); sólo se importa temporalmente para restaurar.
- Cambiar la clave: `sudo aulasegura copia-clave /ruta/clave-publica.asc` (o la huella de una clave ya importada).
- La restauración repone también la clave de sellado de la copia, para que los certificados sigan verificándose en un servidor nuevo.
- **Saca las copias del servidor** (montaje de red, sistema de copias corporativo) y **prueba la restauración** periódicamente en un servidor de preproducción: `aulasegura restaurar DIR`.

## Actualizaciones

- **Sistema operativo**: actualizaciones de seguridad automáticas (`unattended-upgrades`).
- **Moodle y plugins**: las versiones están fijadas por commit en `sistema/comun.sh` (`AS_COMMIT_MOODLE`, `AS_COMMIT_O365`) y se comprueban al descargar: si el código recibido no es exactamente ese commit, no se instala. Para pasar a una versión nueva de Moodle 5.3 LTS (correcciones de seguridad hasta octubre de 2029) se actualizan esos valores en el repositorio, se prueba en preproducción y se aplica con `sudo aulasegura actualizar --repo ...`. Los paquetes de idioma se comprueban con las sumas que publica Moodle.
- **Aula Segura**: `sudo aulasegura actualizar --repo /ruta/al/repositorio/nuevo`. Las claves nuevas de `aulasegura.conf` (apariencia e idiomas) toman su valor por defecto mientras no se fijen con `aulasegura apariencia`, `aulasegura idioma` o desde la web.
- Tras actualizar: `sudo aulasegura comprobar` y `sudo aulasegura prueba`.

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
| `/var/log/aulasegura/operaciones.log` | Órdenes `aulasegura` ejecutadas y por quién |
| `/var/log/nginx/aulasegura/*.log` | Accesos y errores web |
| `/var/log/aulasegura/php/` | Errores de PHP |
| Registros de Moodle | *Administración > Informes > Registros*, retención configurable (730 días por defecto) |
| auditd | Cambios en `/etc/aulasegura` y `config.php` (`ausearch -k aulasegura_config`), en el código (`aulasegura_codigo`), nginx y PHP (`aulasegura_web`), systemd, sudoers, cuentas y SSH; órdenes ejecutadas por el servidor web (`aulasegura_exec_web`) |

Para enviarlo todo a un SIEM: pon `SYSLOG_REMOTO="siem.empresa.local:514"` en `/etc/aulasegura/aulasegura.conf` y ejecuta `sudo aulasegura configurar`. El reenvío usa TCP con cola en disco (máximo 1 GB). Para cifrarlo con TLS, añade `SYSLOG_CA="/ruta/ca-siem.pem"` con la CA que firma el certificado del SIEM: rsyslog verificará el nombre del servidor. No edites `30-aulasegura.conf`: se regenera con cada `configurar`.

## Certificado HTTPS

`aulasegura estado` muestra su caducidad. Para renovarlo: `sudo aulasegura certificado`, con el PEM o PFX nuevo. Si nginx rechazara el nuevo, el anterior queda en `/etc/aulasegura/tls/*.pem.<fecha>`.

## Incidencias frecuentes

| Síntoma | Causa probable | Solución |
|---|---|---|
| «No se pudo enviar el correo» al notificar | SMTP | Revisa `SMTP_*` y `aulasegura configurar`; *Administración > Servidor > Correo saliente* tiene prueba de envío |
| Usuarios no aparecen | Sincronización con Entra ID | Paso 3 de [entra-id.md](entra-id.md); tarea «Sync users with Microsoft Entra ID» |
| No se matriculan en los cursos | Audiencia | Revisa la audiencia del curso y que el departamento de Entra ID coincida (no distingue mayúsculas) |
| Subida de vídeo falla | Tamaño | Sube `SUBIDA_MB` en la configuración y `aulasegura configurar`, o publícalo en Stream y enlázalo |
| La cuenta local no puede entrar | Redirección a Microsoft | Usa `/login/index.php?noredirect=1` |
