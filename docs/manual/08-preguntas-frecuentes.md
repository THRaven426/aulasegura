# 8. Preguntas frecuentes

## He creado un usuario y no ve cursos

Los cursos se publican por **tipo de cuenta**, y por defecto sólo a cuentas de Entra ID. Una cuenta creada a mano es *manual*, así que no entra en ninguna audiencia. En **Panel › Usuarios**, el filtro *No reciben cursos* (o la tarjeta del Inicio) la muestra.

Soluciones, de más concreta a más general:

1. Matricúlala en el curso: pestaña **Personas** del curso › *Matricular a una persona*.
2. Marca *Cuentas manuales* en **A quién se publica** del curso.
3. Para toda la instalación: `AUDIENCIA_AUTH="oidc,manual"` en `/etc/aulasegura/aulasegura.conf` y `sudo aulasegura configurar`.

Recuerda además que los **administradores del sitio** nunca se matriculan.

## Alguien de Entra ID no tiene un curso por departamentos

Comprueba en su ficha el departamento que llega de Entra ID: debe coincidir con uno de los del curso (no distingue mayúsculas, pero sí espacios y tildes). Si la cuenta se sincronizó hace poco, el cambio se aplica al sincronizar; la tarea de audiencia lo repasa cada 15 minutos.

## He cambiado la audiencia y quiero saber a quién afecta

Al guardar en **A quién se publica**, el aviso indica cuántas personas había antes y cuántas hay ahora. Las altas y bajas se aplican al momento. Al quitar a alguien de la audiencia se le da de baja del curso, pero sus certificados se conservan.

## ¿Qué diferencia hay entre ocultar y archivar?

*Ocultar* es temporal: el curso sigue asignado pero nadie lo ve (para prepararlo). *Archivar* es para retirarlo: deja de asignarse y desaparece de *Mi formación*, pero sus certificados siguen siendo válidos y verificables.

## ¿Cada cuánto puedo enviar recordatorios?

Cuando quieras; a una misma persona le llega como mucho uno cada 24 horas aunque lo envíes varias veces.

## Una persona agotó los intentos de la evaluación

En su ficha (**Panel › Usuarios** › nombre), **Reiniciar progreso** del curso. También se le pueden dar intentos extra en la evaluación con *Excepciones de usuario* de Moodle.

## ¿Dónde está la configuración de Moodle?

En *Administración del sitio*, como siempre. El panel de formación reúne sólo lo que hace falta para el día a día; lo demás no ha cambiado.
