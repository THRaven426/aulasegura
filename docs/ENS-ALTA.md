# Esquema Nacional de Seguridad (categoría ALTA)

Referencia: Real Decreto 311/2022, de 3 de mayo, Anexo II.

Este documento sirve para dos cosas:

1. **La plataforma como evidencia**: cómo Aula Segura acredita la concienciación y formación del personal (mp.per.3 y mp.per.4) y apoya el proceso de concesión de accesos (op.acc.4).
2. **La plataforma como sistema**: si se incluye en el alcance de un sistema de categoría ALTA, qué medidas implementa por sí misma, con qué evidencia, y qué sigue correspondiendo a la organización.

> Ningún producto «cumple el ENS» por sí solo: lo que se certifica es el sistema de la organización. Este documento facilita la declaración de aplicabilidad y la auditoría, pero no las sustituye.

## 1. Formación y concienciación

| Medida | Cómo lo cubre | Evidencia para el auditor |
|---|---|---|
| **mp.per.3 Concienciación** | Cursos obligatorios asignados automáticamente a todo el personal sincronizado desde Entra ID; renovación anual (validez 12 meses) con aviso previo y al caducar | Panel > Usuarios (filtro «con formación pendiente», exportación a Excel/CSV); Panel > Resumen (% por curso) |
| **mp.per.4 Formación** | Cursos específicos por audiencia (departamentos) y voluntarios; evaluación con nota mínima; certificado por persona y versión del curso | Panel > Certificados (exportación); PDF con código verificable; paquete del curso archivado por versión (contenido exacto impartido) |
| **mp.per.2 Deberes y obligaciones** | Los cursos explican los deberes (uso aceptable, custodia, notificación de incidentes) y el certificado acredita su conocimiento | Contenido de los cursos `CIB-VPN` y `PUE-EQUIPOS` |
| **op.acc.4 Proceso de gestión de derechos de acceso** | La formación es requisito previo: la persona notifica la finalización al departamento que concede el acceso, con el certificado adjunto y un enlace de verificación. La concesión del acceso sigue siendo decisión del responsable | Panel > Notificaciones (quién, cuándo, a quién); verificación pública del código |
| **mp.eq.1 / mp.eq.2 / mp.eq.3** (puesto despejado, bloqueo, portátiles) | Contenido del curso de puesto seguro | Certificados `PUE-EQUIPOS` |
| **op.exp.7 Gestión de incidentes** | Ambos cursos enseñan a reconocer y notificar incidentes | Certificados |

Integridad de las evidencias: cada certificado lleva un sello HMAC-SHA256 sobre todos sus datos (titular, correo, departamento, puesto, curso, versión, nota, fechas, estado y datos de revocación) con una clave propia de la instalación guardada fuera de la base de datos (`/etc/aulasegura/sello.key`, 0440 root:www-data). Quien sólo tenga acceso a la base de datos o a un volcado no puede falsificar ni «des-revocar» certificados; si falta la clave, la plataforma no emite ni verifica en lugar de generar otra. Cualquier modificación en la base de datos se detecta al verificarlo. Las revocaciones quedan registradas con usuario, fecha y motivo, y no se borran certificados al repetir cursos: el historial se conserva.

## 2. Medidas de la plataforma como sistema

Columna «Organización»: lo que hay que aportar o decidir fuera de la plataforma.

### Marco operacional: control de acceso

