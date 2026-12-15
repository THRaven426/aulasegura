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
 * Formulario de revocación de un certificado.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_aulasegura\form;

defined('MOODLE_INTERNAL') || die();

require_once($GLOBALS['CFG']->libdir . '/formslib.php');

/**
 * Formulario de revocación.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class revocar extends \moodleform {
    /**
     * Define los elementos del formulario.
     */
    protected function definition() {
        $mform = $this->_form;
        $mform->addElement('textarea', 'motivo', get_string('motivo', 'local_aulasegura'), ['rows' => 3, 'cols' => 60]);
        $mform->setType('motivo', PARAM_TEXT);
        $mform->addRule('motivo', null, 'required', null, 'client');
        $mform->addRule('motivo', null, 'minlength', 10, 'client');
        $this->add_action_buttons(true, get_string('revocar', 'local_aulasegura'));
    }
}
