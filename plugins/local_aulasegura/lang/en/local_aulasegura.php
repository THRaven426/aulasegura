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
 * Cadenas en inglés de local_aulasegura.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['evento_curso_configurado'] = 'Course settings changed';
$string['pluginname'] = 'Aula Segura';
$string['aulasegura:ver'] = 'View the training dashboard';
$string['aulasegura:gestionar'] = 'Manage courses, progress and certificates';
$string['aulasegura:importar'] = 'Import course packages';
$string['messageprovider:certificado'] = 'Certificate issued';
$string['messageprovider:caducidad'] = 'Certificate expiry notice';

$string['accesosrecientes'] = 'Recent sign-ins';
$string['accesosrecientes_desc'] = 'Sign-ins in the last {$a->dias} days (up to {$a->max}). They are kept for {$a->retencion} days and then deleted.';
$string['activarcurso'] = 'Enable in Aula Segura';
$string['activo'] = 'Active';
$string['ajustes'] = 'Settings';
$string['ajustes_funcionamiento'] = 'Behaviour';
$string['ajustes_marca'] = 'Branding';
$string['aldia'] = 'Up to date';
$string['apariencia'] = 'Appearance';
$string['archivado'] = 'Archived';
$string['audiencia'] = 'Audience';
$string['audiencia_departamentos'] = 'Only some departments';
$string['audiencia_help'] = 'Who the course is assigned to:

