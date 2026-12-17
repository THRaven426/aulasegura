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
 * Acciones del panel sobre personas: recordatorios y matrícula manual.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_aulasegura;

/**
 * Recordatorios de formación pendiente y matrícula manual.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class acciones {
    /** @var string Preferencia con la fecha del último recordatorio. */
    const PREF_RECORDATORIO = 'local_aulasegura_recordatorio';

    /** @var int Segundos mínimos entre dos recordatorios a la misma persona. */
    const ESPERA_RECORDATORIO = DAYSECS;

    /** @var int Máximo de personas por envío. */
    const MAX_RECORDATORIOS = 500;

    /**
     * Envía un recordatorio de la formación pendiente a cada usuario que la tenga.
     *
     * No se envía a quien no tiene nada pendiente, está suspendido o recibió otro en las últimas 24 horas.
     *
     * @param array $userids
     * @param int $courseid Limita el recordatorio a un curso; 0 para todos los pendientes.
     * @return array enviados, omitidos
     */
    public static function recordar(array $userids, int $courseid = 0): array {
        global $DB;
        $resultado = ['enviados' => 0, 'omitidos' => 0];
        $userids = array_slice(array_values(array_unique(array_map('intval', $userids))), 0, self::MAX_RECORDATORIOS);
        $cursos = informe::cursos_obligatorios();
        if ($courseid > 0) {
            $cursos = array_filter($cursos, fn($c) => (int) $c->courseid === $courseid);
        }
        if (!$userids || !$cursos) {
            $resultado['omitidos'] = count($userids);
            return $resultado;
        }
        $estados = informe::estados($userids, $cursos);
        $ahora = time();
        foreach ($userids as $userid) {
            $usuario = $DB->get_record('user', ['id' => $userid, 'deleted' => 0]);
            $ultimo = (int) get_user_preferences(self::PREF_RECORDATORIO, 0, $userid);
            $pendientes = [];
            foreach ($cursos as $cfg) {
                $e = $estados[$userid][$cfg->courseid] ?? null;
                if ($e && $e['estado'] !== progreso::COMPLETADO) {
                    $pendientes[] = format_string($cfg->fullname, true, ['context' => \context_system::instance()]);
                }
            }
            if (!$usuario || $usuario->suspended || !$pendientes || $ahora - $ultimo < self::ESPERA_RECORDATORIO) {
                $resultado['omitidos']++;
                continue;
            }
            i18n::en_idioma((string) $usuario->lang, fn() => self::enviar_recordatorio($usuario, $pendientes));
            set_user_preference(self::PREF_RECORDATORIO, $ahora, $userid);
            event\recordatorio_enviado::create([
                'context' => \context_system::instance(),
                'relateduserid' => $userid,
                'other' => ['cursos' => count($pendientes), 'courseid' => $courseid],
            ])->trigger();
            $resultado['enviados']++;
        }
        return $resultado;
    }

    /**
     * Envía el mensaje del recordatorio.
     *
     * @param \stdClass $usuario
     * @param array $pendientes Títulos de los cursos.
     */
    protected static function enviar_recordatorio(\stdClass $usuario, array $pendientes): void {
        $url = new \moodle_url('/local/aulasegura/index.php');
        $datos = (object) ['cursos' => '- ' . implode("\n- ", $pendientes), 'url' => $url->out(false)];
        $mensaje = new \core\message\message();
        $mensaje->component = 'local_aulasegura';
        $mensaje->name = 'recordatorio';
        $mensaje->userfrom = \core_user::get_noreply_user();
        $mensaje->userto = $usuario;
        $mensaje->subject = get_string('msg_recordatorio_asunto', 'local_aulasegura');
        $mensaje->fullmessage = get_string('msg_recordatorio_cuerpo', 'local_aulasegura', $datos);
        $mensaje->fullmessageformat = FORMAT_PLAIN;
        $mensaje->fullmessagehtml = text_to_html(s($mensaje->fullmessage), false, false, true);
        $mensaje->smallmessage = $mensaje->subject;
        $mensaje->notification = 1;
        $mensaje->contexturl = $url->out(false);
        $mensaje->contexturlname = get_string('miformacion', 'local_aulasegura');
        try {
            message_send($mensaje);
        } catch (\Throwable $e) {
            debugging($e->getMessage(), DEBUG_DEVELOPER);
        }
    }

    /**
     * Instancia de matrícula manual del curso, creada si no existe.
     *
     * @param int $courseid
     * @return \stdClass|null
     */
    protected static function instancia_manual(int $courseid): ?\stdClass {
        global $DB, $CFG;
        require_once($CFG->libdir . '/enrollib.php');
        $plugin = enrol_get_plugin('manual');
        if (!$plugin) {
            return null;
        }
        foreach (enrol_get_instances($courseid, false) as $inst) {
            if ($inst->enrol === 'manual') {
                if ((int) $inst->status !== ENROL_INSTANCE_ENABLED) {
                    $plugin->update_status($inst, ENROL_INSTANCE_ENABLED);
                    $inst->status = ENROL_INSTANCE_ENABLED;
                }
                return $inst;
            }
        }
        $rolalumno = $DB->get_field('role', 'id', ['shortname' => 'student'], MUST_EXIST);
        $id = $plugin->add_instance(get_course($courseid), ['status' => ENROL_INSTANCE_ENABLED, 'roleid' => $rolalumno]);
        return $id ? $DB->get_record('enrol', ['id' => $id]) : null;
    }

    /**
     * Matricula a mano a personas en un curso configurado, fuera de su audiencia.
     *
     * @param int $courseid
     * @param array $userids
     * @return int Personas matriculadas.
     */
    public static function matricular(int $courseid, array $userids): int {
        global $DB;
        $cfg = curso::por_curso($courseid);
        if (!$cfg || empty($cfg->activo)) {
            throw new \moodle_exception('cursonoactivo', 'local_aulasegura');
        }
        $inst = self::instancia_manual($courseid);
        if (!$inst) {
            throw new \moodle_exception('sinmatriculamanual', 'local_aulasegura');
        }
        $plugin = enrol_get_plugin('manual');
        $contexto = \context_course::instance($courseid);
        $hechas = 0;
        foreach (array_unique(array_map('intval', $userids)) as $userid) {
            $u = $DB->get_record('user', ['id' => $userid, 'deleted' => 0], 'id, suspended');
            if (!$u || isguestuser($userid) || is_enrolled($contexto, $userid, '', true)) {
                continue;
            }
            $plugin->enrol_user($inst, $userid, $inst->roleid);
            $hechas++;
        }
        return $hechas;
    }

    /**
     * Quita la matrícula manual de una persona (no la que le da su audiencia).
     *
     * @param int $courseid
     * @param int $userid
     * @return bool
     */
    public static function desmatricular(int $courseid, int $userid): bool {
        global $CFG;
        require_once($CFG->libdir . '/enrollib.php');
        $plugin = enrol_get_plugin('manual');
        foreach (enrol_get_instances($courseid, false) as $inst) {
            if ($inst->enrol === 'manual' && $plugin) {
                $plugin->unenrol_user($inst, $userid);
                return true;
            }
        }
        return false;
    }

    /**
     * Indica si una persona está matriculada a mano en el curso.
     *
     * @param int $courseid
     * @param int $userid
     * @return bool
     */
    public static function es_manual(int $courseid, int $userid): bool {
        global $DB;
        return $DB->record_exists_sql("SELECT 1 FROM {user_enrolments} ue
                                         JOIN {enrol} e ON e.id = ue.enrolid
                                        WHERE e.courseid = ? AND e.enrol = 'manual' AND ue.userid = ?", [$courseid, $userid]);
    }

    /**
     * Muestra u oculta un curso configurado al alumnado.
     *
     * @param int $courseid
     * @param bool $visible
     */
    public static function visibilidad(int $courseid, bool $visible): void {
        global $CFG;
        require_once($CFG->dirroot . '/course/lib.php');
        if (!curso::por_curso($courseid)) {
            throw new \moodle_exception('invalidcourseid');
        }
        course_change_visibility($courseid, $visible);
    }
}
