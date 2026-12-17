# 2. Primeros pasos

## Primer acceso

1. Abre `https://tu-servidor/login/index.php?noredirect=1` (con Entra ID activo, la dirección normal te lleva a Microsoft; `noredirect=1` muestra el formulario local).
2. Entra con la **cuenta local de seguridad** y la contraseña de `/root/aulasegura-credenciales.txt`. Guárdala en el gestor de contraseñas y borra el fichero con `sudo aulasegura credenciales-borrar`.
3. Registra la **app de códigos (TOTP)**: escanea el QR y escribe el código de seis cifras. A partir de ahí te lo pedirá en cada acceso.
4. Acepta el aviso de privacidad.

## El panel de formación

En la barra superior, **Panel de formación** abre la administración. A la izquierda está el menú, siempre igual en todas las páginas:

| Grupo | Opción | Para qué |
|---|---|---|
| General | **Inicio** | Lo que necesita atención y cómo va la formación |
| Cursos | **Cursos** | El catálogo: todos los cursos, su estado y a quién se publican. Desde aquí se crean e importan |
| Personas | **Usuarios** | Todas las personas y su estado de formación |
| | **Gestores de formación** | Quién gestiona la formación (sólo administración) |
| Certificados | **Certificados** | Los certificados emitidos: buscar, descargar, revocar |
| | **Avisos de finalización** | Las notificaciones que el personal ha enviado al terminar un curso |
| Configuración | **Apariencia** | Logotipos, colores y textos (sólo administración) |
| | **Ajustes** | Organización, firmante, sesiones, auditoría… (sólo administración) |
| | **Ayuda y manual** | Este manual |

Las opciones propias de un curso (a quién se publica, personas, reglas, contenido, historial) no están en el menú: se abren con el **lápiz** de cada curso.

![Inicio del panel](img/panel-inicio.png)

## Inicio

Arriba, **Necesita tu atención** muestra sólo lo que tiene algo pendiente; cada tarjeta lleva a la lista correspondiente:

- **Personas con formación caducada**: su certificado ha vencido. Desde la lista se les puede enviar un recordatorio.
- **Certificados que caducan en 30 días**: sus titulares recibirán el aviso automático.
- **Cuentas activas que no reciben ningún curso**: normalmente por su tipo de cuenta (por ejemplo, una cuenta manual de prueba) o su departamento. Ver [Preguntas frecuentes](08-preguntas-frecuentes.md#he-creado-un-usuario-y-no-ve-cursos).
- **Cursos de Moodle sin configurar**: existen en Moodle pero no en el catálogo, así que no se asignan.

Debajo están las cifras generales (personas, al día, con pendientes y certificados válidos) y la tabla de cursos publicados con su avance.

## Lista del primer día

1. **Apariencia**: logotipo, imagen de acceso, colores y textos ([Configuración](06-configuracion.md#apariencia)).
2. **Ajustes**: nombre de la organización y firmante de los certificados.
3. **Entra ID**, si no se configuró al instalar ([guía](../entra-id.md)).
4. **Cursos**: revisa los dos cursos incluidos, ajusta a quién se publican y crea o importa los vuestros ([Cursos](03-cursos.md)).
5. **Gestores de formación**: da el rol a quien vaya a gestionar la formación ([Personas](04-personas.md#gestores-de-formación)).
6. En el servidor, `sudo aulasegura comprobar` debe terminar sin fallos.