* **todos**: every corporate user is enrolled automatically.
* **voluntario**: listed as available; each person decides to enrol.
* **departamentos: IT, Finance**: only users in those departments (Entra ID department field).';
$string['audiencia_auth'] = 'Audience authentication methods';
$string['audiencia_auth_desc'] = 'Users counted as staff for automatic enrolments (comma separated). Usually "oidc" (Entra ID).';
$string['audiencia_lista'] = 'Departments: {$a}';
$string['audiencia_todos'] = 'All staff (automatic enrolment)';
$string['audiencia_voluntario'] = 'Voluntary (each person enrols)';
$string['auditoria_syslog'] = 'Send audit trail to syslog';
$string['auditoria_syslog_desc'] = 'Writes logins, changes, certificates and notifications to syslog (local5, tag "aulasegura") as JSON, to keep them outside the application or forward them to a SIEM.';
$string['autenticacion'] = 'Authentication';
$string['aviso_dias'] = 'Expiry notice (days)';
$string['aviso_dias_desc'] = 'Days before a certificate expires when the user is notified. 0 disables the notice.';
$string['buscar'] = 'Name or email';
$string['buscarcert'] = 'Code, name, email or department';
$string['caducadoel'] = 'Expired on {$a}';
$string['caducados'] = 'Expired';
$string['caducidad'] = 'Expiry';
$string['campo_puesto'] = 'Job title';
$string['campo_responsable'] = 'Manager email';
$string['categoriadefecto'] = 'Training';
$string['cerrarotras'] = 'Sign out all other sessions';
$string['cerrarotras_confirmar'] = 'Sign out the other {$a} open sessions? You will need to sign in again on those devices.';
$string['cerrarsesion'] = 'Sign out';
$string['cerrarsesion_confirmar'] = 'Sign out the session open on "{$a}"? You will need to sign in again on that device.';
$string['certificado'] = 'Certificate';
$string['certificadoformacion'] = 'Training certificate';
$string['certificados'] = 'Certificates';
$string['certificadosvalidos'] = 'Valid certificates';
$string['certnoexiste'] = 'The certificate does not exist or you cannot access it.';
$string['codigo'] = 'Code';
$string['codigo_help'] = 'Stable course identifier (uppercase, digits and dashes, e.g. CIB-VPN). Certificates are linked to this code, so a new course version recognises people who passed the previous one.';
$string['codigoenuso'] = 'Another active course already uses that code.';
$string['cohorte'] = 'Aula Segura · {$a}';
$string['color'] = 'Brand colour';
$string['color_desc'] = 'Used in the site theme and in certificates.';
$string['comentario'] = 'Comment (optional)';
$string['completadoel'] = 'Completed on {$a->fecha} · score {$a->nota} %';
$string['completados'] = 'Completed';
$string['configurar'] = 'Configure';
$string['conpendientes'] = 'With pending training';
$string['contactaadmin'] = 'Contact the training administrators.';
$string['continuar'] = 'Continue';
$string['crear_anadirleccion'] = 'Add another lesson';
$string['crear_anadirpregunta'] = 'Add another question';
$string['crear_ayuda'] = 'Fill in the basic details. The code identifies the course and its certificates (for example <code>CIB-PHISHING</code>).';
$string['crear_cablecciones'] = 'Lessons';
$string['crear_cabpreguntas'] = 'Final assessment';
$string['crear_categoria'] = 'Category';
$string['crear_correcta'] = 'Correct';
$string['crear_correctavacia'] = 'You marked an empty option as correct.';
$string['crear_datos'] = 'Course details';
$string['crear_departamentos'] = 'Departments (comma separated)';
$string['crear_descargarpaquete'] = 'Download as package';
$string['crear_duracion'] = 'Duration (minutes)';
$string['crear_duracion_help'] = 'Approximate time to complete the course, between 30 and 60 minutes. It is shown on the certificate.';
$string['crear_enunciado'] = 'Question text';
$string['crear_enunciado_tr'] = 'Question text (translation)';
$string['crear_existe'] = 'There is already an active course with that code. Use another code or import a new version.';
$string['crear_explicacion'] = 'Explanation (shown on review)';
$string['crear_explicacion_tr'] = 'Explanation (translation)';
$string['crear_faltacontenido'] = 'Write the content of the lesson.';
$string['crear_faltaenunciado'] = 'Write the question text.';
$string['crear_faltatitulo'] = 'Write the title of the lesson.';
$string['crear_faltatraduccion'] = 'The translation is missing.';
$string['crear_guardar'] = 'Create course';
$string['crear_hecho'] = 'Course "{$a}" created. It is now available to its audience.';
$string['crear_idioma'] = 'Course language';
$string['crear_idioma_tr'] = 'Translation language';
$string['crear_intentos'] = 'Attempts allowed';
$string['crear_intentos_help'] = 'Number of attempts at the final assessment. 0 = unlimited (maximum 10).';
$string['crear_intro'] = 'Create a complete course without writing Markdown: details, lessons with images, videos or audio, and a final assessment. When you save, the lesson order, completion and certificate are configured automatically.';
$string['crear_introduccion'] = 'Introduction';
$string['crear_introduccion_help'] = 'Text shown on the course page: what people will learn, who it is for and why it matters.';
$string['crear_introduccion_tr'] = 'Introduction (translation)';
$string['crear_leccion'] = 'Lesson {$a}';
$string['crear_leccion_contenido'] = 'Content';
$string['crear_leccion_contenido_tr'] = 'Content (translation)';
$string['crear_leccion_titulo'] = 'Lesson title';
$string['crear_leccion_titulo_tr'] = 'Title (translation)';
$string['crear_lecciones_ayuda'] = 'Each lesson is a page. Lessons unlock in order and the assessment opens once all of them have been viewed. Use the image and multimedia buttons of the editor to upload images (png, jpg, gif, webp), videos (mp4, webm, m4v), audio (mp3, ogg) or PDF files. Leave unused lessons blank.';
$string['crear_mismoidioma'] = 'The translation language must be different from the course language.';
$string['crear_nota_minima'] = 'Pass mark (%)';
$string['crear_nota_minima_help'] = 'Percentage needed to pass the final assessment and obtain the certificate (50-100).';
$string['crear_opcion'] = 'Option {$a}';
$string['crear_opcion_tr'] = 'Option {$a} (translation)';
$string['crear_otro'] = 'Create another course';
$string['crear_portada'] = 'Cover image';
$string['crear_portada_help'] = 'Optional image shown on the course card in "My training" (png, jpg, webp or gif, up to 5 MB).';
$string['crear_pregunta'] = 'Question {$a}';
$string['crear_preguntas'] = 'Questions per attempt';
$string['crear_preguntas_ayuda'] = 'You need at least 5 questions, each with 2 to 6 options and at least one correct option. If you mark several correct options, the question becomes multiple answer.';
$string['crear_preguntas_help'] = 'Number of random questions in each attempt. 0 = all questions.';
$string['crear_presentacion'] = 'Introduction';
$string['crear_reglas'] = 'Rules and audience';
$string['crear_titulo'] = 'Course title';
$string['crear_titulo_tr'] = 'Title (translation)';
$string['crear_traduccion'] = 'Translation (optional)';
$string['crear_traduccion_ayuda'] = 'Offer the same course in a second language: each person will see it in their chosen language and will get a single certificate. When enabled, a translation field appears next to each text.';
$string['crear_traducir'] = 'Add translation';
$string['crear_validez_meses'] = 'Certificate validity (months)';
$string['crear_validez_meses_help'] = '0 = never expires. If it expires, the course must be repeatable so it can be renewed.';
$string['crear_vercurso'] = 'View course';
$string['crearcurso'] = 'Create course';
$string['crearcursomanual'] = 'Create course manually';
$string['curso'] = 'Course';
$string['cursos'] = 'Courses';
$string['cursossinconfigurar'] = 'Moodle courses not managed by Aula Segura';
$string['cursossinconfigurar_desc'] = 'You can build a course with Moodle tools (videos, pages, quizzes...) and enable it here. Set up activity completion first: the certificate is issued when every tracked activity is complete.';
$string['departamento'] = 'Department';
$string['descargarcertificado'] = 'Download certificate';
$string['descargarplantilla'] = 'Download course template (.zip)';
$string['destinatarios'] = 'Recipients';
$string['destinatarios_help'] = 'Addresses the user may notify on completion, separated by semicolons. Format: "Name <email@domain>".';
$string['disponible'] = 'Available optional training';
$string['dispositivo'] = 'Device';
$string['dispositivo_actual'] = 'This device';
$string['dispositivo_desconocido'] = 'Unknown device';
$string['dispositivo_en'] = '{$a->navegador} on {$a->sistema}';
$string['dispositivo_escritorio'] = 'Computer';
$string['dispositivo_movil'] = 'Mobile phone';
$string['dispositivo_tableta'] = 'Tablet';
$string['dispositivos'] = 'My devices';
$string['dispositivos_enlace'] = 'Want to check where your account has been used?';
$string['dispositivos_intro'] = 'Sessions open with your account and your latest sign-ins. If you do not recognise one, sign it out and tell the security team.';
$string['dispositivos_suplantado'] = 'You are viewing the account as another user: sessions cannot be signed out.';
$string['duracion'] = 'Duration (minutes)';
$string['editarmoodle'] = 'Edit in Moodle';
$string['emision'] = 'Issued';
$string['empezar'] = 'Start';
$string['enviarnotificacion'] = 'Send notification';
$string['estado'] = 'Status';
$string['estado_caducado'] = 'Expired';
$string['estado_completado'] = 'Completed';
$string['estado_encurso'] = 'In progress';
$string['estado_pendiente'] = 'Pending';
$string['estado_revocado'] = 'Revoked';
$string['estado_sustituido'] = 'Superseded';
$string['estado_valido'] = 'Valid';
$string['evaluacionfinal'] = 'Final assessment';
$string['evaluacionintro'] = '<p>You need at least <strong>{$a->nota} %</strong> to pass. Each attempt has {$a->preguntas} questions. Attempts allowed: {$a->intentos}.</p><p>Your certificate is issued automatically in <em>My training</em> when you pass.</p>';
$string['evento_certificado_descargado'] = 'Certificate downloaded';
$string['evento_certificado_emitido'] = 'Certificate issued';
$string['evento_certificado_revocado'] = 'Certificate revoked';
$string['evento_curso_importado'] = 'Course imported';
$string['evento_finalizacion_notificada'] = 'Completion notified';
$string['evento_panel_consultado'] = 'Training dashboard viewed';
$string['evento_progreso_reiniciado'] = 'Progress reset';
$string['evento_sesiones_cerradas'] = 'Sessions signed out by the user';
$string['exportar'] = 'Export';
$string['exportar_error'] = 'This course was not created with Aula Segura or cannot be exported.';
$string['fecha'] = 'Date';
$string['filtrar'] = 'Filter';
$string['firmante_cargo'] = 'Signer position';
$string['firmante_nombre'] = 'Signer name';
$string['formatofecha'] = '%d %B %Y';
$string['guardado'] = 'Changes saved.';
$string['ilimitados'] = 'unlimited';
$string['importado'] = 'Course imported: <a href="{$a}">{$a}</a>';
$string['importar'] = 'Import course';
$string['importar_ayuda'] = 'Upload a .zip package with <code>curso.md</code>, its optional translations (<code>curso.en.md</code>…) and the <code>media/</code> folder with images, videos or audio. You will first see a preview with the lessons, languages, questions and any errors; the course is only created when you click "Import". If this is your first time, download the template and edit it, or use the "Create course" wizard.';
$string['importarconfirmar'] = 'Import now';
$string['importarotro'] = 'Import another course';
$string['inicio'] = 'Started';
$string['inscribirme'] = 'Enrol me';
$string['ip'] = 'IP address';
$string['matriculacionobligatoria'] = 'Aula Segura (mandatory)';
$string['matriculacionvoluntaria'] = 'Aula Segura (optional)';
$string['matriculados'] = 'Enrolled';
$string['mes'] = '1 month';
$string['meses'] = '{$a} months';
$string['miformacion'] = 'My training';
$string['minutos'] = '{$a} min';
$string['miresponsable'] = 'My manager';
$string['mfa_obligatorio'] = 'For security, local accounts must register an authenticator app (TOTP) before continuing.';
$string['miscertificados'] = 'My certificates';
$string['modo_crear'] = 'Create (fails if the code exists)';
$string['modo_nueva_version'] = 'New version (archives the current one)';
$string['modo_reemplazar'] = 'Replace (only if nobody has started)';
$string['modoimportacion'] = 'Mode';
$string['modoimportacion_help'] = '* **Create**: new course.
* **New version**: the current course is hidden and archived with its history; the package version must be higher. Holders of a valid certificate for the same code remain completed.
* **Replace**: deletes and recreates the course. Only allowed if nobody has started it.';
$string['motivo'] = 'Reason';
$string['msg_caducado_asunto'] = 'Your certificate for "{$a->curso}" has expired';
$string['msg_caducado_cuerpo'] = 'Your certificate for "{$a->curso}" expired on {$a->fecha}. Go to My training to renew it: {$a->url}';
$string['msg_emitido_asunto'] = 'You have completed "{$a->curso}"';
$string['msg_emitido_cuerpo'] = 'Well done: you completed "{$a->curso}". Your certificate ({$a->codigo}) is available in My training: {$a->url}';
$string['msg_emitido_cuerpo_notificar'] = 'Well done: you completed "{$a->curso}". Your certificate ({$a->codigo}) is available in My training.

