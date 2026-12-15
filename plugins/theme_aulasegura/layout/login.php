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
 * Plantilla de la página de inicio de sesión.
 *
 * @package    theme_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$contexto = context_system::instance();
$bienvenida = theme_aulasegura_texto_idioma('bienvenida');
$bienvenida = $bienvenida !== ''
    ? format_text($bienvenida, FORMAT_MOODLE, ['context' => $contexto])
    : html_writer::tag('p', get_string('bienvenida_defecto', 'theme_aulasegura'));
$instrucciones = !empty($CFG->auth_instructions)
    ? format_text($CFG->auth_instructions, FORMAT_MOODLE, ['context' => $contexto])
    : null;
$logo = $OUTPUT->get_logo_url(null, 160);

$templatecontext = [
    'sitename' => format_string($SITE->shortname, true, ['context' => context_course::instance(SITEID), 'escape' => false]),
    'output' => $OUTPUT,
    'bodyattributes' => $OUTPUT->body_attributes(),
    'leftinstructions' => $instrucciones,
    'aulasegura' => [
        'organizacion' => theme_aulasegura_organizacion(),
        'bienvenida' => $bienvenida,
        'logo' => $logo ? $logo->out(false) : '',
        'pie' => theme_aulasegura_pie(),
    ],
];

echo $OUTPUT->render_from_template('theme_boost/login', $templatecontext);
