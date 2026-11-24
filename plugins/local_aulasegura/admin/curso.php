<?php

require_once(__DIR__ . '/../../../config.php');

use local_aulasegura\curso;
use local_aulasegura\vista;

$courseid = required_param('courseid', PARAM_INT);
vista::pagina_admin('curso.php', get_string('configurar', 'local_aulasegura'), ['courseid' => $courseid]);
require_capability('local/aulasegura:gestionar', context_system::instance());
if ($courseid === (int) SITEID) {
    throw new moodle_exception('invalidcourseid');
}
$course = get_course($courseid);
$volver = new moodle_url('/local/aulasegura/admin/cursos.php');

$cfg = curso::por_curso($courseid);
$form = new \local_aulasegura\form\curso($PAGE->url);
if ($cfg) {
    $form->set_data($cfg);
} else {
    $form->set_data(['courseid' => $courseid, 'codigo' => core_text::strtoupper(preg_replace('/[^A-Za-z0-9-]/', '-',
        $course->shortname))]);
}
if ($form->is_cancelled()) {
    redirect($volver);
}
if ($datos = $form->get_data()) {
    $existentes = array_filter(curso::por_codigo($datos->codigo), fn($c) => (int) $c->courseid !== $courseid && $c->activo);
    if ($existentes && !empty($datos->activo)) {
        redirect($PAGE->url, get_string('codigoenuso', 'local_aulasegura'), null, \core\output\notification::NOTIFY_ERROR);
    }
    $datos->courseid = $courseid;
    $datos->audiencia = trim($datos->audiencia);
    $datos->destinatarios = implode('; ', array_map(fn($d) => $d['nombre'] . ' <' . $d['email'] . '>',
        curso::destinatarios($datos->destinatarios)));
    if (!$cfg) {
        $datos->origen = 'manual';
    }
    if (!$course->enablecompletion) {
        $DB->set_field('course', 'enablecompletion', 1, ['id' => $courseid]);
        rebuild_course_cache($courseid, true);
    }
    curso::guardar($datos);
    redirect($volver, get_string('guardado', 'local_aulasegura'), null, \core\output\notification::NOTIFY_SUCCESS);
}
echo $OUTPUT->header();
echo vista::pestanas('cursos');
echo $OUTPUT->heading(format_string($course->fullname), 3);
if (!curso::actividades($courseid)) {
    echo $OUTPUT->notification(get_string('sinactividadesfinalizacion', 'local_aulasegura'), 'warning', false);
}
$form->display();
echo $OUTPUT->footer();
