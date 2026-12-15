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
 * Panel de formación: revocación de un certificado.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../config.php');

use local_aulasegura\certificado;
use local_aulasegura\vista;

$id = required_param('id', PARAM_INT);
require_login(null, false);
vista::pagina_admin('revocar.php', get_string('revocar', 'local_aulasegura'), ['id' => $id]);
require_capability('local/aulasegura:gestionar', context_system::instance());
$cert = certificado::por_id($id);
if (!$cert) {
    throw new moodle_exception('certnoexiste', 'local_aulasegura');
}
$volver = new moodle_url('/local/aulasegura/admin/usuario.php', ['id' => $cert->userid]);

$form = new \local_aulasegura\form\revocar($PAGE->url);
if ($form->is_cancelled()) {
    redirect($volver);
}
if ($datos = $form->get_data()) {
    certificado::revocar($id, trim($datos->motivo));
    redirect($volver, get_string('revocado', 'local_aulasegura'), null, \core\output\notification::NOTIFY_SUCCESS);
}
echo $OUTPUT->header();
echo vista::pestanas('certificados');
echo $OUTPUT->heading(get_string('revocarcert', 'local_aulasegura', (object) ['codigo' => s($cert->codigo),
    'nombre' => s($cert->nombre), 'curso' => s($cert->cursotitulo)]), 4);
echo $OUTPUT->notification(get_string('revocaraviso', 'local_aulasegura'), 'warning', false);
$form->display();
echo $OUTPUT->footer();
