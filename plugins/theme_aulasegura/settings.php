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
 * Ajustes de administración del tema Aula Segura.
 *
 * @package    theme_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/lib.php');

$ADMIN->add('appearance', new admin_externalpage(
    'theme_aulasegura_apariencia',
    new lang_string('apariencia', 'theme_aulasegura'),
    new moodle_url('/theme/aulasegura/apariencia.php'),
    'moodle/site:config'
));

if ($ADMIN->fulltree) {
    // Todo lo del tema se cambia en Apariencia (logotipos, imagen de acceso, colores, modo y textos): aquí sólo el enlace,
    // para no tener dos formularios que editan los mismos valores.
    $settings->add(new admin_setting_description(
        'theme_aulasegura/enlace',
        '',
        html_writer::tag('p', get_string('apariencia_ayuda', 'theme_aulasegura')) . html_writer::link(
            new moodle_url('/theme/aulasegura/apariencia.php'),
            get_string('apariencia_abrir', 'theme_aulasegura'),
            ['class' => 'btn btn-primary']
        )
    ));
}
