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
 * Gestores de formación desde el panel.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_aulasegura;

/**
 * Altas y bajas del rol «Gestor de formación».
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class gestores {
    /**
     * Sólo quien administra el sitio y puede asignar roles gestiona los gestores: el propio rol de gestor no puede
     * darse a sí mismo ni a otros más permisos.
     *
     * @return bool
     */
    public static function puede_gestionar(): bool {
        $contexto = \context_system::instance();
        return has_capability('moodle/site:config', $contexto) && has_capability('moodle/role:assign', $contexto);
    }

    /**
     * Rol de gestor.
     *
     * @return \stdClass|null
     */
    public static function rol(): ?\stdClass {
        global $DB;
        return $DB->get_record('role', ['shortname' => rol::GESTOR]) ?: null;
    }

    /**
     * Personas con el rol.
     *
     * @return array
     */
    public static function listar(): array {
        $rol = self::rol();
        if (!$rol) {
            return [];
        }
        $campos = 'u.id, u.email, u.department, u.lastaccess, u.auth, u.suspended, '
            . implode(', ', array_map(fn($campo) => 'u.' . $campo, \core_user\fields::get_name_fields()));
        return get_role_users($rol->id, \context_system::instance(), false, $campos, 'u.lastname, u.firstname');
    }

    /**
     * Da el rol a una persona.
     *
     * @param int $userid
     */
    public static function anadir(int $userid): void {
        global $DB;
        $rol = self::rol();
        if (!$rol) {
            throw new \moodle_exception('sinrolgestor', 'local_aulasegura');
        }
        $u = $DB->get_record('user', ['id' => $userid, 'deleted' => 0], 'id', MUST_EXIST);
        if (isguestuser($u)) {
            throw new \moodle_exception('invaliduser');
        }
        role_assign($rol->id, $u->id, \context_system::instance()->id);
    }

    /**
     * Quita el rol a una persona.
     *
     * @param int $userid
     */
    public static function quitar(int $userid): void {
        $rol = self::rol();
        if ($rol) {
            role_unassign($rol->id, $userid, \context_system::instance()->id);
        }
    }
}
