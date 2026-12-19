# Aula Segura

[English](README.md) · **Español**

Aula Segura es una plataforma de formación obligatoria en **ciberseguridad y puesto seguro** que se completa antes de solicitar accesos. Emite certificados verificables, se conecta a **Microsoft Entra ID** y viene bastionada de serie: MFA, roles con permisos mínimos, evidencias selladas, copias cifradas, auditoría y comprobación automática de seguridad.

Está construida sobre **Moodle 5.3 LTS** (soporte de seguridad hasta octubre de 2029) con plugins propios. Añaden lo que Moodle no trae: certificados con sello de integridad y verificación pública, notificación de la finalización por parte del propio usuario, reglas de repetición y caducidad, panel de administración, asistente e importador de cursos, un tema en blanco y negro con modo claro y oscuro, y auditoría en syslog.

![Pantalla de acceso con el logotipo de la organización](docs/capturas/01-acceso.png)

<table>
  <tr>
    <td width="50%"><img src="docs/capturas/02-mi-formacion.png" alt="Mi formación, modo claro"></td>
    <td width="50%"><img src="docs/capturas/06-mi-formacion-oscuro.png" alt="Mi formación, modo oscuro"></td>
  </tr>
  <tr>
    <td align="center"><em>Mi formación: cursos asignados, progreso y certificados</em></td>
    <td align="center"><em>La misma página en modo oscuro</em></td>
  </tr>
</table>

## Índice

