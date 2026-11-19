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

## Tres formas de crear un curso

### 1. Con las herramientas de Moodle (máxima flexibilidad)

1. **Panel de formación > Cursos > Crear curso manualmente**.
2. Añade el contenido que quieras: páginas, vídeos (se suben arrastrando el fichero en el editor o se enlazan de Stream o YouTube), libros, H5P, cuestionarios con banco de preguntas, etc.
3. Activa en cada actividad la **finalización** (por ejemplo, «ver» en las páginas y «aprobar» en el cuestionario) y, si quieres, restricciones de acceso para que se hagan en orden.
4. Vuelve a **Panel > Cursos**, busca el curso en «Cursos de Moodle no gestionados» y pulsa **Activar en Aula Segura** para rellenar su ficha.

### 2. Con un paquete (rápido y reproducible)

Un paquete es una carpeta (o un `.zip`) con un fichero `curso.md` y, opcionalmente, una carpeta `media/` con vídeos, audios, imágenes y PDF. El formato está en [formato-curso.md](formato-curso.md) y hay una plantilla completa en `cursos/plantilla/`.

- **Web**: Panel > **Importar curso**, sube el `.zip`. Marca «Sólo validar» para revisar sin crear nada.
- **Servidor**: `sudo aulasegura importar-curso /ruta/al/curso` (carpeta o `.zip`). Con `--validar` sólo comprueba.

El importador valida el paquete antes de crear nada (cabecera, duración, preguntas con respuesta correcta, ficheros existentes y de tipo permitido) y avisa si la duración estimada del contenido no encaja con la declarada. Si algo falla durante la creación, deshace el curso a medias.

El curso creado queda en Moodle como cualquier otro: después se puede retocar en la web (cambiar un texto, sustituir un vídeo, añadir preguntas al banco).

Se conserva una copia del paquete importado (Panel > Cursos > Paquete) como evidencia del contenido de cada versión.

### 3. Con ayuda de una IA

Pasa a la IA las instrucciones de [cursos-con-ia.md](cursos-con-ia.md) junto con lo que necesitas («curso de 45 minutos sobre uso del correo para el personal de administración, con estos tres casos reales...»). Te devolverá un `curso.md` que puedes revisar, completar con vídeos propios y validar con `--validar` antes de importarlo.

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
