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
 * Rol «Gestor de formación».
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_aulasegura;

/**
 * Rol «Gestor de formación».
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class rol {
    /** @var string Nombre corto del rol. */
    const GESTOR = 'gestorformacion';

    /** @var array Lista cerrada de capacidades del rol. */
    const CAPACIDADES_GESTOR = [
        'local/aulasegura:ver',
        'local/aulasegura:gestionar',
        'local/aulasegura:importar',
        'moodle/category:viewcourselist',
        'moodle/course:view',
        'moodle/course:viewhiddencourses',
        'moodle/course:ignoreavailabilityrestrictions',
        'mod/quiz:view',
        'mod/quiz:preview',
        'moodle/question:useall',
    ];

    /**
     * Crea o actualiza el rol con su lista cerrada de capacidades.
     *
     * @param string $nombre
     * @param string $descripcion
     * @return int
     */
    public static function configurar_gestor(string $nombre = '', string $descripcion = ''): int {
        global $DB;
        $sistema = \context_system::instance();
        $rol = $DB->get_record('role', ['shortname' => self::GESTOR]);
        if (!$rol) {
            $rolid = create_role($nombre, self::GESTOR, $descripcion, '');
        } else {
            $rolid = (int) $rol->id;
            $cambios = (object) ['id' => $rolid, 'archetype' => ''];
            if ($nombre !== '') {
                $cambios->name = $nombre;
                $cambios->description = $descripcion;
            }
            $DB->update_record('role', $cambios);
        }
        set_role_contextlevels($rolid, [CONTEXT_SYSTEM]);
        foreach (['role_allow_assign', 'role_allow_override', 'role_allow_switch', 'role_allow_view'] as $tabla) {
            $DB->delete_records($tabla, ['roleid' => $rolid]);
        }
        $DB->delete_records('role_capabilities', ['roleid' => $rolid]);
        foreach (self::CAPACIDADES_GESTOR as $cap) {
            if (get_capability_info($cap)) {
                assign_capability($cap, CAP_ALLOW, $rolid, $sistema->id, true);
            }
        }
        $sistema->mark_dirty();
        return $rolid;
    }
}
