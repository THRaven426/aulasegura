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
        [$insql, $params] = $DB->get_in_or_equal(self::metodos_autenticacion(), SQL_PARAMS_NAMED, 'au');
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
