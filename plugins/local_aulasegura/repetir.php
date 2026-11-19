<?php

require_once(__DIR__ . '/../../config.php');

use local_aulasegura\curso;
use local_aulasegura\progreso;

$courseid = required_param('id', PARAM_INT);
$confirmar = optional_param('confirmar', 0, PARAM_BOOL);

require_login(null, false);
$cfg = curso::por_curso($courseid);
$volver = new moodle_url('/local/aulasegura/index.php');
if (!$cfg || !is_enrolled(context_course::instance($courseid), $USER, '', true)) {
    redirect($volver);
}
$PAGE->set_context(context_system::instance());
$PAGE->set_url(new moodle_url('/local/aulasegura/repetir.php', ['id' => $courseid]));
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('repetir', 'local_aulasegura'));
$PAGE->set_heading(get_string('miformacion', 'local_aulasegura'));

if (!progreso::puede_repetir((int) $USER->id, $cfg)) {
    redirect($volver, get_string('norepetible', 'local_aulasegura'), null, \core\output\notification::NOTIFY_WARNING);
}
if ($confirmar && confirm_sesskey()) {
    progreso::reiniciar((int) $USER->id, $courseid);
    redirect(new moodle_url('/course/view.php', ['id' => $courseid]), get_string('reiniciado', 'local_aulasegura'),
        null, \core\output\notification::NOTIFY_SUCCESS);
}
echo $OUTPUT->header();
echo $OUTPUT->confirm(
    get_string('repetirconfirmar', 'local_aulasegura', format_string(get_course($courseid)->fullname)),
    new moodle_url($PAGE->url, ['confirmar' => 1, 'sesskey' => sesskey()]),
    $volver
);
echo $OUTPUT->footer();
