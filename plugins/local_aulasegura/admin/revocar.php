<?php

require_once(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/formslib.php');

use local_aulasegura\certificado;
use local_aulasegura\vista;

$id = required_param('id', PARAM_INT);
vista::pagina_admin('revocar.php', get_string('revocar', 'local_aulasegura'), ['id' => $id]);
require_capability('local/aulasegura:gestionar', context_system::instance());
$cert = certificado::por_id($id);
if (!$cert) {
    throw new moodle_exception('certnoexiste', 'local_aulasegura');
}
$volver = new moodle_url('/local/aulasegura/admin/usuario.php', ['id' => $cert->userid]);

$form = new class($PAGE->url) extends moodleform {
    protected function definition() {
        $mform = $this->_form;
        $mform->addElement('textarea', 'motivo', get_string('motivo', 'local_aulasegura'), ['rows' => 3, 'cols' => 60]);
        $mform->setType('motivo', PARAM_TEXT);
        $mform->addRule('motivo', null, 'required', null, 'client');
        $mform->addRule('motivo', null, 'minlength', 10, 'client');
        $this->add_action_buttons(true, get_string('revocar', 'local_aulasegura'));
    }
};
if ($form->is_cancelled()) {
    redirect($volver);
}
if ($datos = $form->get_data()) {
    certificado::revocar($id, trim($datos->motivo));
    redirect($volver, get_string('revocado', 'local_aulasegura'), null, \core\output\notification::NOTIFY_SUCCESS);
}
echo $OUTPUT->header();
echo vista::pestanas('certificados');
echo $OUTPUT->heading(get_string('revocarcert', 'local_aulasegura', (object) ['codigo' => s($cert->codigo),
    'nombre' => s($cert->nombre), 'curso' => s($cert->cursotitulo)]), 4);
echo $OUTPUT->notification(get_string('revocaraviso', 'local_aulasegura'), 'warning', false);
$form->display();
echo $OUTPUT->footer();
