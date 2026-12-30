# Medidas de seguridad

Este documento describe las medidas de seguridad que aplica Aula Segura, cómo se comprueban y qué evidencia deja cada una. La columna «Ref.» es el código de medida que usa `aulasegura comprobar` (nomenclatura del Real Decreto 311/2022) para que cada control se pueda localizar en la salida de la comprobación.

La columna «Organización» indica lo que corresponde decidir o aportar fuera de la plataforma.

## 1. Formación y evidencias

| Ref. | Medida | Evidencia |
|---|---|---|
| mp.per.3 | Cursos obligatorios asignados automáticamente a todo el personal sincronizado desde Entra ID; renovación periódica (validez configurable, 12 meses en los cursos incluidos) con aviso previo y al caducar | Panel > Usuarios (filtro «con formación pendiente», exportación a Excel/CSV); Panel > Resumen |
| mp.per.4 | Cursos por audiencia (departamentos) y voluntarios; evaluación con nota mínima; certificado por persona y versión del curso | Panel > Certificados; PDF con código verificable; paquete del curso archivado por versión |
| mp.per.2 | Los cursos explican los deberes (uso aceptable, custodia, notificación de incidentes) y el certificado acredita su conocimiento | Contenido de los cursos `CIB-VPN` y `PUE-EQUIPOS` |
| op.acc.4 | La formación es requisito previo: la persona notifica la finalización al departamento que concede el acceso, con el certificado adjunto y un enlace de verificación. La concesión sigue siendo decisión del responsable | Panel > Notificaciones; verificación pública del código |

**Integridad de los certificados.** Cada certificado lleva un sello HMAC-SHA256 sobre todos sus datos (titular, correo, departamento, puesto, curso, versión, nota, fechas, estado y revocación) con una clave propia de la instalación guardada fuera de la base de datos (`/etc/aulasegura/sello.key`, 0440 root:www-data). La ruta de la clave sólo se puede fijar en `config.php` y debe estar bajo `/etc/aulasegura`. Si falta la clave, la plataforma no emite ni verifica en lugar de generar otra. Cualquier cambio en la base de datos se detecta al verificar. Las revocaciones guardan usuario, fecha y motivo, y repetir un curso no borra certificados anteriores.

## 2. Control de acceso

| Ref. | Medida | Evidencia | Organización |
|---|---|---|---|
| op.acc.1 | Identificadores únicos de Entra ID; sin invitados ni autorregistro; acceso sólo autenticado (`forcelogin`); métodos de inicio de sesión limitados a Entra ID y a la cuenta local de seguridad | `aulasegura comprobar` | Altas y bajas en el directorio |
| op.acc.2 | Rol «Gestor de formación» sin arquetipo y con una lista cerrada de permisos: panel, importación y asistente de cursos, vista de cursos y vista previa de evaluaciones. No puede editar actividades, cambiar notas, leer mensajes de otros, cambiar configuración, roles o usuarios, ni hacer copias con datos de usuarios. Los cursos se crean con el importador, que sanea el contenido | *Administración > Usuarios > Permisos > Definir roles*; `aulasegura comprobar` (ningún rol de no administradores con permisos de riesgo XSS no justificados) | Designar gestores |
| op.acc.3 | Administrador del sitio, gestor de formación y usuario separados | `aulasegura gestor --listar` | |
| op.acc.4 | Altas, cambios y suspensiones automáticas desde Entra ID; nombre, apellidos, correo y departamento bloqueados también en las cuentas locales | Tarea de sincronización y registros | |
| op.acc.6 | Usuarios: OpenID Connect contra Entra ID con MFA por acceso condicional; la aplicación se autentica con certificado (recomendado) o secreto. Cuenta local: contraseña aleatoria de 32 caracteres, política de 8 caracteres como mínimo con complejidad (mayúscula, minúscula, número y símbolo) para las cuentas que se creen en Moodle, bloqueo tras 5 fallos, TOTP obligatorio desde el primer acceso y llave de seguridad (WebAuthn) opcional | `aulasegura comprobar`; auditoría de inicios de sesión y MFA | Crear y activar las directivas de acceso condicional; custodiar la contraseña local |
| op.acc.6 | Sesión cerrada por inactividad entre 30 min y 4 h, **1 h por defecto** (`SESION_MINUTOS`); el administrador lo configura en la web (*Administración del sitio > Plugins > Aula Segura > Ajustes*) y en `aulasegura.conf`, siempre dentro de esos límites | `aulasegura comprobar` | Elegir el tiempo según el uso |
| op.acc.6 | Límite de sesiones simultáneas por usuario (`SESIONES_SIMULTANEAS`: 1, 2 o 3; 2 por defecto); al superarlo se cierra la más antigua | Ajustes de Aula Segura | |
| op.acc.6 | Panel **Mis dispositivos**: cada persona ve sus accesos de los últimos 90 días y sus sesiones abiertas, y puede cerrarlas | Panel del usuario; auditoría | Indicar al personal que lo revise si sospecha de un acceso |
| op.acc.6 | SSH endurecido (`/etc/ssh/sshd_config.d/00-aulasegura.conf`): sin reenvíos ni X11, `MaxAuthTries 4`, `LoginGraceTime 60`, cierre de conexiones inactivas, `LogLevel VERBOSE`, algoritmos sin CBC ni SHA-1. Contraseñas y acceso directo de root desactivados cuando hay una cuenta de administración con clave; si no, se mantienen con aviso para no dejar a nadie fuera. Validado con `sshd -t` antes de recargar | `aulasegura comprobar` (fichero presente y valores efectivos con `sshd -T`) | Claves SSH personales para cada administrador |
| op.acc.5 | fail2ban con jaulas propias (fallos de inicio de sesión y límites de nginx) además de SSH; límites de peticiones sólo sobre los envíos de inicio de sesión y verificación; el fichero de credenciales iniciales se marca como fallo hasta que se borra | `aulasegura comprobar`; `fail2ban-client status` | IP de proxy o NAT corporativo en `ignoreip` |

