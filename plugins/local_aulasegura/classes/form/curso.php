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
 * Formulario de configuración de un curso.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_aulasegura\form;

defined('MOODLE_INTERNAL') || die();

require_once($GLOBALS['CFG']->libdir . '/formslib.php');

/**
 * Formulario de configuración de un curso.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class curso extends \moodleform {
    /**
     * Define los elementos del formulario.
     */
    protected function definition() {
        $mform = $this->_form;
        $mform->addElement('hidden', 'courseid');
        $mform->setType('courseid', PARAM_INT);

        $mform->addElement('text', 'codigo', get_string('codigo', 'local_aulasegura'), ['size' => 20, 'maxlength' => 31]);
        $mform->setType('codigo', PARAM_ALPHANUMEXT);
        $mform->addRule('codigo', null, 'required', null, 'client');
        $mform->addHelpButton('codigo', 'codigo', 'local_aulasegura');

        $mform->addElement('text', 'version', get_string('versioncurso', 'local_aulasegura'), ['size' => 4]);
        $mform->setType('version', PARAM_INT);
        $mform->setDefault('version', 1);

        $mform->addElement('text', 'duracion', get_string('duracion', 'local_aulasegura'), ['size' => 4]);
        $mform->setType('duracion', PARAM_INT);
        $mform->setDefault('duracion', 45);

        $mform->addElement('text', 'notaminima', get_string('notaminima', 'local_aulasegura'), ['size' => 4]);
        $mform->setType('notaminima', PARAM_INT);
        $mform->setDefault('notaminima', 80);

        $mform->addElement('advcheckbox', 'repetible', get_string('repetible', 'local_aulasegura'));
        $mform->addHelpButton('repetible', 'repetible', 'local_aulasegura');
        $mform->addElement('text', 'validez', get_string('validez', 'local_aulasegura'), ['size' => 4]);
        $mform->setType('validez', PARAM_INT);
        $mform->setDefault('validez', 0);
        $mform->addHelpButton('validez', 'validez', 'local_aulasegura');

        // La audiencia de un curso ya configurado se cambia en su pestaña «A quién se publica».
        if (!empty($this->_customdata['nuevo'])) {
            $mform->addElement('text', 'audiencia', get_string('audiencia', 'local_aulasegura'), ['size' => 60]);
            $mform->setType('audiencia', PARAM_TEXT);
            $mform->setDefault('audiencia', 'todos');
            $mform->addHelpButton('audiencia', 'audiencia', 'local_aulasegura');
        }

        $mform->addElement('advcheckbox', 'notificar', get_string('notificarhabilitado', 'local_aulasegura'));
        $mform->addHelpButton('notificar', 'notificarhabilitado', 'local_aulasegura');
        $mform->addElement('textarea', 'destinatarios', get_string('destinatarios', 'local_aulasegura'), ['rows' => 3, 'cols' => 60]);
        $mform->setType('destinatarios', PARAM_TEXT);
        $mform->addHelpButton('destinatarios', 'destinatarios', 'local_aulasegura');
        $mform->addElement('advcheckbox', 'notificarresponsable', get_string('notificarresponsable', 'local_aulasegura'));

        $mform->addElement('advcheckbox', 'activo', get_string('activo', 'local_aulasegura'));
        $mform->setDefault('activo', 1);
        $mform->addHelpButton('activo', 'activo', 'local_aulasegura');
        $mform->addElement('hidden', 'tab', 'ajustes');
        $mform->setType('tab', PARAM_ALPHA);
        $this->add_action_buttons();
    }

    /**
     * Valida los datos enviados.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        $e = parent::validation($data, $files);
        if (!preg_match('/^[A-Z0-9][A-Z0-9-]{1,30}$/', (string) $data['codigo'])) {
            $e['codigo'] = get_string('imp_codigo', 'local_aulasegura');
        }
        if ((int) $data['duracion'] < 30 || (int) $data['duracion'] > 60) {
            $e['duracion'] = get_string('imp_duracion', 'local_aulasegura');
        }
        if ((int) $data['notaminima'] < 50 || (int) $data['notaminima'] > 100) {
            $e['notaminima'] = get_string('imp_nota', 'local_aulasegura');
        }
        if ((int) $data['validez'] < 0 || (int) $data['validez'] > 120) {
            $e['validez'] = get_string('imp_validez', 'local_aulasegura');
        } else if ((int) $data['validez'] > 0 && empty($data['repetible'])) {
            $e['repetible'] = get_string('imp_validezrepetible', 'local_aulasegura');
        }
        if ((int) $data['version'] < 1) {
            $e['version'] = get_string('imp_version', 'local_aulasegura');
        }
        $aud = trim((string) ($data['audiencia'] ?? 'todos'));
        if (
            !in_array(\core_text::strtolower($aud), ['todos', 'voluntario'], true)
                && \local_aulasegura\curso::departamentos($aud) === null
        ) {
            $e['audiencia'] = get_string('imp_audiencia', 'local_aulasegura');
        }
        if (
            !empty($data['notificar']) && !\local_aulasegura\curso::destinatarios($data['destinatarios'])
                && empty($data['notificarresponsable'])
        ) {
            $e['destinatarios'] = get_string('imp_destinatarios', 'local_aulasegura');
        }
        return $e;
    }
}
