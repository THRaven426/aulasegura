<?php

namespace local_aulasegura\form;

use local_aulasegura\importador\constructor;

defined('MOODLE_INTERNAL') || die();

require_once($GLOBALS['CFG']->libdir . '/formslib.php');

class importar extends \moodleform {

    protected function definition() {
        $mform = $this->_form;
        $mform->addElement('filepicker', 'paquete', get_string('paquetezip', 'local_aulasegura'), null,
            ['accepted_types' => ['.zip'], 'maxbytes' => 0]);
        $mform->addRule('paquete', null, 'required', null, 'client');
        $mform->addElement('select', 'modo', get_string('modoimportacion', 'local_aulasegura'), [
            constructor::CREAR => get_string('modo_crear', 'local_aulasegura'),
            constructor::NUEVA_VERSION => get_string('modo_nueva_version', 'local_aulasegura'),
            constructor::REEMPLAZAR => get_string('modo_reemplazar', 'local_aulasegura'),
        ]);
        $mform->addHelpButton('modo', 'modoimportacion', 'local_aulasegura');
        $this->add_action_buttons(false, get_string('vistaprevia', 'local_aulasegura'));
    }
}
