# Formato de paquete de curso

Un curso es una carpeta con:

```
mi-curso/
├── curso.md          obligatorio
└── media/            opcional: vídeos, audios, imágenes, PDF
    ├── intro.mp4
    └── esquema.png
```

Se puede importar la carpeta o un `.zip` con ese contenido (en la raíz o dentro de una única subcarpeta).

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

### Presentación

El texto entre la cabecera y la primera lección es la descripción del curso.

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

### Cuestionario

Empieza con `# Cuestionario` (también valen `# Evaluación` o `# Test`). Cada pregunta:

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

## Validación

```bash
sudo aulasegura importar-curso ./mi-curso --validar
```

Muestra el resumen (lecciones, preguntas, ficheros, duración estimada) y los errores o avisos. La duración estimada se calcula con unas 130 palabras por minuto de lectura, 4 minutos por vídeo y algo menos de un minuto por pregunta; si se aleja más de un 50 % de la declarada, se avisa.
