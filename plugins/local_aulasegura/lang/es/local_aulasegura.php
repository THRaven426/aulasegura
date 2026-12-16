<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Cadenas en español de local_aulasegura.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['evento_curso_configurado'] = 'Configuración de curso modificada';
$string['pluginname'] = 'Aula Segura';
$string['aulasegura:ver'] = 'Ver el panel de formación';
$string['aulasegura:gestionar'] = 'Gestionar cursos, progreso y certificados';
$string['aulasegura:importar'] = 'Importar paquetes de cursos';
$string['messageprovider:certificado'] = 'Certificado emitido';
$string['messageprovider:caducidad'] = 'Aviso de caducidad de certificados';

$string['accesosrecientes'] = 'Accesos recientes';
$string['accesosrecientes_desc'] = 'Inicios de sesión de los últimos {$a->dias} días (como máximo {$a->max}). Se conservan {$a->retencion} días y después se borran.';
$string['activarcurso'] = 'Activar en Aula Segura';
$string['activo'] = 'Activo';
$string['ajustes'] = 'Ajustes';
$string['ajustes_funcionamiento'] = 'Funcionamiento';
$string['ajustes_marca'] = 'Imagen corporativa';
$string['aldia'] = 'Al día';
$string['apariencia'] = 'Apariencia';
$string['archivado'] = 'Archivado';
$string['audiencia'] = 'Audiencia';
$string['audiencia_departamentos'] = 'Sólo algunos departamentos';
$string['audiencia_help'] = 'A quién se asigna el curso:

