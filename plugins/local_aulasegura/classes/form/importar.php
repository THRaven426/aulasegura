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
 * Formulario de importación de un paquete de curso.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_aulasegura\form;

use local_aulasegura\importador\constructor;

defined('MOODLE_INTERNAL') || die();

require_once($GLOBALS['CFG']->libdir . '/formslib.php');

/**
 * Formulario de importación.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class importar extends \moodleform {
    /**
     * Define los elementos del formulario.
     */
    protected function definition() {
        $mform = $this->_form;
        $mform->addElement(
            'filepicker',
            'paquete',
            get_string('paquetezip', 'local_aulasegura'),
            null,
            ['accepted_types' => ['.zip'], 'maxbytes' => 0]
        );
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