| Medida | Implementación | Evidencia | Organización |
|---|---|---|---|
| **op.acc.1 Identificación** | Identificadores únicos de Entra ID; sin invitados, sin autorregistro, acceso sólo autenticado (`forcelogin`); una única cuenta local nominativa de seguridad | `aulasegura comprobar`; *Administración > Usuarios* | Procedimiento de altas y bajas (ya existente en el AD) |
| **op.acc.2 Requisitos de acceso** | Permisos por rol de Moodle; el rol «Gestor de formación» parte de los permisos de profesor (preparar cursos) más el panel de Aula Segura; tiene prohibido cambiar configuración, roles, cohortes o datos de usuarios, suplantar, borrar cursos y restaurar copias de Moodle | *Administración > Usuarios > Permisos > Definir roles* | Designar gestores |
| **op.acc.3 Segregación de funciones** | Administrador del sitio ≠ gestor de formación ≠ usuario | `aulasegura gestor --listar` | |
| **op.acc.4 Gestión de derechos** | Altas, cambios y suspensiones automáticas desde Entra ID (cuentas deshabilitadas en el AD se suspenden en la plataforma) | Tarea de sincronización y registros | |
| **op.acc.6 Mecanismo de autenticación (usuarios de la organización)** | Usuarios: OpenID Connect contra Entra ID con **MFA por acceso condicional** y reautenticación cada 18 h (4 h administradores). Cuenta local: contraseña aleatoria de 32 caracteres, política de 14 caracteres con complejidad, bloqueo tras 5 fallos, **TOTP obligatorio** (se fuerza su registro antes de poder usar la plataforma). Caducidad de sesión por inactividad ≤ 8 h | Directivas de acceso condicional (exportación JSON); `aulasegura comprobar`; auditoría de inicios de sesión y MFA | Crear y activar las directivas de acceso condicional; custodiar la contraseña local en el gestor de secretos |

### Marco operacional: explotación

| Medida | Implementación | Evidencia | Organización |
|---|---|---|---|
| **op.exp.1 Inventario de activos** | Componentes y versiones en `aulasegura estado` y en esta documentación | | Incluir el servidor en el inventario |
| **op.exp.2 Configuración de seguridad** | Bastionado aplicado por el instalador y reaplicable (`aulasegura configurar`): servicios web y app móvil desactivados, funciones innecesarias desactivadas, cron sólo por CLI, rutas ejecutables bloqueadas, código de sólo lectura para el servidor web, depuración desactivada, cabeceras HTTP de seguridad, cortafuegos | `aulasegura comprobar` | Bastionado del sistema operativo según vuestras guías (CCN-STIC) |
| **op.exp.3 Gestión de la configuración de seguridad** | Configuración en un único fichero versionable (`/etc/aulasegura/aulasegura.conf`); Moodle y los plugins de Microsoft se instalan y actualizan sólo en commits fijados y verificados; auditd vigila cambios en configuración, código, nginx, PHP, systemd, sudoers, cuentas del sistema y SSH, y registra cada orden que ejecuta el servidor web; Moodle registra cada cambio de ajustes | `ausearch -k aulasegura_config`; *Informes > Cambios de configuración* | |
| **op.exp.4 Mantenimiento y actualizaciones** | Moodle 5.3 **LTS** (seguridad hasta 10/2029); `aulasegura actualizar` con copia previa; actualizaciones automáticas de seguridad de Ubuntu | `operaciones.log` | Revisar los avisos de seguridad de Moodle y aplicar |
| **op.exp.5 Gestión de cambios** | Actualizaciones y cambios de cursos registrados; versión de curso archivada; prueba de aceptación automatizada (`aulasegura prueba`) | `operaciones.log`, auditoría, paquetes archivados | Procedimiento de cambios y aprobación |
| **op.exp.6 Protección frente a código dañino** | ClamAV analiza cada fichero subido y lo rechaza si está infectado o si el antivirus no responde; firmas actualizadas automáticamente | `aulasegura comprobar` | EDR del servidor si lo hay |
| **op.exp.8 Registro de la actividad** | Registro de Moodle (retención configurable, 730 días por defecto) **y** copia de los eventos relevantes en syslog en JSON (inicios de sesión, fallos, MFA, cambios, roles, certificados, notificaciones, consultas al panel), con reenvío opcional a SIEM con cola en disco y TLS (`SYSLOG_CA`); registros de nginx con la misma retención | `/var/log/aulasegura/auditoria.log`; SIEM | Enviar a SIEM y revisar alertas |
| **op.exp.10 Protección de claves criptográficas** | Clave TLS y secretos en `/etc/aulasegura` con permisos restrictivos; clave de sellado de certificados generada aleatoriamente; secreto de Entra ID con caducidad y aviso | Permisos de ficheros | Custodia y renovación |

