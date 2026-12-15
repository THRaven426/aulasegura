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
 * Enlaces de la navegación principal.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_aulasegura;

/**
 * Navegación principal.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class navegacion {
    /**
     * Añade Mi formación y el panel a la navegación principal.
     *
     * @param \core\hook\navigation\primary_extend $hook
     */
    public static function principal(\core\hook\navigation\primary_extend $hook): void {
        if (!isloggedin() || isguestuser()) {
            return;
        }
        $vista = $hook->get_primaryview();
        $vista->add(
            get_string('miformacion', 'local_aulasegura'),
            new \moodle_url('/local/aulasegura/index.php'),
            \navigation_node::TYPE_CUSTOM,
            null,
            'aulasegura_miformacion'
        );
        if (has_capability('local/aulasegura:ver', \context_system::instance())) {
            $vista->add(
                get_string('panel', 'local_aulasegura'),
                new \moodle_url('/local/aulasegura/admin/index.php'),
                \navigation_node::TYPE_CUSTOM,
                null,
                'aulasegura_panel'
            );
        }
    }
}