This course requires you to notify its completion. Go to My training and click "Notify completion": {$a->url}';
$string['msg_porcaducar_asunto'] = 'Your certificate for "{$a->curso}" will expire soon';
$string['msg_porcaducar_cuerpo'] = 'Your certificate for "{$a->curso}" expires on {$a->fecha}. You can renew it from My training: {$a->url}';
$string['noasignado'] = 'Not assigned';
$string['nombre'] = 'Name';
$string['nonotificable'] = 'This certificate cannot be notified.';
$string['norepetible'] = 'This course cannot be repeated now.';
$string['nota'] = 'Score';
$string['notaminima'] = 'Pass mark (%)';
$string['notif_asunto'] = '[Training] {$a->nombre} completed "{$a->curso}"';
$string['notif_copia'] = 'Copy: you notified completion of "{$a->curso}"';
$string['notif_cuerpo'] = 'Training completion notice

Person: {$a->nombre} <{$a->email}>
Department: {$a->departamento}
Course: {$a->curso} (version {$a->version})
Completion date: {$a->fecha}
Score: {$a->nota} %
Certificate code: {$a->codigo}

Verify authenticity: {$a->url}

Comment: {$a->comentario}

The PDF certificate is attached. This message was sent by the person from the {$a->organizacion} training platform; you can reply directly.';
$string['notificacionenviada'] = 'Notification sent to {$a} recipients. A copy was sent to you.';
$string['notificacionenviadauno'] = 'Notification sent to 1 recipient. A copy was sent to you.';
$string['notificaciones'] = 'Notifications';
$string['notificadoel'] = 'Notified on {$a->fecha} to {$a->a}';
$string['notificar'] = 'Notify completion';
$string['notificar_explicacion'] = 'An email with your PDF certificate will be sent to the selected people. Use this when the course is a prerequisite for an access request.';
$string['notificarcurso'] = 'Notify completion of "{$a}"';
$string['notificardenuevo'] = 'Notify again';
$string['notificarhabilitado'] = 'User notifies completion';
$string['notificarhabilitado_help'] = 'When enabled, after completing the course the user sees "Notify completion" and can send the certificate to the configured recipients (e.g. the department granting access) and, if allowed, to their manager.';
$string['notificarresponsable'] = 'Allow notifying the manager (from Entra ID)';
$string['obligatoria'] = 'Assigned training';
$string['organizacion'] = 'Organisation';
$string['organizacion_desc'] = 'Name shown on certificates and emails.';
$string['origen'] = 'Source';
$string['origen_asistente'] = 'Wizard';
$string['origen_importado'] = 'Package';
$string['origen_manual'] = 'Manual';
$string['panel'] = 'Training dashboard';
$string['paquete'] = 'Package';
$string['paquetevalido'] = 'The package is valid. Review the preview and click "Import" to create the course.';
$string['paquetezip'] = 'Course package (.zip)';
$string['pdf'] = 'PDF';
$string['pdf_caduca'] = 'Valid until {$a}';
$string['pdf_certifica'] = '{$a} certifies that';
$string['pdf_completado'] = 'has successfully completed the course';
$string['pdf_datos'] = 'Duration: {$a->duracion} minutes  ·  Score: {$a->nota} %  ·  Course {$a->codigo}, version {$a->version}';
$string['pdf_emitido'] = 'Issued on {$a}';
$string['pdf_sincaducidad'] = 'No expiry date';
$string['pdf_verificar'] = 'Verify authenticity: {$a}';
$string['pendientes'] = 'Pending';
$string['politica_contenido'] = '<h3>Data controller</h3><p>{$a->organizacion}. You can contact the data protection officer at <a href="mailto:{$a->dpo}">{$a->dpo}</a>.</p><h3>Purpose</h3><p>To manage and record the mandatory information security training of staff: course enrolment, progress tracking, assessments, issuing and verifying certificates and protecting the platform itself.</p><h3>Legal basis</h3><p>Performance of the employment or service relationship with the organisation (Article 6(1)(b) GDPR) and compliance with the legal obligations on information security and training that apply to it (Article 6(1)(c) GDPR).</p><h3>Data processed</h3><ul><li>Identification data: first name, last name, username and job title.</li><li>Email address and department.</li><li>Course progress and assessment results.</li><li>Certificates issued.</li><li>Access and activity logs, with IP address and device, browser and operating system type.</li></ul><h3>Retention</h3><ul><li>Activity logs: {$a->registros} days.</li><li>Sign-ins shown in "My devices": {$a->dispositivos} days.</li><li>Certificates and results: for as long as the relationship with the organisation lasts and, afterwards, for the applicable legal periods.</li></ul><h3>Recipients</h3><p>Data is not disclosed to third parties unless required by law. {$a->entra}</p><h3>Your rights</h3><p>You can exercise your rights of access, rectification, erasure, restriction of processing, objection and portability by writing to the data protection officer or from "Privacy and policies" in your profile. If you consider that the processing does not comply with the regulations, you can lodge a complaint with the Spanish Data Protection Agency (www.aepd.es).</p>';
$string['politica_entra'] = 'Microsoft Entra ID is used as the identity provider for corporate sign-in.';
$string['politica_fichero'] = 'Invalid privacy policy file: {$a}';
$string['politica_nombre'] = 'Privacy notice';
$string['politica_resumen'] = '<p>How {$a->organizacion} processes your personal data on the information security training platform and how to exercise your rights.</p>';
$string['privacy:metadata:acceso'] = 'Sign-ins for the "My devices" panel. Deleted after 90 days.';
$string['privacy:metadata:acceso:ip'] = 'IP address the session was started from.';
$string['privacy:metadata:acceso:navegador'] = 'Browser name and major version (the full user agent is not stored).';
$string['privacy:metadata:acceso:sidhash'] = 'SHA-256 digest of the session identifier, used to recognise the current session.';
$string['privacy:metadata:acceso:sistema'] = 'Operating system of the device.';
$string['privacy:metadata:acceso:timecreated'] = 'Date and time of the sign-in.';
$string['privacy:metadata:acceso:tipo'] = 'Device type: computer, mobile phone or tablet.';
$string['privacy:metadata:acceso:userid'] = 'User who signed in.';
$string['privacy:metadata:cert'] = 'Training certificates issued. They are kept as evidence of compliance with mandatory training and are not deleted on privacy requests: they are sealed and deleting or changing them would invalidate the evidence.';
$string['privacy:metadata:cert:codigo'] = 'Public verification code of the certificate.';
$string['privacy:metadata:cert:cursotitulo'] = 'Course title at issue time.';
$string['privacy:metadata:cert:departamento'] = 'Department at issue time.';
$string['privacy:metadata:cert:email'] = 'Email at issue time.';
$string['privacy:metadata:cert:fechaemision'] = 'Issue date.';
$string['privacy:metadata:cert:motivo'] = 'Reason given when the certificate was revoked.';
$string['privacy:metadata:cert:nombre'] = 'Full name at issue time.';
$string['privacy:metadata:cert:nota'] = 'Score obtained.';
$string['privacy:metadata:cert:puesto'] = 'Job title at issue time.';
$string['privacy:metadata:cert:revocadopor'] = 'User who revoked the certificate (kept as evidence).';
$string['privacy:metadata:cert:userid'] = 'Certificate holder.';
$string['privacy:metadata:email'] = 'Completion notices are emailed to the recipients chosen by the user.';
$string['privacy:metadata:notif'] = 'Completion notices sent by the user.';
$string['privacy:metadata:notif:certid'] = 'Certificate the notice refers to.';
$string['privacy:metadata:notif:comentario'] = 'Comment added by the user. Erased on privacy deletion requests.';
$string['privacy:metadata:notif:destinatarios'] = 'Notice recipients.';
$string['privacy:metadata:notif:ip'] = 'IP address it was sent from. Erased on privacy deletion requests.';
$string['privacy:metadata:notif:timecreated'] = 'Date sent.';
$string['privacy:metadata:notif:userid'] = 'User who sent the notice.';
$string['privacy:metadata:preferencia'] = 'Date the user restarted a repeatable course.';
$string['privacy:metadata:preferenciacert'] = 'Last certificate issued before the user restarted a repeatable course.';
$string['privacy:metadata:syslog'] = 'When audit to syslog is enabled, security events are sent to the server syslog and, if configured, to a remote syslog or SIEM, where they are kept under that system\'s retention policy.';
$string['privacy:metadata:syslog:afectado'] = 'User affected by the action.';
$string['privacy:metadata:syslog:evento'] = 'Event and action performed.';
$string['privacy:metadata:syslog:fecha'] = 'Date and time of the event.';
$string['privacy:metadata:syslog:ip'] = 'IP address of the request.';
$string['privacy:metadata:syslog:usuario'] = 'User who performed the action.';
$string['procesar'] = 'Process';
$string['puesto'] = 'Job title';
$string['reiniciado'] = 'Progress reset. You can take the course again.';
$string['reiniciadoadmin'] = 'Progress reset. The user can take the course again.';
$string['reiniciarconfirmar'] = 'Quiz attempts and completion for this user in the course will be deleted. Issued certificates are kept. Continue?';
$string['reiniciarprogreso'] = 'Reset progress';
$string['repetible'] = 'Repeatable';
$string['repetible_help'] = 'If enabled, people who passed can take it again from My training (e.g. to renew an expired certificate). Otherwise, once passed it cannot be repeated; only a manager can reset progress.';
$string['repetir'] = 'Repeat';
$string['repetirconfirmar'] = 'You are about to restart "{$a}". Previous certificates are kept; you will get a new one when you pass. Continue?';
$string['res_codigo'] = 'Code';
$string['res_duracion'] = 'Declared duration (min)';
$string['res_estimado'] = 'Estimated duration (min)';
$string['res_ficheros'] = 'Media files';
$string['res_idiomas'] = 'Languages';
$string['res_lecciones'] = 'Lessons';
$string['res_preguntas'] = 'Questions';
$string['res_titulo'] = 'Title';
$string['res_version'] = 'Version';
$string['responsable'] = 'Manager';
$string['resumen'] = 'Overview';
$string['retro_correcta'] = 'Correct answer.';
$string['retro_incorrecta'] = 'Incorrect answer.';
$string['retro_parcial'] = 'Partially correct answer.';
$string['revocado'] = 'Certificate revoked.';
$string['revocadoaviso'] = 'Your certificate for this course was revoked. Contact the training administrators.';
$string['revocar'] = 'Revoke';
$string['revocaraviso'] = 'The revocation is recorded with your user, date and reason. The certificate will no longer verify as valid.';
$string['revocarcert'] = 'Revoke {$a->codigo} · {$a->nombre} · {$a->curso}';
$string['rol_gestor'] = 'Training manager';
$string['rol_gestor_desc'] = 'Prepares courses and reviews the training status and certificates of Aula Segura. Does not manage users or the system.';
$string['seccioncontenido'] = 'Content';
$string['seccionevaluacion'] = 'Assessment';
$string['sesion_caduca'] = 'Sessions are closed after {$a} of inactivity.';
$string['sesion_hora'] = '{$a} hour';
$string['sesion_horas'] = '{$a} hours';
$string['sesion_minutos'] = 'Session timeout';
$string['sesion_minutos_desc'] = 'Inactivity time after which the session is closed (between 30 minutes and 4 hours). Replaces the Moodle sessiontimeout setting, which is reset to this value every hour.';
$string['sesion_minutos_n'] = '{$a} minutes';
$string['sesioncerrada'] = 'Session signed out.';
$string['sesiones_simultaneas'] = 'Concurrent sessions per user';
$string['sesiones_simultaneas_desc'] = 'Maximum number of sessions open at the same time with the same account. When exceeded, the oldest one is closed. Replaces the Moodle limitconcurrentlogins setting.';
$string['sesionesactivas'] = 'Open sessions';
$string['sesionescerradas'] = 'Sessions signed out: {$a}.';
$string['sesionnoencontrada'] = 'The session is no longer open.';
$string['sinaccesos'] = 'No sign-ins recorded in this period.';
$string['sinactividadesfinalizacion'] = 'This course has no activities with completion tracking. Configure them in Moodle or the certificate will never be issued.';
$string['sincaducidad'] = 'No expiry';
$string['sincursos'] = 'There are no courses yet. Import one or enable an existing course.';
$string['sindestinatarios'] = 'Select at least one recipient.';
$string['sindestinatariosconfig'] = 'This course has no recipients configured. Tell the training administrators.';
$string['sinobligatoria'] = 'You have no assigned training.';
$string['sinsesiones'] = 'There are no open sessions.';
$string['solovalidar'] = 'Validate only';
$string['suspendido'] = 'Suspended';
$string['tarea_audiencias'] = 'Aula Segura: synchronise audiences';
$string['tarea_caducidades'] = 'Aula Segura: certificate expiry';
$string['tarea_mantenimiento'] = 'Aula Segura: session timeout and sign-in clean-up';
$string['tienespendiente'] = 'You have 1 mandatory course pending.';
$string['tienespendientes'] = 'You have {$a} mandatory courses pending.';
$string['titular'] = 'Holder';
$string['todocompletado'] = 'All your assigned training is up to date.';
$string['todos'] = 'All';
$string['todoslos'] = 'All courses';
$string['todoslosdepartamentos'] = 'All departments';
$string['totalresultado'] = '1 result';
$string['totalresultados'] = '{$a} results';
$string['ultimaactividad'] = 'Last activity';
$string['ultimoacceso'] = 'Last access';
$string['usuarios'] = 'Users';
$string['usuariosaldia'] = 'Up to date';
$string['usuariospendientes'] = 'With pending';
$string['validez'] = 'Validity (months)';
$string['validez_help'] = 'Months the certificate is valid. 0 = never expires. On expiry the user is notified and, if the course is repeatable, can renew it.';
$string['validohasta'] = 'Valid until {$a}';
$string['ver'] = 'View';
$string['vercontenido'] = 'View content';
$string['verif_alterado'] = 'This certificate data does not match its signature. It is not authentic.';
$string['verif_caducado'] = 'Authentic certificate, but EXPIRED.';
$string['verif_noexiste'] = 'No certificate exists with that code.';
$string['verif_revocado'] = 'REVOKED certificate. It is not valid.';
$string['verif_sustituido'] = 'Authentic certificate, superseded by a later one for the same course.';
$string['verif_valido'] = 'Authentic and VALID certificate.';
$string['verificacion_publica'] = 'Public certificate verification';
$string['verificacion_publica_desc'] = 'Allows checking a certificate by its code (or QR) without logging in. Only shows name, course, dates and status.';
$string['verificar'] = 'Verify certificate';
$string['verificar_intro'] = 'Enter the code of a certificate issued by the {$a} training platform.';
$string['verificarboton'] = 'Verify';
$string['versioncurso'] = 'Version';
$string['vistaprevia'] = 'Preview';
$string['voluntaria'] = 'Optional training';
$string['vp_audios'] = 'Audio';
$string['vp_existe'] = 'There is already an active course with code {$a}: in "create" mode the import will fail. Go back and choose "new version" or "replace".';
$string['vp_imagenes'] = 'Images';
$string['vp_leccion'] = 'Lesson';
$string['vp_porintento'] = '{$a} per attempt';
$string['vp_videos'] = 'Videos';
$string['yanotificado'] = 'You already notified this completion:';

