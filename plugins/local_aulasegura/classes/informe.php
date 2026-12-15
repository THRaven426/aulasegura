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

    /**
     * Departamentos de los usuarios.
     *
     * @return array
     */
    public static function departamentos(): array {
        global $DB;
        [$insql, $params] = $DB->get_in_or_equal(audiencia::metodos_autenticacion(), SQL_PARAMS_NAMED);
        $lista = $DB->get_fieldset_sql("SELECT DISTINCT department FROM {user}
                                         WHERE deleted = 0 AND auth $insql AND department <> ''
                                      ORDER BY department", $params);
        return array_combine($lista, $lista) ?: [];
    }

    /**
     * Usuarios filtrados y paginados.
     *
     * @param string $texto
     * @param string $departamento
     * @param string $filtro
     * @param int $desde
     * @param int $cuantos
     * @param int|null $total
     * @return array
     */
    public static function usuarios(
        string $texto = '',
        string $departamento = '',
        string $filtro = '',
        int $desde = 0,
        int $cuantos = 0,
        ?int &$total = null
    ): array {
        global $DB, $CFG;
        [$insql, $params] = $DB->get_in_or_equal(audiencia::metodos_autenticacion(), SQL_PARAMS_NAMED);
        $where = "u.deleted = 0 AND u.id <> :guest AND u.auth $insql";
        $params['guest'] = $CFG->siteguest;
        if ($texto !== '') {
            $like = [];
            foreach (['firstname', 'lastname', 'email', 'username'] as $i => $campo) {
                $like[] = $DB->sql_like('u.' . $campo, ':t' . $i, false, false);
                $params['t' . $i] = '%' . $DB->sql_like_escape($texto) . '%';
            }
            $where .= ' AND (' . implode(' OR ', $like) . ')';
        }
        if ($departamento !== '') {
            $where .= ' AND u.department = :dep';
            $params['dep'] = $departamento;
        }
        $usuarios = $DB->get_records_sql("SELECT u.id, u.firstname, u.lastname, u.firstnamephonetic, u.lastnamephonetic,
                                                 u.middlename, u.alternatename, u.email, u.department, u.institution,
                                                 u.suspended, u.lastaccess
                                            FROM {user} u
                                           WHERE $where
                                        ORDER BY u.lastname, u.firstname", $params);
        $cursos = self::cursos_obligatorios();
        $filas = [];
        $admins = array_map('intval', explode(',', (string) $CFG->siteadmins));
        $usuarios = array_filter($usuarios, fn($u) => !in_array((int) $u->id, $admins, true));
        $estados = self::estados(array_keys($usuarios), $cursos);
        foreach ($usuarios as $u) {
            $fila = (object) ['usuario' => $u, 'cursos' => [], 'pendientes' => 0, 'asignados' => 0];
            foreach ($cursos as $cfg) {
                $e = $estados[$u->id][$cfg->courseid] ?? null;
                $fila->cursos[$cfg->courseid] = $e;
                if ($e !== null) {
                    $fila->asignados++;
                    if ($e['estado'] !== progreso::COMPLETADO) {
                        $fila->pendientes++;
                    }
                }
            }
            if ($filtro === 'pendientes' && $fila->pendientes === 0) {
                continue;
            }
            if ($filtro === 'aldia' && ($fila->pendientes > 0 || $fila->asignados === 0)) {
                continue;
            }
            $filas[] = $fila;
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