* **todos**: se matricula automáticamente a todos los usuarios corporativos.
* **voluntario**: aparece como disponible y cada persona decide inscribirse.
* **departamentos: Sistemas, Administración**: sólo los usuarios de esos departamentos (campo departamento de Entra ID).';
$string['audiencia_auth'] = 'Métodos de autenticación de la audiencia';
$string['audiencia_auth_desc'] = 'Usuarios que cuentan como personal para las matriculaciones automáticas (separados por comas). Normalmente «oidc» (Entra ID).';
$string['audiencia_lista'] = 'Departamentos: {$a}';
$string['audiencia_todos'] = 'Todo el personal (matrícula automática)';
$string['audiencia_voluntario'] = 'Voluntario (cada persona se inscribe)';
$string['auditoria_syslog'] = 'Enviar auditoría a syslog';
$string['auditoria_syslog_desc'] = 'Escribe en syslog (local5, etiqueta «aulasegura») inicios de sesión, cambios, certificados y notificaciones, en JSON, para conservarlos fuera de la aplicación o enviarlos a un SIEM.';
$string['autenticacion'] = 'Autenticación';
$string['aviso_dias'] = 'Aviso previo a la caducidad (días)';
$string['aviso_dias_desc'] = 'Días antes de que caduque un certificado en que se avisa al usuario. 0 para no avisar.';
$string['buscar'] = 'Nombre, apellidos o correo';
$string['buscarcert'] = 'Código, nombre, correo o departamento';
$string['caducadoel'] = 'Caducó el {$a}';
$string['caducados'] = 'Caducados';
$string['caducidad'] = 'Caducidad';
$string['campo_puesto'] = 'Puesto';
$string['campo_responsable'] = 'Email del responsable';
$string['categoriadefecto'] = 'Formación';
$string['cerrarotras'] = 'Cerrar todas las demás sesiones';
$string['cerrarotras_confirmar'] = '¿Cerrar las otras {$a} sesiones abiertas? Tendrás que volver a iniciar sesión en esos dispositivos.';
$string['cerrarsesion'] = 'Cerrar sesión';
$string['cerrarsesion_confirmar'] = '¿Cerrar la sesión abierta en «{$a}»? Tendrás que volver a iniciar sesión en ese dispositivo.';
$string['certificado'] = 'Certificado';
$string['certificadoformacion'] = 'Certificado de formación';
$string['certificados'] = 'Certificados';
$string['certificadosvalidos'] = 'Certificados válidos';
$string['certnoexiste'] = 'El certificado no existe o no tienes acceso.';
$string['codigo'] = 'Código';
$string['codigo_help'] = 'Identificador estable del curso (mayúsculas, números y guiones; por ejemplo CIB-VPN). Los certificados se asocian a este código, de modo que una nueva versión del curso reconoce a quien ya superó la anterior.';
$string['codigoenuso'] = 'Ya hay otro curso activo con ese código.';
$string['cohorte'] = 'Aula Segura · {$a}';
$string['color'] = 'Color corporativo';
$string['color_desc'] = 'Se usa en la plantilla de la plataforma y en los certificados.';
$string['comentario'] = 'Comentario (opcional)';
$string['completadoel'] = 'Completado el {$a->fecha} · nota {$a->nota} %';
$string['completados'] = 'Completados';
$string['configurar'] = 'Configurar';
$string['conpendientes'] = 'Con formación pendiente';
$string['contactaadmin'] = 'Contacta con los administradores de formación.';
$string['continuar'] = 'Continuar';
$string['crear_anadirleccion'] = 'Añadir otra lección';
$string['crear_anadirpregunta'] = 'Añadir otra pregunta';
$string['crear_ayuda'] = 'Rellena los datos básicos. El código identifica el curso y sus certificados (por ejemplo <code>CIB-PHISHING</code>).';
$string['crear_cablecciones'] = 'Lecciones';
$string['crear_cabpreguntas'] = 'Evaluación final';
$string['crear_categoria'] = 'Categoría';
$string['crear_correcta'] = 'Correcta';
$string['crear_correctavacia'] = 'Has marcado como correcta una opción sin texto.';
$string['crear_datos'] = 'Datos del curso';
$string['crear_departamentos'] = 'Departamentos (separados por comas)';
$string['crear_descargarpaquete'] = 'Descargar como paquete';
$string['crear_duracion'] = 'Duración (minutos)';
$string['crear_duracion_help'] = 'Tiempo aproximado para completar el curso, entre 30 y 60 minutos. Aparece en el certificado.';
$string['crear_enunciado'] = 'Enunciado';
$string['crear_enunciado_tr'] = 'Enunciado (traducción)';
$string['crear_existe'] = 'Ya existe un curso activo con ese código. Usa otro código o importa una nueva versión.';
$string['crear_explicacion'] = 'Explicación (se muestra al revisar)';
$string['crear_explicacion_tr'] = 'Explicación (traducción)';
$string['crear_faltacontenido'] = 'Escribe el contenido de la lección.';
$string['crear_faltaenunciado'] = 'Escribe el enunciado de la pregunta.';
$string['crear_faltatitulo'] = 'Escribe el título de la lección.';
$string['crear_faltatraduccion'] = 'Falta la traducción.';
$string['crear_guardar'] = 'Crear curso';
$string['crear_hecho'] = 'Curso «{$a}» creado. Ya está disponible para su audiencia.';
$string['crear_idioma'] = 'Idioma del curso';
$string['crear_idioma_tr'] = 'Idioma de la traducción';
$string['crear_intentos'] = 'Intentos permitidos';
$string['crear_intentos_help'] = 'Número de intentos de la evaluación final. 0 = ilimitados (máximo 10).';
$string['crear_intro'] = 'Crea un curso completo sin escribir Markdown: datos, lecciones con imágenes, vídeos o audio y una evaluación final. Al guardar se configuran automáticamente el orden de las lecciones, la finalización y el certificado.';
$string['crear_introduccion'] = 'Presentación';
$string['crear_introduccion_help'] = 'Texto que aparece en la ficha del curso: qué se aprende, para quién es y por qué importa.';
$string['crear_introduccion_tr'] = 'Presentación (traducción)';
$string['crear_leccion'] = 'Lección {$a}';
$string['crear_leccion_contenido'] = 'Contenido';
$string['crear_leccion_contenido_tr'] = 'Contenido (traducción)';
$string['crear_leccion_titulo'] = 'Título de la lección';
$string['crear_leccion_titulo_tr'] = 'Título (traducción)';
$string['crear_lecciones_ayuda'] = 'Cada lección es una página. Se desbloquean en orden y la evaluación se abre al verlas todas. Usa los botones de imagen y multimedia del editor para subir imágenes (png, jpg, gif, webp), vídeos (mp4, webm, m4v), audio (mp3, ogg) o PDF. Deja en blanco las lecciones que no necesites.';
$string['crear_mismoidioma'] = 'El idioma de la traducción debe ser distinto del idioma del curso.';
$string['crear_nota_minima'] = 'Nota mínima (%)';
$string['crear_nota_minima_help'] = 'Porcentaje necesario para aprobar la evaluación final y obtener el certificado (50-100).';
$string['crear_opcion'] = 'Opción {$a}';
$string['crear_opcion_tr'] = 'Opción {$a} (traducción)';
$string['crear_otro'] = 'Crear otro curso';
$string['crear_portada'] = 'Imagen de portada';
$string['crear_portada_help'] = 'Imagen opcional que se muestra en la tarjeta del curso en «Mi formación» (png, jpg, webp o gif, hasta 5 MB).';
$string['crear_pregunta'] = 'Pregunta {$a}';
$string['crear_preguntas'] = 'Preguntas por intento';
$string['crear_preguntas_ayuda'] = 'Necesitas al menos 5 preguntas, cada una con 2 a 6 opciones y al menos una correcta. Si marcas varias correctas, la pregunta será de respuesta múltiple.';
$string['crear_preguntas_help'] = 'Número de preguntas al azar en cada intento. 0 = todas las preguntas.';
$string['crear_presentacion'] = 'Presentación';
$string['crear_reglas'] = 'Reglas y audiencia';
$string['crear_titulo'] = 'Título del curso';
$string['crear_titulo_tr'] = 'Título (traducción)';
$string['crear_traduccion'] = 'Traducción (opcional)';
$string['crear_traduccion_ayuda'] = 'Ofrece el mismo curso en un segundo idioma: cada persona lo verá en el idioma que tenga elegido y obtendrá un único certificado. Al activarla aparece un campo de traducción junto a cada texto.';
$string['crear_traducir'] = 'Añadir traducción';
$string['crear_validez_meses'] = 'Validez del certificado (meses)';
$string['crear_validez_meses_help'] = '0 = no caduca. Si caduca, el curso debe ser repetible para poder renovarlo.';
$string['crear_vercurso'] = 'Ver el curso';
$string['crearcurso'] = 'Crear curso';
$string['crearcursomanual'] = 'Crear curso manualmente';
$string['curso'] = 'Curso';
$string['cursos'] = 'Cursos';
$string['cursossinconfigurar'] = 'Cursos de Moodle no gestionados por Aula Segura';
$string['cursossinconfigurar_desc'] = 'Puedes crear un curso con las herramientas de Moodle (vídeos, páginas, cuestionarios...) y activarlo aquí. Configura antes en el curso la finalización de actividades: el certificado se emite cuando todas las actividades con seguimiento están completas.';
$string['departamento'] = 'Departamento';
$string['descargarcertificado'] = 'Descargar certificado';
$string['descargarplantilla'] = 'Descargar plantilla de curso (.zip)';
$string['destinatarios'] = 'Destinatarios';
$string['destinatarios_help'] = 'Direcciones a las que el usuario puede notificar que ha terminado, separadas por punto y coma. Formato: «Nombre <correo@dominio>».';
$string['disponible'] = 'Formación voluntaria disponible';
$string['dispositivo'] = 'Dispositivo';
$string['dispositivo_actual'] = 'Este dispositivo';
$string['dispositivo_desconocido'] = 'Dispositivo desconocido';
$string['dispositivo_en'] = '{$a->navegador} en {$a->sistema}';
$string['dispositivo_escritorio'] = 'Ordenador';
$string['dispositivo_movil'] = 'Teléfono móvil';
$string['dispositivo_tableta'] = 'Tableta';
$string['dispositivos'] = 'Mis dispositivos';
$string['dispositivos_enlace'] = '¿Quieres revisar desde dónde se ha usado tu cuenta?';
$string['dispositivos_intro'] = 'Sesiones abiertas con tu cuenta y últimos inicios de sesión. Si no reconoces alguno, cierra esa sesión y avisa al equipo de seguridad.';
$string['dispositivos_suplantado'] = 'Estás viendo la cuenta como otro usuario: no se pueden cerrar sesiones.';
$string['duracion'] = 'Duración (minutos)';
$string['editarmoodle'] = 'Editar en Moodle';
$string['emision'] = 'Emisión';
$string['empezar'] = 'Empezar';
$string['enviarnotificacion'] = 'Enviar notificación';
$string['estado'] = 'Estado';
$string['estado_caducado'] = 'Caducado';
$string['estado_completado'] = 'Completado';
$string['estado_encurso'] = 'En curso';
$string['estado_pendiente'] = 'Pendiente';
$string['estado_revocado'] = 'Revocado';
$string['estado_sustituido'] = 'Sustituido';
$string['estado_valido'] = 'Válido';
$string['evaluacionfinal'] = 'Evaluación final';
$string['evaluacionintro'] = '<p>Para superar el curso necesitas al menos un <strong>{$a->nota} %</strong> de aciertos. Cada intento tiene {$a->preguntas} preguntas. Intentos disponibles: {$a->intentos}.</p><p>Al aprobar se emite tu certificado automáticamente en <em>Mi formación</em>.</p>';
$string['evento_certificado_descargado'] = 'Certificado descargado';
$string['evento_certificado_emitido'] = 'Certificado emitido';
$string['evento_certificado_revocado'] = 'Certificado revocado';
$string['evento_curso_importado'] = 'Curso importado';
$string['evento_finalizacion_notificada'] = 'Finalización notificada';
$string['evento_panel_consultado'] = 'Panel de formación consultado';
$string['evento_progreso_reiniciado'] = 'Progreso reiniciado';
$string['evento_sesiones_cerradas'] = 'Sesiones cerradas por el usuario';
$string['exportar'] = 'Exportar';
$string['exportar_error'] = 'Este curso no se creó con Aula Segura o no se puede exportar.';
$string['fecha'] = 'Fecha';
$string['filtrar'] = 'Filtrar';
$string['firmante_cargo'] = 'Cargo del firmante';
$string['firmante_nombre'] = 'Nombre del firmante';
$string['formatofecha'] = '%d de %B de %Y';
$string['guardado'] = 'Cambios guardados.';
$string['ilimitados'] = 'ilimitados';
$string['importado'] = 'Curso importado correctamente: <a href="{$a}">{$a}</a>';
$string['importar'] = 'Importar curso';
$string['importar_ayuda'] = 'Sube un paquete .zip con <code>curso.md</code>, sus traducciones opcionales (<code>curso.en.md</code>…) y la carpeta <code>media/</code> con imágenes, vídeos o audio. Primero verás una vista previa con las lecciones, los idiomas, las preguntas y cualquier error; el curso sólo se crea cuando pulses «Importar». Si es la primera vez, descarga la plantilla y edítala, o usa el asistente «Crear curso».';
$string['importarconfirmar'] = 'Importar ahora';
$string['importarotro'] = 'Importar otro curso';
$string['inicio'] = 'Inicio';
$string['inscribirme'] = 'Inscribirme';
$string['ip'] = 'Dirección IP';
$string['matriculacionobligatoria'] = 'Aula Segura (obligatoria)';
$string['matriculacionvoluntaria'] = 'Aula Segura (voluntaria)';
$string['matriculados'] = 'Matriculados';
$string['mes'] = '1 mes';
$string['meses'] = '{$a} meses';
$string['miformacion'] = 'Mi formación';
$string['minutos'] = '{$a} min';
$string['miresponsable'] = 'Mi responsable';
$string['mfa_obligatorio'] = 'Por seguridad, las cuentas locales deben registrar una aplicación de autenticación (TOTP) antes de continuar.';
$string['miscertificados'] = 'Mis certificados';
$string['modo_crear'] = 'Crear (falla si el código ya existe)';
$string['modo_nueva_version'] = 'Nueva versión (archiva la actual)';
$string['modo_reemplazar'] = 'Reemplazar (sólo si nadie ha empezado)';
$string['modoimportacion'] = 'Modo';
$string['modoimportacion_help'] = '* **Crear**: curso nuevo.
* **Nueva versión**: el curso actual se oculta y archiva con su historial; la versión del paquete debe ser mayor. Quien tenga un certificado válido del mismo código sigue constando como completado.
* **Reemplazar**: borra y recrea el curso. Sólo se permite si nadie lo ha empezado.';
$string['motivo'] = 'Motivo';
$string['msg_caducado_asunto'] = 'Tu certificado de «{$a->curso}» ha caducado';
$string['msg_caducado_cuerpo'] = 'Tu certificado del curso «{$a->curso}» caducó el {$a->fecha}. Entra en Mi formación para renovarlo: {$a->url}';
$string['msg_emitido_asunto'] = 'Has completado «{$a->curso}»';
$string['msg_emitido_cuerpo'] = 'Enhorabuena: has completado el curso «{$a->curso}». Tu certificado ({$a->codigo}) está disponible en Mi formación: {$a->url}';
$string['msg_emitido_cuerpo_notificar'] = 'Enhorabuena: has completado el curso «{$a->curso}». Tu certificado ({$a->codigo}) está disponible en Mi formación.

