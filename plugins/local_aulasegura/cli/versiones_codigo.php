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
 * CLI: versión del código instalado de Moodle y de cada plugin («componente versión» por línea).
 *
 * La usa «aulasegura restaurar» para no restaurar una base de datos de versiones más nuevas que el código,
 * que Moodle no puede usar (no admite volver a una versión anterior).
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);
// No hace falta la base de datos: sólo se leen los version.php del código.
define('ABORT_AFTER_CONFIG', true);

require(__DIR__ . '/../../../config.php');

$version = null;
require($CFG->dirroot . '/version.php');
echo 'core ' . $version . "\n";
foreach (core_component::get_plugin_types() as $tipo => $ruta) {
    foreach (core_component::get_plugin_list($tipo) as $nombre => $dir) {
        $plugin = new stdClass();
        if (is_readable($dir . '/version.php')) {
            include($dir . '/version.php');
            if (!empty($plugin->version)) {
                echo $tipo . '_' . $nombre . ' ' . $plugin->version . "\n";
            }
        }
    }
}
