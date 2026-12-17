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
 * Configuración de los cursos obligatorios.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_aulasegura;

/**
 * Configuración de los cursos obligatorios.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class curso {
    /** @var string Tabla de configuración de cursos. */
    const TABLA = 'local_aulasegura_curso';

    /** @var array Campos cuyos cambios se auditan. */
    const AUDITADOS = ['destinatarios', 'notificar', 'notificarresponsable', 'notaminima', 'activo', 'audiencia', 'cuentas'];

    /**
     * Configuración de un curso de Moodle.
     *
     * @param int $courseid
     * @return \stdClass|null
     */
    public static function por_curso(int $courseid): ?\stdClass {
        global $DB;
        $registro = $DB->get_record(self::TABLA, ['courseid' => $courseid]);
        return $registro ?: null;
    }

    /**
     * Configuraciones con un código (todas las versiones).
     *
     * @param string $codigo
     * @return array
     */
    public static function por_codigo(string $codigo): array {
        global $DB;
        return $DB->get_records(self::TABLA, ['codigo' => $codigo], 'version DESC, id DESC');
    }

    /**
     * Versión activa de un código de curso.
     *
     * @param string $codigo
     * @return \stdClass|null
     */
    public static function vigente(string $codigo): ?\stdClass {
        global $DB;
        $registros = $DB->get_records(self::TABLA, ['codigo' => $codigo, 'activo' => 1], 'version DESC, id DESC', '*', 0, 1);
        return $registros ? reset($registros) : null;
    }

    /**
     * Todas las configuraciones.
     *
     * @param bool $soloactivos
     * @return array
     */
    public static function todos(bool $soloactivos = true): array {
        global $DB;
        $sql = "SELECT a.*, c.fullname, c.shortname, c.visible, c.category
                  FROM {" . self::TABLA . "} a
                  JOIN {course} c ON c.id = a.courseid";
        $params = [];
        if ($soloactivos) {
            $sql .= " WHERE a.activo = :activo";
            $params['activo'] = 1;
        }
        $sql .= " ORDER BY c.fullname";
        return $DB->get_records_sql($sql, $params);
    }

    /**
     * Crea o actualiza la configuración de un curso.
     *
     * @param \stdClass $datos
     * @return \stdClass
     */
    public static function guardar(\stdClass $datos): \stdClass {
        global $DB;
        $ahora = time();
        $actual = self::por_curso($datos->courseid);
        $antes = $actual ? array_intersect_key((array) $actual, array_flip(self::AUDITADOS)) : [];
        $campos = ['codigo', 'version', 'duracion', 'repetible', 'validez', 'audiencia', 'cuentas', 'notificar',
            'destinatarios', 'notificarresponsable', 'notaminima', 'origen', 'activo'];
        if ($actual) {
            foreach ($campos as $campo) {
                if (property_exists($datos, $campo)) {
                    $actual->$campo = $datos->$campo;
                }
            }
            $actual->timemodified = $ahora;
            $DB->update_record(self::TABLA, $actual);
            $registro = $actual;
        } else {
            $registro = (object) [
                'courseid' => $datos->courseid,
                'codigo' => $datos->codigo,
                'version' => $datos->version ?? 1,
                'duracion' => $datos->duracion ?? 30,
                'repetible' => $datos->repetible ?? 0,
                'validez' => $datos->validez ?? 0,
                'audiencia' => $datos->audiencia ?? 'todos',
                'cuentas' => $datos->cuentas ?? '',
                'notificar' => $datos->notificar ?? 0,
                'destinatarios' => $datos->destinatarios ?? '',
                'notificarresponsable' => $datos->notificarresponsable ?? 0,
                'notaminima' => $datos->notaminima ?? 80,
                'cohortid' => 0,
                'origen' => $datos->origen ?? 'manual',
                'activo' => $datos->activo ?? 1,
                'timecreated' => $ahora,
                'timemodified' => $ahora,
            ];
            $registro->id = $DB->insert_record(self::TABLA, $registro);
        }
        self::registrar_cambios($registro, $antes);
        self::preparar_matriculacion($registro);
        self::sincronizar_nota_minima((int) $registro->courseid, (int) $registro->notaminima);
        audiencia::sincronizar_curso(self::por_curso($registro->courseid));
        return self::por_curso($registro->courseid);
    }

    /**
     * Registra el evento con los campos modificados.
     *
     * @param \stdClass $registro
     * @param array $antes
     */
    protected static function registrar_cambios(\stdClass $registro, array $antes): void {
        $despues = array_intersect_key((array) $registro, array_flip(self::AUDITADOS));
        $cambiados = array_keys(array_filter($despues, fn($valor, $campo) => !array_key_exists($campo, $antes)
            || (string) $antes[$campo] !== (string) $valor, ARRAY_FILTER_USE_BOTH));
        if (!$cambiados) {
            return;
        }
        $solo = fn(array $valores) => array_map('strval', array_intersect_key($valores, array_flip($cambiados)));
        event\curso_configurado::create([
            'objectid' => $registro->id,
            'context' => \context_course::instance($registro->courseid),
            'other' => ['curso' => (string) $registro->codigo, 'antes' => $solo($antes), 'despues' => $solo($despues)],
        ])->trigger();
    }

    /**
     * Aplica la nota mínima a la evaluación final.
     *
     * @param int $courseid
     * @param int $notaminima
     */
    public static function sincronizar_nota_minima(int $courseid, int $notaminima): void {
        global $DB, $CFG;
        require_once($CFG->libdir . '/gradelib.php');
        foreach ($DB->get_records('quiz', ['course' => $courseid]) as $q) {
            $item = \grade_item::fetch(['courseid' => $courseid, 'itemtype' => 'mod', 'itemmodule' => 'quiz',
                'iteminstance' => $q->id, 'itemnumber' => 0]);
            if (!$item || (float) $item->grademax <= 0) {
                continue;
            }
            $aprobado = round((float) $item->grademax * $notaminima / 100, 5);
            if (abs((float) $item->gradepass - $aprobado) > 0.00001) {
                $item->gradepass = $aprobado;
                $item->update('local_aulasegura');
            }
        }
    }

    /**
     * Texto descriptivo de una audiencia.
     *
     * @param string $audiencia
     * @return string
     */
    public static function audiencia_texto(string $audiencia): string {
        $clave = \core_text::strtolower(trim($audiencia));
        if (in_array($clave, ['todos', 'voluntario'], true)) {
            return get_string('audiencia_' . $clave, 'local_aulasegura');
        }
        $departamentos = self::departamentos($audiencia);
        return $departamentos ? get_string('audiencia_lista', 'local_aulasegura', implode(', ', $departamentos)) : $audiencia;
    }

    /**
     * Lista de correos válidos de un texto.
     *
     * @param string|null $texto
     * @return array
     */
    public static function destinatarios(?string $texto): array {
        $resultado = [];
        if ($texto === null || trim($texto) === '') {
            return $resultado;
        }
        foreach (preg_split('/[;\n]+/', $texto) as $parte) {
            $parte = trim($parte);
            if ($parte === '') {
                continue;
            }
            if (preg_match('/^(.*)<([^>]+)>$/', $parte, $m)) {
                $nombre = trim($m[1], " \t\"'");
                $email = trim($m[2]);
            } else {
                $nombre = '';
                $email = $parte;
            }
            if (!validate_email($email)) {
                continue;
            }
            $resultado[] = ['nombre' => $nombre !== '' ? $nombre : $email, 'email' => \core_text::strtolower($email)];
        }
        return $resultado;
    }

    /**
     * Departamentos de una audiencia, o null si no es por departamentos.
     *
     * @param string $audiencia
     * @return array|null
     */
    public static function departamentos(string $audiencia): ?array {
        $audiencia = trim($audiencia);
        if (!preg_match('/^departamentos\s*[:=]\s*(.+)$/iu', $audiencia, $m)) {
            return null;
        }
        $lista = array_filter(array_map('trim', explode(',', $m[1])), fn($v) => $v !== '');
        return array_values(array_map(fn($v) => \core_text::strtolower($v), $lista));
    }

    /**
     * Indica si el curso es voluntario.
     *
     * @param \stdClass $cfg
     * @return bool
     */
    public static function es_voluntario(\stdClass $cfg): bool {
        return \core_text::strtolower(trim($cfg->audiencia)) === 'voluntario';
    }

    /**
     * Configura los métodos de matriculación del curso.
     *
     * @param \stdClass $cfg
     */
    public static function preparar_matriculacion(\stdClass $cfg): void {
        global $DB, $CFG;
        require_once($CFG->dirroot . '/cohort/lib.php');
        require_once($CFG->libdir . '/enrollib.php');
        $course = get_course($cfg->courseid);
        $rolalumno = $DB->get_field('role', 'id', ['shortname' => 'student'], MUST_EXIST);
        $instancias = enrol_get_instances($course->id, false);

        $idnumber = 'aulasegura_' . $course->id;
        $cohorte = $DB->get_record('cohort', ['idnumber' => $idnumber]);
        if (!$cohorte) {
            $cohorte = (object) [
                'contextid' => \context_system::instance()->id,
                'name' => get_string('cohorte', 'local_aulasegura', format_string($course->fullname)),
                'idnumber' => $idnumber,
                'component' => 'local_aulasegura',
                'visible' => 0,
                'description' => '',
            ];
            $cohorte->id = cohort_add_cohort($cohorte);
        }
        if ((int) $cfg->cohortid !== (int) $cohorte->id) {
            $DB->set_field(self::TABLA, 'cohortid', $cohorte->id, ['id' => $cfg->id]);
            $cfg->cohortid = $cohorte->id;
        }

        $voluntario = self::es_voluntario($cfg) || empty($cfg->activo);
        $cohortplugin = enrol_get_plugin('cohort');
        $selfplugin = enrol_get_plugin('self');
        $instcohorte = null;
        $instself = null;
        foreach ($instancias as $inst) {
            if ($inst->enrol === 'cohort' && (int) $inst->customint1 === (int) $cohorte->id) {
                $instcohorte = $inst;
            }
            if ($inst->enrol === 'self') {
                $instself = $inst;
            }
        }
        if (!$instcohorte && $cohortplugin) {
            $id = $cohortplugin->add_instance($course, [
                'name' => get_string('matriculacionobligatoria', 'local_aulasegura'),
                'customint1' => $cohorte->id,
                'roleid' => $rolalumno,
                'customint2' => 0,
                'status' => ENROL_INSTANCE_ENABLED,
            ]);
            $instcohorte = $DB->get_record('enrol', ['id' => $id]);
        }
        if (!$instself && $selfplugin) {
            $id = $selfplugin->add_instance($course, [
                'name' => get_string('matriculacionvoluntaria', 'local_aulasegura'),
                'status' => ENROL_INSTANCE_DISABLED,
                'roleid' => $rolalumno,
                'customint6' => 1,
                'customint4' => 0,
                'password' => '',
            ]);
            $instself = $DB->get_record('enrol', ['id' => $id]);
        }
        if ($instself && $selfplugin) {
            $estado = $voluntario && !empty($cfg->activo) ? ENROL_INSTANCE_ENABLED : ENROL_INSTANCE_DISABLED;
            if ((int) $instself->status !== $estado) {
                $selfplugin->update_status($instself, $estado);
            }
        }
    }

    /**
     * Actividades con finalización del curso.
     *
     * @param int $courseid
     * @return array
     */
    public static function actividades(int $courseid): array {
        global $CFG;
        require_once($CFG->libdir . '/completionlib.php');
        $course = get_course($courseid);
        $completion = new \completion_info($course);
        if (!$completion->is_enabled()) {
            return [];
        }
        return $completion->get_activities();
    }
}