Este curso requiere que notifiques su finalización. Entra en Mi formación y pulsa «Notificar finalización»: {$a->url}';
$string['msg_porcaducar_asunto'] = 'Tu certificado de «{$a->curso}» caducará pronto';
$string['msg_porcaducar_cuerpo'] = 'Tu certificado del curso «{$a->curso}» caduca el {$a->fecha}. Puedes renovarlo desde Mi formación: {$a->url}';
$string['noasignado'] = 'No asignado';
$string['nombre'] = 'Nombre';
$string['nonotificable'] = 'Este certificado no admite notificación.';
$string['norepetible'] = 'Este curso no se puede repetir ahora.';
$string['nota'] = 'Nota';
$string['notaminima'] = 'Nota mínima (%)';
$string['notif_asunto'] = '[Formación] {$a->nombre} ha completado «{$a->curso}»';
$string['notif_copia'] = 'Copia: has notificado la finalización de «{$a->curso}»';
$string['notif_cuerpo'] = 'Notificación de finalización de formación

Persona: {$a->nombre} <{$a->email}>
Departamento: {$a->departamento}
Curso: {$a->curso} (versión {$a->version})
Fecha de finalización: {$a->fecha}
Calificación: {$a->nota} %
Código del certificado: {$a->codigo}

Comprobar autenticidad: {$a->url}

