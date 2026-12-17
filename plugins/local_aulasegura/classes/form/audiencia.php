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
 * Formulario de la audiencia de un curso.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_aulasegura\form;

defined('MOODLE_INTERNAL') || die();

require_once($GLOBALS['CFG']->libdir . '/formslib.php');

/**
 * Formulario «A quién se publica».
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class audiencia extends \moodleform {
    /**
     * Define los elementos del formulario.
     */
    protected function definition() {
        $mform = $this->_form;
        $mform->addElement('hidden', 'courseid');
        $mform->setType('courseid', PARAM_INT);
        $mform->addElement('hidden', 'tab', 'audiencia');
        $mform->setType('tab', PARAM_ALPHA);

        $mform->addElement('select', 'tipo', get_string('aud_destinatarios', 'local_aulasegura'), [
            'todos' => get_string('aud_tipo_todos', 'local_aulasegura'),
            'departamentos' => get_string('aud_tipo_departamentos', 'local_aulasegura'),
            'voluntario' => get_string('aud_tipo_voluntario', 'local_aulasegura'),
        ]);
        $mform->addHelpButton('tipo', 'aud_destinatarios', 'local_aulasegura');

        $departamentos = \local_aulasegura\informe::departamentos();
        foreach ((array) ($this->_customdata['departamentos'] ?? []) as $d) {
            $departamentos[$d] = $d;
        }
        $mform->addElement('autocomplete', 'departamentos', get_string('aud_departamentos', 'local_aulasegura'), $departamentos, [
            'multiple' => true,
            'tags' => true,
            'noselectionstring' => get_string('aud_departamentos_ninguno', 'local_aulasegura'),
        ]);
        $mform->hideIf('departamentos', 'tipo', 'neq', 'departamentos');
        $mform->addHelpButton('departamentos', 'aud_departamentos', 'local_aulasegura');

        $grupo = [];
        foreach (\local_aulasegura\audiencia::metodos_disponibles() as $auth => $nombre) {
            $grupo[] = $mform->createElement('advcheckbox', $auth, '', $nombre);
        }
        $mform->addGroup($grupo, 'cuentas', get_string('aud_cuentas', 'local_aulasegura'), '', true);
        $mform->hideIf('cuentas', 'tipo', 'eq', 'voluntario');
        $mform->addHelpButton('cuentas', 'aud_cuentas', 'local_aulasegura');

        $this->add_action_buttons(false, get_string('aud_guardar', 'local_aulasegura'));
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
        if (($data['tipo'] ?? '') === 'departamentos') {
            $lista = self::limpiar_departamentos((array) ($data['departamentos'] ?? []));
            if (!$lista) {
                $e['departamentos'] = get_string('aud_departamentos_falta', 'local_aulasegura');
            } else if (\core_text::strlen('departamentos: ' . implode(', ', $lista)) > 1333) {
                $e['departamentos'] = get_string('aud_departamentos_largo', 'local_aulasegura');
            }
        }
        if (($data['tipo'] ?? '') !== 'voluntario' && !array_filter((array) ($data['cuentas'] ?? []))) {
            $e['cuentas'] = get_string('aud_cuentas_falta', 'local_aulasegura');
        }
        return $e;
    }

    /**
     * Departamentos sin vacíos, comas ni duplicados.
     *
     * @param array $lista
     * @return array
     */
    public static function limpiar_departamentos(array $lista): array {
        $limpios = [];
        foreach ($lista as $d) {
            $d = trim(str_replace([',', "\n", "\r"], ' ', (string) $d));
            if ($d !== '') {
                $limpios[\core_text::strtolower($d)] ??= $d;
            }
        }
        return array_values($limpios);
    }

    /**
     * Datos del formulario a partir de la configuración del curso.
     *
     * @param \stdClass $cfg
     * @return array
     */
    public static function datos(\stdClass $cfg): array {
        $clave = \core_text::strtolower(trim((string) $cfg->audiencia));
        $deps = \local_aulasegura\catalogo::departamentos_originales((string) $cfg->audiencia);
        $tipo = $clave === 'voluntario' ? 'voluntario' : ($deps ? 'departamentos' : 'todos');
        $cuentas = [];
        $actuales = \local_aulasegura\audiencia::metodos_curso($cfg);
        foreach (array_keys(\local_aulasegura\audiencia::metodos_disponibles()) as $auth) {
            $cuentas[$auth] = in_array($auth, $actuales, true) ? 1 : 0;
        }
        return ['courseid' => $cfg->courseid, 'tipo' => $tipo, 'departamentos' => $deps, 'cuentas' => $cuentas];
    }

    /**
     * Convierte los datos enviados en los campos audiencia y cuentas del curso.
     *
     * @param \stdClass $datos
     * @return array [audiencia, cuentas]
     */
    public static function campos(\stdClass $datos): array {
        $cuentas = array_keys(array_filter((array) ($datos->cuentas ?? [])));
        $cuentas = \local_aulasegura\audiencia::lista_metodos(implode(',', $cuentas));
        $general = \local_aulasegura\audiencia::metodos_autenticacion();
        $iguales = !array_diff($cuentas, $general) && !array_diff($general, $cuentas);
        $cuentastexto = $iguales ? '' : implode(',', $cuentas);
        switch ($datos->tipo) {
            case 'voluntario':
                return ['voluntario', $cuentastexto];
            case 'departamentos':
                return ['departamentos: ' . implode(', ', self::limpiar_departamentos((array) $datos->departamentos)), $cuentastexto];
            default:
                return ['todos', $cuentastexto];
        }
    }
}
