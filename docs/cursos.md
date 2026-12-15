# Cursos

## Cómo funciona un curso

Cada curso gestionado por Aula Segura tiene, además del contenido de Moodle, una **ficha** con estas reglas:

| Ajuste | Significado |
|---|---|
| Código | Identificador estable (p. ej. `CIB-VPN`). Los certificados se asocian al código, no a un curso concreto: una versión nueva reconoce a quien superó la anterior. |
| Versión | Número de versión del contenido. Se imprime en el certificado. |
| Duración | Entre 30 y 60 minutos. Se valida al importar y al guardar. |
| Nota mínima | Porcentaje para aprobar la evaluación (50–100). |
| Repetible | Si no lo es, una vez superado no se puede volver a hacer (la evaluación queda bloqueada); sólo un gestor puede reiniciar el progreso. |
| Validez | Meses de validez del certificado (0 = no caduca). Se avisa 30 días antes y al caducar. Si es repetible, la persona lo renueva desde *Mi formación*. |
| Audiencia | `todos` (matrícula automática del personal), `voluntario` (se inscribe quien quiera) o `departamentos: Sistemas, Administración`. |
| El usuario notifica la finalización | Muestra el botón «Notificar finalización». |
| Destinatarios | Direcciones a las que se puede notificar (`Nombre <correo>; ...`). |
| Notificar al responsable | Añade como destinatario el responsable que figura en Entra ID. |

El certificado se emite automáticamente cuando **todas las actividades con seguimiento de finalización** del curso están completas (en los cursos importados: todas las lecciones vistas y la evaluación aprobada).

## Cuatro formas de crear un curso

### 1. Con las herramientas de Moodle (administradores)

Editar actividades directamente en Moodle es tarea del administrador del sitio: el rol «Gestor de formación» trabaja con el asistente y los paquetes, cuyo contenido se limpia al importarlo. La plataforma sólo deja activos los módulos que usa (páginas y cuestionarios); el resto se desactiva en `aulasegura configurar` para reducir la superficie de ataque.

1. **Panel de formación > Cursos > Crear curso manualmente**.
2. Añade páginas (vídeos subidos arrastrando el fichero en el editor o enlazados de Stream o YouTube) y un cuestionario con banco de preguntas.
3. Activa en cada actividad la **finalización** (por ejemplo, «ver» en las páginas y «aprobar» en el cuestionario) y, si quieres, restricciones de acceso para que se hagan en orden.
4. Vuelve a **Panel > Cursos**, busca el curso en «Cursos de Moodle no gestionados» y pulsa **Activar en Aula Segura** para rellenar su ficha.

### 2. Con el asistente «Crear curso» (sin Markdown)

**Panel de formación > Crear curso** (requiere el permiso de importar cursos) es un formulario guiado:

1. **Datos del curso**: idioma, título, código, categoría e imagen de portada opcional.
2. **Reglas y audiencia**: duración (30–60 min), nota mínima, intentos, preguntas por intento, repetible, validez, audiencia y notificación.
3. **Traducción (opcional)**: al marcar «Añadir traducción» y elegir el idioma (por defecto inglés), aparece junto a cada texto su campo traducido. Se obtiene un único curso en dos idiomas.
4. **Presentación** y **Lecciones**: cada lección tiene título y contenido con el editor de Moodle, desde el que se suben imágenes, vídeos (mp4, webm, m4v), audio (mp3, ogg) o PDF con los botones de imagen y multimedia. Hay tres lecciones en blanco y el botón «Añadir otra lección»; las que se dejen vacías se ignoran. Para un vídeo de YouTube o Vimeo basta con insertar su enlace: Moodle lo muestra como reproductor. El contenido se limpia antes de guardarse (sin scripts ni código incrustado).
5. **Evaluación final**: al menos 5 preguntas, cada una con 2 a 6 opciones, la casilla «Correcta» y una explicación. Si se marcan varias correctas, la pregunta es de respuesta múltiple.

Al pulsar **Crear curso** se aplican las mismas validaciones que a un paquete y se crea el curso igual que al importar: lecciones que se desbloquean en orden, evaluación al final, finalización y certificado. Después se puede ver el curso o **descargarlo como paquete** (`.zip` con `curso.md`, sus traducciones y la carpeta `media/`) para guardarlo, revisarlo o importarlo en otra instalación. La descarga también está en **Panel > Cursos** para cualquier curso gestionado.

