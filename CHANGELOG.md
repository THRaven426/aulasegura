# Registro de cambios

## Sin publicar

### IP del servidor

- El instalador detecta si la IP del servidor la da un servidor DHCP y lo avisa en la comprobación previa, en el resumen y al terminar, con la MAC para reservarla. También avisa si se elige como dirección una IP que no es de ese equipo. No cambia la configuración de red.
- `aulasegura-red.timer` vigila la IP cada dos minutos. Si cambia, queda en la auditoría, se avisa a los administradores del sitio (notificación y correo), se muestra al iniciar sesión en el servidor y `aulasegura comprobar` lo marca como fallo, con los pasos para resolverlo. `aulasegura configurar` da por buena la IP nueva.

### Segundo factor de las cuentas locales

- El aviso de que falta registrar el TOTP es fijo: sale en todas las páginas, en el idioma elegido, con el tiempo que queda y sin botón de cerrar. Antes salía una sola vez, al entrar, y se perdía al cambiar de idioma o de página.
- Las cuentas locales que no registran un segundo factor en 24 horas desde su primer acceso (antes el plazo era de una hora y no se suspendían) **se suspenden solas** y se cierran sus sesiones (evento «Cuenta suspendida por no registrar el segundo factor»). Un administrador puede reactivarlas y empieza un plazo nuevo en el siguiente acceso. Los administradores del sitio no se suspenden, para no perder el acceso, pero siguen obligados a registrarlo. Al actualizar, las cuentas con el plazo vencido reciben uno nuevo.

### Correcciones

- Un logotipo que no es una imagen válida (por ejemplo, un SVG o un fichero dañado con extensión `.jpg`) impedía emitir el certificado al aprobar un curso: TCPDF fallaba con «Unable to get the size of the image» y también fallaba la prueba de aceptación, que detiene `aulasegura actualizar`. Ahora el certificado comprueba el contenido del logotipo: si no es una imagen, se emite sin él; si es WebP u otro formato, se convierte a PNG. *Apariencia* rechaza al subirla una imagen cuyo contenido no es PNG, JPG o WebP o no coincide con su extensión.

## 1.1.1 — 2026-12-19