$string['imp_archivado'] = 'Previous version (v{$a}) archived and hidden.';
$string['imp_audiencia'] = 'Invalid audience. Use "todos", "voluntario" or "departamentos: A, B".';
$string['imp_cabeceraabierta'] = 'The header is not closed with a "---" line.';
$string['imp_caducado'] = 'The preview has expired or does not belong to this user. Upload the package again.';
$string['imp_clavedesconocida'] = 'Unknown header key: {$a} (ignored).';
$string['imp_codigo'] = 'Invalid code: uppercase, digits and dashes, 2 to 31 characters.';
$string['imp_conactividad'] = 'Course {$a} already has users with progress or certificates. Use "new version" mode.';
$string['imp_destinatarios'] = 'If the user must notify, provide valid recipients or allow notifying the manager.';
$string['imp_duracion'] = 'Duration must be between 30 and 60 minutes.';
$string['imp_estimacion'] = 'The estimated content duration ({$a->estimado} min) is far from the declared one ({$a->declarado} min). Review the content.';
$string['imp_existe'] = 'An active course with code {$a} already exists. Choose "new version" or "replace".';
$string['imp_ficherofalta'] = 'Referenced file not found in package: {$a}';
$string['imp_ficherotipo'] = 'File type not allowed: {$a}';
$string['imp_idioma'] = 'Invalid language code in "idioma": {$a}';
$string['imp_intentos'] = 'Attempts must be between 0 (unlimited) and 10.';
$string['imp_lineacabecera'] = 'Invalid header line: {$a}';
$string['imp_nota'] = 'Pass mark must be between 50 and 100.';
$string['imp_novalido'] = 'Invalid package: {$a}';
$string['imp_pocaspreguntas'] = 'The quiz needs at least 5 questions.';
$string['imp_pregmuchas'] = 'Question {$a} has more than 5 correct answers.';
$string['imp_pregopciones'] = 'Question {$a} needs at least two options.';
$string['imp_pregsincorrecta'] = 'Question {$a} has no option marked as correct [x].';
$string['imp_pregtodas'] = 'Question {$a} has every option marked correct.';
$string['imp_preguntas'] = '"preguntas" cannot exceed the number of questions in the quiz.';
$string['imp_reemplazado'] = 'Previous course deleted and recreated.';
$string['imp_sincabecera'] = 'curso.md must start with a header between "---" lines.';
$string['imp_sincursomd'] = 'curso.md not found in the package.';
$string['imp_sinlecciones'] = 'The course has no lessons ("# " headings).';
$string['imp_titulo'] = 'Title is missing.';
$string['imp_tr_clave'] = 'the "{$a}" key only applies in curso.md; it is ignored in a translation.';
$string['imp_tr_correctas'] = 'the correct options of question {$a} do not match curso.md.';
$string['imp_tr_error'] = 'Translation "{$a->idioma}": {$a->error}';
$string['imp_tr_leccion'] = 'it has 1 lesson and curso.md has {$a->esperado}.';
$string['imp_tr_lecciones'] = 'it has {$a->encontrado} lessons and curso.md has {$a->esperado}.';
$string['imp_tr_mismoidioma'] = 'curso.{$a}.md has the same language as curso.md ("idioma" header).';
$string['imp_tr_nombre'] = '{$a} is ignored: a translation must be named curso.XX.md (for example curso.en.md).';
$string['imp_tr_opciones'] = 'question {$a} does not have the same number of options as in curso.md.';
$string['imp_tr_pregunta'] = 'it has 1 question and curso.md has {$a->esperado}.';
$string['imp_tr_preguntas'] = 'it has {$a->encontrado} questions and curso.md has {$a->esperado}.';
$string['imp_tr_sintitulo'] = 'it has no "titulo"; the one from curso.md is used.';
$string['imp_validez'] = 'Validity must be between 0 and 120 months.';
$string['imp_version'] = 'Version must be an integer greater than 0.';
$string['imp_versionmenor'] = 'Package version ({$a->nueva}) must be greater than the current one ({$a->actual}).';
$string['imp_zipinvalido'] = 'The file is not a valid .zip.';
$string['sinclavesello'] = 'The certificate sealing key is missing or invalid. Run «sudo aulasegura configurar» on the server.';
$string['imp_zipgrande'] = 'The package is too large: at most {$a->entradas} files and {$a->mb} MB uncompressed.';
$string['notificacionreciente'] = 'This certificate was notified a moment ago. Wait {$a} minutes before sending it again.';
$string['imp_validezrepetible'] = 'A course whose certificate expires must be repeatable, otherwise people cannot renew it.';
