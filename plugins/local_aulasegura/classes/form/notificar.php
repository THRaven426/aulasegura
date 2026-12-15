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
 * Formulario de notificación de finalización.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_aulasegura\form;

defined('MOODLE_INTERNAL') || die();

require_once($GLOBALS['CFG']->libdir . '/formslib.php');

/**
 * Formulario de notificación de finalización.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class notificar extends \moodleform {
    /**
     * Define los elementos del formulario.
     */
    protected function definition() {
        $mform = $this->_form;
        $opciones = $this->_customdata['opciones'];
        $mform->addElement('hidden', 'id', $this->_customdata['id']);
        $mform->setType('id', PARAM_INT);
        $mform->addElement('static', 'explicacion', '', get_string('notificar_explicacion', 'local_aulasegura'));
        $primero = true;
        foreach ($opciones as $email => $etiqueta) {
            $nombre = 'dest_' . md5($email);
            $mform->addElement(
                'advcheckbox',
                $nombre,
                $primero ? get_string('destinatarios', 'local_aulasegura') : '',
                s($etiqueta),
                null,
                [0, 1]
            );
            $mform->setDefault($nombre, 1);
            $primero = false;
        }
        $mform->addElement(
            'textarea',
            'comentario',
            get_string('comentario', 'local_aulasegura'),
            ['rows' => 3, 'cols' => 60, 'maxlength' => 1000]
        );
        $mform->setType('comentario', PARAM_TEXT);
        $this->add_action_buttons(true, get_string('enviarnotificacion', 'local_aulasegura'));
    }

    /**
     * Valida los datos enviados.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        $errores = parent::validation($data, $files);
        $alguno = false;
        foreach ($this->_customdata['opciones'] as $email => $etiqueta) {
            if (!empty($data['dest_' . md5($email)])) {
                $alguno = true;
            }
        }
        if (!$alguno) {
            $errores['comentario'] = get_string('sindestinatarios', 'local_aulasegura');
        }
        if (\core_text::strlen((string) ($data['comentario'] ?? '')) > 1000) {
            $errores['comentario'] = get_string('maxlengthexceeded', 'core_form', 1000);
        }
        return $errores;
    }

    /**
     * Correos elegidos por el usuario.
     *
     * @param \stdClass $datos
     * @return array
     */
    public function seleccionados(\stdClass $datos): array {
        $lista = [];
        foreach ($this->_customdata['opciones'] as $email => $etiqueta) {
            if (!empty($datos->{'dest_' . md5($email)})) {
                $lista[] = $email;
            }
        }
        return $lista;
    }
}