Comentario: {$a->comentario}

Se adjunta el certificado en PDF. Este mensaje lo ha enviado la propia persona desde la plataforma de formación de {$a->organizacion}; puedes responderle directamente.';
$string['notificacionenviada'] = 'Notificación enviada a {$a} destinatarios. Te hemos enviado una copia.';
$string['notificacionenviadauno'] = 'Notificación enviada a 1 destinatario. Te hemos enviado una copia.';
$string['notificaciones'] = 'Notificaciones';
$string['notificadoel'] = 'Notificado el {$a->fecha} a {$a->a}';
$string['notificar'] = 'Notificar finalización';
$string['notificar_explicacion'] = 'Se enviará un correo con tu certificado en PDF a las personas que marques. Usa esta opción cuando el curso sea un requisito para solicitar un acceso.';
$string['notificarcurso'] = 'Notificar finalización de «{$a}»';
$string['notificardenuevo'] = 'Notificar de nuevo';
$string['notificarhabilitado'] = 'El usuario notifica la finalización';
$string['notificarhabilitado_help'] = 'Si se activa, al completar el curso el usuario verá «Notificar finalización» y podrá enviar su certificado a los destinatarios configurados (por ejemplo, el departamento que concede accesos) y, si se permite, a su responsable.';
$string['notificarresponsable'] = 'Permitir notificar al responsable (de Entra ID)';
$string['obligatoria'] = 'Formación asignada';
$string['organizacion'] = 'Organización';
$string['organizacion_desc'] = 'Nombre que aparece en los certificados y correos.';
$string['origen'] = 'Origen';
$string['origen_asistente'] = 'Asistente';
$string['origen_importado'] = 'Paquete';
$string['origen_manual'] = 'Manual';
$string['panel'] = 'Panel de formación';
$string['paquete'] = 'Paquete';
$string['paquetevalido'] = 'El paquete es válido. Revisa la vista previa y pulsa «Importar» para crear el curso.';
$string['paquetezip'] = 'Paquete del curso (.zip)';
$string['pdf'] = 'PDF';
$string['pdf_caduca'] = 'Válido hasta el {$a}';
$string['pdf_certifica'] = '{$a} certifica que';
$string['pdf_completado'] = 'ha completado y superado satisfactoriamente el curso';
$string['pdf_datos'] = 'Duración: {$a->duracion} minutos  ·  Calificación: {$a->nota} %  ·  Curso {$a->codigo}, versión {$a->version}';
$string['pdf_emitido'] = 'Emitido el {$a}';
$string['pdf_sincaducidad'] = 'Sin fecha de caducidad';
$string['pdf_verificar'] = 'Verificación de autenticidad: {$a}';
$string['pendientes'] = 'Pendientes';
$string['politica_contenido'] = '<h3>Responsable del tratamiento</h3><p>{$a->organizacion}. Puedes contactar con el delegado de protección de datos en <a href="mailto:{$a->dpo}">{$a->dpo}</a>.</p><h3>Finalidad</h3><p>Gestionar y acreditar la formación obligatoria en seguridad de la información del personal: inscripción en los cursos, seguimiento del progreso, evaluaciones, emisión y verificación de certificados y protección de la propia plataforma.</p><h3>Base jurídica</h3><p>La ejecución de la relación laboral o de servicio con la organización (artículo 6.1.b del RGPD) y el cumplimiento de las obligaciones legales de seguridad de la información y de formación que le corresponden (artículo 6.1.c del RGPD).</p><h3>Datos tratados</h3><ul><li>Datos identificativos: nombre, apellidos, usuario y puesto.</li><li>Correo electrónico y departamento.</li><li>Progreso en los cursos y resultados de las evaluaciones.</li><li>Certificados emitidos.</li><li>Registros de acceso y de actividad, con la dirección IP y el tipo de dispositivo, navegador y sistema.</li></ul><h3>Conservación</h3><ul><li>Registros de actividad: {$a->registros} días.</li><li>Inicios de sesión de «Mis dispositivos»: {$a->dispositivos} días.</li><li>Certificados y resultados: mientras dure la relación con la organización y, después, durante los plazos legales que correspondan.</li></ul><h3>Destinatarios</h3><p>Los datos no se ceden a terceros salvo obligación legal. {$a->entra}</p><h3>Derechos</h3><p>Puedes ejercer los derechos de acceso, rectificación, supresión, limitación del tratamiento, oposición y portabilidad escribiendo al delegado de protección de datos o desde «Privacidad y políticas» en tu perfil. Si consideras que el tratamiento no se ajusta a la normativa, puedes presentar una reclamación ante la Agencia Española de Protección de Datos (www.aepd.es).</p>';
$string['politica_entra'] = 'Para el inicio de sesión corporativo se utiliza Microsoft Entra ID como proveedor de identidad.';
$string['politica_fichero'] = 'Fichero de política de privacidad no válido: {$a}';
$string['politica_nombre'] = 'Aviso de privacidad';
$string['politica_resumen'] = '<p>Cómo trata {$a->organizacion} tus datos personales en la plataforma de formación en seguridad de la información y cómo ejercer tus derechos.</p>';
$string['privacy:metadata:acceso'] = 'Inicios de sesión para el panel «Mis dispositivos». Se borran a los 90 días.';
$string['privacy:metadata:acceso:ip'] = 'Dirección IP desde la que se inició la sesión.';
$string['privacy:metadata:acceso:navegador'] = 'Nombre y versión principal del navegador (no se guarda el agente de usuario completo).';
$string['privacy:metadata:acceso:sidhash'] = 'Resumen SHA-256 del identificador de sesión, para reconocer la sesión actual.';
$string['privacy:metadata:acceso:sistema'] = 'Sistema operativo del dispositivo.';
$string['privacy:metadata:acceso:timecreated'] = 'Fecha y hora del inicio de sesión.';
$string['privacy:metadata:acceso:tipo'] = 'Tipo de dispositivo: ordenador, teléfono móvil o tableta.';
$string['privacy:metadata:acceso:userid'] = 'Usuario que inició la sesión.';
$string['privacy:metadata:cert'] = 'Certificados de formación emitidos. Se conservan como evidencia del cumplimiento de la formación obligatoria y no se borran en las solicitudes de privacidad: están sellados y borrarlos o modificarlos invalidaría la evidencia.';
$string['privacy:metadata:cert:codigo'] = 'Código público de verificación del certificado.';
$string['privacy:metadata:cert:cursotitulo'] = 'Título del curso en el momento de la emisión.';
$string['privacy:metadata:cert:departamento'] = 'Departamento en el momento de la emisión.';
$string['privacy:metadata:cert:email'] = 'Correo en el momento de la emisión.';
$string['privacy:metadata:cert:fechaemision'] = 'Fecha de emisión.';
$string['privacy:metadata:cert:motivo'] = 'Motivo indicado al revocar el certificado.';
$string['privacy:metadata:cert:nombre'] = 'Nombre completo en el momento de la emisión.';
$string['privacy:metadata:cert:nota'] = 'Calificación obtenida.';
$string['privacy:metadata:cert:puesto'] = 'Puesto en el momento de la emisión.';
$string['privacy:metadata:cert:revocadopor'] = 'Usuario que revocó el certificado (se conserva como evidencia).';
$string['privacy:metadata:cert:userid'] = 'Usuario titular.';
$string['privacy:metadata:email'] = 'Las notificaciones de finalización se envían por correo a los destinatarios elegidos por el usuario.';
$string['privacy:metadata:notif'] = 'Notificaciones de finalización enviadas por el usuario.';
$string['privacy:metadata:notif:certid'] = 'Certificado al que se refiere la notificación.';
$string['privacy:metadata:notif:comentario'] = 'Comentario añadido por el usuario. Se borra en las solicitudes de borrado de datos.';
$string['privacy:metadata:notif:destinatarios'] = 'Destinatarios de la notificación.';
$string['privacy:metadata:notif:ip'] = 'Dirección IP desde la que se envió. Se borra en las solicitudes de borrado de datos.';
$string['privacy:metadata:notif:timecreated'] = 'Fecha de envío.';
$string['privacy:metadata:notif:userid'] = 'Usuario que envió la notificación.';
$string['privacy:metadata:preferencia'] = 'Fecha en que el usuario reinició un curso repetible.';
$string['privacy:metadata:preferenciacert'] = 'Último certificado emitido antes de que el usuario reiniciara un curso repetible.';
$string['privacy:metadata:syslog'] = 'Si la auditoría a syslog está activada, los eventos de seguridad se envían al syslog del servidor y, si se ha configurado, a un syslog remoto o SIEM, donde se conservan según la política de retención de ese sistema.';
$string['privacy:metadata:syslog:afectado'] = 'Usuario afectado por la acción.';
$string['privacy:metadata:syslog:evento'] = 'Evento y acción realizada.';
$string['privacy:metadata:syslog:fecha'] = 'Fecha y hora del evento.';
$string['privacy:metadata:syslog:ip'] = 'Dirección IP de la petición.';
$string['privacy:metadata:syslog:usuario'] = 'Usuario que realizó la acción.';
$string['procesar'] = 'Procesar';
$string['puesto'] = 'Puesto';
$string['reiniciado'] = 'Progreso reiniciado. Puedes volver a hacer el curso.';
$string['reiniciadoadmin'] = 'Progreso reiniciado. El usuario puede volver a hacer el curso.';
$string['reiniciarconfirmar'] = 'Se borrarán los intentos del cuestionario y la finalización de este usuario en el curso. Los certificados ya emitidos se conservan. ¿Continuar?';
$string['reiniciarprogreso'] = 'Reiniciar progreso';
$string['repetible'] = 'Repetible';
$string['repetible_help'] = 'Si se activa, quien ya lo superó puede volver a hacerlo desde Mi formación (por ejemplo, para renovar un certificado caducado). Si no, una vez superado no se puede repetir; sólo un gestor puede reiniciar el progreso.';
$string['repetir'] = 'Repetir';
$string['repetirconfirmar'] = 'Vas a empezar de nuevo «{$a}». Tus certificados anteriores se conservan; al superarlo recibirás uno nuevo. ¿Continuar?';
$string['res_codigo'] = 'Código';
$string['res_duracion'] = 'Duración declarada (min)';
$string['res_estimado'] = 'Duración estimada (min)';
$string['res_ficheros'] = 'Ficheros multimedia';
$string['res_idiomas'] = 'Idiomas';
$string['res_lecciones'] = 'Lecciones';
$string['res_preguntas'] = 'Preguntas';
$string['res_titulo'] = 'Título';
$string['res_version'] = 'Versión';
$string['responsable'] = 'Responsable';
$string['resumen'] = 'Resumen';
$string['retro_correcta'] = 'Respuesta correcta.';
$string['retro_incorrecta'] = 'Respuesta incorrecta.';
$string['retro_parcial'] = 'Respuesta parcialmente correcta.';
$string['revocado'] = 'Certificado revocado.';
$string['revocadoaviso'] = 'Tu certificado de este curso fue revocado. Contacta con los administradores de formación.';
$string['revocar'] = 'Revocar';
$string['revocaraviso'] = 'La revocación queda registrada con tu usuario, la fecha y el motivo. El certificado dejará de verificarse como válido.';
$string['revocarcert'] = 'Revocar {$a->codigo} · {$a->nombre} · {$a->curso}';
$string['rol_gestor'] = 'Gestor de formación';
$string['rol_gestor_desc'] = 'Prepara cursos y consulta el estado de la formación y los certificados de Aula Segura. No administra usuarios ni el sistema.';
$string['seccioncontenido'] = 'Contenido';
$string['seccionevaluacion'] = 'Evaluación';
$string['sesion_caduca'] = 'Las sesiones se cierran tras {$a} sin actividad.';
$string['sesion_hora'] = '{$a} hora';
$string['sesion_horas'] = '{$a} horas';
$string['sesion_minutos'] = 'Caducidad de la sesión';
$string['sesion_minutos_desc'] = 'Tiempo sin actividad tras el que se cierra la sesión (entre 30 minutos y 4 horas). Sustituye al ajuste sessiontimeout de Moodle, que se restablece a este valor cada hora.';
$string['sesion_minutos_n'] = '{$a} minutos';
$string['sesioncerrada'] = 'Sesión cerrada.';
$string['sesiones_simultaneas'] = 'Sesiones simultáneas por usuario';
$string['sesiones_simultaneas_desc'] = 'Número máximo de sesiones abiertas a la vez con la misma cuenta. Al superarlo se cierra la más antigua. Sustituye al ajuste limitconcurrentlogins de Moodle.';
$string['sesionesactivas'] = 'Sesiones abiertas';
$string['sesionescerradas'] = 'Sesiones cerradas: {$a}.';
$string['sesionnoencontrada'] = 'La sesión ya no está abierta.';
$string['sinaccesos'] = 'No hay inicios de sesión registrados en este periodo.';
$string['sinactividadesfinalizacion'] = 'Este curso no tiene actividades con seguimiento de finalización. Configúralas en Moodle o el certificado no se emitirá nunca.';
$string['sincaducidad'] = 'Sin caducidad';
$string['sincursos'] = 'Todavía no hay cursos. Importa uno o activa un curso existente.';
$string['sindestinatarios'] = 'Selecciona al menos un destinatario.';
$string['sindestinatariosconfig'] = 'Este curso no tiene destinatarios configurados. Avisa a los administradores de formación.';
$string['sinobligatoria'] = 'No tienes formación asignada.';
$string['sinsesiones'] = 'No hay sesiones abiertas.';
$string['solovalidar'] = 'Sólo validar';
$string['suspendido'] = 'Suspendido';
$string['tarea_audiencias'] = 'Aula Segura: sincronizar audiencias';
$string['tarea_caducidades'] = 'Aula Segura: caducidad de certificados';
$string['tarea_mantenimiento'] = 'Aula Segura: caducidad de sesiones y limpieza de accesos';
$string['tienespendiente'] = 'Tienes 1 curso obligatorio pendiente.';
$string['tienespendientes'] = 'Tienes {$a} cursos obligatorios pendientes.';
$string['titular'] = 'Titular';
$string['todocompletado'] = 'Tienes toda la formación asignada al día.';
$string['todos'] = 'Todos';
$string['todoslos'] = 'Todos los cursos';
$string['todoslosdepartamentos'] = 'Todos los departamentos';
$string['totalresultado'] = '1 resultado';
$string['totalresultados'] = '{$a} resultados';
$string['ultimaactividad'] = 'Última actividad';
$string['ultimoacceso'] = 'Último acceso';
$string['usuarios'] = 'Usuarios';
$string['usuariosaldia'] = 'Al día';
$string['usuariospendientes'] = 'Con pendientes';
$string['validez'] = 'Validez (meses)';
$string['validez_help'] = 'Meses de validez del certificado. 0 = no caduca. Al caducar se avisa al usuario y, si el curso es repetible, puede renovarlo.';
$string['validohasta'] = 'Válido hasta el {$a}';
$string['ver'] = 'Ver';
$string['vercontenido'] = 'Ver contenido';
$string['verif_alterado'] = 'Los datos de este certificado no coinciden con su firma. No es auténtico.';
$string['verif_caducado'] = 'Certificado auténtico, pero CADUCADO.';
$string['verif_noexiste'] = 'No existe ningún certificado con ese código.';
$string['verif_revocado'] = 'Certificado REVOCADO. No es válido.';
$string['verif_sustituido'] = 'Certificado auténtico, sustituido por uno posterior del mismo curso.';
$string['verif_valido'] = 'Certificado auténtico y VÁLIDO.';
$string['verificacion_publica'] = 'Verificación pública de certificados';
$string['verificacion_publica_desc'] = 'Permite comprobar un certificado por su código (o el QR) sin iniciar sesión. Sólo muestra nombre, curso, fechas y estado.';
$string['verificar'] = 'Verificar certificado';
$string['verificar_intro'] = 'Introduce el código del certificado emitido por la plataforma de formación de {$a}.';
$string['verificarboton'] = 'Verificar';
$string['versioncurso'] = 'Versión';
$string['vistaprevia'] = 'Vista previa';
$string['voluntaria'] = 'Formación voluntaria';
$string['vp_audios'] = 'Audios';
$string['vp_existe'] = 'Ya existe un curso activo con el código {$a}: en modo «crear» la importación fallará. Vuelve atrás y elige «nueva versión» o «reemplazar».';
$string['vp_imagenes'] = 'Imágenes';
$string['vp_leccion'] = 'Lección';
$string['vp_porintento'] = '{$a} por intento';
$string['vp_videos'] = 'Vídeos';
$string['yanotificado'] = 'Ya has notificado esta finalización:';

