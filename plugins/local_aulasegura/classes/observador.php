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
 * Observadores de eventos de Moodle.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_aulasegura;

/**
 * Observadores de eventos.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class observador {
    /**
     * Comprueba la finalización al completar una actividad.
     *
     * @param \core\event\course_module_completion_updated $evento
     */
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

    /**
     * Emite el certificado al completar el curso.
     *
     * @param \core\event\course_completed $evento
     */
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

    /**
     * Registra un fallo al emitir.
     *
     * @param \Throwable $e
     * @param int $userid
     * @param int $courseid
     */
    protected static function registrar_fallo(\Throwable $e, int $userid, int $courseid): void {
        // phpcs:ignore moodle.PHP.ForbiddenFunctions.FoundWithAlternative -- Debe quedar en el registro del servidor.
        error_log('local_aulasegura: no se pudo emitir el certificado (usuario ' . $userid . ', curso ' . $courseid . '): '
            . $e->getMessage());
        debugging('local_aulasegura: ' . $e->getMessage(), DEBUG_DEVELOPER);
    }

    /**
     * Desactiva la configuración de un curso eliminado.
     *
     * @param \core\event\course_deleted $evento
     */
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

    /**
     * Guarda el acceso para «Mis dispositivos». Nunca impide el inicio de sesión.
     *
     * @param \core\event\user_loggedin $evento
     */
    public static function acceso_iniciado(\core\event\user_loggedin $evento): void {
        try {
            $userid = (int) $evento->objectid;
            if ($userid <= 0 || isguestuser($userid)) {
                return;
            }
            dispositivo::registrar(
                $userid,
                (string) session_id(),
                (string) getremoteaddr(''),
                (string) \core_useragent::get_user_agent_string()
            );
        } catch (\Throwable $e) {
            debugging('local_aulasegura: no se pudo registrar el acceso: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
    }

    /**
     * Borra los accesos de un usuario eliminado.
     *
     * @param \core\event\user_deleted $evento
     */
    public static function usuario_eliminado(\core\event\user_deleted $evento): void {
        global $DB;
        $DB->delete_records(dispositivo::TABLA, ['userid' => (int) $evento->objectid]);
    }

    /**
     * Matricula al usuario en sus cursos en cuanto se crea o cambia su cuenta (tipo, departamento o suspensión),
     * sin esperar a la tarea programada.
     *
     * @param \core\event\base $evento
     */
    public static function usuario_cambiado(\core\event\base $evento): void {
        $userid = (int) $evento->relateduserid ?: (int) $evento->objectid;
        if ($userid <= 0) {
            return;
        }
        try {
            audiencia::sincronizar_usuario($userid);
        } catch (\Throwable $e) {
            debugging('Aula Segura: no se pudo sincronizar la audiencia del usuario ' . $userid . ': ' . $e->getMessage());
        }
    }
}
