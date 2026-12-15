# Registro de cambios

## Sin publicar — Interfaz, idiomas, cursos e instalador

### Interfaz

- Tema propio `theme_aulasegura` (hijo de Boost): aspecto en blanco y negro, modo claro, oscuro o automático elegible por cada persona, pantalla de acceso nueva y pie con el nombre de la organización.
- Imagen corporativa: logotipo, logotipo compacto, icono del navegador, imagen de acceso, color principal y de acento, y textos de bienvenida en español e inglés. Se configura al instalar, en **Panel > Apariencia** o con `aulasegura apariencia`.

### Idiomas

- Plataforma en español e inglés (`IDIOMAS="es,en"`), con selector de idioma en la pantalla de acceso y preferencia por usuario. `aulasegura idioma` admite varios códigos.
- Cursos bilingües: `curso.en.md` junto a `curso.md`, o la traducción desde el asistente. Los cursos incluidos traen su versión en inglés.

### Cursos

- Asistente **Crear curso** en el panel: lecciones con imágenes, vídeo, audio y PDF desde el editor, preguntas con explicación y traducción opcional. El contenido se limpia antes de guardarse.
- Importación con vista previa antes de crear nada, descarga de la plantilla desde la web y exportación de cualquier curso gestionado como paquete.

### Instalador

- Instalador visual en 16 pasos con barra de progreso, comprobación previa de dependencias (`--comprobar`), resumen y confirmación antes de cambiar nada (`--si` para omitirla) y verificación final.
- **Corregido:** fallaba en sistemas sin systemd (variable `cron` sin definir), con nginx sin IPv6 (el sitio `default` escucha en `[::]:80`) y la ejecución manual del cron se quedaba esperando tareas (`--keep-alive=0`).
- Para probar sin Entra ID: `AUDIENCIA_AUTH="oidc,manual"` (ver [Probar sin Entra ID](docs/instalacion.md#probar-sin-entra-id)).

### Documentación

- README en inglés (`README.md`) y en español (`README.es.md`) con capturas nuevas.

## Sin publicar — Seguridad

Revisión completa del código (OWASP ASVS 4.0.3 nivel 2 y política de seguridad de Moodle), del instalador y del servidor, y de la configuración de Moodle.

### Permisos y contenido

- **Corregido:** el rol «Gestor de formación» heredaba los permisos de profesor en todo el sitio (editar actividades sin limpiar el HTML, cambiar notas, leer mensajes). Ahora no tiene arquetipo y sólo tiene una lista cerrada de permisos; al actualizar se limpia.
- HTML limpiado siempre al mostrarse (`forceclean`); los vídeos de SharePoint/Stream se incrustan desde el navegador.
- Métodos de inicio de sesión limitados a Entra ID y cuentas locales; nombre, correo y departamento bloqueados también en cuentas locales; WebAuthn como segundo factor opcional.
- Módulos, bloques, filtros (MathJax por CDN, H5P) y repositorios sin uso desactivados; sin ficheros privados; subidas de hasta 256 MB.
- La ruta de la clave de sellado sólo se lee de `config.php`; la verificación pública sólo muestra el nombre completo al titular y a los gestores; mismo error para certificados ajenos e inexistentes; el importador limita lo descomprimido a 1 GiB.
- Privacidad: el borrado anonimiza las notificaciones y conserva los certificados; metadatos completos.
- Se registran los cambios de configuración de los cursos y de la apariencia.
- «Modo de edición» sólo para quien puede editar la página.

### Servidor e instalador

- **Corregido:** `aulasegura comprobar` se detenía a mitad y no evaluaba los últimos controles. Ahora los evalúa todos, incluye el informe de seguridad de Moodle y marca como fallo lo que no puede verificar.
- Sin systemd la instalación se rechaza salvo con `--pruebas`.
- nginx: CSP, límites sólo en los envíos de inicio de sesión, 8 MB salvo en las subidas de Moodle, `.php` internos denegados, OCSP stapling. PHP-FPM con `open_basedir`, sin funciones de ejecución y sin `allow_url_fopen`.
- fail2ban con jaulas propias, auditd ampliado con reglas inmutables, PostgreSQL registra conexiones, registros 0640.
- `--fuentes` verifica los clones con `git fsck` y árbol limpio; clave de PostgreSQL exactamente una; idiomas descomprimidos sin privilegios.
- Copias opcionales fuera del servidor (`COPIAS_REMOTO`); restauración sólo de copias cifradas; si `actualizar` falla, el sitio queda en mantenimiento.
- `conf_poner` guarda los valores con comillas de forma segura o los rechaza con un aviso.
- Entra ID con certificado (`aulasegura entra-certificado`) además de secreto; grupos por ID y aviso si el acceso condicional no se aplica.
- Moodle 5.3.2.

### Calidad

- Cabecera GPL y documentación en todos los PHP; moodle-cs sin errores; plurales correctos.
- Pruebas PHPUnit del plugin y pruebas del instalador (`pruebas/sistema/probar.sh`); integración continua en GitHub.
- Documentación de las medidas en [docs/seguridad.md](docs/seguridad.md).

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
