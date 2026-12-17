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
 * Consultas del panel de formación.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_aulasegura;

/**
 * Consultas del panel.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class informe {
    /**
     * Cursos activos.
     *
     * @return array
     */
    public static function cursos_obligatorios(): array {
        return array_filter(curso::todos(true), fn($c) => !curso::es_voluntario($c));
    }

    /** @var array Estados de una persona en el listado. */
    const ESTADOS_PERSONA = ['caducados', 'pendientes', 'aldia', 'sincursos'];

    /** @var array Tamaños de página permitidos. */
    const POR_PAGINA = [25, 50, 100];

    /**
     * Condición SQL común de las cuentas que aparecen en el panel: no borradas, no invitado y no «sin acceso».
     *
     * @return array [sql, params]
     */
    protected static function condicion_cuentas(): array {
        global $CFG;
        return ["u.deleted = 0 AND u.id <> :guest AND u.auth <> :nologin", ['guest' => $CFG->siteguest, 'nologin' => 'nologin']];
    }

    /**
     * Departamentos de los usuarios.
     *
     * @return array
     */
    public static function departamentos(): array {
        global $DB;
        [$where, $params] = self::condicion_cuentas();
        $lista = $DB->get_fieldset_sql("SELECT DISTINCT u.department FROM {user} u
                                         WHERE $where AND u.department <> ''
                                      ORDER BY u.department", $params);
        return array_combine($lista, $lista) ?: [];
    }

    /**
     * Tipos de cuenta presentes entre los usuarios.
     *
     * @return array auth => nombre
     */
    public static function cuentas(): array {
        global $DB;
        [$where, $params] = self::condicion_cuentas();
        $resultado = [];
        foreach ($DB->get_fieldset_sql("SELECT DISTINCT u.auth FROM {user} u WHERE $where ORDER BY u.auth", $params) as $auth) {
            $resultado[$auth] = audiencia::nombre_metodo($auth);
        }
        return $resultado;
    }

    /**
     * Estado resumido de una fila del listado.
     *
     * @param \stdClass $fila
     * @return string
     */
    public static function estado_persona(\stdClass $fila): string {
        if ($fila->asignados === 0) {
            return 'sincursos';
        }
        if ($fila->caducados > 0) {
            return 'caducados';
        }
        return $fila->pendientes > 0 ? 'pendientes' : 'aldia';
    }

    /**
     * Usuarios filtrados y paginados.
     *
     * Filtros: q (texto), dep (departamento), estado (ESTADOS_PERSONA), curso (courseid), cuenta (auth),
     * situacion (activos, suspendidos o todos) y agrupar (dep o estado, para ordenar por grupo).
     *
     * @param array $filtros
     * @param int $desde
     * @param int $cuantos
     * @param int|null $total
     * @return array
     */
    public static function usuarios(array $filtros = [], int $desde = 0, int $cuantos = 0, ?int &$total = null): array {
        global $DB, $CFG;
        $texto = trim((string) ($filtros['q'] ?? ''));
        $departamento = (string) ($filtros['dep'] ?? '');
        $estado = (string) ($filtros['estado'] ?? '');
        $courseid = (int) ($filtros['curso'] ?? 0);
        $cuenta = (string) ($filtros['cuenta'] ?? '');
        $situacion = (string) ($filtros['situacion'] ?? 'activos');
        $agrupar = (string) ($filtros['agrupar'] ?? '');

        [$where, $params] = self::condicion_cuentas();
        if ($texto !== '') {
            $like = [];
            foreach (['firstname', 'lastname', 'email', 'username', 'department'] as $i => $campo) {
                $like[] = $DB->sql_like('u.' . $campo, ':t' . $i, false, false);
                $params['t' . $i] = '%' . $DB->sql_like_escape($texto) . '%';
            }
            $where .= ' AND (' . implode(' OR ', $like) . ')';
        }
        if ($departamento !== '') {
            $where .= ' AND u.department = :dep';
            $params['dep'] = $departamento;
        }
        if ($cuenta !== '') {
            $where .= ' AND u.auth = :cuenta';
            $params['cuenta'] = $cuenta;
        }
        if ($situacion === 'activos') {
            $where .= ' AND u.suspended = 0';
        } else if ($situacion === 'suspendidos') {
            $where .= ' AND u.suspended = 1';
        }
        $usuarios = $DB->get_records_sql("SELECT u.id, u.firstname, u.lastname, u.firstnamephonetic, u.lastnamephonetic,
                                                 u.middlename, u.alternatename, u.email, u.department, u.institution,
                                                 u.suspended, u.lastaccess, u.auth, u.username
                                            FROM {user} u
                                           WHERE $where
                                        ORDER BY u.lastname, u.firstname", $params);
        $cursos = self::cursos_obligatorios();
        $filas = [];
        $admins = array_map('intval', explode(',', (string) $CFG->siteadmins));
        $usuarios = array_filter($usuarios, fn($u) => !in_array((int) $u->id, $admins, true));
        $estados = self::estados(array_keys($usuarios), $cursos);
        foreach ($usuarios as $u) {
            $fila = (object) ['usuario' => $u, 'cursos' => [], 'pendientes' => 0, 'asignados' => 0, 'caducados' => 0,
                'completados' => 0];
            foreach ($cursos as $cfg) {
                $e = $estados[$u->id][$cfg->courseid] ?? null;
                $fila->cursos[$cfg->courseid] = $e;
                if ($e !== null) {
                    $fila->asignados++;
                    if ($e['estado'] === progreso::COMPLETADO) {
                        $fila->completados++;
                    } else {
                        $fila->pendientes++;
                    }
                    if ($e['estado'] === progreso::CADUCADO) {
                        $fila->caducados++;
                    }
                }
            }
            $fila->estado = self::estado_persona($fila);
            if ($courseid > 0 && empty($fila->cursos[$courseid])) {
                continue;
            }
            // Compatibilidad con el filtro anterior: «pendientes» incluye a quien tiene algo caducado.
            if ($estado === 'pendientes' && $fila->pendientes === 0) {
                continue;
            }
            if ($estado !== '' && $estado !== 'pendientes' && $fila->estado !== $estado) {
                continue;
            }
            $filas[] = $fila;
        }
        if ($agrupar === 'dep') {
            usort($filas, fn($a, $b) => [\core_text::strtolower((string) $a->usuario->department), $a->usuario->lastname,
                $a->usuario->firstname] <=> [\core_text::strtolower((string) $b->usuario->department), $b->usuario->lastname,
                $b->usuario->firstname]);
        } else if ($agrupar === 'estado') {
            $orden = array_flip(self::ESTADOS_PERSONA);
            usort($filas, fn($a, $b) => [$orden[$a->estado], $a->usuario->lastname, $a->usuario->firstname]
                <=> [$orden[$b->estado], $b->usuario->lastname, $b->usuario->firstname]);
        }
        $total = count($filas);
        if ($cuantos > 0) {
            $filas = array_slice($filas, $desde, $cuantos);
        }
        return $filas;
    }

    /**
     * Estado de cada usuario en cada curso.
     *
     * @param array $userids
     * @param array $cursos
     * @return array
     */
    public static function estados(array $userids, array $cursos): array {
        global $DB;
        $resultado = [];
        if (!$userids || !$cursos) {
            return $resultado;
        }
        $courseids = array_map(fn($c) => (int) $c->courseid, $cursos);
        [$cinsql, $cparams] = $DB->get_in_or_equal($courseids, SQL_PARAMS_NAMED, 'c');
        $matriculas = $DB->get_records_sql("SELECT ue.id, ue.userid, e.courseid
                                              FROM {user_enrolments} ue
                                              JOIN {enrol} e ON e.id = ue.enrolid
                                             WHERE e.courseid $cinsql AND ue.status = 0 AND e.status = 0", $cparams);
        $matriculado = [];
        foreach ($matriculas as $m) {
            $matriculado[$m->userid][$m->courseid] = true;
        }
        $codigos = array_map(fn($c) => $c->codigo, $cursos);
        [$kinsql, $kparams] = $DB->get_in_or_equal($codigos, SQL_PARAMS_NAMED, 'k');
        $certs = $DB->get_records_sql("SELECT * FROM {local_aulasegura_cert} WHERE cursocodigo $kinsql
                                     ORDER BY fechaemision ASC, id ASC", $kparams);
        $ultimo = [];
        foreach ($certs as $c) {
            $ultimo[$c->userid][$c->cursocodigo] = $c;
        }
        $porcentajes = progreso::porcentajes($courseids);
        $reinicios = [];
        $cortes = [];
        $prefs = $DB->get_records_select(
            'user_preferences',
            $DB->sql_like('name', ':n'),
            ['n' => 'local\\_aulasegura\\_reinicio%'],
            '',
            'id, userid, name, value'
        );
        foreach ($prefs as $p) {
            if (str_starts_with($p->name, 'local_aulasegura_reiniciocert_')) {
                $cortes[$p->userid][substr($p->name, strlen('local_aulasegura_reiniciocert_'))] = (int) $p->value;
            } else if (str_starts_with($p->name, 'local_aulasegura_reinicio_')) {
                $reinicios[$p->userid][substr($p->name, strlen('local_aulasegura_reinicio_'))] = (int) $p->value;
            }
        }
        foreach ($userids as $uid) {
            foreach ($cursos as $cfg) {
                $cert = $ultimo[$uid][$cfg->codigo] ?? null;
                $porc = $porcentajes[$cfg->courseid . '_' . $uid] ?? 0;
                if (empty($matriculado[$uid][$cfg->courseid]) && !$cert) {
                    continue;
                }
                $tras = $cert && (isset($cortes[$uid][$cfg->codigo])
                    ? (int) $cert->id > $cortes[$uid][$cfg->codigo]
                    : (int) $cert->fechaemision > ($reinicios[$uid][$cfg->codigo] ?? 0));
                if ($tras && $cert->estado === certificado::VALIDO) {
                    $estado = progreso::COMPLETADO;
                } else if ($tras && $cert->estado === certificado::CADUCADO) {
                    $estado = progreso::CADUCADO;
                } else if ($tras && $cert->estado === certificado::REVOCADO) {
                    $estado = progreso::REVOCADO;
                } else {
                    $estado = $porc > 0 ? progreso::ENCURSO : progreso::PENDIENTE;
                }
                $resultado[$uid][$cfg->courseid] = ['estado' => $estado, 'cert' => $cert, 'porcentaje' => $porc];
            }
        }
        return $resultado;
    }

    /**
     * Resumen de cumplimiento por curso.
     *
     * @return array
     */
    public static function resumen_cursos(): array {
        global $DB;
        $filas = [];
        foreach (curso::todos(false) as $cfg) {
            $matriculados = (int) $DB->count_records_sql(
                "SELECT COUNT(DISTINCT ue.userid)
                                                            FROM {user_enrolments} ue
                                                            JOIN {enrol} e ON e.id = ue.enrolid
                                                           WHERE e.courseid = ? AND ue.status = 0 AND e.status = 0",
                [$cfg->courseid]
            );
            $validos = (int) $DB->count_records_sql("SELECT COUNT(DISTINCT userid) FROM {local_aulasegura_cert}
                                                       WHERE cursocodigo = ? AND estado = ?", [$cfg->codigo, certificado::VALIDO]);
            $caducados = (int) $DB->count_records('local_aulasegura_cert', ['cursocodigo' => $cfg->codigo,
                'estado' => certificado::CADUCADO]);
            $filas[] = (object) [
                'cfg' => $cfg,
                'matriculados' => $matriculados,
                'completados' => $validos,
                'caducados' => $caducados,
                'porcentaje' => $matriculados > 0 ? (int) round(100 * min($validos, $matriculados) / $matriculados) : 0,
            ];
        }
        return $filas;
    }
}
