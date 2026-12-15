<?php

namespace local_aulasegura\form;

defined('MOODLE_INTERNAL') || die();

require_once($GLOBALS['CFG']->libdir . '/formslib.php');

class revocar extends \moodleform {

    protected function definition() {
        $mform = $this->_form;
        $mform->addElement('textarea', 'motivo', get_string('motivo', 'local_aulasegura'), ['rows' => 3, 'cols' => 60]);
        $mform->setType('motivo', PARAM_TEXT);
        $mform->addRule('motivo', null, 'required', null, 'client');
        $mform->addRule('motivo', null, 'minlength', 10, 'client');
        $this->add_action_buttons(true, get_string('revocar', 'local_aulasegura'));
    }
}