- [Qué hace](#qué-hace)
- [Capturas](#capturas)
- [Requisitos](#requisitos)
- [Instalación](#instalación)
- [Después de instalar](#después-de-instalar)
- [Apariencia e imagen corporativa](#apariencia-e-imagen-corporativa)
- [Idiomas](#idiomas)
- [Crear cursos](#crear-cursos)
- [Cursos incluidos](#cursos-incluidos)
- [Operación diaria](#operación-diaria)
- [Probar sin Entra ID](#probar-sin-entra-id)
- [Documentación](#documentación)
- [Estructura del repositorio](#estructura-del-repositorio)
- [Licencia](#licencia)

## Qué hace

**Para cada persona**
- Entra con su cuenta corporativa de Microsoft 365, con MFA por acceso condicional. El personal no tiene contraseñas locales.
- **Mi formación** muestra los cursos que le corresponden, su estado, su progreso y sus certificados.
- Cursos de 30 a 60 minutos. Las lecciones se desbloquean en orden y admiten texto, imágenes, vídeo, audio y PDF. Una evaluación final exige una nota mínima.
- Al aprobar recibe un **certificado PDF** con código y QR de verificación.
- Si el curso lo requiere, **notifica ella misma la finalización** al departamento que concede el acceso o a su responsable, por correo con el PDF adjunto. La plataforma no concede accesos ni toca grupos del AD.
- Un curso superado **no se puede repetir** salvo que esté marcado como repetible. Los repetibles pueden caducar (por ejemplo, a los 12 meses) y renovarse.
- Cada persona elige **español o inglés** y modo **claro, oscuro o automático**. Las dos preferencias se guardan en su perfil.

**Para administración y gestores de formación**
- Panel de formación con menú lateral: un inicio con lo que necesita atención, un **catálogo de cursos** con todos los cursos, su estado (publicado, oculto, archivado, sin configurar) y a quién se publican, y una página por curso (lápiz) con su audiencia, personas, ajustes, contenido e historial.
- Usuarios con búsqueda, filtros (departamento, estado, curso, tipo de cuenta), agrupación, paginación, recordatorios y matrícula manual en bloque, y exportación CSV/Excel. Certificados (búsqueda, descarga, revocación con motivo), avisos de finalización y gestores de formación.
- Cuatro formas de crear un curso: con las herramientas de Moodle, con el **asistente «Crear curso»** (sin Markdown), con un **paquete** sencillo (`curso.md` + `media/`) subido por la web o por línea de órdenes, o con ayuda de una IA a partir de una plantilla.
- **Cursos bilingües**: un mismo curso puede llevar contenido en español y en inglés, y cada persona lo ve en su idioma.
- Importación con **vista previa** antes de crear nada y **exportación** de cualquier curso gestionado como paquete.
- Asignación automática por audiencia: todos, voluntario o por departamentos (dato de Entra ID), y por tipo de cuenta en cada curso. Las cuentas nuevas o modificadas se matriculan al momento.
- Rol «Gestor de formación» separado del administrador del sistema.
- Página **Apariencia** para subir el logotipo, el logotipo compacto, el icono del navegador y la imagen de acceso, y para elegir el color principal, el color de acento, el modo de color por defecto y los textos.

**Para operación y seguridad**
- Instalador visual para Ubuntu Server 24.04 LTS. Comprueba todas las dependencias antes de cambiar nada, muestra una barra de progreso de 16 pasos, resume lo que va a instalar y pide confirmación.
- **Cuenta local de seguridad** con contraseña aleatoria de 32 caracteres y **TOTP obligatorio**, certificado HTTPS de la organización (PEM o PFX, validado), bastionado, auditoría, copias cifradas y firmadas, y cortafuegos.
- Sesión cerrada tras 1 h de inactividad por defecto (de 30 min a 4 h, configurable por el administrador), límite de sesiones simultáneas, página **Mis dispositivos** con los accesos de los últimos 90 días y cierre de sesiones, y aviso de privacidad obligatorio con el contacto del DPO.
- SSH endurecido sin dejar a nadie fuera (las contraseñas sólo se desactivan si una cuenta de administración tiene clave) y, si se indica, limitado a la red de administración (`SSH_ORIGEN`).
- Comando `aulasegura` para estado, comprobación de controles de seguridad (incluido el informe de seguridad de Moodle), copias (propias u opcionales con una herramienta externa) y restauración, actualización con instantánea, comprobación y vuelta atrás automática, versiones de Moodle fijadas por el administrador, gestores, apariencia, idiomas, renovación del certificado HTTPS y pruebas de aceptación.
- Cada medida de seguridad, cómo se comprueba y qué evidencia deja: [docs/seguridad.md](docs/seguridad.md).

## Capturas

| | |
|---|---|
| ![Lección](docs/capturas/03-leccion.png) | ![Lección en inglés](docs/capturas/08-lesson-en.png) |
| Una lección, con el índice del curso | La misma lección para alguien que eligió inglés |
| ![Panel](docs/capturas/10-panel-resumen.png) | ![Panel en modo oscuro](docs/capturas/18-panel-oscuro.png) |
| Panel de formación | Panel en modo oscuro |
| ![Usuarios](docs/capturas/11-panel-usuarios.png) | ![Certificados](docs/capturas/13-panel-certificados.png) |
| Usuarios y su estado en cada curso | Certificados emitidos |
| ![Asistente Crear curso](docs/capturas/15-crear-curso.png) | ![Importar con vista previa](docs/capturas/16-importar.png) |
| Asistente «Crear curso» | Importar un paquete, con vista previa |
| ![Apariencia](docs/capturas/17-apariencia.png) | ![Verificación de certificado](docs/capturas/04-verificacion.png) |
| Apariencia: logotipos, colores, modo y textos | Verificación pública de un certificado |

<p align="center">
  <img src="docs/capturas/09-movil.png" alt="Móvil, modo claro" width="260">
  &nbsp;&nbsp;
  <img src="docs/capturas/09-movil-oscuro.png" alt="Móvil, modo oscuro" width="260">
</p>

<details>
<summary>Más capturas</summary>

| | |
|---|---|
| ![Pantalla de acceso en modo oscuro](docs/capturas/05-acceso-oscuro.png) | Pantalla de acceso en modo oscuro |
| ![Mi formación en inglés](docs/capturas/07-my-training-en.png) | Mi formación en inglés |
| ![Ficha de formación de una persona](docs/capturas/12-panel-usuario.png) | Ficha de formación de una persona |
| ![Cursos gestionados](docs/capturas/14-panel-cursos.png) | Cursos gestionados |
| ![Curso creado con el asistente](docs/capturas/19-curso-creado.png) | Curso creado con el asistente |
| ![Certificado en PDF](docs/capturas/certificado.png) | Certificado en PDF |

</details>

<details>
<summary>Antes y después del rediseño</summary>

| Antes | Después |
|---|---|
| ![Antes](docs/capturas/antes/mi-formacion.png) | ![Después](docs/capturas/02-mi-formacion.png) |
| ![Antes](docs/capturas/antes/panel-resumen.png) | ![Después](docs/capturas/10-panel-resumen.png) |

</details>

## Requisitos

- **Ubuntu Server 24.04 LTS** (x86_64 o aarch64), instalación mínima recién hecha, con acceso root. Ubuntu 26.04 no tiene soporte por ahora: sólo trae PHP 8.5, que Moodle 5.3 aún no admite, y la comprobación previa se detiene.
- Como mínimo 2 vCPU, 4 GB de RAM y 20 GB libres; 4 vCPU, 8 GB y 50 GB o más si los cursos llevan muchos vídeos.
- Un nombre DNS para la plataforma (por ejemplo `formacion.ejemplo.es`) y, en producción, un certificado HTTPS para él.
- Salida HTTPS durante la instalación a `github.com`, `download.moodle.org`, `packaging.moodle.org`, `apt.postgresql.org` y `www.postgresql.org`, además de los repositorios de Ubuntu. Con Entra ID, también `login.microsoftonline.com` y `graph.microsoft.com`. Se puede instalar sin Internet con `--fuentes`.
- Opcional: un servidor SMTP para las notificaciones y un inquilino de Microsoft Entra ID para el inicio de sesión único.

El instalador comprueba todo esto antes de cambiar nada.

## Instalación

Instala una release publicada, no `main`: `main` tiene trabajo aún sin publicar. Estas órdenes clonan la última release de [Releases](https://github.com/THRaven426/aulasegura/releases/latest):

```bash
VERSION=$(basename "$(curl -fsSLI -o /dev/null -w '%{url_effective}' https://github.com/THRaven426/aulasegura/releases/latest)")
git clone --depth 1 --branch "$VERSION" https://github.com/THRaven426/aulasegura.git
cd aulasegura
sudo ./instalar.sh --comprobar   # opcional: sólo comprueba requisitos, no cambia nada
sudo ./instalar.sh
```

Para una versión concreta, pon su etiqueta (por ejemplo `git clone --branch v1.1.1 --depth 1 ...`). Si la copia no es una release, la comprobación previa lo avisa.

El sitio usa por defecto los puertos 443 (HTTPS) y 80 (redirige a HTTPS). Si están ocupados, el instalador pregunta otros (`PUERTO_HTTPS` y `PUERTO_HTTP` en el fichero de respuestas); con un puerto HTTPS distinto de 443 la dirección pasa a ser `https://nombre:puerto/`.

El instalador trabaja en 16 pasos:

1. **Comprobación previa**: versión de Aula Segura (release o desarrollo), sistema, memoria, disco, paquetes y versiones, puertos, DNS y acceso a la red. Lo que impide instalar aparece en rojo y no se cambia nada.
2. **Preguntas**: organización, apariencia (color, modo, logotipo e imágenes, textos de acceso), idiomas, cuenta local de seguridad, privacidad (contacto del DPO y política propia), sesiones, acceso SSH, SMTP, Entra ID, operación y certificado HTTPS. Lo que se deje en blanco se puede configurar después.
3. **Resumen y confirmación**: qué va a instalar y qué servicios y ficheros va a tocar; pregunta antes de seguir.
4. a 15. Paquetes, configuración, HTTPS, base de datos, Moodle y plugins, idiomas, servidor web, tareas programadas, copias, auditoría, cortafuegos y cursos incluidos. Una barra de progreso y un indicador muestran qué se está haciendo; el registro completo queda en `/var/log/aulasegura/instalacion.log`.
16. **Verificación final**: extensiones de PHP, servicios, `nginx -t`, una petición HTTPS al sitio y la comprobación de controles de seguridad.

<p align="center"><img src="docs/capturas/instalador-1-comprobacion.png" alt="Comprobación previa del instalador" width="720"></p>

<details>
<summary>Resumen antes de instalar y verificación final</summary>

<p align="center"><img src="docs/capturas/instalador-2-resumen.png" alt="Resumen y confirmación del instalador" width="720"></p>
<p align="center"><img src="docs/capturas/instalador-3-final.png" alt="Verificación final del instalador" width="720"></p>

</details>

Opciones útiles:

| Opción | Qué hace |
|---|---|
| `--comprobar` | Sólo comprueba requisitos y dependencias. Código 0: se puede instalar. |
| `--config FICHERO` | Instalación desatendida con un fichero de respuestas (ver [aulasegura.conf.ejemplo](aulasegura.conf.ejemplo)). Implica `--si`. |
| `--si` | No pide la confirmación final. |
| `--fuentes DIR` | Instala sin Internet con copias locales de Moodle, de los plugins de Microsoft y de los idiomas. |
| `--sin-cursos` | No importa los cursos incluidos. |
| `--sin-cortafuegos` | No configura ufw. |
| `--pruebas` | Permite instalar sin systemd, sólo para contenedores de pruebas. Sin ella, un servidor sin systemd se rechaza. |

Todos los detalles en [docs/instalacion.md](docs/instalacion.md).

## Después de instalar

1. Entra con la cuenta local de seguridad (los datos están en `/root/aulasegura-credenciales.txt`) y registra el TOTP. Se exige en el primer acceso.
2. Registra la aplicación en Entra ID y crea las directivas de acceso condicional: [docs/entra-id.md](docs/entra-id.md).
3. Nombra a los gestores: `sudo aulasegura gestor --anadir persona@dominio`.
4. Revisa los controles: `sudo aulasegura comprobar`.

## Apariencia e imagen corporativa

El aspecto por defecto es **blanco y negro**, con modo claro, modo oscuro y modo automático según el dispositivo. Cada persona puede cambiarlo desde el icono de sol/luna de la barra superior.

La imagen de la organización se configura en tres sitios:

- **Al instalar**: el instalador pregunta si quieres cargar un logotipo, una imagen de acceso y un icono del navegador (PNG, JPG o WebP, hasta 5 MB), un color principal y un color de acento.
- **En la web**: *Panel de formación > Apariencia* (administradores del sitio). Sube o sustituye imágenes, elige colores y edita el texto de bienvenida en español e inglés y el texto del pie. Los cambios se aplican a todos al guardar.
- **En el servidor**: `sudo aulasegura apariencia` hace las mismas preguntas que el instalador.

Los colores se validan y, en modo oscuro, se usa automáticamente una variante más clara del color principal para mantener el contraste.

## Idiomas

La plataforma está en **español e inglés**, y se pueden añadir más idiomas con `sudo aulasegura idioma CODIGO` (por ejemplo `ca`, `gl`, `eu`).

- `IDIOMA` en `/etc/aulasegura/aulasegura.conf` es el idioma por defecto e `IDIOMAS` (por defecto `es,en`) la lista que se ofrece. El selector de idioma aparece también en la pantalla de acceso.
- Cada persona elige su idioma en *Menú de usuario > Preferencias > Idioma preferido*.
- Las páginas de Aula Segura (Mi formación, panel, certificados, avisos) están traducidas. Los cursos se muestran en el idioma de la persona si tienen traducción y, si no, en su idioma principal.
- El PDF del certificado se genera en el idioma de quien lo descarga.

## Crear cursos

| Forma | Para qué |
|---|---|
| **Asistente «Crear curso»** (*Panel > Crear curso*) | Crear un curso completo desde el navegador: lecciones con imágenes, vídeo, audio y PDF desde el editor, preguntas con explicación y, si se quiere, la traducción al inglés de cada campo. |
| **Paquete** (`curso.md` + `media/`, y opcionalmente `curso.en.md`) | Cursos reproducibles y versionados. Sube el `.zip` en *Panel > Importar curso*, revisa la vista previa e importa. O ejecuta `sudo aulasegura importar-curso RUTA`. |
| **Con una IA** | Pasa a una IA las instrucciones de [docs/cursos-con-ia.md](docs/cursos-con-ia.md) y recibe un `curso.md` para revisar y validar. |
| **Herramientas de Moodle** | Para administradores del sitio, cuando las otras formas no cubren algo. |

La plantilla con ejemplos se descarga desde la página de importación o se copia con `sudo aulasegura exportar-plantilla DIR`. Cualquier curso gestionado se puede exportar de nuevo como paquete. Cada importación se valida antes (cabecera, duración, preguntas con respuesta correcta, ficheros existentes y de tipo permitido) y crea una versión nueva sin perder la anterior.

Ver [docs/cursos.md](docs/cursos.md) y [docs/formato-curso.md](docs/formato-curso.md).

## Cursos incluidos

| Código | Curso | Duración | Validez | Idiomas |
|---|---|---|---|---|
| `CIB-VPN` | Uso seguro de la VPN corporativa | 40 min | 12 meses | es, en |
| `PUE-EQUIPOS` | Uso seguro de los equipos de trabajo y la infraestructura | 50 min | 12 meses | es, en |

Ambos son obligatorios para todo el personal, repetibles al caducar y requieren notificar la finalización (al responsable de Entra ID; los destinatarios fijos se añaden en el panel).

## Operación diaria

```bash
sudo aulasegura estado          # resumen de la plataforma y los servicios
sudo aulasegura comprobar       # comprobación de controles de seguridad
sudo aulasegura copia           # copia cifrada con GPG y firmada
sudo aulasegura actualizar --simular  # qué cambiaría al actualizar, sin tocar nada
sudo aulasegura actualizar      # actualiza Moodle y plugins (instantánea, comprobación y vuelta atrás automática)
sudo aulasegura actualizar --deshacer  # vuelve a la última instantánea
sudo aulasegura versiones disponibles  # versiones nuevas de Moodle y de los plugins de Microsoft
sudo aulasegura versiones fijar moodle v5.3.3  # fija la versión que instalará «actualizar»
sudo aulasegura apariencia      # colores, modo, logotipo, imágenes y textos
sudo aulasegura idioma en ca    # instala o actualiza paquetes de idioma
sudo aulasegura prueba          # prueba de aceptación automatizada
sudo aulasegura ayuda           # todas las órdenes
```

Ver [docs/operacion.md](docs/operacion.md).

## Probar sin Entra ID

Entra ID hace falta en producción, pero no para evaluar la plataforma. En una máquina de pruebas, instala con normalidad dejando Entra ID para después y permite las cuentas locales poniendo `AUDIENCIA_AUTH="oidc,manual"` en `/etc/aulasegura/aulasegura.conf` y ejecutando `sudo aulasegura configurar`. Los usuarios locales creados a mano reciben entonces los cursos como cualquier otra persona. Detalles en [docs/instalacion.md](docs/instalacion.md#probar-sin-entra-id).

## Documentación

| Documento | Contenido |
|---|---|
| [docs/manual/](docs/manual/README.md) | **Manual de uso**: qué preparar antes de instalar, el panel de formación, cursos, personas, certificados, configuración y preguntas frecuentes |
| [docs/instalacion.md](docs/instalacion.md) | Requisitos, instalación interactiva, desatendida y sin Internet, qué configura |
| [docs/entra-id.md](docs/entra-id.md) | Aplicación en Entra ID, permisos, acceso condicional, sincronización |
| [docs/cursos.md](docs/cursos.md) | Cómo crear y mantener cursos (asistente, paquete, IA), idiomas, reglas y versiones |
| [docs/formato-curso.md](docs/formato-curso.md) | Referencia del formato `curso.md`, con traducciones |
| [docs/cursos-con-ia.md](docs/cursos-con-ia.md) | Instrucciones listas para pedir un curso a una IA |
| [docs/operacion.md](docs/operacion.md) | Uso diario, comando `aulasegura`, copias, actualizaciones, incidencias |
| [docs/seguridad.md](docs/seguridad.md) | Medidas de seguridad, comprobación automática, evidencias y desarrollo seguro |
| [docs/arquitectura.md](docs/arquitectura.md) | Componentes, datos que se tratan, flujos |
| [CHANGELOG.md](CHANGELOG.md) | Cambios de cada versión y cómo actualizar |
| [SECURITY.md](SECURITY.md) | Cómo informar de una vulnerabilidad en privado |

## Estructura del repositorio

```
instalar.sh                    instalador
aulasegura.conf.ejemplo        fichero de respuestas para instalación desatendida
sistema/                       comando aulasegura, biblioteca común y plantillas (nginx, PHP, systemd, auditoría)
plugins/local_aulasegura       plugin principal de Moodle (Mi formación, panel, certificados, asistente e importador)
plugins/theme_aulasegura       tema en blanco y negro con modo claro/oscuro e imagen corporativa
plugins/quizaccess_aulasegura  regla de acceso a la evaluación (no repetir lo superado)
cursos/                        cursos incluidos y plantilla de curso
entra/                         script de registro en Entra ID
pruebas/aceptacion.php         prueba de aceptación automatizada
pruebas/sistema/               pruebas del instalador y la biblioteca común (bash pruebas/sistema/probar.sh)
docs/                          documentación y capturas
```

## Licencia

GPL-3.0-or-later, como Moodle. Ver [LICENSE](LICENSE).
