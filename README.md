# Aula Segura

Plataforma de formación obligatoria en **ciberseguridad y puesto seguro**, previa a la solicitud de accesos. Emite certificados verificables, se conecta a **Microsoft Entra ID** (Active Directory sincronizado con la nube) y está pensada para justificarse en un sistema de **categoría ALTA del Esquema Nacional de Seguridad**.

Está construida sobre **Moodle 5.3 LTS** (soporte de seguridad hasta octubre de 2029), con un plugin propio que añade lo que Moodle no trae: certificados con sello de integridad y verificación pública, notificación de la finalización por parte del propio usuario, reglas de repetición y caducidad, panel de administración, importador de cursos y auditoría en syslog.

![Mi formación](docs/capturas/01-mi-formacion.png)

## Qué hace

**Para cada persona**
- Entra con su cuenta corporativa de Microsoft 365 (MFA por acceso condicional). No hay contraseñas locales.
- Ve en *Mi formación* los cursos que le corresponden, su estado y sus certificados.
- Cursos de 30 a 60 minutos: lecciones que se desbloquean en orden (texto, imágenes, vídeo, audio) y una evaluación final con nota mínima.
- Al aprobar recibe un **certificado PDF** con código y QR de verificación.
- Si el curso lo requiere, **notifica ella misma la finalización** al departamento que concede el acceso o a su responsable (correo con el PDF adjunto). La plataforma no concede accesos ni toca grupos del AD.
- Un curso superado **no se puede repetir** salvo que esté marcado como repetible. Los repetibles pueden caducar (p. ej. a los 12 meses) y renovarse.

**Para administración**
- Panel con resumen, usuarios (estado por curso, filtros por departamento, exportación CSV/Excel), certificados (búsqueda, descarga, revocación con motivo), notificaciones enviadas y cursos.
- Cursos completos con las herramientas de Moodle (vídeos, páginas, cuestionarios, banco de preguntas) **o** importados desde un paquete sencillo (`curso.md` + `media/`) por la web o por línea de órdenes, lo que permite generarlos con IA a partir de una plantilla.
- Asignación automática por audiencia: todos, voluntario o por departamentos (dato de Entra ID).
- Rol «Gestor de formación» separado del administrador del sistema.

**Para operación y ENS**
- Instalador nativo para Ubuntu Server 24.04 LTS: imagen corporativa (nombre, logotipo, color, firmante), **cuenta local de seguridad con contraseña aleatoria de 32 caracteres y TOTP obligatorio**, certificado HTTPS de la organización (PEM o PFX, validado), bastionado, auditoría, copias y cortafuegos.
- Comando `aulasegura` para estado, comprobación de controles ENS, copias y restauración, actualización con copia previa, gestión de gestores, renovación del certificado HTTPS y pruebas de aceptación.
- Documentación de cumplimiento en [docs/ENS-ALTA.md](docs/ENS-ALTA.md).

## Cursos incluidos

| Código | Curso | Duración | Validez |
|---|---|---|---|
| `CIB-VPN` | Uso seguro de la VPN corporativa | 40 min | 12 meses |
| `PUE-EQUIPOS` | Uso seguro de los equipos de trabajo y la infraestructura | 50 min | 12 meses |

Ambos son obligatorios para todo el personal, repetibles al caducar y requieren notificar la finalización (al responsable de Entra ID; los destinatarios fijos se añaden en el panel).

## Instalación rápida

```bash
git clone <este repositorio> aulasegura
cd aulasegura
sudo ./instalar.sh
```

El instalador pregunta los datos de la organización, el certificado HTTPS (primero si ya tenéis uno), SMTP y Entra ID. También admite instalación desatendida (`--config`) y sin Internet (`--fuentes`). Detalles en [docs/instalacion.md](docs/instalacion.md).

Después:

1. Entra con la cuenta local de seguridad y registra el TOTP (se exige en el primer acceso).
2. Registra la aplicación en Entra ID y crea las directivas de acceso condicional: [docs/entra-id.md](docs/entra-id.md).
3. Nombra a los gestores: `sudo aulasegura gestor --anadir persona@dominio`.
4. Revisa los controles: `sudo aulasegura comprobar`.

## Documentación

| Documento | Contenido |
|---|---|
| [docs/instalacion.md](docs/instalacion.md) | Requisitos, instalación interactiva, desatendida y sin Internet, qué configura |
| [docs/entra-id.md](docs/entra-id.md) | Aplicación en Entra ID, permisos, acceso condicional, sincronización |
| [docs/cursos.md](docs/cursos.md) | Cómo crear y mantener cursos (web, paquete, IA), reglas y versiones |
| [docs/formato-curso.md](docs/formato-curso.md) | Referencia del formato `curso.md` |
| [docs/cursos-con-ia.md](docs/cursos-con-ia.md) | Instrucciones listas para pedir un curso a una IA |
| [docs/operacion.md](docs/operacion.md) | Uso diario, comando `aulasegura`, copias, actualizaciones, incidencias |
| [docs/ENS-ALTA.md](docs/ENS-ALTA.md) | Correspondencia con las medidas del ENS (categoría ALTA) y evidencias |
| [docs/arquitectura.md](docs/arquitectura.md) | Componentes, datos que se tratan, flujos |
| [CHANGELOG.md](CHANGELOG.md) | Cambios de cada versión y cómo actualizar desde la anterior |

## Estructura del repositorio

```
instalar.sh                  instalador
aulasegura.conf.ejemplo      fichero de respuestas para instalación desatendida
sistema/                     comando aulasegura, biblioteca común y plantillas (nginx, PHP, systemd, auditoría)
plugins/local_aulasegura     plugin principal de Moodle
plugins/quizaccess_aulasegura regla de acceso a la evaluación (no repetir lo superado)
cursos/                      cursos incluidos y plantilla
entra/                       script de registro en Entra ID
pruebas/aceptacion.php       prueba de aceptación automatizada
docs/                        documentación
```

## Licencia

GPL-3.0-or-later, como Moodle. Ver [LICENSE](LICENSE).
