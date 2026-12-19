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
 * Tarea ad hoc que envía un aviso que se generó dentro de una transacción.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_aulasegura\task;

/**
 * Envía un aviso de Aula Segura fuera de la petición de la persona.
 *
 * Un fallo del correo queda en el registro y no se reintenta, para no repetir la notificación ya guardada.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class enviar_mensaje extends \core\task\adhoc_task {
    /**
     * Envía el aviso.
     */
    public function execute() {
        $datos = $this->get_custom_data();
        if (is_object($datos)) {
            \local_aulasegura\mensaje::enviar_guardado($datos);
        }
    }
}
