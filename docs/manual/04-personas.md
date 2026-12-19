# 4. Personas

## La lista de usuarios

**Panel › Usuarios** muestra a todas las personas con cuenta, con sus cursos pendientes, completados y caducados. Está pensada para listas largas: se pagina (25, 50 o 100 por página, se recuerda) y se puede filtrar y agrupar.

![Lista de usuarios](img/usuarios.png)

**Filtros** (se aplican al momento y se pueden combinar):

| Filtro | Opciones |
|---|---|
| Buscar | Nombre, apellidos, correo o departamento |
| Departamento | Los departamentos que existen |
| Estado | *Con formación caducada*, *Con formación pendiente*, *Al día*, *No reciben cursos* |
| Curso | Sólo las personas matriculadas en ese curso |
| Tipo de cuenta | Entra ID, manual… |
| Cuentas | Activas (por defecto), suspendidas o todas |

**Agrupar** por departamento o por estado divide la página en bloques con su propio recuento.

**Exportar** descarga la lista filtrada (todas las páginas) en Excel, ODS o CSV, con el departamento, el tipo de cuenta y el estado.

### Estados de una persona

| Estado | Significa |
|---|---|
| Caducada | Tiene al menos un certificado vencido |
| Pendiente | Tiene cursos asignados sin terminar |
| Al día | Ha terminado todos sus cursos y los certificados son válidos |
| No recibe cursos | No está en la audiencia de ningún curso: revisa su tipo de cuenta o su departamento |

## Acciones en bloque

Marca las casillas (o la de la cabecera para toda la página) y elige:

- **Enviar recordatorio**: un mensaje (notificación y correo, en su idioma) con sus cursos pendientes. Se omite a quien no tiene pendientes, a las cuentas suspendidas y a quien ya recibió uno en las últimas 24 horas; el mensaje final dice a cuántas personas se ha enviado.
- **Matricular en…**: matrícula manual en el curso elegido, para quien no entra en su audiencia.

## Ficha de una persona

Al pulsar un nombre se abre su ficha: datos de la cuenta, cada curso con su estado, progreso, certificado y caducidad, y el historial. Debajo, **Cursos que no recibe** dice el motivo de cada curso del catálogo que no tiene asignado (tipo de cuenta, departamento, curso voluntario o cuenta suspendida) y enlaza a *A quién se publica* para cambiarlo. Si la cuenta es de un administrador del sitio, la ficha lo avisa: los administradores nunca se matriculan. Desde ahí:

- **Reiniciar progreso** de un curso (por ejemplo, si agotó los intentos). Pide confirmación y queda registrado.
- Descargar o revocar sus certificados.

## Añadir una persona sin Entra ID

Para externos o pruebas, **Añadir usuario** (arriba a la derecha, sólo con permiso para crear cuentas) abre el alta de Moodle. Elige el método **Cuentas manuales**.

Ten en cuenta que, por defecto, los cursos sólo se publican a cuentas de Entra ID. Para que una cuenta manual reciba cursos:

- en un curso concreto, marca *Cuentas manuales* en **A quién se publica** ([Cursos](03-cursos.md#a-quién-se-publica)), o
- matricúlala a mano desde la pestaña Personas del curso o con **Matricular en…**, o
- para toda la instalación, añade `manual` a `AUDIENCIA_AUTH` y ejecuta `sudo aulasegura configurar`.

## Gestores de formación

**Panel › Gestores de formación** (sólo administración del sitio) lista a quién tiene el rol *Gestor de formación*, permite quitarlo y buscar a otra persona para **Hacer gestor**. Es lo mismo que `sudo aulasegura gestor --anadir` en el servidor.

Un gestor ve el panel y puede gestionar los cursos (audiencia, ocultar, archivar, matricular, recordatorios), crear e importar cursos, revocar certificados y reiniciar progreso. No ve *Gestores*, *Apariencia* ni *Ajustes*, y no puede cambiar la configuración de Moodle ni los datos o roles de las personas. Detalle en [operacion.md](../operacion.md#roles).
