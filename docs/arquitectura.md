# Arquitectura

## Componentes

```
                 ┌──────────────── Ubuntu Server 24.04 LTS ─────────────────┐
 Navegador ─443─►│ nginx (TLS, HSTS, límites)                               │
                 │   └─► PHP-FPM 8.3 ─► Moodle 5.3 LTS                       │
                 │                       ├─ auth_oidc + local_o365 (Microsoft)│──► Entra ID / Graph
                 │                       ├─ local_aulasegura                  │──► Relé SMTP
                 │                       └─ quizaccess_aulasegura             │
                 │   PostgreSQL 17   ClamAV   rsyslog ──────────────────────────► SIEM (opcional)
                 │   systemd: cron (1 min), copia (diaria)   auditd   ufw     │
                 └──────────────────────────────────────────────────────────┘
```

| Componente | Origen | Función |
|---|---|---|
| Moodle 5.3 LTS | github.com/moodle/moodle, rama `MOODLE_503_STABLE` | Cursos, actividades, cuestionarios, banco de preguntas, finalización, registros, MFA (tool_mfa) |
| auth_oidc, local_o365 | github.com/microsoft/o365-moodle, rama `MOODLE_503_STABLE` | Inicio de sesión con Entra ID y sincronización de usuarios |
| local_aulasegura | este repositorio | Fichas de curso, audiencias, certificados, notificación, panel, importador, auditoría a syslog, registro obligatorio de TOTP para cuentas locales |
| quizaccess_aulasegura | este repositorio | Impide nuevos intentos de evaluación a quien ya superó el curso (salvo repetición) |

## Plugin `local_aulasegura`

| Clase | Responsabilidad |
|---|---|
| `curso` | Ficha de curso, destinatarios, cohorte y métodos de matriculación (cohorte para obligatorios, autoinscripción para voluntarios) |
| `audiencia` | Calcula quién debe hacer cada curso (todos / departamentos) y sincroniza la cohorte cada 15 minutos |
| `progreso` | Estado de cada persona (pendiente, en curso, completado, caducado, revocado), detección de finalización, reinicio para repetir |
| `certificado` | Emisión, código, sello HMAC, PDF, revocación, caducidad y avisos |
| `notificador` | Envío de la notificación de finalización a destinatarios permitidos, con PDF y copia al usuario |
| `informe` | Consultas del panel y exportaciones |
| `importador\paquete`, `conversor`, `constructor` | Lectura y validación de `curso.md`, Markdown a HTML con ficheros embebidos, creación del curso en Moodle (páginas, evaluación, banco de preguntas, finalización y restricciones) |
| `auditoria` | Observador de todos los eventos de Moodle que escribe a syslog los relevantes |
| `mfa` | Obliga a las cuentas locales a registrar TOTP antes de usar la plataforma, con un aviso fijo, y suspende las que no lo hacen a tiempo |

### Tablas

| Tabla | Contenido |
|---|---|
| `local_aulasegura_curso` | Ficha de cada curso (código, versión, duración, repetible, validez, audiencia, notificación, nota mínima) |
| `local_aulasegura_cert` | Certificados con copia de los datos del titular y del curso en el momento de la emisión, estado y sello |
| `local_aulasegura_notif` | Notificaciones de finalización enviadas |

### Flujo de un curso obligatorio

1. Entra ID → `local_o365` crea o actualiza el usuario (departamento, puesto, responsable).
2. La tarea de audiencias añade al usuario a la cohorte del curso → `enrol_cohort` lo matricula.
3. El usuario ve las lecciones en orden; Moodle marca cada una como vista.
4. Aprueba la evaluación → Moodle marca la actividad como superada → `observador` comprueba que todo está completo y marca el curso como finalizado → `certificado::emitir`.
5. El usuario recibe un aviso, descarga el PDF y, si el curso lo exige, pulsa «Notificar finalización».
6. Si el curso tiene validez, la tarea diaria lo caduca, avisa y (si es repetible) permite repetirlo.

Si la persona deja de pertenecer a la audiencia o se deshabilita en Entra ID, su matrícula se **suspende** (no se borra): el historial y los certificados se conservan.