## 3. Explotación

| Ref. | Medida | Evidencia | Organización |
|---|---|---|---|
| op.exp.1 | Componentes y versiones en `aulasegura estado` y en esta documentación | | Incluir el servidor en el inventario |
| op.exp.2 | Bastionado aplicado por el instalador y reaplicable (`aulasegura configurar`): servicios web y app móvil desactivados; módulos, bloques, filtros y repositorios sin uso desactivados (incluidos MathJax por CDN y H5P); sin ficheros privados; subidas limitadas a 256 MB; cron sólo por CLI; rutas ejecutables bloqueadas; código de sólo lectura para el servidor web; depuración desactivada; cabeceras HTTP de seguridad | `aulasegura comprobar` (incluye el informe de seguridad de Moodle) | Bastionado del sistema operativo según vuestras guías |
| op.exp.3 | Configuración en un único fichero (`/etc/aulasegura/aulasegura.conf`); Moodle y los plugins de Microsoft se instalan y actualizan sólo desde los repositorios oficiales y en commits fijados y verificados (HEAD igual al commit fijado y `git fsck` estricto; con `--fuentes`, además, árbol limpio); el administrador puede fijar otras versiones con `aulasegura versiones` (`/etc/aulasegura/versiones.conf`, 0600 root, formato validado; cambiar de rama mayor exige `--otra-rama`); auditd vigila configuración, código, hora, red, módulos del kernel, montajes, permisos, cuentas, sudo y SSH, con reglas inmutables (`-e 2`); Moodle registra cada cambio de ajustes, de la configuración de los cursos y de la apariencia | `ausearch -k aulasegura_config`; *Informes > Cambios de configuración* | |
| op.exp.4 | Moodle 5.3 LTS (seguridad hasta 10/2029); versiones nuevas de Moodle y de los plugins de Microsoft aplicables sin esperar a Aula Segura (`aulasegura versiones disponibles` y `fijar`); `aulasegura actualizar` con `--simular`, instantánea de vuelta atrás (código, base de datos; 0700 root, las dos últimas), copia previa si `COPIAS=si`, comprobación tras actualizar (`upgrade.php`, prueba de aceptación y HTTPS 200) y **vuelta atrás automática** si algo falla (si también falla, el sitio queda en mantenimiento con instrucciones); `actualizar --deshacer` con confirmación; actualizaciones automáticas de seguridad de Ubuntu; `composer audit` sobre las dependencias | `operaciones.log` (cada paso de la actualización y de la vuelta atrás) | Revisar los avisos de seguridad de Moodle y aplicar; probar en preproducción los cambios de rama |
| op.exp.5 | Actualizaciones y cambios de cursos registrados; versión de curso archivada; prueba de aceptación automatizada (`aulasegura prueba`) | `operaciones.log`, auditoría, paquetes archivados | Procedimiento de cambios |
| op.exp.6 | ClamAV analiza cada fichero subido y lo rechaza si está infectado o si el antivirus no responde; aviso por correo al administrador; firmas actualizadas automáticamente | `aulasegura comprobar` | EDR del servidor si lo hay |
| op.exp.8 | Registro de Moodle (730 días por defecto) y copia de los eventos relevantes en syslog en JSON (inicios de sesión, fallos, MFA, cambios, roles, certificados, notificaciones, consultas al panel), con reenvío opcional a SIEM con cola en disco y TLS; PostgreSQL registra conexiones y desconexiones; registros con permisos 0640 root:adm | `/var/log/aulasegura/auditoria.log`; `aulasegura comprobar` comprueba que la auditoría se está escribiendo | Enviar a SIEM y revisar alertas |
| op.exp.10 | Clave TLS, clave privada de Entra ID y secretos en `/etc/aulasegura` con permisos restrictivos; clave de sellado aleatoria; aviso de caducidad del secreto o certificado de Entra ID | Permisos de ficheros; `aulasegura comprobar` | Custodia y renovación |

