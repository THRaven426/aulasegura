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
 * Matriculación automática según la audiencia de cada curso.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_aulasegura;

/**
 * Matriculación automática por audiencia (todos, departamentos o voluntario).
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class audiencia {
    /**
     * Métodos de autenticación cuyos usuarios forman la audiencia.
     *
     * @return array
     */
    public static function metodos_autenticacion(): array {
        $valor = (string) get_config('local_aulasegura', 'audiencia_auth');
        $lista = array_filter(array_map('trim', explode(',', $valor)), fn($v) => $v !== '');
        return $lista ?: ['oidc'];
    }

    /**
     * Tipos de cuenta de la audiencia de un curso: los suyos o, si no tiene, los del ajuste general.
     *
     * @param \stdClass $cfg
     * @return array
     */
    public static function metodos_curso(\stdClass $cfg): array {
        $propios = self::lista_metodos((string) ($cfg->cuentas ?? ''));
        return $propios ?: self::metodos_autenticacion();
    }

    /**
     * Convierte una lista de tipos de cuenta separados por comas en un array limpio.
     *
     * @param string $valor
     * @return array
     */
    public static function lista_metodos(string $valor): array {
        $lista = array_map(fn($v) => \core_text::strtolower(trim($v)), explode(',', $valor));
        $lista = array_filter($lista, fn($v) => $v !== '' && $v !== 'nologin' && preg_match('/^[a-z0-9_]+$/', $v));
        return array_values(array_unique($lista));
    }

    /**
     * Tipos de cuenta que se pueden elegir para una audiencia: los métodos de autenticación habilitados.
     *
     * @return array clave => nombre visible
     */
    public static function metodos_disponibles(): array {
        $resultado = [];
        foreach (get_enabled_auth_plugins() as $auth) {
            if ($auth === 'nologin') {
                continue;
            }
            $resultado[$auth] = self::nombre_metodo($auth);
        }
        foreach (self::metodos_autenticacion() as $auth) {
            $resultado[$auth] = $resultado[$auth] ?? self::nombre_metodo($auth);
        }
        // Primero las cuentas habituales: Entra ID y las manuales.
        uksort($resultado, fn($a, $b) => [array_search($a, ['oidc', 'manual']) === false, $a]
            <=> [array_search($b, ['oidc', 'manual']) === false, $b]);
        return $resultado;
    }

    /**
     * Nombre visible de un tipo de cuenta.
     *
     * @param string $auth
     * @return string
     */
    public static function nombre_metodo(string $auth): string {
        $sm = get_string_manager();
        if ($sm->string_exists('cuenta_' . $auth, 'local_aulasegura')) {
            return get_string('cuenta_' . $auth, 'local_aulasegura');
        }
        if ($sm->string_exists('pluginname', 'auth_' . $auth)) {
            return get_string('pluginname', 'auth_' . $auth);
        }
        return $auth;
    }

    /**
     * Indica si un usuario forma parte de la audiencia de un curso.
     *
     * @param \stdClass $usuario Con id, auth, department, deleted, suspended y confirmed.
     * @param \stdClass $cfg
     * @return bool
     */
    public static function es_objetivo(\stdClass $usuario, \stdClass $cfg): bool {
        return self::motivos_exclusion($usuario, $cfg) === [];
    }

    /**
     * Motivos por los que un usuario no recibe automáticamente un curso; vacío si lo recibe.
     *
     * @param \stdClass $usuario Con id, auth, department, deleted, suspended y confirmed.
     * @param \stdClass $cfg
     * @return array Claves: archivado, voluntario, cuenta, administrador, tipo, departamento.
     */
    public static function motivos_exclusion(\stdClass $usuario, \stdClass $cfg): array {
        global $CFG;
        $motivos = [];
        if (empty($cfg->activo)) {
            $motivos[] = 'archivado';
        }
        if (curso::es_voluntario($cfg)) {
            $motivos[] = 'voluntario';
        }
        if (!empty($usuario->deleted) || !empty($usuario->suspended) || empty($usuario->confirmed)) {
            $motivos[] = 'cuenta';
        }
        if ((int) $usuario->id === (int) $CFG->siteguest || is_siteadmin((int) $usuario->id)) {
            $motivos[] = 'administrador';
        }
        if (!in_array((string) $usuario->auth, self::metodos_curso($cfg), true)) {
            $motivos[] = 'tipo';
        }
        $departamentos = curso::departamentos((string) $cfg->audiencia);
        $departamento = \core_text::strtolower(trim((string) $usuario->department));
        if ($departamentos !== null && !in_array($departamento, $departamentos, true)) {
            $motivos[] = 'departamento';
        }
        return $motivos;
    }

    /**
     * Matricula o da de baja a un usuario en todos los cursos según su audiencia, sin esperar a la tarea programada.
     *
     * @param int $userid
     * @return array Altas y bajas.
     */
    public static function sincronizar_usuario(int $userid): array {
        global $DB, $CFG;
        require_once($CFG->dirroot . '/cohort/lib.php');
        $resultado = ['altas' => 0, 'bajas' => 0];
        $usuario = $DB->get_record('user', ['id' => $userid], 'id, auth, department, deleted, suspended, confirmed');
        if (!$usuario) {
            return $resultado;
        }
        foreach (curso::todos(false) as $fila) {
            $cfg = curso::por_curso((int) $fila->courseid);
            if (!$cfg || empty($cfg->cohortid) || !$DB->record_exists('cohort', ['id' => $cfg->cohortid])) {
                continue;
            }
            $debe = self::es_objetivo($usuario, $cfg);
            $esta = $DB->record_exists('cohort_members', ['cohortid' => $cfg->cohortid, 'userid' => $userid]);
            if ($debe && !$esta) {
                cohort_add_member($cfg->cohortid, $userid);
                $resultado['altas']++;
            } else if (!$debe && $esta) {
                cohort_remove_member($cfg->cohortid, $userid);
                $resultado['bajas']++;
            }
        }
        return $resultado;
    }

    /**
     * Usuarios que deben estar matriculados en el curso.
     *
     * @param \stdClass $cfg
     * @return array
     */
    public static function usuarios_objetivo(\stdClass $cfg): array {
        global $DB, $CFG;
        if (empty($cfg->activo) || curso::es_voluntario($cfg)) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal(self::metodos_curso($cfg), SQL_PARAMS_NAMED, 'au');
        $params['guest'] = $CFG->siteguest;
        $sql = "SELECT id, department
                  FROM {user}
                 WHERE deleted = 0 AND suspended = 0 AND confirmed = 1
                   AND id <> :guest AND auth $insql";
        $usuarios = $DB->get_records_sql($sql, $params);
        $departamentos = curso::departamentos($cfg->audiencia);
        $resultado = [];
        $admins = array_map('intval', explode(',', (string) $CFG->siteadmins));
        foreach ($usuarios as $u) {
            if (in_array((int) $u->id, $admins, true)) {
                continue;
            }
            if ($departamentos !== null) {
                $dep = \core_text::strtolower(trim((string) $u->department));
                if (!in_array($dep, $departamentos, true)) {
                    continue;
                }
            }
            $resultado[(int) $u->id] = (int) $u->id;
        }
        return $resultado;
    }

    /**
     * Matricula y desmatricula según la audiencia del curso.
     *
     * @param \stdClass|null $cfg
     * @param bool $proteger
     * @return array
     */
    public static function sincronizar_curso(?\stdClass $cfg, bool $proteger = false): array {
        global $DB, $CFG;
        require_once($CFG->dirroot . '/cohort/lib.php');
        $resultado = ['altas' => 0, 'bajas' => 0];
        if (!$cfg || empty($cfg->cohortid) || !$DB->record_exists('cohort', ['id' => $cfg->cohortid])) {
            return $resultado;
        }
        $objetivo = self::usuarios_objetivo($cfg);
        $actuales = $DB->get_fieldset_select('cohort_members', 'userid', 'cohortid = ?', [$cfg->cohortid]);
        $actuales = array_combine(array_map('intval', $actuales), array_map('intval', $actuales)) ?: [];
        foreach (array_diff_key($objetivo, $actuales) as $userid) {
            cohort_add_member($cfg->cohortid, $userid);
            $resultado['altas']++;
        }
        $bajas = array_diff_key($actuales, $objetivo);
        if ($proteger && !empty($cfg->activo) && count($bajas) > max(10, (int) ceil(count($actuales) * 0.2))) {
            $aviso = 'Aula Segura: se omiten ' . count($bajas) . ' bajas en ' . $cfg->codigo
                . ' (más del 20 % de ' . count($actuales) . '); revisa la sincronización con Entra ID o guarda el curso desde el panel.';
            // phpcs:ignore moodle.PHP.ForbiddenFunctions.FoundWithAlternative -- Debe quedar en el registro del servidor.
            error_log($aviso);
            if (CLI_SCRIPT) {
                mtrace($aviso);
            }
            $bajas = [];
        }
        foreach ($bajas as $userid) {
            cohort_remove_member($cfg->cohortid, $userid);
            $resultado['bajas']++;
        }
        return $resultado;
    }

    /**
     * Sincroniza la audiencia de todos los cursos activos.
     *
     * @return array
     */
    public static function sincronizar_todo(): array {
        $total = ['altas' => 0, 'bajas' => 0];
        foreach (curso::todos(false) as $cfg) {
            $r = self::sincronizar_curso(curso::por_curso($cfg->courseid), true);
            $total['altas'] += $r['altas'];
            $total['bajas'] += $r['bajas'];
        }
        return $total;
    }
}