$string['imp_archivado'] = 'Versión anterior (v{$a}) archivada y ocultada.';
$string['imp_audiencia'] = 'Audiencia no válida. Usa «todos», «voluntario» o «departamentos: A, B».';
$string['imp_cabeceraabierta'] = 'La cabecera no está cerrada con una línea «---».';
$string['imp_caducado'] = 'La vista previa ha caducado o no corresponde a este usuario. Vuelve a subir el paquete.';
$string['imp_clavedesconocida'] = 'Clave desconocida en la cabecera: {$a} (se ignora).';
$string['imp_codigo'] = 'Código no válido: mayúsculas, números y guiones, de 2 a 31 caracteres.';
$string['imp_conactividad'] = 'El curso {$a} ya tiene usuarios con progreso o certificados. Usa el modo «nueva versión».';
$string['imp_destinatarios'] = 'Si el usuario debe notificar, indica destinatarios válidos o permite notificar al responsable.';
$string['imp_duracion'] = 'La duración debe estar entre 30 y 60 minutos.';
$string['imp_estimacion'] = 'La duración estimada del contenido ({$a->estimado} min) se aleja mucho de la declarada ({$a->declarado} min). Revisa el contenido.';
$string['imp_existe'] = 'Ya existe un curso activo con el código {$a}. Elige «nueva versión» o «reemplazar».';
$string['imp_ficherofalta'] = 'Fichero referenciado no encontrado en el paquete: {$a}';
$string['imp_ficherotipo'] = 'Tipo de fichero no permitido: {$a}';
$string['imp_idioma'] = 'Código de idioma no válido en «idioma»: {$a}';
$string['imp_intentos'] = 'Los intentos deben estar entre 0 (ilimitados) y 10.';
$string['imp_lineacabecera'] = 'Línea de cabecera no válida: {$a}';
$string['imp_nota'] = 'La nota mínima debe estar entre 50 y 100.';
$string['imp_novalido'] = 'Paquete no válido: {$a}';
$string['imp_pocaspreguntas'] = 'El cuestionario necesita al menos 5 preguntas.';
$string['imp_pregmuchas'] = 'La pregunta {$a} tiene más de 5 respuestas correctas.';
$string['imp_pregopciones'] = 'La pregunta {$a} necesita al menos dos opciones.';
$string['imp_pregsincorrecta'] = 'La pregunta {$a} no tiene ninguna opción marcada como correcta [x].';
$string['imp_pregtodas'] = 'La pregunta {$a} tiene todas las opciones correctas.';
$string['imp_preguntas'] = '«preguntas» no puede ser mayor que el número de preguntas del cuestionario.';
$string['imp_reemplazado'] = 'Curso anterior eliminado y recreado.';
$string['imp_sincabecera'] = 'curso.md debe empezar con una cabecera entre líneas «---».';
$string['imp_sincursomd'] = 'No se encuentra curso.md en el paquete.';
$string['imp_sinlecciones'] = 'El curso no tiene lecciones (encabezados «# »).';
$string['imp_titulo'] = 'Falta el título.';
$string['imp_tr_clave'] = 'la clave «{$a}» sólo cuenta en curso.md; en una traducción se ignora.';
$string['imp_tr_correctas'] = 'las opciones correctas de la pregunta {$a} no coinciden con curso.md.';
$string['imp_tr_error'] = 'Traducción «{$a->idioma}»: {$a->error}';
$string['imp_tr_leccion'] = 'tiene 1 lección y curso.md tiene {$a->esperado}.';
$string['imp_tr_lecciones'] = 'tiene {$a->encontrado} lecciones y curso.md tiene {$a->esperado}.';
$string['imp_tr_mismoidioma'] = 'curso.{$a}.md tiene el mismo idioma que curso.md (cabecera «idioma»).';
$string['imp_tr_nombre'] = 'Se ignora {$a}: el nombre de una traducción debe ser curso.XX.md (por ejemplo curso.en.md).';
$string['imp_tr_opciones'] = 'la pregunta {$a} no tiene el mismo número de opciones que en curso.md.';
$string['imp_tr_pregunta'] = 'tiene 1 pregunta y curso.md tiene {$a->esperado}.';
$string['imp_tr_preguntas'] = 'tiene {$a->encontrado} preguntas y curso.md tiene {$a->esperado}.';
$string['imp_tr_sintitulo'] = 'no tiene «titulo»; se usa el de curso.md.';
$string['imp_validez'] = 'La validez debe estar entre 0 y 120 meses.';
$string['imp_version'] = 'La versión debe ser un número entero mayor que 0.';
$string['imp_versionmenor'] = 'La versión del paquete ({$a->nueva}) debe ser mayor que la actual ({$a->actual}).';
$string['imp_zipinvalido'] = 'El fichero no es un .zip válido.';
$string['sinclavesello'] = 'Falta la clave de sellado de certificados o no es válida. Ejecuta «sudo aulasegura configurar» en el servidor.';
$string['imp_zipgrande'] = 'El paquete es demasiado grande: como máximo {$a->entradas} ficheros y {$a->mb} MB descomprimido.';
$string['notificacionreciente'] = 'Este certificado se acaba de notificar. Espera {$a} minutos antes de volver a enviarlo.';
$string['imp_validezrepetible'] = 'Un curso cuyo certificado caduca debe ser repetible; si no, nadie podría renovarlo.';
