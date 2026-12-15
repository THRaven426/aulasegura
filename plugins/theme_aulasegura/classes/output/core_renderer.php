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
 * Renderizador principal del tema.
 *
 * @package    theme_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace theme_aulasegura\output;

/**
 * Renderizador del tema.
 *
 * @package    theme_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class core_renderer extends \theme_boost\output\core_renderer {
    /**
     * Texto del pie.
     *
     * @return string
     */
    public function aulasegura_pie(): string {
        return theme_aulasegura_pie();
    }

    /**
     * Interruptor del modo de edición sólo para quien puede editar de verdad la página actual.
     *
     * @return string
     */
    public function edit_switch() {
        if (!$this->puede_editar()) {
            return '';
        }
        return parent::edit_switch();
    }

    /**
     * Indica si el usuario tiene permisos reales de edición en la página actual.
     *
     * @return bool
     */
    protected function puede_editar(): bool {
        if (is_siteadmin()) {
            return true;
        }
        $contexto = $this->page->context;
        if (!$contexto) {
            return false;
        }
        $curso = $contexto->get_course_context(false);
        if ($curso && $curso->instanceid != SITEID) {
            return has_any_capability(['moodle/course:manageactivities', 'moodle/course:update'], $curso);
        }
        return has_capability('moodle/site:manageblocks', $contexto);
    }
}
