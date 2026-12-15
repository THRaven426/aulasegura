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
    $settings->add(new admin_setting_description(
        'theme_aulasegura/enlace',
        '',
        html_writer::link(
            new moodle_url('/theme/aulasegura/apariencia.php'),
            get_string('apariencia_abrir', 'theme_aulasegura'),
            ['class' => 'btn btn-primary']
        )
    ));

    $ajuste = new admin_setting_configcolourpicker(
        'theme_aulasegura/colorprincipal',
        get_string('colorprincipal', 'theme_aulasegura'),
        get_string('colorprincipal_desc', 'theme_aulasegura'),
        THEME_AULASEGURA_COLOR
    );
    $ajuste->set_updatedcallback('theme_reset_all_caches');
    $settings->add($ajuste);

    $ajuste = new admin_setting_configcolourpicker(
        'theme_aulasegura/coloracento',
        get_string('coloracento', 'theme_aulasegura'),
        get_string('coloracento_desc', 'theme_aulasegura'),
        ''
    );
    $ajuste->set_updatedcallback('theme_reset_all_caches');
    $settings->add($ajuste);

    $ajuste = new admin_setting_configselect(
        'theme_aulasegura/modocolor',
        get_string('modocolor', 'theme_aulasegura'),
        get_string('modocolor_desc', 'theme_aulasegura'),
        \theme_boost\colour_mode::AUTO,
        [
            \theme_boost\colour_mode::LIGHT => get_string('modo_light', 'theme_aulasegura'),
            \theme_boost\colour_mode::DARK => get_string('modo_dark', 'theme_aulasegura'),
            \theme_boost\colour_mode::AUTO => get_string('modo_auto', 'theme_aulasegura'),
        ]
    );
    $ajuste->set_updatedcallback('theme_aulasegura_aplicar_modo');
    $settings->add($ajuste);

    $ajuste = new admin_setting_configstoredfile(
        'theme_aulasegura/imagenacceso',
        get_string('imagenacceso', 'theme_aulasegura'),
        get_string('imagenacceso_desc', 'theme_aulasegura'),
        'imagenacceso',
        0,
        ['maxfiles' => 1, 'accepted_types' => THEME_AULASEGURA_TIPOS_IMAGEN,
        'maxbytes' => THEME_AULASEGURA_MAX_IMAGEN]
    );
    $ajuste->set_updatedcallback('theme_reset_all_caches');
    $settings->add($ajuste);

    foreach (['es', 'en'] as $idioma) {
        $settings->add(new admin_setting_configtextarea(
            'theme_aulasegura/bienvenida_' . $idioma,
            get_string('bienvenida_' . $idioma, 'theme_aulasegura'),
            get_string('bienvenida_desc', 'theme_aulasegura'),
            '',
            PARAM_TEXT
        ));
    }

    $settings->add(new admin_setting_configtext(
        'theme_aulasegura/pie',
        get_string('pie', 'theme_aulasegura'),
        get_string('pie_desc', 'theme_aulasegura'),
        '',
        PARAM_TEXT
    ));
}
