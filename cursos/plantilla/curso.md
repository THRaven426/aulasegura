---
codigo: CIB-EJEMPLO
titulo: Título del curso
categoria: Ciberseguridad
version: 1
duracion: 30
repetible: no
validez_meses: 0
audiencia: voluntario
notificar: no
destinatarios: Sistemas <sistemas@ejemplo.local>; Seguridad <seguridad@ejemplo.local>
notificar_responsable: no
nota_minima: 80
intentos: 3
preguntas: 5
autor: Nombre de quien lo redacta
idioma: es
portada: media/ejemplo.png
---

Texto de presentación del curso (lo que aparece en la ficha del curso): qué se aprende, para quién es y por qué importa. Puede tener **negritas**, listas y enlaces.

Para ofrecer el curso también en inglés, añade junto a este fichero un `curso.en.md` con la misma estructura (mismas lecciones, mismas preguntas y mismas opciones correctas, en el mismo orden). Cada persona verá el curso en el idioma que tenga elegido en sus preferencias.

# Primera lección

Cada encabezado de nivel 1 (`# `) es una lección y se convierte en una página del curso. Las lecciones se desbloquean en orden.

Dentro de una lección puedes usar subtítulos de nivel 2, listas, tablas, imágenes y bloques destacados.

## Un subtítulo

- Elemento de lista
- Otro elemento

| Columna A | Columna B |
|-----------|-----------|
| Dato 1    | Dato 2    |

![Descripción de la imagen](media/ejemplo.png)

:::aviso Título opcional del bloque
Bloque amarillo de advertencia.
:::

:::importante
Bloque rojo para lo imprescindible.
:::

:::consejo
Bloque verde para recomendaciones.
:::

:::ejemplo Caso práctico
Bloque gris para ejemplos y casos reales.
:::

:::nota
Bloque azul para aclaraciones.
:::

# Segunda lección con vídeo

Un vídeo incluido en el paquete (carpeta media/):

:::video media/video-ejemplo.mp4 Título del vídeo

Un vídeo publicado en otra plataforma (YouTube, Vimeo o Microsoft Stream):

:::video https://www.youtube.com/watch?v=XXXXXXXXXXX Título del vídeo

Un audio:

:::audio media/podcast.mp3 Título del audio

# Cuestionario

## Pregunta con una única respuesta correcta
- [ ] Opción incorrecta
- [x] Opción correcta
- [ ] Opción incorrecta
> Explicación que verá la persona al revisar el intento.

## Pregunta con varias respuestas correctas (Marca todas las correctas)
- [x] Correcta
- [x] Correcta
- [ ] Incorrecta
- [ ] Incorrecta
> En las preguntas de varias respuestas, marcar una incorrecta anula la pregunta.

## Verdadero o falso: enunciado a valorar.
- [x] Verdadero
- [ ] Falso
> Explicación.

## Cuarta pregunta
- [ ] A
- [ ] B
- [x] C
> Explicación.

## Quinta pregunta
- [x] A
- [ ] B
> Explicación.