### Marco operacional: continuidad y monitorización

| Medida | Implementación | Evidencia | Organización |
|---|---|---|---|
| **op.cont / mp.info.6 Copias de seguridad** | Copia diaria de base de datos, ficheros y configuración, con suma de comprobación, **cifrado GPG obligatorio** (clave privada fuera del servidor) y retención; restauración con verificación de integridad, como usuario sin privilegios de la base de datos y rechazando enlaces o ficheros especiales | `copias.log`; directorio de copias | Sacar las copias del servidor y probar la restauración |
| **op.mon.1 Detección de intrusión** | fail2ban y límite de conexiones (ufw) en SSH; bloqueo de cuentas; límites de peticiones en inicio de sesión y verificación | | IDS/SIEM corporativo |
| **op.mon.2 Sistema de métricas** | Panel de formación (resumen y exportaciones) y `aulasegura estado` | | |

### Medidas de protección

| Medida | Implementación | Evidencia | Organización |
|---|---|---|---|
| **mp.com.1 Perímetro seguro** | ufw: sólo SSH, 80 (redirección) y 443 | `ufw status` | Ubicación en red, publicación |
| **mp.com.2 Protección de la confidencialidad** | TLS 1.2/1.3 con cifrados robustos, HSTS, cookies `Secure` y `HttpOnly`; certificado de la organización validado | Informe de un analizador TLS | Certificado de la CA corporativa |
| **mp.com.3 Protección de la integridad y autenticidad** | TLS; sello HMAC de los certificados emitidos y verificación pública | Página de verificación | |
| **mp.info.1 Datos personales** | Ver apartado 3 | | Registro de actividades de tratamiento |
| **mp.info.4 Firma electrónica** | Los certificados de formación llevan sello de integridad propio y verificación en línea. Si se exige firma electrónica cualificada, el PDF se puede firmar después con vuestra herramienta corporativa | | Decidir si se requiere |
| **mp.s.1 Protección del correo** | Envío por el relé corporativo con TLS; sin contenidos externos en los correos | | Relé SMTP |
| **mp.s.2 Protección de servicios y aplicaciones web** | Moodle LTS con bastionado; código de sólo lectura; bloqueo de rutas internas; límites de peticiones; antivirus en subidas; sin marcos de terceros; cabeceras de seguridad | `aulasegura comprobar`; prueba de intrusión | Pruebas de seguridad periódicas |
| **mp.s.4 Protección frente a la denegación de servicio** | Límites de peticiones en nginx; límites de PHP | | Protección perimetral |
| **mp.sw.1 Desarrollo de aplicaciones** | El código propio se limita a dos plugins de Moodle (`local_aulasegura`, `quizaccess_aulasegura`) que usan las API de Moodle (consultas parametrizadas, comprobación de permisos y `sesskey` en todas las acciones) | Repositorio | Revisión de código según vuestro procedimiento |
| **mp.sw.2 Aceptación y puesta en servicio** | Prueba de aceptación automatizada `aulasegura prueba` (30 comprobaciones: matriculación, evaluación, emisión, integridad, notificación, caducidad, repetición, revocación, bloqueo de repetición) | Salida de la prueba | Ejecutarla en preproducción antes de cada cambio |

### Lo que no cubre la plataforma

- Análisis de riesgos (op.pl.1), política y normativa de seguridad (org.1–org.3), categorización del sistema, declaración de aplicabilidad.
- Componentes certificados (op.pl.5): Moodle no figura en el catálogo CPSTIC; justificadlo en el análisis de riesgos.
- Seguridad física del servidor (mp.if) y bastionado del sistema operativo más allá de lo indicado.
- Auditoría del ENS.

