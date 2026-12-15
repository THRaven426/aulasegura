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
 * Descarga un curso como paquete ZIP importable.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/filelib.php');

use local_aulasegura\importador\exportador;

$id = required_param('id', PARAM_INT);
require_login(null, false);
require_sesskey();
require_capability('local/aulasegura:importar', context_system::instance());
core_php_time_limit::raise(600);
raise_memory_limit(MEMORY_EXTRA);
$cfg = \local_aulasegura\curso::por_curso($id);
if (!$cfg) {
    throw new moodle_exception('exportar_error', 'local_aulasegura');
}
$zip = exportador::zip($id);
$nombre = clean_filename(core_text::strtolower($cfg->codigo) . '-v' . (int) $cfg->version . '.zip');
send_file(file_get_contents($zip), $nombre, 0, 0, true, true, 'application/zip');
