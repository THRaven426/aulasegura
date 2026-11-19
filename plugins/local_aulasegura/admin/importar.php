<?php

require_once(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/formslib.php');

use local_aulasegura\importador\constructor;
use local_aulasegura\importador\paquete;
use local_aulasegura\vista;

vista::pagina_admin('importar.php', get_string('importar', 'local_aulasegura'));
require_capability('local/aulasegura:importar', context_system::instance());
core_php_time_limit::raise(600);
raise_memory_limit(MEMORY_EXTRA);

$form = new class($PAGE->url) extends moodleform {
    protected function definition() {
        $mform = $this->_form;
        $mform->addElement('static', 'ayuda', '', get_string('importar_ayuda', 'local_aulasegura'));
        $mform->addElement('filepicker', 'paquete', get_string('paquetezip', 'local_aulasegura'), null,
            ['accepted_types' => ['.zip'], 'maxbytes' => 0]);
        $mform->addRule('paquete', null, 'required', null, 'client');
        $mform->addElement('select', 'modo', get_string('modoimportacion', 'local_aulasegura'), [
            constructor::CREAR => get_string('modo_crear', 'local_aulasegura'),
            constructor::NUEVA_VERSION => get_string('modo_nueva_version', 'local_aulasegura'),
            constructor::REEMPLAZAR => get_string('modo_reemplazar', 'local_aulasegura'),
        ]);
        $mform->addHelpButton('modo', 'modoimportacion', 'local_aulasegura');
        $mform->addElement('advcheckbox', 'solovalidar', get_string('solovalidar', 'local_aulasegura'));
        $this->add_action_buttons(false, get_string('procesar', 'local_aulasegura'));
    }
};

echo $OUTPUT->header();
echo vista::pestanas('importar');

if ($datos = $form->get_data()) {
    $tmp = make_request_directory() . '/paquete.zip';
    $form->save_file('paquete', $tmp, true);
    $p = paquete::desde_zip($tmp);
    $r = $p->resumen();
    $tabla = new html_table();
    $tabla->attributes['class'] = 'generaltable table-sm w-auto';
    foreach ($r as $k => $v) {
        $tabla->data[] = [get_string('res_' . $k, 'local_aulasegura'), s((string) $v)];
    }
    echo html_writer::table($tabla);
    foreach ($p->errores as $e) {
        echo $OUTPUT->notification($e, 'error', false);
    }
    foreach ($p->avisos as $a) {
        echo $OUTPUT->notification($a, 'warning', false);
    }
    if ($p->valido() && empty($datos->solovalidar)) {
        try {
            $resultado = constructor::construir($p, $datos->modo, $tmp);
            foreach ($resultado['acciones'] as $a) {
                echo $OUTPUT->notification($a, 'info', false);
            }
            echo $OUTPUT->notification(get_string('importado', 'local_aulasegura', $resultado['url']), 'success', false);
        } catch (moodle_exception $e) {
            echo $OUTPUT->notification($e->getMessage(), 'error', false);
        }
    } else if ($p->valido()) {
        echo $OUTPUT->notification(get_string('paquetevalido', 'local_aulasegura'), 'success', false);
    }
}
$form->display();
echo $OUTPUT->footer();
