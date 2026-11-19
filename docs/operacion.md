# Operación

## Comando `aulasegura`

Todas las órdenes se ejecutan como root (`sudo aulasegura ...`) y quedan registradas en `/var/log/aulasegura/operaciones.log` y en la auditoría (syslog).

| Orden | Para qué |
|---|---|
| `estado` | Versión, usuarios, cursos, certificados, servicios, certificado HTTPS y última copia |
| `comprobar` | Revisión de controles ENS (ver [ENS-ALTA.md](ENS-ALTA.md)). Devuelve código 1 si alguno falla, apto para monitorización |
| `registros [n]` | Últimas líneas de la auditoría |
| `configurar` | Reaplica `/etc/aulasegura/aulasegura.conf` tras editarlo: Moodle, nginx, PHP, rsyslog y logrotate |
| `entra` | Cambia los datos de Entra ID (p. ej. secreto renovado) |
| `certificado` | Sustituye el certificado HTTPS con las mismas validaciones del instalador. Guarda el anterior y recarga nginx |
| `idioma es` | Instala o actualiza un paquete de idioma |
| `gestor --anadir/--quitar/--listar` | Rol «Gestor de formación» |
| `clave-local` | Nueva contraseña aleatoria (32) para la cuenta local de seguridad |
| `mfa-restablecer USUARIO` | Borra el TOTP de una cuenta local para que lo registre de nuevo |
| `importar-curso RUTA` | Importa un paquete (`--validar`, `--modo=nueva_version`, `--modo=reemplazar`) |
| `exportar-plantilla DIR` | Copia la plantilla de curso y su documentación |
| `copia` | Copia de seguridad inmediata |
| `restaurar DIR` | Restaura una copia (antes hace otra del estado actual) |
| `actualizar [--repo DIR]` | Copia previa, mantenimiento, actualización de Moodle, plugins y Aula Segura, y salida de mantenimiento |
| `mantenimiento on/off` | Modo mantenimiento |
| `cron` | Ejecuta las tareas programadas ahora |
| `prueba` | Prueba de aceptación: crea dos usuarios temporales, simula aprobar, suspender, notificar, caducar, repetir y revocar, y los borra |

## Roles

| Rol | Quién | Puede |
|---|---|---|
| Administrador del sitio | Cuenta local de seguridad (y quien designéis) | Todo, incluida la configuración de Moodle |
| Gestor de formación | Personal de formación o seguridad (`aulasegura gestor --anadir`) | Panel, cursos, importar, revocar, reiniciar progreso. **No** puede cambiar la configuración del sitio, los roles ni suplantar usuarios |
| Usuario | Todo el personal sincronizado desde Entra ID | Hacer sus cursos, descargar sus certificados y notificar la finalización |

## Tareas habituales

**Ver quién tiene formación pendiente**: Panel > Usuarios > filtro «Con formación pendiente» y, si hace falta, por departamento. Exporta a Excel o CSV.

**Una persona solicita un acceso**: le pedís que pulse «Notificar finalización» en *Mi formación*. Recibiréis un correo con el certificado en PDF y un enlace de verificación. También podéis comprobar cualquier código en `https://<fqdn>/local/aulasegura/verificar.php`.

**Una persona agota los intentos**: en la evaluación del curso, *Excepciones de usuario* para darle más intentos, o Panel > Usuarios > ficha > *Reiniciar progreso*.

**Un certificado se emitió por error o hubo fraude**: Panel > Certificados > *Revocar*, con motivo. Queda registrado y la verificación lo muestra como revocado.

**Recordar a quien tiene cursos pendientes**: exporta la lista filtrada y envía un recordatorio por vuestros canales.

## Copias de seguridad

- Diarias a las 02:40 (timer `aulasegura-copia.timer`) en `COPIAS_DIR` (por defecto `/var/backups/aulasegura`), con retención `COPIAS_DIAS`.
- Contenido: volcado de PostgreSQL, ficheros de `moodledata` (sin cachés) y configuración (`/etc/aulasegura` y `config.php`), con `SHA256SUMS`.
- Si se indica `COPIAS_GPG`, cada fichero se cifra con esa clave pública y se borra el original.
- **Saca las copias del servidor** (montaje de red, sistema de copias corporativo) y **prueba la restauración** periódicamente en un servidor de preproducción: `aulasegura restaurar DIR`.

## Actualizaciones

- **Sistema operativo**: actualizaciones de seguridad automáticas (`unattended-upgrades`).
- **Moodle y plugins**: `sudo aulasegura actualizar`. Sigue la rama LTS `MOODLE_503_STABLE`, que recibe correcciones de seguridad hasta octubre de 2029. Moodle publica avisos de seguridad; la plataforma notifica en *Administración del sitio > Notificaciones* cuando hay versión nueva.
- **Aula Segura**: `sudo aulasegura actualizar --repo /ruta/al/repositorio/nuevo`.
- Tras actualizar: `sudo aulasegura comprobar` y `sudo aulasegura prueba`.

## Registros

| Registro | Contenido |
|---|---|
| `/var/log/aulasegura/auditoria.log` | Una línea JSON por evento: inicios de sesión (correctos y fallidos), MFA, cambios de configuración, altas y cambios de usuarios, roles, cursos, certificados emitidos/revocados/descargados, notificaciones, consultas al panel |
| `/var/log/aulasegura/operaciones.log` | Órdenes `aulasegura` ejecutadas y por quién |
| `/var/log/nginx/aulasegura-*.log` | Accesos y errores web |
| Registros de Moodle | *Administración > Informes > Registros*, retención configurable (730 días por defecto) |
| auditd | Cambios en `/etc/aulasegura`, `config.php`, código del plugin, nginx y PHP (`ausearch -k aulasegura_config`) |

Para enviarlo todo a un SIEM: pon `SYSLOG_REMOTO="siem.empresa.local:514"` en `/etc/aulasegura/aulasegura.conf` y ejecuta `sudo aulasegura configurar`. El reenvío usa TCP con cola en disco; si vuestro SIEM exige TLS, define el reenvío con `gtls` en un fichero propio de `/etc/rsyslog.d/` (el `30-aulasegura.conf` se regenera con cada `configurar`).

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