## 4. Continuidad

| Ref. | Medida | Evidencia | Organización |
|---|---|---|---|
| mp.info.6 | Copias opcionales (`COPIAS`, por defecto `si`): con `no`, la organización usa su propia herramienta, que debe incluir la base de datos, `moodledata` y `/etc/aulasegura`; no se programa la copia diaria y `comprobar` lo muestra como aviso informativo. Con `si`: copia diaria de base de datos, ficheros y configuración con suma de comprobación y cifrado GPG obligatorio (clave privada fuera del servidor); `SHA256SUMS` firmado con una clave Ed25519 del servidor (`SHA256SUMS.sig`); copia opcional fuera del servidor por SSH (`COPIAS_REMOTO`, firma incluida); la restauración sólo acepta copias firmadas (con la clave pública local o la de `--clave-publica`; `--sin-firma` sólo de forma explícita y con aviso), cifradas e íntegras, descifra en un directorio privado que borra al terminar y rechaza enlaces o ficheros especiales | `copias.log`; `aulasegura comprobar` (copia reciente con firma válida; clave de firma 0600 root) | Probar la restauración periódicamente; guardar `copias-firma.pub` fuera del servidor; con `COPIAS=no`, mantener y probar la herramienta externa |
| op.mon.2 | Panel de formación (resumen y exportaciones) y `aulasegura estado` | | |

## 5. Protección de comunicaciones, servicios y aplicación

