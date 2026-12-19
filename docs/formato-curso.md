# Formato de paquete de curso

Un curso es una carpeta con:

```
mi-curso/
├── curso.md          obligatorio (idioma principal)
├── curso.en.md       opcional: traducción al inglés (una por idioma)
└── media/            opcional: vídeos, audios, imágenes, PDF
    ├── intro.mp4
    └── esquema.png
```

Se puede importar la carpeta o un `.zip` con ese contenido (en la raíz o dentro de una única subcarpeta). Desde **Panel de formación > Importar curso** se puede descargar una plantilla completa en `.zip` (con `curso.md`, `curso.en.md` y ficheros de ejemplo); la misma plantilla está en `cursos/plantilla/`.

## Estructura de `curso.md`

```markdown
---
cabecera (clave: valor)
---

Presentación del curso.

# Título de la lección 1
Contenido...

# Título de la lección 2
Contenido...

# Cuestionario
## Pregunta 1
- [ ] opción
- [x] opción correcta
> explicación
```

### Cabecera

| Clave | Obligatoria | Valores | Por defecto |
|---|---|---|---|
| `codigo` | sí | Mayúsculas, números y guiones, 2–31 caracteres (`CIB-VPN`) | |
| `titulo` | sí | Texto | |
| `duracion` | sí | Minutos, entre 30 y 60 | |
| `categoria` | | Categoría de cursos de Moodle (se crea si no existe) | Formación |
| `version` | | Entero ≥ 1 | 1 |
| `repetible` | | `si` / `no` | no |
| `validez_meses` | | 0 = no caduca | 0 |
| `audiencia` | | `todos`, `voluntario`, `departamentos: A, B` | todos |
| `notificar` | | `si` / `no` | no |
| `destinatarios` | si `notificar: si` y no hay responsable | `Nombre <correo>; Nombre <correo>` | |
| `notificar_responsable` | | `si` / `no` | no |
| `nota_minima` | | 50–100 | 80 |
| `intentos` | | 0 (ilimitados) a 10 | 3 |
| `preguntas` | | Preguntas por intento (al azar). 0 = todas | 0 |
| `autor` | | Texto informativo | |
| `idioma` | | Código del idioma de `curso.md` (`es`, `en`, `ca`, `gl`, `eu`…) | es |
| `portada` | | Imagen de la tarjeta del curso en *Mi formación* (`media/portada.png`; png, jpg, gif o webp) | |

### Presentación

El texto entre la cabecera y la primera lección es la descripción del curso: se muestra al principio de la página del curso (sección *General*) y en la ficha del curso en Moodle.

### Lecciones

Cada encabezado de nivel 1 (`# Título`) inicia una lección, que se convierte en una página de Moodle. Las lecciones se desbloquean en orden y la evaluación se abre al verlas todas. Dentro de una lección se puede usar Markdown normal: subtítulos `##`, listas, tablas, negritas, enlaces, imágenes y bloques de código.

> No empieces ninguna línea de texto normal con `# ` dentro de una lección: se interpretaría como una lección nueva.

**Imágenes y documentos** del paquete: `![descripción](media/esquema.png)` o `[Descargar guía](media/guia.pdf)`.

**Vídeo y audio**, en una línea propia:

```
:::video media/intro.mp4 Título opcional
:::video https://www.youtube.com/watch?v=XXXX Título opcional
:::video https://empresa.sharepoint.com/... (enlace de inserción de Stream)
:::audio media/podcast.mp3 Título opcional
```

Formatos de fichero admitidos: mp4, webm, m4v, mp3, ogg, png, jpg, jpeg, gif, webp, pdf (SVG no se admite porque puede contener código ejecutable). Para vídeos grandes, comprueba el tamaño máximo de subida configurado en la instalación (1 GB por defecto).

**Bloques destacados**:

```
:::aviso Título opcional
Texto en Markdown.
:::
```

| Bloque | Aspecto | Uso |
|---|---|---|
| `aviso` | amarillo | advertencias |
| `importante` | rojo | lo imprescindible |
| `consejo` | verde | recomendaciones, resúmenes |
| `ejemplo` | gris | casos prácticos |
| `nota` | azul | aclaraciones |

