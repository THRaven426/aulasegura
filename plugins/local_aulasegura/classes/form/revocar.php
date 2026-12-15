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
