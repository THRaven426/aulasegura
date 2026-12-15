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
 * Progreso del usuario en los cursos obligatorios.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_aulasegura;

/**
 * Progreso en los cursos.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class progreso {
    /** @var string Estado: pendiente. */
    const PENDIENTE = 'pendiente';
    /** @var string Estado: en curso. */
    const ENCURSO = 'encurso';
    /** @var string Estado: completado. */
    const COMPLETADO = 'completado';
    /** @var string Estado: caducado. */
    const CADUCADO = 'caducado';
    /** @var string Estado: revocado. */
    const REVOCADO = 'revocado';

    /**
     * Fecha del último reinicio del curso.
     *
     * @param int $userid
     * @param string $codigo
     * @return int
     */
    public static function reinicio(int $userid, string $codigo): int {
        global $DB;
        return (int) $DB->get_field(
            'user_preferences',
            'value',
            ['userid' => $userid, 'name' => 'local_aulasegura_reinicio_' . $codigo]
        );
    }

    /**
     * Indica si el certificado es posterior al reinicio.
     *
     * @param \stdClass $cert
     * @param int $userid
     * @param string $codigo
     * @return bool
     */
    public static function emitido_tras_reinicio(\stdClass $cert, int $userid, string $codigo): bool {
        global $DB;
        $corte = $DB->get_field(
            'user_preferences',
            'value',
            ['userid' => $userid, 'name' => 'local_aulasegura_reiniciocert_' . $codigo]
        );
        if ($corte !== false) {
            return (int) $cert->id > (int) $corte;
        }
        return (int) $cert->fechaemision > self::reinicio($userid, $codigo);
    }

    /**
     * Actividades completadas y totales.
     *
     * @param int $userid
     * @param int $courseid
     * @return array
     */
    public static function actividades_completas(int $userid, int $courseid): array {
        global $CFG;
        require_once($CFG->libdir . '/completionlib.php');
        $course = get_course($courseid);
        $completion = new \completion_info($course);
        $total = 0;
        $hechas = 0;
        if (!$completion->is_enabled()) {
            return [0, 0];
        }
        foreach ($completion->get_activities() as $cm) {
            $total++;
            $datos = $completion->get_data($cm, false, $userid);
            if (in_array((int) $datos->completionstate, [COMPLETION_COMPLETE, COMPLETION_COMPLETE_PASS], true)) {
                $hechas++;
            }
        }
        return [$hechas, $total];
    }

    /**
     * Porcentaje de avance por curso.
     *
     * @param array $courseids
     * @return array
     */
    public static function porcentajes(array $courseids): array {
        global $DB, $CFG;
        require_once($CFG->libdir . '/completionlib.php');
        if (!$courseids) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED);
        $totales = $DB->get_records_sql_menu(
            "SELECT course, COUNT(1) FROM {course_modules}
              WHERE course $insql AND completion > 0 AND deletioninprogress = 0
           GROUP BY course",
            $params
        );
        $sql = "SELECT " . $DB->sql_concat('cm.course', "'_'", 'cmc.userid') . " AS clave, COUNT(1) AS hechas
                  FROM {course_modules_completion} cmc
                  JOIN {course_modules} cm ON cm.id = cmc.coursemoduleid
                 WHERE cm.course $insql AND cm.completion > 0 AND cm.deletioninprogress = 0
                   AND cmc.completionstate IN (" . COMPLETION_COMPLETE . ", " . COMPLETION_COMPLETE_PASS . ")
              GROUP BY cm.course, cmc.userid";
        $hechas = $DB->get_records_sql_menu($sql, $params);
        $resultado = [];
        foreach ($hechas as $clave => $n) {
            [$curso] = explode('_', $clave);
            $total = (int) ($totales[$curso] ?? 0);
            $resultado[$clave] = $total > 0 ? (int) round(100 * $n / $total) : 0;
        }
        return $resultado;
    }

    /**
     * Estado del usuario en el curso.
     *
     * @param int $userid
     * @param \stdClass $cfg
     * @return array
     */
    public static function estado(int $userid, \stdClass $cfg): array {
        $cert = certificado::ultimo($userid, $cfg->codigo);
        $tras = $cert && self::emitido_tras_reinicio($cert, $userid, $cfg->codigo);
        [$hechas, $total] = self::actividades_completas($userid, $cfg->courseid);
        $porcentaje = $total > 0 ? (int) round(100 * $hechas / $total) : 0;
        if ($tras && $cert->estado === certificado::VALIDO) {
            return ['estado' => self::COMPLETADO, 'cert' => $cert, 'porcentaje' => 100];
        }
        if ($tras && $hechas === 0) {
            if ($cert->estado === certificado::CADUCADO) {
                return ['estado' => self::CADUCADO, 'cert' => $cert, 'porcentaje' => 0];
            }
            if ($cert->estado === certificado::REVOCADO) {
                return ['estado' => self::REVOCADO, 'cert' => $cert, 'porcentaje' => 0];
            }
        }
        if ($cert && $cert->estado === certificado::CADUCADO && $hechas === $total && $total > 0) {
            return ['estado' => self::CADUCADO, 'cert' => $cert, 'porcentaje' => 100];
        }
        if ($cert && $cert->estado === certificado::REVOCADO && $hechas === $total && $total > 0) {
            return ['estado' => self::REVOCADO, 'cert' => $cert, 'porcentaje' => 100];
        }
        return ['estado' => $hechas > 0 ? self::ENCURSO : self::PENDIENTE, 'cert' => $cert, 'porcentaje' => $porcentaje];
    }

    /**
     * Emite los certificados pendientes.
     *
     * @return int
     */
    public static function pendientes_de_emitir(): int {
        global $DB;
        $sql = "SELECT cc.userid, cc.course
                  FROM {course_completions} cc
                  JOIN {local_aulasegura_curso} a ON a.courseid = cc.course AND a.activo = 1
                  JOIN {user} u ON u.id = cc.userid AND u.deleted = 0
                 WHERE cc.timecompleted > 0
                   AND NOT EXISTS (SELECT 1 FROM {local_aulasegura_cert} c
                                    WHERE c.userid = cc.userid AND c.cursocodigo = a.codigo AND c.fechaemision >= cc.timecompleted)";
        $n = 0;
        $rs = $DB->get_recordset_sql($sql);
        foreach ($rs as $r) {
            try {
                if (certificado::emitir((int) $r->userid, (int) $r->course)) {
                    $n++;
                }
            } catch (\Throwable $e) {
                mtrace('Aula Segura: no se pudo emitir (usuario ' . $r->userid . ', curso ' . $r->course . '): ' . $e->getMessage());
            }
        }
        $rs->close();
        return $n;
    }

    /**
     * Marca el curso como completado si procede.
     *
     * @param int $userid
     * @param int $courseid
     */
    public static function comprobar_finalizacion(int $userid, int $courseid): void {
        global $CFG, $DB;
        require_once($CFG->libdir . '/completionlib.php');
        require_once($CFG->dirroot . '/completion/completion_completion.php');
        $cfg = curso::por_curso($courseid);
        if (!$cfg || empty($cfg->activo)) {
            return;
        }
        [$hechas, $total] = self::actividades_completas($userid, $courseid);
        if ($total === 0 || $hechas < $total) {
            return;
        }
        $cc = new \completion_completion(['userid' => $userid, 'course' => $courseid]);
        if ($cc->is_complete()) {
            certificado::emitir($userid, $courseid);
            return;
        }
        $otroscriterios = $DB->record_exists_select(
            'course_completion_criteria',
            'course = ? AND criteriatype <> ?',
            [$courseid, COMPLETION_CRITERIA_TYPE_ACTIVITY]
        );
        if (!$otroscriterios && certificado::nota($userid, $courseid) !== null) {
            $cc->mark_complete();
        }
    }

    /**
     * Indica si el usuario puede repetir el curso.
     *
     * @param int $userid
     * @param \stdClass $cfg
     * @return bool
     */
    public static function puede_repetir(int $userid, \stdClass $cfg): bool {
        if (empty($cfg->repetible) || empty($cfg->activo)) {
            return false;
        }
        $estado = self::estado($userid, $cfg);
        return in_array($estado['estado'], [self::COMPLETADO, self::CADUCADO], true);
    }

    /**
     * Reinicia el progreso del usuario.
     *
     * @param int $userid
     * @param int $courseid
     */
    public static function reiniciar(int $userid, int $courseid): void {
        global $DB, $CFG;
        require_once($CFG->dirroot . '/mod/quiz/locallib.php');
        require_once($CFG->libdir . '/completionlib.php');
        $cfg = curso::por_curso($courseid);
        if (!$cfg) {
            return;
        }
        $course = get_course($courseid);
        foreach ($DB->get_records('quiz', ['course' => $courseid]) as $quiz) {
            $intentos = quiz_get_user_attempts($quiz->id, $userid, 'all', true);
            foreach ($intentos as $intento) {
                quiz_delete_attempt($intento, $quiz);
            }
        }
        $cmids = $DB->get_fieldset_select('course_modules', 'id', 'course = ?', [$courseid]);
        if ($cmids) {
            [$insql, $params] = $DB->get_in_or_equal($cmids);
            $params[] = $userid;
            $DB->delete_records_select('course_modules_completion', "coursemoduleid $insql AND userid = ?", $params);
            $DB->delete_records_select('course_modules_viewed', "coursemoduleid $insql AND userid = ?", $params);
        }
        $DB->delete_records('course_completions', ['userid' => $userid, 'course' => $courseid]);
        $DB->delete_records('course_completion_crit_compl', ['userid' => $userid, 'course' => $courseid]);
        \cache::make('core', 'completion')->delete($userid . '_' . $courseid);
        \cache::make('core', 'coursecompletion')->delete($userid . '_' . $courseid);
        $corte = (int) $DB->get_field_sql(
            'SELECT MAX(id) FROM {' . certificado::TABLA . '} WHERE userid = ? AND cursocodigo = ?',
            [$userid, $cfg->codigo]
        );
        set_user_preference('local_aulasegura_reiniciocert_' . $cfg->codigo, $corte, $userid);
        set_user_preference('local_aulasegura_reinicio_' . $cfg->codigo, time(), $userid);
        event\progreso_reiniciado::create([
            'objectid' => $cfg->id,
            'context' => \context_course::instance($courseid),
            'relateduserid' => $userid,
            'other' => ['curso' => $cfg->codigo],
        ])->trigger();
    }
}
