# Crear cursos con ayuda de una IA

Copia el bloque siguiente en la IA, sustituye lo que está entre corchetes y adjunta, si los tienes, documentos internos de referencia (política de uso de medios, procedimiento de accesos...). Revisa siempre el resultado: la IA redacta, pero la responsabilidad del contenido es de la organización.

---

```text
Necesito un curso para la plataforma de formación Aula Segura.

Tema: [p. ej. «Uso seguro del correo electrónico y detección de phishing»]
Público: [p. ej. «todo el personal», «personal de administración»]
Duración: [entre 30 y 60] minutos
Contexto de la organización: [herramientas que usamos, canal para notificar incidentes, normas propias...]
Casos reales que quiero incluir: [opcional]
Vídeos que tengo: [opcional: nombre de fichero y de qué tratan, o enlaces de Stream]

Devuélveme ÚNICAMENTE el contenido de un fichero curso.md con este formato exacto:

1. Cabecera entre líneas «---» con estas claves:
   codigo (MAYÚSCULAS-Y-GUIONES, p. ej. CIB-CORREO), titulo, categoria (Ciberseguridad o Puesto seguro),
   version: 1, duracion (minutos), repetible: si, validez_meses: 12, audiencia: todos,
   notificar: [si/no], destinatarios: (vacío), notificar_responsable: [si/no],
   nota_minima: 80, intentos: 3, preguntas (entre 10 y 12).
2. Un párrafo de presentación tras la cabecera (qué se aprende, duración, nota para aprobar).
3. Entre 5 y 8 lecciones, cada una empezando por una línea «# Título de la lección».
   - Dentro de cada lección usa subtítulos «##», listas, tablas y negritas.
   - NUNCA empieces una línea de texto con «# » dentro de una lección.
   - Incluye en cada lección al menos un bloque destacado:
       :::importante Título
       texto
       :::
     Tipos disponibles: aviso, importante, consejo, ejemplo (para casos prácticos), nota.
   - Si hay vídeos, ponlos en una línea propia: «:::video media/fichero.mp4 Título».
   - Lenguaje claro, en segunda persona, sin tecnicismos innecesarios. Explica el porqué de cada norma.
   - La lectura total debe encajar con la duración: unas 130 palabras por minuto, descontando
     unos 10 minutos para la evaluación.
   - La última lección resume lo esencial en un bloque «:::consejo Resumen del curso».
4. Una sección final que empiece exactamente por «# Cuestionario» con entre 16 y 20 preguntas:
       ## Enunciado de la pregunta
       - [ ] opción incorrecta
       - [x] opción correcta
       - [ ] opción incorrecta
       > Explicación breve de por qué es la correcta.
   - Mayoría de preguntas de situación práctica («Recibes...», «Un compañero te pide...»).
   - 3 o 4 opciones por pregunta, distractores plausibles.
   - Entre 2 y 4 preguntas de varias respuestas correctas, indicando «(Marca todas las correctas)».
   - Nunca todas las opciones correctas.
   - Cada pregunta debe poder responderse con lo explicado en las lecciones.

No uses nombres reales de personas ni de la organización salvo los que te he dado.
```

---

## Después

1. Guarda la respuesta como `curso.md` en una carpeta nueva y copia los vídeos o imágenes a `media/`.
2. Valida: `sudo aulasegura importar-curso ./mi-curso --validar`.
3. Lee el contenido completo y ajusta lo que no se corresponda con vuestros procedimientos (canal de incidencias, herramientas, nombres de departamentos).
4. Si el curso debe notificarse a un departamento concreto, rellena `destinatarios`.
5. Importa: `sudo aulasegura importar-curso ./mi-curso`, o súbelo como `.zip` en Panel > Importar curso.
6. Hazlo tú primero con un usuario de prueba antes de anunciarlo.

Si más adelante cambias el contenido, sube `version` y usa el modo «nueva versión» (ver [cursos.md](cursos.md)).

**Versión en inglés**: pide después a la IA «Traduce este curso.md al inglés como curso.en.md: conserva exactamente la misma estructura (mismas lecciones, preguntas y opciones en el mismo orden, con las mismas correctas), traduce los títulos, deja en la cabecera sólo `titulo` y usa `# Quiz` para el cuestionario». Guárdalo junto a `curso.md`; la validación comprueba que la estructura coincide (ver [formato-curso.md](formato-curso.md#traducciones-cursos-en-varios-idiomas)).
