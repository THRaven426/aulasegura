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
 * Regla de acceso: la evaluación final sólo se abre con las lecciones completadas.
 *
 * @package    quizaccess_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use mod_quiz\local\access_rule_base;
use mod_quiz\quiz_settings;

/**
 * Regla de acceso de Aula Segura.
 *
 * @package    quizaccess_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class quizaccess_aulasegura extends access_rule_base {
    /** @var mixed Configuración del curso. */
    protected $cfg;

    /**
     * Crea la regla si el curso es de Aula Segura.
     *
     * @param quiz_settings $quizobj
     * @param int $timenow
     * @param bool $canignoretimelimits
     * @return quizaccess_aulasegura|null
     */
    public static function make(quiz_settings $quizobj, $timenow, $canignoretimelimits) {
        $cfg = \local_aulasegura\curso::por_curso((int) $quizobj->get_courseid());
        if (!$cfg || empty($cfg->activo)) {
            return null;
        }
        $regla = new self($quizobj, $timenow);
        $regla->cfg = $cfg;
        return $regla;
    }

    /**
     * Impide un nuevo intento si el curso no es repetible y está superado.
     *
     * @param int $numprevattempts
     * @param \stdClass|false $lastattempt
     * @return string|false
     */
    public function prevent_new_attempt($numprevattempts, $lastattempt) {
        global $USER;
        $estado = \local_aulasegura\progreso::estado((int) $USER->id, $this->cfg);
        if ($estado['estado'] === \local_aulasegura\progreso::COMPLETADO) {
            return get_string($this->cfg->repetible ? 'superadorepetible' : 'superado', 'quizaccess_aulasegura');
        }
        if ($estado['estado'] === \local_aulasegura\progreso::CADUCADO) {
            return get_string($this->cfg->repetible ? 'caducadorepetible' : 'caducado', 'quizaccess_aulasegura');
        }
        if ($estado['estado'] === \local_aulasegura\progreso::REVOCADO) {
            return get_string('revocado', 'quizaccess_aulasegura');
        }
        return false;
    }
}
