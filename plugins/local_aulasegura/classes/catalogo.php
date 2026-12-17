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
 * Catálogo de cursos del panel: estado, audiencia y avance de cada curso.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_aulasegura;

/**
 * Catálogo de cursos.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class catalogo {
    /** @var string Configurado, activo y visible. */
    const PUBLICADO = 'publicado';
    /** @var string Configurado y activo, pero oculto al alumnado. */
    const OCULTO = 'oculto';
    /** @var string Configurado pero desactivado: ya no se asigna. */
    const ARCHIVADO = 'archivado';
    /** @var string Curso de Moodle que no está en el catálogo. */
    const SINCONFIGURAR = 'sinconfigurar';

    /** @var array Estados en el orden en que se muestran. */
    const ESTADOS = [self::PUBLICADO, self::OCULTO, self::SINCONFIGURAR, self::ARCHIVADO];

    /** @var int Días que se consideran «caduca pronto». */
    const DIAS_AVISO = 30;

    /**
     * Estado de un curso configurado.
     *
     * @param \stdClass $cfg Con activo y visible.
     * @return string
     */
    public static function estado(\stdClass $cfg): string {
        if (empty($cfg->activo)) {
            return self::ARCHIVADO;
        }
        return empty($cfg->visible) ? self::OCULTO : self::PUBLICADO;
    }

    /**
     * Todos los cursos del catálogo y los de Moodle sin configurar, con sus cifras.
     *
     * @param string $estado Filtro por estado; vacío para todos.
     * @param string $texto Filtro por título, nombre corto o código.
     * @param bool $sinconfigurar Incluir los cursos de Moodle sin configurar.
     * @return array
     */
    public static function cursos(string $estado = '', string $texto = '', bool $sinconfigurar = true): array {
        global $DB;
        $filas = [];
        $configurados = [];
        $cifras = self::cifras();
        foreach (curso::todos(false) as $cfg) {
            $configurados[(int) $cfg->courseid] = true;
            $c = $cifras[(int) $cfg->courseid] ?? ['matriculados' => 0, 'completados' => 0, 'caducados' => 0, 'caducanpronto' => 0];
            $filas[] = (object) [
                'courseid' => (int) $cfg->courseid,
                'cfg' => $cfg,
                'titulo' => format_string($cfg->fullname),
                'nombrecorto' => $cfg->shortname,
                'estado' => self::estado($cfg),
                'matriculados' => $c['matriculados'],
                'completados' => $c['completados'],
                'caducados' => $c['caducados'],
                'caducanpronto' => $c['caducanpronto'],
                'porcentaje' => $c['matriculados'] > 0
                    ? (int) round(100 * min($c['completados'], $c['matriculados']) / $c['matriculados']) : 0,
            ];
        }
        if ($sinconfigurar) {
            $otros = $DB->get_records_select('course', 'id <> ?', [SITEID], 'fullname', 'id, fullname, shortname, visible');
            foreach ($otros as $c) {
                if (!empty($configurados[(int) $c->id])) {
                    continue;
                }
                $filas[] = (object) [
                    'courseid' => (int) $c->id,
                    'cfg' => null,
                    'titulo' => format_string($c->fullname),
                    'nombrecorto' => $c->shortname,
                    'estado' => self::SINCONFIGURAR,
                    'matriculados' => 0,
                    'completados' => 0,
                    'caducados' => 0,
                    'caducanpronto' => 0,
                    'porcentaje' => 0,
                ];
            }
        }
        $texto = \core_text::strtolower(trim($texto));
        $filas = array_filter($filas, function ($f) use ($estado, $texto) {
            if ($estado !== '' && $f->estado !== $estado) {
                return false;
            }
            if ($texto === '') {
                return true;
            }
            $donde = \core_text::strtolower($f->titulo . ' ' . $f->nombrecorto . ' ' . ($f->cfg->codigo ?? ''));
            return str_contains($donde, $texto);
        });
        usort($filas, fn($a, $b) => [array_search($a->estado, self::ESTADOS), \core_text::strtolower($a->titulo)]
            <=> [array_search($b->estado, self::ESTADOS), \core_text::strtolower($b->titulo)]);
        return array_values($filas);
    }

    /**
     * Número de cursos por estado.
     *
     * @param array $filas Resultado de cursos() sin filtrar.
     * @return array
     */
    public static function recuento(array $filas): array {
        $recuento = array_fill_keys(self::ESTADOS, 0);
        foreach ($filas as $f) {
            $recuento[$f->estado]++;
        }
        return $recuento;
    }

    /**
     * Matriculados, completados, caducados y certificados que caducan pronto de cada curso configurado.
     *
     * @return array courseid => cifras
     */
    public static function cifras(): array {
        global $DB;
        $resultado = [];
        $cursos = curso::todos(false);
        if (!$cursos) {
            return $resultado;
        }
        $matriculados = $DB->get_records_sql_menu("SELECT e.courseid, COUNT(DISTINCT ue.userid)
                                                    FROM {user_enrolments} ue
                                                    JOIN {enrol} e ON e.id = ue.enrolid
                                                    JOIN {user} u ON u.id = ue.userid AND u.deleted = 0
                                                   WHERE ue.status = 0 AND e.status = 0
                                                GROUP BY e.courseid");
        $ahora = time();
        $porcodigo = [];
        $certs = $DB->get_recordset_sql("SELECT cursocodigo, estado, COUNT(DISTINCT userid) AS personas,
                                                SUM(CASE WHEN fechacaducidad > :ahora AND fechacaducidad <= :limite
                                                         THEN 1 ELSE 0 END) AS pronto
                                           FROM {local_aulasegura_cert}
                                       GROUP BY cursocodigo, estado", ['ahora' => $ahora,
            'limite' => $ahora + self::DIAS_AVISO * DAYSECS]);
        foreach ($certs as $c) {
            $porcodigo[$c->cursocodigo][$c->estado] = ['personas' => (int) $c->personas, 'pronto' => (int) $c->pronto];
        }
        $certs->close();
        foreach ($cursos as $cfg) {
            $p = $porcodigo[$cfg->codigo] ?? [];
            $resultado[(int) $cfg->courseid] = [
                'matriculados' => (int) ($matriculados[$cfg->courseid] ?? 0),
                'completados' => $p[certificado::VALIDO]['personas'] ?? 0,
                'caducados' => $p[certificado::CADUCADO]['personas'] ?? 0,
                'caducanpronto' => $p[certificado::VALIDO]['pronto'] ?? 0,
            ];
        }
        return $resultado;
    }

    /**
     * Certificados válidos que caducan en los próximos días, en todos los cursos.
     *
     * @return int
     */
    public static function caducan_pronto(): int {
        global $DB;
        $ahora = time();
        return (int) $DB->count_records_select(
            'local_aulasegura_cert',
            'estado = :estado AND fechacaducidad > :ahora AND fechacaducidad <= :limite',
            ['estado' => certificado::VALIDO, 'ahora' => $ahora, 'limite' => $ahora + self::DIAS_AVISO * DAYSECS]
        );
    }

    /**
     * Texto de la audiencia de un curso, con los tipos de cuenta.
     *
     * @param \stdClass $cfg
     * @return array [principal, detalle]
     */
    public static function audiencia(\stdClass $cfg): array {
        $clave = \core_text::strtolower(trim((string) $cfg->audiencia));
        if ($clave === 'voluntario') {
            return [get_string('aud_tipo_voluntario', 'local_aulasegura'), get_string('audiencia_voluntario_detalle', 'local_aulasegura')];
        }
        $cuentas = implode(', ', array_map([audiencia::class, 'nombre_metodo'], audiencia::metodos_curso($cfg)));
        $departamentos = curso::departamentos((string) $cfg->audiencia);
        if ($departamentos !== null) {
            return [get_string('aud_tipo_departamentos', 'local_aulasegura'),
                implode(', ', self::departamentos_originales((string) $cfg->audiencia)) . "\n"
                    . get_string('audiencia_detalle', 'local_aulasegura', $cuentas)];
        }
        return [get_string('aud_tipo_todos', 'local_aulasegura'), get_string('audiencia_detalle', 'local_aulasegura', $cuentas)];
    }

    /**
     * Departamentos de una audiencia tal y como se escribieron (sin pasar a minúsculas).
     *
     * @param string $audiencia
     * @return array
     */
    public static function departamentos_originales(string $audiencia): array {
        if (!preg_match('/^departamentos\s*[:=]\s*(.+)$/iu', trim($audiencia), $m)) {
            return [];
        }
        return array_values(array_filter(array_map('trim', explode(',', $m[1])), fn($v) => $v !== ''));
    }
}
