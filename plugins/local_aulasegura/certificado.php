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
 * Descarga del certificado en PDF.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_aulasegura\certificado;

$id = required_param('id', PARAM_INT);
require_login(null, false);
$contexto = context_system::instance();
$cert = certificado::por_id($id);
if (
    !$cert || ((int) $cert->userid !== (int) $USER->id && !has_capability('local/aulasegura:ver', $contexto))
        || !certificado::integro($cert)
) {
    throw new moodle_exception('certnoexiste', 'local_aulasegura');
}
\local_aulasegura\event\certificado_descargado::create([
    'objectid' => $cert->id,
    'context' => $contexto,
    'relateduserid' => $cert->userid,
    'other' => ['codigo' => $cert->codigo],
])->trigger();
$pdf = certificado::pdf($cert);
\core\session\manager::write_close();
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . certificado::nombre_fichero($cert) . '"');
header('Content-Length: ' . strlen($pdf));
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
echo $pdf;