Los bloques también se pueden escribir con su nombre en inglés: `warning`, `important`, `tip`, `example` y `note`.

**HTML**: dentro de una lección se puede usar HTML (se limpia al importar). Las imágenes y enlaces a ficheros del paquete se pueden escribir también como `<img src="media/esquema.png" alt="...">`. Es el formato que usa la exportación de cursos (*Descargar como paquete*).

### Cuestionario

Empieza con `# Cuestionario` (también valen `# Evaluación`, `# Test` y, en las traducciones, `# Quiz` o `# Assessment`). Cada pregunta:

```
## Texto de la pregunta (puede seguir en las líneas siguientes)
- [ ] Opción incorrecta
- [x] Opción correcta
- [ ] Opción incorrecta
> Explicación que se muestra al revisar el intento.
```

- Al menos 5 preguntas en el banco.
- Al menos 2 opciones por pregunta y al menos una marcada `[x]`.
- Varias `[x]` = pregunta de respuesta múltiple (máximo 5 correctas y no todas). Conviene indicarlo en el enunciado («Marca todas las correctas»).
- Verdadero/falso: dos opciones, `Verdadero` y `Falso`.

## Traducciones (cursos en varios idiomas)

Un mismo curso puede ofrecerse en varios idiomas con **un único curso en Moodle y un único certificado**. Cada persona ve el curso en el idioma que tenga elegido en sus preferencias (*menú de usuario > Preferencias > Idioma preferido*) o en el selector de idioma.

1. Indica en `curso.md` su idioma con `idioma: es` (si no se indica, se entiende español).
2. Añade junto a él un fichero por idioma: `curso.en.md`, `curso.ca.md`…
3. La traducción tiene **la misma estructura** que `curso.md`: la misma presentación, las mismas lecciones en el mismo orden, el mismo número de preguntas y, en cada pregunta, las mismas opciones con las mismas correctas.
4. En su cabecera sólo cuenta `titulo` (el resto de ajustes se toma de `curso.md`; si se pone otra clave, se avisa y se ignora). Puede usar los mismos ficheros de `media/` o los suyos propios.

```markdown
---
titulo: Safe use of the corporate VPN
---

Course introduction...

# What the VPN is and why it is so sensitive
...

# Quiz

## Question...
- [ ] option
- [x] correct option
> explanation
```

Si la estructura no coincide (otro número de lecciones o preguntas, opciones distintas o correctas en otro sitio), el paquete **no se importa** y se indica qué falla, por ejemplo: «Traducción «en»: tiene 7 lecciones y curso.md tiene 6.».

Cómo se ve en Moodle:

- Los títulos del curso, de las lecciones y de las secciones se guardan con el filtro *Contenido multi-idioma* de Moodle (`<span lang="es" class="multilang">…</span><span lang="en" class="multilang">…</span>`), que `aulasegura configurar` deja activado.
- El contenido de las lecciones, la presentación, los enunciados, las opciones y las explicaciones se guardan con todas sus versiones en un contenedor `<div class="aulasegura-i18n">` con un bloque por idioma (`<div lang="en">…</div>`). Sólo se muestra el del idioma de la persona; si no hay versión en su idioma, se muestra la del idioma principal. Se puede seguir editando con el editor de Moodle.
- El certificado guarda el título del curso en el idioma de la persona en el momento de emitirlo.

Si prefieres no traducir dentro del mismo paquete, también puedes crear un curso distinto para cada idioma (con otro `codigo`); en ese caso cada uno tendrá su propio certificado.

## Validación

```bash
sudo aulasegura importar-curso ./mi-curso --validar
```

Muestra el resumen (idiomas, lecciones, preguntas, ficheros, duración estimada) y los errores o avisos; también comprueba que cada traducción tiene la misma estructura que `curso.md`. En la web, **Importar curso** muestra siempre esta vista previa antes de crear nada. La duración estimada se calcula con unas 130 palabras por minuto de lectura, 4 minutos por vídeo y algo menos de un minuto por pregunta; si se aleja más de un 50 % de la declarada, se avisa.