| Ref. | Medida | Evidencia | Organización |
|---|---|---|---|
| mp.com.1 | ufw: sólo SSH, `PUERTO_HTTP` (redirección; 80 por defecto) y `PUERTO_HTTPS` (443 por defecto); SSH limitado a las redes de `SSH_ORIGEN` (si está vacío, `aulasegura comprobar` y el instalador lo avisan) | `ufw status`; `aulasegura comprobar` | Indicar en `SSH_ORIGEN` la red de administración |
| mp.com.2 | TLS 1.2/1.3 sólo con ECDHE y cifrado autenticado, HSTS, OCSP stapling con certificados de CA, cookies `Secure`, `HttpOnly` y `SameSite=Lax`; certificado de la organización validado | Informe de un analizador TLS | Certificado de la CA corporativa |
| mp.com.3 | TLS; sello HMAC de los certificados emitidos y verificación pública | Página de verificación | |
| mp.s.1 | Envío por el relé corporativo con TLS; destinatarios de las notificaciones fijados por el servidor y el responsable de Entra ID | | Relé SMTP |
| mp.s.2 | Cabeceras CSP (`frame-ancestors 'self'; object-src 'none'; base-uri 'self'`), HSTS, `nosniff`, `Referrer-Policy`, `Permissions-Policy` y COOP; sin marcos de terceros; bloqueo de rutas internas (`.git`, `vendor`, `db`, `classes`, `lang`, `tests`, CLI); límite de 8 MB en las peticiones salvo los puntos de subida de Moodle; compresión gzip desactivada salvo en CSS, JavaScript, SVG y fuentes (estáticos o servidos por Moodle sin datos de sesión), para evitar ataques de tipo BREACH; HTML limpiado siempre al mostrarse (`forceclean`) y al importar; PHP-FPM con `open_basedir`, funciones de ejecución desactivadas y `allow_url_fopen` desactivado | `aulasegura comprobar` | Pruebas de seguridad periódicas |
| mp.s.4 | Límites de peticiones en nginx y de PHP | | Protección perimetral |
| mp.sw.1 | El código propio son tres plugins de Moodle (`local_aulasegura`, `quizaccess_aulasegura`, `theme_aulasegura`) que usan las API de Moodle: consultas parametrizadas, comprobación de permisos y `sesskey` en todas las acciones, salida escapada. Revisado con el estándar de código de Moodle (moodle-cs), pruebas PHPUnit y pruebas del instalador (ver [Desarrollo seguro](#7-desarrollo-seguro)) | Repositorio | |
| mp.sw.2 | Prueba de aceptación automatizada `aulasegura prueba`: matriculación, evaluación, emisión, integridad, notificación, caducidad, repetición, revocación y bloqueo de repetición | Salida de la prueba | Ejecutarla en preproducción antes de cada cambio |

## 6. Datos personales

| | |
|---|---|
| Datos | Nombre, correo, departamento, empresa, puesto y correo del responsable (desde Entra ID); progreso, intentos y notas; certificados; notificaciones (destinatarios, comentario, IP); registros de actividad |
| Finalidad | Formación obligatoria en seguridad de la información y acreditación previa a la concesión de accesos |
| Información | Aviso de privacidad obligatorio en el primer acceso, con el contacto del delegado de protección de datos (`DPO_EMAIL`, o el correo de soporte) y, si se aporta, la política propia de la organización (`POLITICA_PRIVACIDAD`, HTML o Markdown) |
| Destinatarios | Gestores de formación; destinatarios de las notificaciones; syslog o SIEM si se configura |
| Verificación pública | Sólo muestra iniciales, curso, fechas y estado a quien conozca el código; el nombre completo sólo lo ven el titular y los gestores. Se puede desactivar (*Ajustes > Verificación pública*) |
| Conservación | Certificados: se conservan como evidencia. Registros: según `REGISTROS_DIAS`, con un mínimo de 365 días (Moodle, auditoría y nginx) |
| Derechos | Exportación y borrado desde la herramienta de privacidad de Moodle. Al borrar, se anonimizan el comentario y la IP de las notificaciones y se conservan los certificados sellados |

## 7. Desarrollo seguro

| Práctica | Cómo se aplica |
|---|---|
| Revisión de código | Revisión manual de cada punto de entrada según OWASP ASVS 4.0.3 nivel 2 y la política de seguridad de Moodle: permisos, `sesskey`, parámetros, escape de salida, SQL parametrizado, ficheros subidos e importación de paquetes |
| Estándar de código | `phpcs --standard=moodle` (moodle-cs) sin errores; cabecera GPL y documentación en todos los ficheros PHP |
| Pruebas | PHPUnit en `plugins/local_aulasegura/tests` (sello y manipulación de certificados, códigos, audiencias, importador con zip slip y tipos no permitidos, saneado del HTML, privacidad y permisos del rol gestor); `pruebas/sistema/probar.sh` para el instalador; `aulasegura prueba` de extremo a extremo |
| Análisis estático | ShellCheck en los scripts; `php -l`; Semgrep con las reglas públicas de PHP, bash y secretos (los resultados son falsos positivos revisados: `md5`/`sha1` usados como identificadores, no como cifrado); gitleaks sobre todo el historial; auditoría de las dependencias de Moodle con `composer audit` |
| Integración continua | `.github/workflows/calidad.yml` ejecuta en cada cambio la sintaxis de bash y PHP, ShellCheck, las pruebas del instalador, moodle-cs y gitleaks. PHPUnit y `aulasegura prueba` necesitan una instalación de Moodle y se ejecutan en preproducción |
| Repositorio | `SECURITY.md` con el procedimiento para informar de vulnerabilidades en privado; Dependabot revisa cada semana las acciones de GitHub; las acciones del flujo de integración continua están fijadas por hash de commit (con la versión en un comentario), con permisos de sólo lectura y sin credenciales persistentes en el clon |
| Dependencias | Moodle y los plugins de Microsoft fijados a commits verificados; clave del repositorio de PostgreSQL comprobada por huella; paquetes de idioma con suma de comprobación y descomprimidos sin privilegios |

### Avisos de `composer audit` en las dependencias de Moodle

Revisión del 16/12/2026 sobre Moodle v5.3.2: 34 avisos en 10 librerías. Moodle fija versiones exactas y lleva una copia de cada librería en `public/lib` (es la que carga), así que actualizarlas por nuestra cuenta no las cambiaría y alejaría el código del que Moodle prueba; la rama `MOODLE_503_STABLE` (5.3.2+) aún trae las mismas versiones. Hasta que Moodle las actualice (`aulasegura versiones disponibles` lo mostrará), la exposición en Aula Segura es esta:

| Librería (versión) | Avisos | Exposición en Aula Segura |
|---|---|---|
| mtdowling/jmespath.php 2.8.0 | 1 crítico: inyección de código en `CompilerRuntime` | No expuesto: sólo se usa con `JP_PHP_COMPILE` (no definido) y la usa el SDK de AWS con expresiones fijas |
| aws/aws-sdk-php 3.369.22 | 2 (cliente de cifrado de S3, firma de CloudFront) | No expuesto: sin S3, CloudFront ni el factor SMS de AWS (desactivado) |
| symfony/filesystem 7.4.18 | 1 alto: rutas que escapan del directorio base | No expuesto: sólo lo usan scripts de composer, no el sitio |
| guzzlehttp/guzzle 7.10.0 | 13 (proxy, cookies, comprobación de host, fragmentos) | Bajo: sólo peticiones salientes de Moodle (`core\http_client`); sin proxy ni proveedores de IA configurados, LTI desactivado. Entra ID usa el cliente cURL de Moodle |
| guzzlehttp/psr7 2.8.0 | 5 (confusión de host, CRLF) | Bajo: Moodle construye sus URL a partir de `wwwroot`, no de la cabecera `Host` |
| slim/slim 4.15.2 | 2 (`_METHOD` y decodificación doble en restricciones de ruta) | Bajo: Moodle no usa el middleware de `_METHOD` y vuelve a validar los parámetros de cada ruta |
| phpmailer/phpmailer 6.9.3 | 7 (cabeceras por propiedades sin validar, STARTTLS, nombres de adjunto) | Bajo: las propiedades afectadas las fija Moodle o el administrador. Para evitar el de STARTTLS usa `SMTP_SEGURIDAD=ssl` (puerto 465) si el servidor de correo lo admite |
| firebase/php-jwt 6.11.1 | 1 bajo: claves HMAC cortas | No expuesto: LTI desactivado |
| lcobucci/jwt 5.6.0 | 1: excepción con ciertas firmas ECDSA | No expuesto: la usa el servidor OAuth 2 de Moodle y el fallo sólo rechaza firmas válidas; no acepta firmas falsas |

Además, nginx no ejecuta por URL ningún fichero PHP de esas librerías de terceros (`/lib/guzzlehttp/`, `/lib/phpmailer/`, `/lib/aws-sdk/`…): sólo se cargan desde el código de Moodle.

## 8. Comprobación automática

`sudo aulasegura comprobar` revisa los controles técnicos anteriores, incluye el informe de seguridad de Moodle y devuelve código 1 si alguno falla (apto para monitorización). En producción, con Entra ID, SMTP, antivirus y copias configurados, el resultado esperado es todo `OK` (con `COPIAS=no`, las copias salen como aviso informativo; en las 48 horas siguientes a instalar, mientras no se haya hecho la primera copia nocturna, la falta de copias no cuenta como fallo). Los controles que dependen de systemd (cortafuegos, auditd, fail2ban, tareas programadas) salen como fallo si no se pueden verificar.

```
== Controles de seguridad ==
  [ OK ] op.acc.1   Métodos de inicio de sesión limitados a Entra ID (oidc) y cuentas locales
  [ OK ] op.acc.6   Inicio de sesión corporativo con Entra ID (MFA por acceso condicional)
  [ OK ] op.acc.6   MFA de Moodle activo para cuentas locales (TOTP)
  [ OK ] op.acc.6   Administradores locales con TOTP registrado
  [ OK ] op.acc.6   Política de contraseñas (mín. 8, complejidad)
  [ OK ] op.acc.6   Bloqueo por intentos fallidos
  [ OK ] op.acc.6   Caducidad de sesión por inactividad <= 4 h
  [ OK ] op.acc.1   Acceso sólo autenticado (forcelogin) y sin invitados
  [ OK ] op.acc.1   Sin autorregistro
  [ OK ] mp.com.2   Cookies sólo por HTTPS
  [ OK ] op.exp.8   Registro de actividad de Moodle (logstore estándar)
  [ OK ] op.exp.8   Retención de registros >= 365 días (730 días)
  [ OK ] op.exp.8   Auditoría a syslog
  [ OK ] op.exp.8   Copia de la auditoría en un syslog remoto o SIEM
  [ OK ] op.exp.6   Antivirus en subidas de ficheros
  [ OK ] mp.s.2     Servicios web y app móvil desactivados
  [ OK ] mp.s.2     Sin incrustación en marcos de terceros
  [ OK ] op.exp.2   Cron sólo por línea de órdenes
  [ OK ] op.exp.2   Rutas ejecutables bloqueadas desde la web (preventexecpath)
  [ OK ] mp.com.2   Correo saliente cifrado (TLS)
  [ OK ] mp.com.3   Clave de sellado de certificados fuera de la base de datos y protegida
  [ OK ] mp.info.4  Todos los certificados conservan su sello (0 alterados)
  [ OK ] op.exp.2   Cron ejecutado en los últimos 10 minutos
  [ OK ] op.exp.2   Depuración desactivada en producción
  [ OK ] mp.per.3/4 Hay cursos obligatorios activos
  [ OK ] mp.s.2     Limpieza forzada del HTML mostrado (forceclean)
  [ OK ] op.acc.4   Roles de usuarios no administradores sin capacidades RISK_XSS no justificadas
  [ OK ] moodle     Informe de seguridad de Moodle: ... (una línea por comprobación)

== Servidor ==
  [ OK ] mp.info.6  Copias cifradas con GPG
  [ OK ] mp.info.6  Copia completa y firmada en las últimas 48 horas
  [ OK ] mp.info.6  Clave de firma de las copias protegida (root:root 600)
  [ OK ] mp.info.6  Copias fuera del servidor
  [ OK ] mp.com.3   Clave de sellado protegida (root:www-data 440)
  [ OK ] op.exp.2   El servidor web no puede modificar código ni configuración
  [ OK ] mp.com.2   Certificado HTTPS válido al menos 30 días más
  [ OK ] op.exp.2   El nombre resuelve desde el propio servidor
  [ OK ] op.exp.2   IP del servidor: fija
  [ OK ] mp.com.1   Cortafuegos activo
  [ OK ] op.acc.6   Configuración SSH de Aula Segura
  [ OK ] op.acc.6   sshd aplica la configuración endurecida
  [ OK ] mp.com.1   SSH sólo desde la red de administración en ufw
  [ OK ] op.exp.8   auditd activo con las reglas de Aula Segura, inmutables (-e 2)
  [ OK ] op.acc.5   fail2ban activo con las jaulas de Aula Segura
  [ OK ] op.exp.3   Tareas programadas y copias diarias activas
  [ OK ] op.exp.6   Antivirus activo
```

En el informe de seguridad de Moodle es normal un aviso `core_riskxss` por cada gestor de formación: el permiso de importar cursos está marcado como de riesgo porque crea contenido, que se limpia al importarlo y al mostrarlo.
