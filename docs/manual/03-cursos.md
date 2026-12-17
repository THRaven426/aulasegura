# 3. Cursos

## El catálogo

**Panel › Cursos** reúne todos los cursos de la plataforma en un solo sitio, como tarjetas (igual que los ve el personal en *Mi formación*) o como lista. La elección se recuerda.

![Catálogo de cursos](img/cursos.png)

Cada tarjeta muestra:

- El **estado**:

  | Estado | Significa |
  |---|---|
  | Publicado | Visible y asignado a su audiencia |
  | Oculto | Configurado, pero el alumnado no lo ve (útil mientras se prepara) |
  | Sin configurar | Existe en Moodle pero no está en el catálogo: no se asigna a nadie ni emite certificados |
  | Archivado | Ya no se asigna; los certificados emitidos se conservan y se pueden verificar |

- El código, la versión y la duración.
- **A quién se publica**: todo el personal, algunos departamentos (con su lista) o voluntario, y los tipos de cuenta.
- El **avance**: porcentaje de personas matriculadas que lo han completado, cuántos certificados caducan en 30 días y cuántos han caducado.

Arriba se puede filtrar por estado (cada botón indica cuántos hay) y buscar por título o código.

## Editar un curso: el lápiz

El **lápiz** de cada tarjeta abre el curso. Arriba aparecen su estado y los botones **Ver como alumno**, **Ocultar/Publicar** y **Archivar/Reactivar**. Debajo, las pestañas con todas sus opciones:

| Pestaña | Qué hay |
|---|---|
| **Resumen** | A quién se publica y a cuántas personas llega, progreso (matriculados, completados, pendientes y caducados) y reglas |
| **A quién se publica** | La audiencia, que se aplica al guardar |
| **Personas** | Quién está en el curso y en qué estado; recordatorios y matrícula manual |
| **Ajustes** | Código, versión, duración, nota mínima, repetición, validez, notificaciones y si está activo |
| **Contenido** | Ver y editar el contenido en Moodle, descargar el paquete original o exportarlo, y la lista de actividades que cuentan para terminarlo |
| **Historial** | Quién cambió qué de la configuración y cuándo |

![Resumen de un curso](img/curso-resumen.png)

## A quién se publica

![A quién se publica](img/curso-audiencia.png)

- **Destinatarios**
  - *Todo el personal*: se matricula automáticamente a todas las cuentas de los tipos elegidos.
  - *Algunos departamentos*: sólo a las de los departamentos elegidos. Se puede elegir de la lista (los departamentos que ya existen) o escribir uno nuevo. No distingue mayúsculas.
  - *Voluntario*: nadie se matricula solo; cada persona lo encuentra en *Mi formación › Disponible* y se inscribe.
- **Tipos de cuenta**: Entra ID (el personal), cuentas manuales (creadas a mano: externos, pruebas) y cualquier otro método de acceso habilitado. Si no se cambia, se usa el ajuste general de la instalación (`AUDIENCIA_AUTH`, por defecto sólo Entra ID).

Al pulsar **Guardar y aplicar** se matricula y se da de baja en el momento, y el mensaje dice cuántas personas había antes y cuántas hay ahora. Las cuentas que se crean o cambian después (tipo, departamento, suspensión) se matriculan en cuanto ocurre; la tarea programada lo repasa cada 15 minutos.

La pestaña Resumen avisa cuando hay cuentas activas que no reciben el curso sólo por su tipo de cuenta.

> Los administradores del sitio nunca se matriculan. Para ver un curso como lo ve el personal, usa **Ver como alumno** o una cuenta de prueba.

## Personas del curso

![Personas de un curso](img/curso-personas.png)

- Filtros por estado (pendientes, completados, caducados, revocados) y búsqueda.
- Para cada persona: estado, progreso, certificado y su caducidad, y si está **por audiencia** o con **matrícula manual**.
- **Recordar a los seleccionados** o **a todos los pendientes**: envía un mensaje (notificación y correo) con sus cursos pendientes. Una misma persona recibe como mucho un recordatorio cada 24 horas.
- **Matricular a una persona**: para alguien que no entra en la audiencia (por ejemplo, una persona externa). Busca por nombre, correo o departamento y pulsa *Matricular*. Se puede **quitar** después; quitarla no afecta a quien está por audiencia.

## Ocultar, archivar y reactivar

- **Ocultar** deja el curso configurado pero invisible para el alumnado. **Publicar** lo vuelve a mostrar.
- **Archivar** deja de asignarlo a nadie (por ejemplo, cuando sale una versión nueva con otro curso). Los certificados emitidos siguen siendo válidos y verificables. **Reactivar** lo vuelve a asignar a su audiencia.
- Los cursos *Sin configurar* se añaden al catálogo con el lápiz: se rellenan sus datos en *Ajustes* y después se elige a quién se publica.

## Crear o importar un curso

Desde **Panel › Cursos**:

- **Crear curso**: asistente paso a paso, sin Markdown. Lecciones con texto, imágenes, vídeo, audio y PDF, y preguntas de evaluación.
- **Importar curso**: sube un paquete `.zip` (`curso.md` + carpeta `media/`) y revisa la vista previa antes de crear nada. Formato: [formato-curso.md](../formato-curso.md). Para preparar el paquete con una IA: [cursos-con-ia.md](../cursos-con-ia.md).
- Un curso hecho con las herramientas de Moodle aparece como *Sin configurar*: añádelo al catálogo con el lápiz.

Un curso necesita al menos una actividad con finalización (las lecciones y la evaluación) para poder completarse; la pestaña Contenido lo avisa si falta.
