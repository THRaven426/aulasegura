# Manual de uso de Aula Segura

Guía para quien prepara, administra y gestiona la formación en Aula Segura. Cada capítulo se puede leer por separado.

| Capítulo | Para quién | Qué cuenta |
|---|---|---|
| [1. Antes de instalar](01-antes-de-instalar.md) | Responsable del proyecto y de sistemas | Lo que conviene tener decidido y preparado: nombre y certificado HTTPS, copias y sus claves, imágenes, textos, cuentas, correos y cursos |
| [2. Primeros pasos](02-primeros-pasos.md) | Administración | Primer acceso con la cuenta de seguridad, el panel y su menú, y la lista de comprobación del primer día |
| [3. Cursos](03-cursos.md) | Gestores de formación | El catálogo, el estado de cada curso, el lápiz para editarlo, a quién se publica, crear e importar |
| [4. Personas](04-personas.md) | Gestores de formación | Lista de usuarios: búsqueda, filtros, agrupación, recordatorios y matrícula manual. Gestores de formación |
| [5. Certificados y avisos](05-certificados.md) | Gestores de formación | Certificados emitidos, caducidad, revocación, verificación pública y avisos de finalización |
| [6. Configuración](06-configuracion.md) | Administración | Apariencia, ajustes, idiomas, sesiones y tareas en el servidor |
| [7. Mi formación](07-mi-formacion.md) | Todo el personal | Qué ve cada persona, cómo hace un curso y cómo descarga y notifica su certificado |
| [8. Preguntas frecuentes](08-preguntas-frecuentes.md) | Todos | «He creado un usuario y no ve cursos», «un curso no aparece», etc. |

Documentación técnica relacionada: [instalación](../instalacion.md), [operación](../operacion.md), [Entra ID](../entra-id.md), [seguridad](../seguridad.md), [formato de los paquetes de curso](../formato-curso.md) y [cursos con IA](../cursos-con-ia.md).

## Conceptos en una página

- **Panel de formación**: la administración de Aula Segura. Aparece en la barra superior para administradores y gestores de formación. Su menú lateral tiene cinco grupos: General, Cursos, Personas, Certificados y Configuración.
- **Curso del catálogo**: un curso de Moodle que Aula Segura conoce (tiene código, versión, nota mínima, validez y audiencia). Sólo los cursos del catálogo se asignan y emiten certificados.
- **Audiencia** («A quién se publica»): quién recibe un curso. Puede ser todo el personal, algunos departamentos o voluntario, y siempre se limita a unos **tipos de cuenta** (Entra ID, cuentas manuales…). Los administradores del sitio nunca se matriculan.
- **Matrícula inmediata**: al guardar la audiencia de un curso, o al crear o cambiar una cuenta (tipo, departamento, suspensión), Aula Segura matricula o da de baja en el momento. Una tarea programada lo repasa cada 15 minutos por si algo cambió desde fuera (por ejemplo, la sincronización con Entra ID).
- **Estado de un curso**: *Publicado* (visible y asignado), *Oculto* (configurado pero el alumnado no lo ve), *Sin configurar* (existe en Moodle pero no en el catálogo) y *Archivado* (ya no se asigna; se conservan los certificados).
- **Estado de una persona**: *Al día*, *Pendiente*, *Caducado* o *Sin cursos* (no entra en la audiencia de ningún curso obligatorio).
- **Gestor de formación**: rol para quien gestiona cursos, personas y certificados sin administrar el sitio.
