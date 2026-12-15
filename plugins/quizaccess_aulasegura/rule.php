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

use mod_quiz\local\access_rule_base;
use mod_quiz\quiz_settings;

defined('MOODLE_INTERNAL') || die();

class quizaccess_aulasegura extends access_rule_base {
    protected $cfg;

    public static function make(quiz_settings $quizobj, $timenow, $canignoretimelimits) {
        $cfg = \local_aulasegura\curso::por_curso((int) $quizobj->get_courseid());
        if (!$cfg || empty($cfg->activo)) {
            return null;
        }
        $regla = new self($quizobj, $timenow);
        $regla->cfg = $cfg;
        return $regla;
    }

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
