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
 * Formulario de apariencia del sitio.
 *
 * @package    theme_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_aulasegura\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');
require_once($CFG->dirroot . '/theme/aulasegura/lib.php');

/**
 * Formulario de apariencia.
 *
 * @package    theme_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class apariencia extends \moodleform {
    /**
     * Opciones de los gestores de imagen.
     *
     * @return array
     */
    public static function opciones_imagen(): array {
        return ['subdirs' => 0, 'maxfiles' => 1, 'maxbytes' => THEME_AULASEGURA_MAX_IMAGEN,
            'accepted_types' => THEME_AULASEGURA_TIPOS_IMAGEN];
    }

    /**
     * Define los elementos del formulario.
     */
    protected function definition() {
        $mform = $this->_form;
        $c = 'theme_aulasegura';

        $mform->addElement('header', 'imagenes', get_string('imagenes', $c));
        $mform->setExpanded('imagenes');
        $mform->addElement('static', 'imagenes_desc', '', get_string('imagenes_desc', $c));
        foreach (
            ['logo' => 'logo', 'logocompact' => 'logocompacto', 'favicon' => 'favicon',
                'imagenacceso' => 'imagenacceso'] as $campo => $cadena
        ) {
            $mform->addElement('filemanager', $campo, get_string($cadena, $c), null, self::opciones_imagen());
            $mform->addElement('static', $campo . '_desc', '', get_string($cadena . '_desc', $c));
        }

        $mform->addElement('header', 'colores', get_string('colorprincipal', $c));
        $mform->setExpanded('colores');
        $mform->addElement(
            'text',
            'colorprincipal',
            get_string('colorprincipal', $c),
            ['size' => 9, 'maxlength' => 7, 'pattern' => '#[0-9a-fA-F]{6}', 'placeholder' => '#111111', 'data-as-color' => 1]
        );
        $mform->setType('colorprincipal', PARAM_TEXT);
        $mform->addElement('static', 'colorprincipal_desc', '', get_string('colorprincipal_desc', $c));
        $mform->addElement('advcheckbox', 'usaracento', get_string('coloracento_usar', $c));
        $mform->addElement(
            'text',
            'coloracento',
            get_string('coloracento', $c),
            ['size' => 9, 'maxlength' => 7, 'pattern' => '#[0-9a-fA-F]{6}', 'placeholder' => '#111111', 'data-as-color' => 1]
        );
        $mform->setType('coloracento', PARAM_TEXT);
        $mform->hideIf('coloracento', 'usaracento', 'notchecked');
        $mform->addElement('static', 'coloracento_desc', '', get_string('coloracento_desc', $c));
        $modos = [];
        foreach (\theme_boost\colour_mode::get_modes() as $modo) {
            $modos[$modo] = get_string('modo_' . $modo, $c);
        }
        $mform->addElement('select', 'modocolor', get_string('modocolor', $c), $modos);
        $mform->addElement('static', 'modocolor_desc', '', get_string('modocolor_desc', $c));

        $mform->addElement('header', 'textos', get_string('textos', $c));
        $mform->setExpanded('textos');
        foreach (['es', 'en'] as $idioma) {
            $mform->addElement(
                'textarea',
                'bienvenida_' . $idioma,
                get_string('bienvenida_' . $idioma, $c),
                ['rows' => 3, 'cols' => 60, 'maxlength' => 1000]
            );
            $mform->setType('bienvenida_' . $idioma, PARAM_TEXT);
        }
        $mform->addElement('static', 'bienvenida_desc', '', get_string('bienvenida_desc', $c));
        $mform->addElement('text', 'pie', get_string('pie', $c), ['size' => 60, 'maxlength' => 200]);
        $mform->setType('pie', PARAM_TEXT);
        $mform->addElement('static', 'pie_desc', '', get_string('pie_desc', $c));

        $this->add_action_buttons(false);
    }

    /**
     * Valida los datos enviados.
     *
     * @param array $datos
     * @param array $ficheros
     * @return array
     */
    public function validation($datos, $ficheros) {
        $errores = parent::validation($datos, $ficheros);
        if (theme_aulasegura_color($datos['colorprincipal'] ?? '') === '') {
            $errores['colorprincipal'] = get_string('colorinvalido', 'theme_aulasegura');
        }
        if (!empty($datos['usaracento']) && theme_aulasegura_color($datos['coloracento'] ?? '') === '') {
            $errores['coloracento'] = get_string('colorinvalido', 'theme_aulasegura');
        }
        global $USER;
        $fs = get_file_storage();
        $contexto = \context_user::instance($USER->id);
        foreach (['logo', 'logocompact', 'favicon', 'imagenacceso'] as $campo) {
            foreach ($fs->get_area_files($contexto->id, 'user', 'draft', (int) ($datos[$campo] ?? 0), 'id', false) as $f) {
                $extension = '.' . \core_text::strtolower(pathinfo($f->get_filename(), PATHINFO_EXTENSION));
                if ($f->get_filesize() > THEME_AULASEGURA_MAX_IMAGEN || !in_array($extension, THEME_AULASEGURA_TIPOS_IMAGEN, true)) {
                    $errores[$campo] = get_string('imagenes_desc', 'theme_aulasegura');
                } else if (!theme_aulasegura_imagen_valida($f->get_content(), $extension)) {
                    $errores[$campo] = get_string('imagennovalida', 'theme_aulasegura');
                }
            }
        }
        return $errores;
    }
}
