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
 * Tarea horaria de mantenimiento: caducidad de sesiones y limpieza de accesos.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_aulasegura\task;

use local_aulasegura\dispositivo;
use local_aulasegura\sesion;

/**
 * Tarea horaria de mantenimiento.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mantenimiento extends \core\task\scheduled_task {
    /**
     * Nombre localizado.
     *
     * @return string
     */
    public function get_name() {
        return get_string('tarea_mantenimiento', 'local_aulasegura');
    }

    /**
     * Ejecuta la tarea.
     */
    public function execute() {
        if (sesion::aplicar()) {
            mtrace('Aula Segura: caducidad de sesión y sesiones simultáneas restablecidas a '
                . sesion::minutos() . ' min y ' . sesion::simultaneas());
        }
        mtrace('Aula Segura: accesos antiguos borrados ' . dispositivo::limpiar());
    }
}