## 3. Datos personales

| | |
|---|---|
| Datos | Nombre, correo, departamento, empresa, puesto y correo del responsable (desde Entra ID); progreso, intentos y notas; certificados; notificaciones (destinatarios, comentario, IP); registros de actividad |
| Finalidad | Formación obligatoria en seguridad de la información y acreditación previa a la concesión de accesos |
| Base jurídica | Cumplimiento de obligaciones legales (ENS) y relación laboral |
| Destinatarios | Gestores de formación; destinatarios que elige la propia persona al notificar |
| Verificación pública | Sólo muestra nombre, curso, fechas y estado a quien conozca el código; se puede desactivar (*Ajustes > Verificación pública*) |
| Conservación | Certificados: mientras sean evidencia de cumplimiento (no se borran con la baja del usuario). Registros: según `REGISTROS_DIAS` |
| Derechos | Exportación de datos desde la herramienta de privacidad de Moodle (incluye certificados y notificaciones) |

## 4. Comprobación automática

`sudo aulasegura comprobar` revisa los controles técnicos anteriores y devuelve código 1 si alguno falla (apto para monitorización). Resultado esperado en producción: todo `OK`.

```
[ OK ] op.acc.6   Inicio de sesión corporativo con Entra ID (MFA por acceso condicional)
[ OK ] op.acc.6   MFA de Moodle activo para cuentas locales (TOTP)
[ OK ] op.acc.6   Administradores locales con TOTP registrado
[ OK ] op.acc.6   Política de contraseñas (mín. 14, complejidad)
[ OK ] op.acc.6   Bloqueo por intentos fallidos
[ OK ] op.acc.6   Caducidad de sesión por inactividad <= 8 h
[ OK ] op.acc.1   Acceso sólo autenticado (forcelogin) y sin invitados
[ OK ] op.acc.1   Sin autorregistro
[ OK ] mp.com.2   Cookies sólo por HTTPS
[ OK ] op.exp.8   Registro de actividad de Moodle (logstore estándar)
[ OK ] op.exp.8   Retención de registros >= 365 días
[ OK ] op.exp.8   Auditoría a syslog (envío a SIEM)
[ OK ] op.exp.6   Antivirus en subidas de ficheros
[ OK ] mp.s.2     Servicios web y app móvil desactivados
[ OK ] mp.s.2     Sin incrustación en marcos de terceros
[ OK ] op.exp.2   Cron sólo por línea de órdenes
[ OK ] op.exp.2   Rutas ejecutables bloqueadas desde la web (preventexecpath)
[ OK ] mp.com.2   Correo saliente cifrado (TLS)
[ OK ] mp.com.3   Clave de sellado de certificados fuera de la base de datos y protegida
[ OK ] mp.info.4  Todos los certificados conservan su sello
[ OK ] op.exp.2   Cron ejecutado en los últimos 10 minutos
[ OK ] op.exp.2   Depuración desactivada en producción
[ OK ] mp.per.3/4 Hay cursos obligatorios activos
[ OK ] mp.info.6  Copias cifradas con GPG (huella)
[ OK ] mp.info.6  Copia completa en las últimas 48 horas
[ OK ] mp.com.3   Clave de sellado protegida (root:www-data 440)
[ OK ] op.exp.2   El servidor web no puede modificar código ni configuración
[ OK ] mp.com.2   Certificado HTTPS válido al menos 30 días más
[ OK ] mp.com.1   Cortafuegos activo
[ OK ] op.exp.8   auditd activo con las reglas de Aula Segura
[ OK ] op.acc.5   fail2ban activo
[ OK ] op.exp.3   Tareas programadas y copias diarias activas
[ OK ] op.exp.6   Antivirus activo
```