### 3. Con un paquete (rápido y reproducible)

Un paquete es una carpeta (o un `.zip`) con un fichero `curso.md` y, opcionalmente, una carpeta `media/` con vídeos, audios, imágenes y PDF. El formato está en [formato-curso.md](formato-curso.md) y hay una plantilla completa en `cursos/plantilla/` (también se descarga desde **Panel > Importar curso > Descargar plantilla de curso**). Para ofrecer el curso en otro idioma basta con añadir `curso.en.md` (ver [Traducciones](formato-curso.md#traducciones-cursos-en-varios-idiomas)).

- **Web**: Panel > **Importar curso**, sube el `.zip` y elige el modo. Primero aparece una **vista previa**: título en cada idioma, idiomas detectados, lecciones con el número de imágenes, vídeos y audios de cada una, preguntas, errores y avisos. Si todo es correcto, pulsa **Importar** para crear el curso sin volver a subir el fichero (la vista previa caduca si se cierra la sesión).
- **Servidor**: `sudo aulasegura importar-curso /ruta/al/curso` (carpeta o `.zip`). Con `--validar` sólo comprueba.

El importador valida el paquete antes de crear nada (cabecera, duración, preguntas con respuesta correcta, ficheros existentes y de tipo permitido) y avisa si la duración estimada del contenido no encaja con la declarada. Si algo falla durante la creación, deshace el curso a medias.

El curso creado queda en Moodle como cualquier otro. Para cambiarlo, lo habitual es exportarlo como paquete, editarlo e importarlo como versión nueva; un administrador también puede retocarlo en la web.

Se conserva una copia del paquete importado (Panel > Cursos > Paquete) como evidencia del contenido de cada versión.

### 4. Con ayuda de una IA

Pasa a la IA las instrucciones de [cursos-con-ia.md](cursos-con-ia.md) junto con lo que necesitas («curso de 45 minutos sobre uso del correo para el personal de administración, con estos tres casos reales...»). Te devolverá un `curso.md` que puedes revisar, completar con vídeos propios y validar con `--validar` antes de importarlo.

## Idiomas

La plataforma está en español e inglés (y en los idiomas que se añadan con `aulasegura idioma CODIGO`):

- `IDIOMA` en `aulasegura.conf` es el idioma por defecto y `IDIOMAS` (por defecto `es,en`) la lista que se ofrece. `aulasegura configurar` activa el selector de idioma (también en la pantalla de acceso) y el filtro *Contenido multi-idioma*.
- Cada persona elige su idioma en **menú de usuario > Preferencias > Idioma preferido**; se guarda en su perfil.
- Los textos de Aula Segura (Mi formación, panel, certificados, avisos) están en los dos idiomas. Los cursos se muestran en el idioma de la persona si tienen traducción; si no, en su idioma principal.
- El PDF del certificado se genera en el idioma de quien lo descarga; el título del curso queda en el idioma de la persona en el momento de la emisión.

Los cursos incluidos (`cursos/vpn-segura` y `cursos/puesto-seguro`) traen su traducción al inglés.

## Nuevas versiones

Cuando cambie el contenido de un curso:

| Situación | Qué hacer |
|---|---|
| Corrección menor (errata, enlace) | Edítalo directamente en Moodle. |
| Cambio de contenido y nadie lo ha empezado | Importa con modo **reemplazar**. |
| Cambio de contenido con personas que ya lo hicieron | Sube la `version` en `curso.md` e importa con modo **nueva versión**. El curso anterior se archiva oculto con todo su historial; los certificados válidos siguen valiendo. |
| Quieres que todos lo repitan con el contenido nuevo | Además de la nueva versión, revoca los certificados anteriores desde el panel o reduce su validez. |

## Evaluación

- Preguntas de una o varias respuestas correctas. En las de varias, marcar una incorrecta anula la pregunta.
- Con `preguntas: N` cada intento toma N preguntas al azar del banco del curso, y las opciones se barajan.
- Tras cada intento se ve la nota y la explicación de cada pregunta, pero no la respuesta correcta.
- Si alguien agota los intentos sin aprobar, un gestor puede concederle más desde la evaluación (*Excepciones de usuario*) o reiniciar su progreso desde la ficha del usuario en el panel.
