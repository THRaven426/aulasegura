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
 * Exportación de un curso a paquete ZIP.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_aulasegura\importador;

use local_aulasegura\curso;

/**
 * Exporta un curso a paquete ZIP.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class exportador {
    /** @var array Ficheros del paquete. */
    protected $ficheros = [];
    /** @var string Idioma principal. */
    protected $principal = 'es';

    /**
     * Genera el ZIP del curso.
     *
     * @param int $courseid
     * @return string
     */
    public static function zip(int $courseid): string {
        global $CFG;
        require_once($CFG->dirroot . '/question/engine/bank.php');
        $cfg = curso::por_curso($courseid);
        if (!$cfg) {
            throw new \moodle_exception('exportar_error', 'local_aulasegura');
        }
        $e = new self();
        $ficheros = $e->generar($cfg, get_course($courseid));
        $zip = make_request_directory() . '/paquete.zip';
        if (!get_file_packer('application/zip')->archive_to_pathname($ficheros, $zip)) {
            throw new \moodle_exception('exportar_error', 'local_aulasegura');
        }
        return $zip;
    }

    /**
     * Variantes por idioma de un título multilang.
     *
     * @param string $texto
     * @param string $defecto
     * @return array
     */
    public static function titulos(string $texto, string $defecto): array {
        if (preg_match_all('#<span lang="([a-z0-9_]+)" class="multilang">(.*?)</span>#su', $texto, $m, PREG_SET_ORDER)) {
            $r = [];
            foreach ($m as $v) {
                $r[$v[1]] = trim(html_entity_decode(strip_tags($v[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            }
            return $r;
        }
        return [$defecto => trim(html_entity_decode(strip_tags($texto), ENT_QUOTES | ENT_HTML5, 'UTF-8'))];
    }

    /**
     * Variantes por idioma de un bloque HTML.
     *
     * @param string $html
     * @param string $defecto
     * @return array
     */
    public static function bloques(string $html, string $defecto): array {
        if (strpos($html, 'aulasegura-i18n') === false) {
            return [$defecto => $html];
        }
        $doc = new \DOMDocument('1.0', 'UTF-8');
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><body>' . $html . '</body>', LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        $xpath = new \DOMXPath($doc);
        $r = [];
        foreach ($xpath->query('//*[contains(concat(" ", normalize-space(@class), " "), " aulasegura-i18n ")]') as $contenedor) {
            foreach ($contenedor->childNodes as $hijo) {
                if ($hijo instanceof \DOMElement && $hijo->hasAttribute('lang')) {
                    $interior = '';
                    foreach ($hijo->childNodes as $n) {
                        $interior .= $doc->saveHTML($n);
                    }
                    $idioma = $hijo->getAttribute('lang');
                    $r[$idioma] = ($r[$idioma] ?? '') . $interior;
                }
            }
        }
        return $r ?: [$defecto => $html];
    }

    /**
     * Añade los ficheros referenciados y ajusta las rutas.
     *
     * @param string $html
     * @param \context $contexto
     * @param string $componente
     * @param string $area
     * @return string
     */
    protected function medios(string $html, \context $contexto, string $componente, string $area): string {
        $fs = get_file_storage();
        foreach ($fs->get_area_files($contexto->id, $componente, $area, 0, 'id', false) as $f) {
            $nombre = clean_filename($f->get_filename());
            if (!in_array(\core_text::strtolower(pathinfo($nombre, PATHINFO_EXTENSION)), paquete::MEDIA, true)) {
                continue;
            }
            if (isset($this->ficheros['media/' . $nombre]) && $this->ficheros['media/' . $nombre]->get_contenthash() !== $f->get_contenthash()) {
                $nombre = $f->get_id() . '-' . $nombre;
            }
            $this->ficheros['media/' . $nombre] = $f;
            foreach ([rawurlencode($f->get_filename()), $f->get_filename()] as $ref) {
                $html = str_replace('@@PLUGINFILE@@/' . $ref, 'media/' . $nombre, $html);
            }
        }
        $html = preg_replace_callback('#<p>\s*(<(video|audio)\b.*?</\2>)\s*</p>|<(video|audio)\b.*?</\3>#su', function ($m) {
            $tipo = $m[2] !== '' ? $m[2] : $m[3];
            if (!preg_match('#src="(media/[^"]+|https?://[^"]+)"#', $m[0], $src)) {
                return $m[0];
            }
            return "\n\n:::" . $tipo . ' ' . html_entity_decode($src[1]) . "\n\n";
        }, $html);
        $html = preg_replace('#\s*class="img-fluid"#', '', $html);
        return trim(str_replace("\r", '', $html));
    }

    /**
     * Texto plano de un fragmento HTML.
     *
     * @param string $html
     * @return string
     */
    protected function texto(string $html): string {
        return trim(preg_replace("/\n{3,}/", "\n\n", html_to_text($html, 0, false)));
    }

    /**
     * Genera los ficheros Markdown del curso.
     *
     * @param \stdClass $cfg
     * @param \stdClass $course
     * @return array
     */
    protected function generar(\stdClass $cfg, \stdClass $course): array {
        global $DB;
        $titulos = self::titulos($course->fullname, 'es');
        $idiomas = array_keys($titulos);
        $this->principal = $idiomas[0];
        $contexto = \context_course::instance($course->id);
        $md = array_fill_keys($idiomas, '');

        $introducciones = self::bloques($this->medios((string) $course->summary, $contexto, 'course', 'summary'), $this->principal);
        $portada = '';
        foreach (get_file_storage()->get_area_files($contexto->id, 'course', 'overviewfiles', 0, 'id', false) as $f) {
            if ($f->is_valid_image()) {
                $portada = 'media/' . clean_filename($f->get_filename());
                $this->ficheros[$portada] = $f;
                break;
            }
        }
        $quiz = $DB->get_record('quiz', ['course' => $course->id], '*', IGNORE_MULTIPLE);
        $aleatorias = $quiz ? $DB->count_records_sql("SELECT COUNT(1) FROM {quiz_slots} qs
              JOIN {question_set_references} qsr ON qsr.itemid = qs.id AND qsr.component = 'mod_quiz' AND qsr.questionarea = 'slot'
             WHERE qs.quizid = ?", [$quiz->id]) : 0;
        $si = fn($v) => !empty($v) ? 'si' : 'no';
        $cabecera = [
            'codigo' => $cfg->codigo,
            'titulo' => $titulos[$this->principal],
            'categoria' => $DB->get_field('course_categories', 'name', ['id' => $course->category]),
            'version' => (int) $cfg->version,
            'duracion' => (int) $cfg->duracion,
            'repetible' => $si($cfg->repetible),
            'validez_meses' => (int) $cfg->validez,
            'audiencia' => $cfg->audiencia,
            'notificar' => $si($cfg->notificar),
            'destinatarios' => $cfg->destinatarios,
            'notificar_responsable' => $si($cfg->notificarresponsable),
            'nota_minima' => (int) $cfg->notaminima,
            'intentos' => $quiz ? (int) $quiz->attempts : 3,
            'preguntas' => (int) $aleatorias,
            'idioma' => $this->principal,
        ];
        if ($portada !== '') {
            $cabecera['portada'] = $portada;
        }
        foreach ($idiomas as $idioma) {
            $lineas = ['---'];
            foreach ($idioma === $this->principal ? $cabecera : ['titulo' => $titulos[$idioma], 'idioma' => $idioma] as $k => $v) {
                $lineas[] = $k . ': ' . str_replace("\n", ' ', (string) $v);
            }
            $lineas[] = '---';
            $md[$idioma] = implode("\n", $lineas) . "\n\n" . ($introducciones[$idioma] ?? '') . "\n";
        }

        $modinfo = get_fast_modinfo($course);
        foreach ($modinfo->get_instances_of('page') as $cm) {
            $page = $DB->get_record('page', ['id' => $cm->instance], 'id, name, content', MUST_EXIST);
            $nombres = self::titulos($page->name, $this->principal);
            $contenidos = self::bloques($this->medios(
                (string) $page->content,
                \context_module::instance($cm->id),
                'mod_page',
                'content'
            ), $this->principal);
            foreach ($idiomas as $idioma) {
                $md[$idioma] .= "\n# " . ($nombres[$idioma] ?? reset($nombres)) . "\n\n" . ($contenidos[$idioma] ?? '') . "\n";
            }
        }

        if ($quiz) {
            $cm = get_coursemodule_from_instance('quiz', $quiz->id, $course->id, false, MUST_EXIST);
            $qcontexto = \context_module::instance($cm->id);
            $ids = $DB->get_fieldset_sql("SELECT q.id
                  FROM {question} q
                  JOIN {question_versions} qv ON qv.questionid = q.id
                  JOIN {question_bank_entries} qbe ON qbe.id = qv.questionbankentryid
                  JOIN {question_categories} qc ON qc.id = qbe.questioncategoryid
                 WHERE qc.contextid = ? AND q.qtype = 'multichoice' AND q.parent = 0
                   AND qv.version = (SELECT MAX(v2.version) FROM {question_versions} v2 WHERE v2.questionbankentryid = qbe.id)
              ORDER BY q.name, q.id", [$qcontexto->id]);
            foreach ($idiomas as $idioma) {
                $md[$idioma] .= "\n# " . ($idioma === $this->principal ? 'Cuestionario' : 'Quiz') . "\n";
            }
            foreach ($ids as $id) {
                $q = \question_bank::load_question($id);
                $enunciados = self::bloques($q->questiontext, $this->principal);
                $retros = self::bloques((string) $q->generalfeedback, $this->principal);
                foreach ($idiomas as $idioma) {
                    $texto = $this->texto($enunciados[$idioma] ?? reset($enunciados));
                    $md[$idioma] .= "\n## " . str_replace("\n", ' ', $texto) . "\n";
                    foreach ($q->answers as $a) {
                        $opciones = self::bloques($a->answer, $this->principal);
                        $md[$idioma] .= '- [' . ((float) $a->fraction > 0 ? 'x' : ' ') . '] '
                            . str_replace("\n", ' ', $this->texto($opciones[$idioma] ?? reset($opciones))) . "\n";
                    }
                    $retro = $this->texto($retros[$idioma] ?? reset($retros));
                    if ($retro !== '') {
                        $md[$idioma] .= '> ' . str_replace("\n", "\n> ", $retro) . "\n";
                    }
                }
            }
        }

        $base = clean_filename(\core_text::strtolower($cfg->codigo));
        $salida = [];
        foreach ($idiomas as $idioma) {
            $salida[$base . '/' . ($idioma === $this->principal ? 'curso.md' : 'curso.' . $idioma . '.md')] = [$md[$idioma]];
        }
        foreach ($this->ficheros as $ruta => $f) {
            $salida[$base . '/' . $ruta] = $f;
        }
        return $salida;
    }
}
