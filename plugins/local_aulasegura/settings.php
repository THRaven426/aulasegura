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
 * Ajustes de administración de local_aulasegura.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $ADMIN->add('localplugins', new admin_category('local_aulasegura_cat', get_string('pluginname', 'local_aulasegura')));
    $ADMIN->add('local_aulasegura_cat', new admin_externalpage(
        'local_aulasegura_panel',
        get_string('panel', 'local_aulasegura'),
        new moodle_url('/local/aulasegura/admin/index.php'),
        'local/aulasegura:ver'
    ));

    $settings = new admin_settingpage('local_aulasegura', get_string('ajustes', 'local_aulasegura'));
    $settings->add(new admin_setting_heading('local_aulasegura/marca', get_string('ajustes_marca', 'local_aulasegura'), ''));
    $settings->add(new admin_setting_configtext(
        'local_aulasegura/organizacion',
        get_string('organizacion', 'local_aulasegura'),
        get_string('organizacion_desc', 'local_aulasegura'),
        ''
    ));
    $settings->add(new admin_setting_configcolourpicker(
        'local_aulasegura/color',
        get_string('color', 'local_aulasegura'),
        get_string('color_desc', 'local_aulasegura'),
        '#1f4e79'
    ));
    $settings->add(new admin_setting_configtext(
        'local_aulasegura/firmante_nombre',
        get_string('firmante_nombre', 'local_aulasegura'),
        '',
        ''
    ));
    $settings->add(new admin_setting_configtext(
        'local_aulasegura/firmante_cargo',
        get_string('firmante_cargo', 'local_aulasegura'),
        '',
        ''
    ));

    $settings->add(new admin_setting_heading('local_aulasegura/func', get_string('ajustes_funcionamiento', 'local_aulasegura'), ''));
    $settings->add(new admin_setting_configtext(
        'local_aulasegura/audiencia_auth',
        get_string('audiencia_auth', 'local_aulasegura'),
        get_string('audiencia_auth_desc', 'local_aulasegura'),
        'oidc'
    ));
    $settings->add(new admin_setting_configtext(
        'local_aulasegura/aviso_dias',
        get_string('aviso_dias', 'local_aulasegura'),
        get_string('aviso_dias_desc', 'local_aulasegura'),
        30,
        PARAM_INT
    ));
    $ajuste = new admin_setting_configselect(
        'local_aulasegura/sesion_minutos',
        get_string('sesion_minutos', 'local_aulasegura'),
        get_string('sesion_minutos_desc', 'local_aulasegura'),
        \local_aulasegura\sesion::DEFECTO,
        \local_aulasegura\sesion::opciones()
    );
    $ajuste->set_updatedcallback('\\local_aulasegura\\sesion::aplicar');
    $settings->add($ajuste);
    $ajuste = new admin_setting_configselect(
        'local_aulasegura/sesiones_simultaneas',
        get_string('sesiones_simultaneas', 'local_aulasegura'),
        get_string('sesiones_simultaneas_desc', 'local_aulasegura'),
        \local_aulasegura\sesion::SIMULTANEAS_DEFECTO,
        \local_aulasegura\sesion::opciones_simultaneas()
    );
    $ajuste->set_updatedcallback('\\local_aulasegura\\sesion::aplicar');
    $settings->add($ajuste);
    $settings->add(new admin_setting_configcheckbox(
        'local_aulasegura/verificacion_publica',
        get_string('verificacion_publica', 'local_aulasegura'),
        get_string('verificacion_publica_desc', 'local_aulasegura'),
        1
    ));
    $settings->add(new admin_setting_configcheckbox(
        'local_aulasegura/auditoria_syslog',
        get_string('auditoria_syslog', 'local_aulasegura'),
        get_string('auditoria_syslog_desc', 'local_aulasegura'),
        1
    ));
    $ADMIN->add('local_aulasegura_cat', $settings);
}
