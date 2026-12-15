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

namespace local_aulasegura;

defined('MOODLE_INTERNAL') || die();

class observador {
    public static function modulo_completado(\core\event\course_module_completion_updated $evento): void {
        $userid = (int) $evento->relateduserid;
        $courseid = (int) $evento->courseid;
        if ($userid <= 0 || $courseid <= 0 || !curso::por_curso($courseid)) {
            return;
        }
        try {
            progreso::comprobar_finalizacion($userid, $courseid);
        } catch (\Throwable $e) {
            self::registrar_fallo($e, $userid, $courseid);
        }
    }

    public static function curso_completado(\core\event\course_completed $evento): void {
        $userid = (int) $evento->relateduserid;
        $courseid = (int) $evento->courseid;
        if ($userid <= 0 || !curso::por_curso($courseid)) {
            return;
        }
        try {
            certificado::emitir($userid, $courseid);
        } catch (\Throwable $e) {
            self::registrar_fallo($e, $userid, $courseid);
        }
    }

    protected static function registrar_fallo(\Throwable $e, int $userid, int $courseid): void {
        error_log('local_aulasegura: no se pudo emitir el certificado (usuario ' . $userid . ', curso ' . $courseid . '): '
            . $e->getMessage());
        debugging('local_aulasegura: ' . $e->getMessage(), DEBUG_DEVELOPER);
    }

    public static function curso_eliminado(\core\event\course_deleted $evento): void {
        global $DB, $CFG;
        require_once($CFG->dirroot . '/cohort/lib.php');
        $cfg = $DB->get_record(curso::TABLA, ['courseid' => $evento->objectid]);
        $DB->delete_records(curso::TABLA, ['courseid' => $evento->objectid]);
        if (
            $cfg && $cfg->cohortid && !$DB->record_exists(curso::TABLA, ['cohortid' => $cfg->cohortid])
                && ($cohorte = $DB->get_record('cohort', ['id' => $cfg->cohortid]))
        ) {
            cohort_delete_cohort($cohorte);
        }
    }
}
