<?php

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
            debugging('local_aulasegura: ' . $e->getMessage(), DEBUG_DEVELOPER);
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
            debugging('local_aulasegura: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
    }

    public static function curso_eliminado(\core\event\course_deleted $evento): void {
        global $DB;
        $DB->delete_records(curso::TABLA, ['courseid' => $evento->objectid]);
    }
}
