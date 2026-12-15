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
 * Funciones de biblioteca de local_aulasegura.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Sirve los ficheros del plugin.
 *
 * @param \stdClass $course
 * @param \stdClass|null $cm
 * @param \context $context
 * @param string $filearea
 * @param array $args
 * @param bool $forcedownload
 * @param array $options
 * @return bool
 */
function local_aulasegura_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    if ($context->contextlevel !== CONTEXT_SYSTEM || $filearea !== 'paquetes') {
        return false;
    }
    require_login();
    require_capability('local/aulasegura:importar', $context);
    $itemid = (int) array_shift($args);
    $nombre = array_pop($args);
    $ruta = $args ? '/' . implode('/', $args) . '/' : '/';
    $fichero = get_file_storage()->get_file($context->id, 'local_aulasegura', 'paquetes', $itemid, $ruta, $nombre);
    if (!$fichero) {
        return false;
    }
    send_stored_file($fichero, 0, 0, true, $options);
}
