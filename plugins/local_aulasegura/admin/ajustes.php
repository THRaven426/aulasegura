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
 * Panel de formación: ajustes de Aula Segura, con el mismo menú que el resto del panel.
 *
 * Muestra y guarda la página de ajustes «local_aulasegura» de la administración de Moodle, con las mismas
 * comprobaciones que admin/settings.php (permiso de la página, sesskey y validación de cada ajuste).
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_aulasegura\vista;

vista::pagina_admin('ajustes.php', get_string('ajustes', 'local_aulasegura'));
require_capability('moodle/site:config', context_system::instance());

$adminroot = admin_get_root();
$pagina = $adminroot->locate('local_aulasegura', true);
if (!$pagina instanceof admin_settingpage || !$pagina->check_access()) {
    throw new moodle_exception('accessdenied', 'admin');
}

$error = '';
$datos = data_submitted();
if ($datos && confirm_sesskey() && ($datos->action ?? '') === 'save-settings') {
    $cambios = admin_write_settings($datos);
    if (empty($adminroot->errors)) {
        redirect(
            $PAGE->url,
            get_string($cambios ? 'changessaved' : 'nochangestosave', $cambios ? 'moodle' : 'local_aulasegura'),
            null,
            $cambios ? \core\output\notification::NOTIFY_SUCCESS : \core\output\notification::NOTIFY_INFO
        );
    }
    $error = get_string('errorwithsettings', 'admin');
    $pagina = $adminroot->locate('local_aulasegura', true);
}

vista::cabecera_datos(get_string('ajustes_panel_ayuda', 'local_aulasegura'));
echo $OUTPUT->header();
echo vista::pestanas('ajustes');
if ($error !== '') {
    echo $OUTPUT->notification($error, 'error');
}
echo $OUTPUT->render_from_template('core_admin/settings', [
    'actionurl' => $PAGE->url->out(false),
    // La plantilla de Moodle sólo añade el campo «action» junto a algún parámetro: sin él, el formulario no guardaba nada.
    'params' => [['name' => 'seccion', 'value' => 'local_aulasegura']],
    'sesskey' => sesskey(),
    'return' => '',
    'title' => null,
    'settings' => $pagina->output_html(),
    'showsave' => $pagina->show_save(),
]);
$PAGE->requires->js_call_amd('core_form/changechecker', 'watchFormById', ['adminsettings']);
if ($pagina->has_dependencies()) {
    echo $OUTPUT->render_from_template('core_admin/settings_showhide', [
        'dependencies' => json_encode($pagina->get_dependencies_for_javascript()),
    ]);
}
echo vista::pie();
