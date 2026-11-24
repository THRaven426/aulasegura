# Registro de cambios

## 1.0.1 — 2026-11-24 — Revisión de seguridad

Versión de correcciones: tres rondas de revisión de seguridad y funcionamiento. No cambia el uso de la
plataforma, pero sí cómo se actualiza un servidor con la 1.0.0.

> [!IMPORTANT]
> **Las copias se cifran siempre** y **la primera actualización se hace con el comando nuevo**. En un
> servidor con la 1.0.0 sigue los pasos de [Actualizar desde la 1.0.0](docs/operacion.md#actualizar-desde-la-100):
> instalar el comando nuevo, `aulasegura copia-clave`, `aulasegura actualizar --repo` y
> `aulasegura configurar`.

### Certificados

- **Corregido:** sello HMAC v2 sobre todos los campos (estado, revocación, persona y curso). La clave de
  sellado sale de la base de datos y pasa a `/etc/aulasegura/sello.key` (0440 root:www-data); si falta, la
  plataforma se detiene en lugar de generar otra. Los certificados existentes se migran al actualizar.
- **Corregido:** no se reemite un certificado caducado o revocado sin repetir el curso, ni se emite sin
  calificación completa; la emisión usa un cerrojo.
- Se comprueba el sello antes de descargar o notificar un certificado; marca de agua para cualquier estado
  no válido; la verificación pública solo muestra las iniciales.

### Permisos e importador

- **Corregido:** el rol Gestor queda en el mínimo: sin configuración, roles, cohortes, datos de usuarios,
  suplantación, borrado de cursos ni restauración. Riesgos `RISK_DATALOSS` y `RISK_PERSONAL` en las
  capacidades.
- **Corregido (XSS):** se escapan nombres y títulos en las páginas de administración; el HTML importado
  de `curso.md` se sanea, sin SVG, con lista de extensiones permitidas, límites de tamaño e iframes solo de
  SharePoint o Stream con sandbox. Una versión nueva de un curso no borra la anterior si falla.
- Exportaciones CSV y Excel a prueba de fórmulas; las consultas y exportaciones del panel quedan auditadas.
- Privacidad: preferencias exportadas y notificaciones incluidas.

### Sistema

- **Corregido:** copias cifradas con GPG obligatorias y al vuelo (nunca se escribe una copia en claro);
  nueva orden `aulasegura copia-clave`. La restauración trabaja como usuario de la aplicación, extrae como
  www-data y rechaza enlaces o ficheros especiales.
- **Corregido:** contraseñas del PFX y de PostgreSQL fuera de la línea de órdenes; la importación PFX ya no
  vacía la clave; `config.php` creado con umask 077.
- Moodle y los plugins de Microsoft se instalan en commits fijados y verificados, también sin conexión;
  paquetes de idioma con suma de comprobación y extracción sin privilegios.
- Huella de la clave del repositorio de PostgreSQL; actualizaciones automáticas; límite de conexiones SSH;
  syslog con TLS opcional (`SYSLOG_CA`).
- Registros de PHP separados y propiedad de www-data, el resto solo de root; código de la aplicación
  propiedad de root; auditd ampliado, unidades de systemd aisladas, nginx con más bloqueos y límites, PHP
  sin funciones de ejecución innecesarias y redirección a HTTPS fija al FQDN.
- `aulasegura comprobar` revisa también copias, permisos del código, certificado HTTPS, cortafuegos,
  auditd, fail2ban, tareas y antivirus.
- Ruta del cron de Moodle compatible con la estructura `public/` de Moodle 5.

### Entra ID

- Mínimo privilegio (`User.Read.All`), asignación obligatoria por grupo, sin invitados y rotación de
  secretos.

### Pruebas

- Aceptación independiente del idioma, limpieza garantizada de los usuarios de prueba y comprobaciones de
  no reemisión.

## 1.0.0 — 2026-11-19

Primera versión.