Panel de formación reorganizado, audiencia por tipo de cuenta, manual de uso, contraseñas de 8 caracteres y correcciones (evaluación final sin correo, sección General de los cursos, modo oscuro). Moodle sigue en la 5.3.2. Para actualizar desde la 1.1.0, ver [docs/operacion.md](docs/operacion.md#actualizar-desde-la-110).


### Panel de formación

- Menú lateral agrupado (General, Cursos, Personas, Certificados, Configuración) igual en todas las páginas, con título, migas y botones de acción en la cabecera. Las opciones de cada curso ya no están en el menú general.
- **Inicio**: tarjetas con lo que necesita atención (personas con formación caducada, certificados que caducan en 30 días, cuentas que no reciben ningún curso, cursos de Moodle sin configurar), cifras generales y cursos publicados con su avance.
- **Cursos**: catálogo con todos los cursos de la plataforma, en tarjetas o en lista, con su estado (publicado, oculto, sin configurar, archivado), a quién se publica y su avance. Filtros por estado y búsqueda.
- **Página de cada curso** (lápiz): resumen, *A quién se publica*, personas (filtros, recordatorios, matrícula manual), ajustes, contenido e historial de cambios. Botones para ver como alumno, ocultar/publicar y archivar/reactivar.
- **Usuarios**: búsqueda y filtros por departamento, estado, curso, tipo de cuenta y situación de la cuenta; agrupación por departamento o estado; paginación de 25, 50 o 100; recordatorio y matrícula en bloque; la exportación incluye el tipo de cuenta y el estado.
- **Gestores de formación**: dar y quitar el rol desde el panel (sólo administración del sitio).
- Recordatorios de formación pendiente por notificación y correo, en el idioma de cada persona y como mucho uno cada 24 horas. Quedan en el registro de eventos.
- La ficha de una persona y el filtro de certificados «caducan en 30 días».

### Audiencia

- Cada curso puede elegir los **tipos de cuenta** que lo reciben (Entra ID, cuentas manuales…); si no se elige, se usa `AUDIENCIA_AUTH`. Resuelve que una cuenta creada a mano no reciba cursos sin tocar la configuración del servidor.
- Las cuentas nuevas o modificadas (tipo, departamento, suspensión) se matriculan o se dan de baja **al momento**, sin esperar a la tarea de 15 minutos. Guardar la audiencia de un curso dice cuántas personas lo recibían antes y cuántas ahora.
- Matrícula manual de personas que no entran en la audiencia, y baja de esa matrícula.

### Aspecto

- La navegación principal y los filtros tienen aspecto de botón; la sección activa queda rellena, también en modo oscuro.
- *Mi formación* abre con un saludo, el avance general y las cifras de cursos pendientes, completados y certificados válidos. Botones de las tarjetas del mismo tamaño y alineados.
- Tarjetas, columnas de las tablas y casillas alineadas entre sí.

### Apariencia, ajustes y fallos de interfaz

- **Apariencia** y **Ajustes** son páginas del panel, con su menú lateral. Antes eran páginas de la administración de Moodle: al pulsar las pestañas de arriba se salía del panel, y la pestaña *Apariencia* de Moodle (otra cosa) parecía la misma. La página de ajustes del tema queda como un enlace a *Apariencia*, para no tener dos formularios para los mismos valores.
- La barra superior ya no desaparece y vuelve a aparecer en cada cambio de página o de ventana: Moodle la ocultaba hasta medirla; ahora se ve desde el principio con el mismo aspecto.
- Participantes y otros formularios con autocompletar (roles, categoría, matricular usuarios): la lista ya no queda recortada dentro de la tabla y no aparecen bordes grises gruesos en las opciones y etiquetas, sobre todo en modo oscuro.
- Las pestañas de cursos y de la administración (Curso, Configuración, Participantes…) usan las mismas píldoras que la barra superior, sin el punto.

### Instalador y política de contraseñas

- Contraseñas de las cuentas que se crean en Moodle: mínimo de **8 caracteres** (antes 14), con mayúscula, minúscula, número y símbolo. La cuenta local de seguridad sigue generándose con 32 caracteres aleatorios.
- ufw admite siempre la entrada por la interfaz local (`ufw allow in on lo`), también al ejecutar `aulasegura configurar`. Tras activarlo, el instalador comprueba que PostgreSQL (127.0.0.1) y el HTTPS del propio nombre siguen respondiendo; si no, dice qué falla.
- La importación de cursos avisa si PostgreSQL no responde y explica cómo importarlos después; la verificación final incluye la comprobación «Red local».
- Para instalaciones de prueba se acepta `localhost` o una dirección IPv4 como nombre del servidor, con un aviso de que no es para producción. El certificado autofirmado incluye la IP en su nombre alternativo.
- Si el núcleo no admite auditoría (como el de WSL), el instalador lo avisa desde la comprobación previa y la verificación final muestra auditd como aviso con la causa en lugar de como fallo.
- La comprobación de conexión del servidor consigo mismo (`aulasegura comprobar`) ya no la bloquea la lista de direcciones internas de Moodle.

### Documentación

- Manual de uso en [docs/manual](docs/manual/README.md), con un capítulo de **preparación antes de instalar** (nombre y certificado HTTPS, copias y claves, imagen corporativa, datos de la organización, cuentas y correo) y capturas.
- Capturas del README actualizadas.

### Correcciones

- El código QR para registrar el TOTP (MFA) no se veía en modo oscuro: Moodle lo genera como PNG transparente con módulos negros. Ahora tiene siempre fondo blanco y margen, en modo claro y oscuro.
- Al enviar la evaluación final salía «error/Message was not sent.» si el correo no se podía entregar (sin SMTP, como en una máquina de pruebas, o con el servidor caído). El certificado se emite dentro de la transacción del intento y Moodle manda los mensajes al confirmarla, fuera de cualquier control. Ahora el aviso del certificado (y los de caducidad y recordatorio, si se generan dentro de una transacción) lo envía una tarea en segundo plano un minuto después; si el correo falla queda en el registro del servidor, y la notificación en Moodle llega igual.
- La sección **General** de los cursos importados o creados con el asistente estaba vacía: la introducción sólo iba al resumen del curso, que Moodle no muestra en la página del curso. Ahora la introducción, con sus imágenes, aparece también en General. Al actualizar se rellena en los cursos ya importados cuya sección General esté vacía; no se toca si alguien ya escribió en ella.
- La ficha de una persona en el panel explica **por qué no recibe** cada curso: su tipo de cuenta no está en *A quién se publica* (con enlace para cambiarlo), su departamento no está entre los del curso, el curso es voluntario o la cuenta está suspendida. En una cuenta de administrador del sitio avisa de que los administradores nunca se matriculan. Así se ve enseguida, por ejemplo, que una cuenta local de pruebas no recibe un curso porque `AUDIENCIA_AUTH` sólo incluye Entra ID.
- *Calificaciones* en modo oscuro: la tabla del informe de calificaciones de la persona salía con fondo blanco y el texto casi no se leía, porque Moodle fija esos colores en su CSS. Ahora usa los colores del modo oscuro.
- El informe de calificaciones de la portada del sitio (perfil › Calificaciones de una cuenta de administración) mostraba «Error» en el total del curso. La portada no tiene calificaciones: se desactiva *Mostrar calificaciones* en ella, al configurar y al actualizar.

## 1.1.0 — 2026-12-17

Moodle 5.3.2, instalador nuevo, actualizaciones con vuelta atrás, sesiones configurables, aviso de privacidad, SSH endurecido, copias firmadas y puertos web configurables. Para actualizar desde la 1.0.1, ver [docs/operacion.md](docs/operacion.md#actualizar-desde-la-101).

### Instalación desde una release, puertos configurables y Ubuntu 26.04

- El README clonaba `main` (código aún sin publicar) en lugar de la última release. Ahora las órdenes de instalación clonan la última release publicada (`git clone --branch <etiqueta> --depth 1`), y la comprobación previa avisa si la copia no es una release, por ejemplo un clon de `main`.
- Puertos web configurables: `PUERTO_HTTPS` (443 por defecto) y `PUERTO_HTTP` (80 por defecto, sólo redirige a HTTPS). El instalador los pregunta y rechaza uno ocupado por otro programa, el de SSH o el mismo para los dos. Sin fichero de respuestas, un puerto por defecto ocupado (p. ej. el 443 por `docker-proxy`) es un aviso en la comprobación previa y no un fallo, porque se puede elegir otro en las preguntas; con `--config` sigue siendo un fallo. Con un puerto HTTPS distinto de 443 la dirección pasa a ser `https://FQDN:PUERTO/` en nginx (incluida la redirección), en Moodle (`$CFG->wwwroot`), en la URI de redirección de Entra ID (`registrar-aplicacion.ps1 -Puerto`), en las credenciales iniciales y en las comprobaciones HTTPS de la instalación y de `aulasegura actualizar`. ufw y fail2ban usan los puertos elegidos.
- `aulasegura configurar` aplica un cambio de puertos en `aulasegura.conf`: comprueba antes que estén libres, regenera nginx y fail2ban, abre los nuevos en ufw, cierra los web anteriores y ajusta `$CFG->wwwroot`.
- Ubuntu 26.04 no tiene soporte por ahora. Sólo trae PHP 8.5, que Moodle 5.3 aún no admite, y no se usan repositorios de PHP de terceros. En una versión de Ubuntu sin PHP 8.3, la comprobación previa falla y explica el motivo. Antes sólo mostraba el aviso «Sin candidato en apt» y la instalación se detenía a mitad al instalar paquetes.

### Correcciones

- Las cuentas locales nuevas entraban en un bucle de redirecciones entre el aviso de privacidad y el registro obligatorio del TOTP, y no podían iniciar sesión. Ahora se acepta primero el aviso y después se registra el TOTP.
- El aviso de privacidad se dirige sólo a usuarios identificados: ya no aparece a los visitantes la franja «debe aceptar nuestras políticas» en la pantalla de acceso ni en la verificación pública de certificados. Las instalaciones existentes se corrigen al actualizar, sin pedir de nuevo la aceptación.
- Capturas del README rehechas sobre una instalación limpia: la ficha de usuario y la verificación de certificados mostraban un error.
- Probado en un Ubuntu 24.04 real con systemd:
  - El cron de Moodle (`aulasegura-cron.service`) fallaba en cada ejecución: `RestrictSUIDSGID` impedía crear los directorios setgid de `moodledata`. Se quita esa opción (`NoNewPrivileges` se mantiene). Las instalaciones existentes se corrigen con `aulasegura actualizar`, que vuelve a aplicar las plantillas.
  - La auditoría no llegaba a syslog: con systemd `/dev/log` es un enlace al socket de journald y no se reconocía como socket, así que se desviaba al registro de errores de PHP, `comprobar` lo marcaba como fallo y la cárcel `aulasegura-acceso` de fail2ban no veía los inicios de sesión fallidos.
  - Las cárceles de fail2ban de Aula Segura no arrancaban tras una instalación nueva hasta reiniciar, porque sus registros aún no existían: se crean antes de recargar fail2ban.
  - `composer audit` no llegaba a ejecutarse con el composer de Ubuntu 24.04 (2.7), que no admite `--abandoned`: la opción se usa sólo si composer la conoce.
  - La instalación ya no muestra un falso «ERROR» de antivirus antes de arrancar ClamAV, ni da por buena la vigilancia de auditd si sus reglas no se han cargado.
- Revisión de todas las opciones del instalador y de la orden `aulasegura` en Ubuntu 24.04 (instalación con preguntas, `--config`, `--fuentes`, `--pruebas`, `--sin-cursos`, `--sin-cortafuegos`, sin systemd):
  - La instalación con preguntas abortaba («unbound variable») al llegar al endurecimiento de SSH, las copias, el SMTP o el antivirus si esas variables no venían de un fichero de configuración. Los valores por defecto del correo del administrador y del remitente usaban el dominio sin la primera etiqueta aunque el nombre sólo tuviera dos (`formacion.local` daba `seguridad@local`).
  - El instalador valida los correos del administrador, de soporte y del remitente, el puerto y la seguridad SMTP (`tls`, `ssl`, `ninguna`), los días de registros y de copias, el tamaño máximo de subida, el antivirus (`si`/`no`) y la zona horaria (debe existir en `/usr/share/zoneinfo`): un valor incorrecto se vuelve a preguntar o, con `--config`, detiene la instalación antes de cambiar nada.
  - El endurecimiento de SSH se descartaba en servidores con `ssh.socket` (Ubuntu 24.04), porque `sshd -T` fallaba al no existir `/run/sshd`: se crea antes de validar. `comprobar` también lo crea antes de leer la configuración efectiva.
  - `aulasegura restaurar` aceptaba una copia hecha con versiones de Moodle o de plugins más nuevas que el código instalado: la base de datos quedaba restaurada con una actualización pendiente que no se podía aplicar y el cron detenido. Las copias guardan ahora `versiones.txt` (firmado con el resto) y `restaurar` las compara antes de cambiar nada; si la copia es más nueva indica qué versiones instalar. Tras restaurar ejecuta `upgrade.php` si la copia es más antigua que el código.
  - nginx servía sin sesión los ficheros de la plantilla de curso (`/local/aulasegura/plantilla/`) y los `.md` de los plugins: se deniegan. La descarga de la plantilla desde la administración no cambia.
  - `comprobar` ya no marca como fallo la falta de copias (local ni remota) en las 48 horas siguientes a instalar, mientras no se haya hecho la primera copia nocturna. El instalador deja la fecha en `/var/lib/aulasegura/instalado`; una copia hecha después se comprueba como siempre.
  - La rotación de la auditoría y de los registros de nginx aplica el mismo mínimo de 365 días que Moodle: con `REGISTROS_DIAS` menor, logrotate borraba antes de lo que indica la documentación.
  - Revisados uno por uno los 34 avisos de `composer audit` de Moodle v5.3.2 (10 librerías; la rama 5.3 de Moodle aún no los corrige): ninguno es explotable con la configuración de Aula Segura. El detalle está en `docs/seguridad.md`. Como defensa adicional, nginx ya no ejecuta por URL los ficheros PHP de las librerías de terceros de `public/lib`.

### Actualizaciones con vuelta atrás, versiones fijadas y copias opcionales

#### Actualizaciones

- `aulasegura versiones`: versión instalada, fijada y de Aula Segura de Moodle y de los plugins de Microsoft. `versiones disponibles` lista con `git ls-remote` las versiones publicadas más nuevas (las de otra rama mayor, marcadas «requiere --otra-rama»); `versiones fijar moodle|o365 ETIQUETA` resuelve la etiqueta a su commit y lo guarda en `/etc/aulasegura/versiones.conf` (0600 root) tras confirmar; `versiones restablecer` vuelve a las de Aula Segura. Cambiar de rama mayor exige `--otra-rama`; Moodle no admite bajar de versión y se rechaza. Las URL de origen siguen siendo sólo las oficiales.
- `aulasegura actualizar`:
  - `--simular` muestra el plan (actual → destino, copia, instantánea, pasos) sin tocar nada.
  - Antes de cambiar nada comprueba espacio, HTTPS y la prueba de aceptación (`--sin-prueba` para instalaciones sin los cursos incluidos) y hace una **instantánea de vuelta atrás** en `/var/lib/aulasegura/vuelta-atras/` (0700 root): código de Moodle, plugins de Microsoft, Aula Segura con `--repo` y `pg_dump` de la base de datos. Se conservan las dos últimas.
  - Tras actualizar exige `upgrade.php` sin errores, prueba de aceptación con 0 fallos y HTTP 200 en `/login/index.php`; si algo falla, **vuelve atrás sola** (código, órdenes instaladas y base de datos restaurada en una base nueva que sustituye a la fallida) y sólo sale del mantenimiento si la vuelta atrás se comprueba; si no, queda en mantenimiento con instrucciones.
  - `--deshacer` vuelve a mano a la última instantánea, con confirmación.
  - Cada paso queda en `operaciones.log` y en la auditoría.
- La descarga de Moodle y de los plugins de Microsoft se hace por commit (y si no, por la etiqueta), comprueba que el HEAD es el commit fijado y pasa `git fsck --full --strict`. `AS_REF_MOODLE` pasa a `v5.3.2` y se añade `AS_REF_O365`.
- `sistema/aulasegura` usa el `comun.sh` que tiene al lado si existe y es de root (o del propio usuario) y nadie más puede modificarlo, lo que permite ejecutar la orden de una versión nueva sin instalarla.

#### Copias

- `COPIAS=si|no` (por defecto `si`; las instalaciones anteriores se migran a `si`). Con `no` el instalador no pregunta directorio, retención, destino remoto ni clave GPG; `aulasegura-copia.timer` queda parado y desactivado (instalación y `configurar`); `comprobar` muestra las copias como aviso informativo; `COPIAS_REMOTO` se ignora con aviso; `aulasegura copia` sigue funcionando a mano. La herramienta externa debe copiar la base de datos, `moodledata` y `/etc/aulasegura` (ver `docs/operacion.md`).

#### Pruebas

- `pruebas/sistema/probar.sh`: validación de `versiones.conf`, resolución de etiquetas con `git ls-remote` simulado, rechazo de otra rama sin `--otra-rama`, `--simular` sin cambios, vuelta atrás con fallos simulados (en `upgrade.php` se restaura; si falla la propia vuelta atrás queda en mantenimiento), `--deshacer`, retención de dos instantáneas y `COPIAS=no` (temporizador, `comprobar`, preguntas y `COPIAS_REMOTO`).

### Sesiones, privacidad, SSH y copias firmadas

#### Sesiones y privacidad

- El botón del aviso de privacidad dice «He leído el Aviso de privacidad» («I have read the…») en lugar de «Doy mi consentimiento a…», porque el tratamiento no se basa en el consentimiento. Se hace con un paquete de idioma local que no sustituye una personalización del administrador.
- `SESION_MINUTOS` sustituye a `SESION_HORAS`: sesión cerrada tras 30 min, **1 h (por defecto)**, 2 h, 3 h o 4 h de inactividad. El instalador lo pregunta con un menú y el administrador lo cambia en *Administración del sitio > Plugins > Aula Segura > Ajustes*. Los ficheros con `SESION_HORAS` siguen valiendo: se traduce con un máximo de 4 h y se avisa; `aulasegura configurar` y `actualizar` migran `aulasegura.conf`.
- `SESIONES_SIMULTANEAS` (1, 2 o 3; por defecto 2): límite de sesiones abiertas a la vez por usuario.
- Página **Mis dispositivos**: accesos de los últimos 90 días y cierre de sesiones por el propio usuario.
- Aviso de privacidad obligatorio con el contacto del DPO (`DPO_EMAIL`; vacío: el correo de soporte) y política propia opcional (`POLITICA_PRIVACIDAD`, HTML o Markdown de hasta 200 KB, copiada a `/etc/aulasegura`).

#### Servidor

- **SSH endurecido** con `/etc/ssh/sshd_config.d/00-aulasegura.conf` (`SSH_ENDURECER`, por defecto `si`): sin reenvíos, `MaxAuthTries 4`, cierre de conexiones inactivas, `LogLevel VERBOSE` y algoritmos sin CBC ni SHA-1. Contraseñas y acceso de root según las claves SSH presentes, para no dejar a nadie fuera; validado con `sshd -t` antes de recargar.
- `SSH_ORIGEN`: ufw sólo admite SSH desde las IP o redes indicadas (IPv4/IPv6). Vacío: cualquier origen, con aviso en el instalador y en `aulasegura comprobar`. `aulasegura configurar` reaplica SSH y las reglas.
- **Copias firmadas**: `SHA256SUMS.sig` con una clave Ed25519 del servidor. `restaurar` verifica la firma (`--clave-publica` para copias de otro servidor; `--sin-firma` explícito para copias sin firma) y `comprobar` sólo da por buena una copia reciente si su firma es válida.
- **gzip** desactivado en las respuestas de la aplicación (BREACH); sólo se comprimen CSS, JavaScript, SVG y fuentes, estáticos o servidos por Moodle.
- `aulasegura comprobar` añade: copia firmada, permisos de la clave de firma, fichero SSH, valores efectivos de `sshd -T` y SSH limitado por origen.

#### Repositorio

- `SECURITY.md` (inglés y español) con el procedimiento para informar de vulnerabilidades en privado.
- Dependabot semanal para las acciones de GitHub; acciones del flujo de calidad fijadas por hash de commit y sin credenciales persistentes.
- Pruebas nuevas en `pruebas/sistema/probar.sh`: validación de las variables nuevas, traducción de `SESION_HORAS`, decisiones de SSH sobre una raíz simulada, `sshd -t` real con el fichero de endurecimiento, reglas de ufw simuladas, firma y verificación de copias y plantilla de nginx con gzip (`nginx -t`).

### Interfaz, idiomas, cursos e instalador

#### Interfaz

- Tema propio `theme_aulasegura` (hijo de Boost): aspecto en blanco y negro, modo claro, oscuro o automático elegible por cada persona, pantalla de acceso nueva y pie con el nombre de la organización.
- Imagen corporativa: logotipo, logotipo compacto, icono del navegador, imagen de acceso, color principal y de acento, y textos de bienvenida en español e inglés. Se configura al instalar, en **Panel > Apariencia** o con `aulasegura apariencia`.

#### Idiomas

- Plataforma en español e inglés (`IDIOMAS="es,en"`), con selector de idioma en la pantalla de acceso y preferencia por usuario. `aulasegura idioma` admite varios códigos.
- Cursos bilingües: `curso.en.md` junto a `curso.md`, o la traducción desde el asistente. Los cursos incluidos traen su versión en inglés.

#### Cursos

- Asistente **Crear curso** en el panel: lecciones con imágenes, vídeo, audio y PDF desde el editor, preguntas con explicación y traducción opcional. El contenido se limpia antes de guardarse.
- Importación con vista previa antes de crear nada, descarga de la plantilla desde la web y exportación de cualquier curso gestionado como paquete.

#### Instalador

- Instalador visual en 16 pasos con barra de progreso, comprobación previa de dependencias (`--comprobar`), resumen y confirmación antes de cambiar nada (`--si` para omitirla) y verificación final.
- **Corregido:** fallaba en sistemas sin systemd (variable `cron` sin definir), con nginx sin IPv6 (el sitio `default` escucha en `[::]:80`) y la ejecución manual del cron se quedaba esperando tareas (`--keep-alive=0`).
- Para probar sin Entra ID: `AUDIENCIA_AUTH="oidc,manual"` (ver [Probar sin Entra ID](docs/instalacion.md#probar-sin-entra-id)).

#### Documentación

- README en inglés (`README.md`) y en español (`README.es.md`) con capturas nuevas.

### Seguridad

Revisión completa del código (OWASP ASVS 4.0.3 nivel 2 y política de seguridad de Moodle), del instalador y del servidor, y de la configuración de Moodle.

#### Permisos y contenido

- **Corregido:** el rol «Gestor de formación» heredaba los permisos de profesor en todo el sitio (editar actividades sin limpiar el HTML, cambiar notas, leer mensajes). Ahora no tiene arquetipo y sólo tiene una lista cerrada de permisos; al actualizar se limpia.
- HTML limpiado siempre al mostrarse (`forceclean`); los vídeos de SharePoint/Stream se incrustan desde el navegador.
- Métodos de inicio de sesión limitados a Entra ID y cuentas locales; nombre, correo y departamento bloqueados también en cuentas locales; WebAuthn como segundo factor opcional.
- Módulos, bloques, filtros (MathJax por CDN, H5P) y repositorios sin uso desactivados; sin ficheros privados; subidas de hasta 256 MB.
- La ruta de la clave de sellado sólo se lee de `config.php`; la verificación pública sólo muestra el nombre completo al titular y a los gestores; mismo error para certificados ajenos e inexistentes; el importador limita lo descomprimido a 1 GiB.
- Privacidad: el borrado anonimiza las notificaciones y conserva los certificados; metadatos completos.
- Se registran los cambios de configuración de los cursos y de la apariencia.
- «Modo de edición» sólo para quien puede editar la página.

#### Servidor e instalador

- **Corregido:** `aulasegura comprobar` se detenía a mitad y no evaluaba los últimos controles. Ahora los evalúa todos, incluye el informe de seguridad de Moodle y marca como fallo lo que no puede verificar.
- Sin systemd la instalación se rechaza salvo con `--pruebas`.
- nginx: CSP, límites sólo en los envíos de inicio de sesión, 8 MB salvo en las subidas de Moodle, `.php` internos denegados, OCSP stapling. PHP-FPM con `open_basedir`, sin funciones de ejecución y sin `allow_url_fopen`.
- fail2ban con jaulas propias, auditd ampliado con reglas inmutables, PostgreSQL registra conexiones, registros 0640.
- `--fuentes` verifica los clones con `git fsck` y árbol limpio; clave de PostgreSQL exactamente una; idiomas descomprimidos sin privilegios.
- Copias opcionales fuera del servidor (`COPIAS_REMOTO`); restauración sólo de copias cifradas; si `actualizar` falla, el sitio queda en mantenimiento.
- `conf_poner` guarda los valores con comillas de forma segura o los rechaza con un aviso.
- Entra ID con certificado (`aulasegura entra-certificado`) además de secreto; grupos por ID y aviso si el acceso condicional no se aplica.
- Moodle 5.3.2.

#### Calidad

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
