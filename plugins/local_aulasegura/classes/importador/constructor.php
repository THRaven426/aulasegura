<?php

namespace local_aulasegura\importador;

use local_aulasegura\curso;

defined('MOODLE_INTERNAL') || die();

class constructor {

    const CREAR = 'crear';
    const REEMPLAZAR = 'reemplazar';
    const NUEVA_VERSION = 'nueva_version';

    public static function tiene_actividad(int $courseid): bool {
        global $DB;
        if ($DB->record_exists('local_aulasegura_cert', ['courseid' => $courseid])) {
            return true;
        }
        if ($DB->record_exists_sql("SELECT 1 FROM {quiz_attempts} qa JOIN {quiz} q ON q.id = qa.quiz
                                     WHERE q.course = ? AND qa.preview = 0", [$courseid])) {
            return true;
        }
        return $DB->record_exists_sql("SELECT 1 FROM {course_modules_completion} cmc
                                         JOIN {course_modules} cm ON cm.id = cmc.coursemoduleid
                                        WHERE cm.course = ?", [$courseid]);
    }

    public static function construir(paquete $p, string $modo = self::CREAR, ?string $zip = null): array {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/course/lib.php');
        require_once($CFG->dirroot . '/course/modlib.php');
        require_once($CFG->libdir . '/completionlib.php');
        require_once($CFG->libdir . '/resourcelib.php');
        require_once($CFG->dirroot . '/mod/quiz/locallib.php');
        require_once($CFG->dirroot . '/question/engine/bank.php');
        require_once($CFG->dirroot . '/completion/criteria/completion_criteria_activity.php');
        require_once($CFG->dirroot . '/completion/completion_aggregation.php');

        if (!$p->valido()) {
            throw new \moodle_exception('imp_novalido', 'local_aulasegura', '', implode('; ', $p->errores));
        }
        $codigo = $p->meta('codigo');
        $version = (int) $p->meta('version', 1);
        $existente = curso::vigente($codigo);
        $acciones = [];
        $archivar = null;
        if ($existente && $DB->record_exists('course', ['id' => $existente->courseid])) {
            $actividad = self::tiene_actividad($existente->courseid);
            if ($modo === self::CREAR) {
                throw new \moodle_exception('imp_existe', 'local_aulasegura', '', $codigo);
            }
            if ($modo === self::REEMPLAZAR) {
                if ($actividad) {
                    throw new \moodle_exception('imp_conactividad', 'local_aulasegura', '', $codigo);
                }
                delete_course($existente->courseid, false);
                $acciones[] = get_string('imp_reemplazado', 'local_aulasegura');
            } else {
                if ($version <= (int) $existente->version) {
                    throw new \moodle_exception('imp_versionmenor', 'local_aulasegura', '', (object) [
                        'nueva' => $version, 'actual' => $existente->version]);
                }
                $archivar = $existente;
                $antiguo = get_course($existente->courseid);
                $DB->set_field('course', 'shortname',
                    \core_text::substr($codigo . '-v' . $existente->version . '-' . $antiguo->id, 0, 255), ['id' => $antiguo->id]);
            }
        } else if ($existente) {
            $DB->delete_records(curso::TABLA, ['id' => $existente->id]);
        }
        if ($DB->record_exists('course', ['shortname' => $codigo])) {
            $otro = $DB->get_record('course', ['shortname' => $codigo]);
            $DB->set_field('course', 'shortname', \core_text::substr($codigo . '-' . $otro->id, 0, 255), ['id' => $otro->id]);
        }

        $conversor = new conversor($p);
        $categoria = self::categoria((string) $p->meta('categoria', get_string('categoriadefecto', 'local_aulasegura')));
        $titulo = (string) $p->meta('titulo');
        $course = create_course((object) [
            'fullname' => $titulo,
            'shortname' => $codigo,
            'idnumber' => 'aulasegura:' . $codigo . ':v' . $version,
            'category' => $categoria->id,
            'summary' => $conversor->html($p->introduccion),
            'summaryformat' => FORMAT_HTML,
            'format' => 'topics',
            'numsections' => 2,
            'enablecompletion' => 1,
            'showcompletionconditions' => 1,
            'showgrades' => 1,
            'newsitems' => 0,
            'showreports' => 0,
            'startdate' => usergetmidnight(time()),
            'enddate' => 0,
            'visible' => 1,
        ]);
        try {
            $resultado = self::rellenar($p, $course, $conversor, $codigo, $version, $zip, $acciones);
        } catch (\Throwable $e) {
            delete_course($course->id, false);
            if ($archivar) {
                $DB->set_field('course', 'shortname', $codigo, ['id' => $archivar->courseid]);
            }
            throw $e;
        }
        if ($archivar) {
            $antiguo = get_course($archivar->courseid);
            $DB->update_record('course', (object) [
                'id' => $antiguo->id,
                'visible' => 0,
                'fullname' => \core_text::substr($antiguo->fullname . ' (v' . $archivar->version . ')', 0, 254),
            ]);
            curso::guardar((object) ['courseid' => $antiguo->id, 'activo' => 0]);
            rebuild_course_cache($antiguo->id, true);
            $resultado['acciones'][] = get_string('imp_archivado', 'local_aulasegura', $archivar->version);
        }
        return $resultado;
    }

    protected static function rellenar(paquete $p, \stdClass $course, conversor $conversor, string $codigo, int $version,
            ?string $zip, array $acciones): array {
        global $DB;
        course_create_sections_if_missing($course, [0, 1, 2]);
        $secciones = $DB->get_records('course_sections', ['course' => $course->id], 'section', 'section, id');
        course_update_section($course, $DB->get_record('course_sections', ['id' => $secciones[1]->id]),
            ['name' => get_string('seccioncontenido', 'local_aulasegura')]);
        course_update_section($course, $DB->get_record('course_sections', ['id' => $secciones[2]->id]),
            ['name' => get_string('seccionevaluacion', 'local_aulasegura')]);
        self::guardar_ficheros(\context_course::instance($course->id), 'course', 'summary', 0, $conversor->usados);

        $cmids = [];
        $anterior = null;
        foreach ($p->lecciones as $leccion) {
            $conversor->usados = [];
            $html = $conversor->html($leccion['markdown']);
            $info = self::modulo_base('page', $course, 1, $leccion['titulo'], $anterior);
            $info->content = $html;
            $info->contentformat = FORMAT_HTML;
            $info->display = RESOURCELIB_DISPLAY_OPEN;
            $info->printintro = 0;
            $info->printlastmodified = 0;
            $info->completion = COMPLETION_TRACKING_AUTOMATIC;
            $info->completionview = 1;
            $resultado = add_moduleinfo($info, $course);
            self::guardar_ficheros(\context_module::instance($resultado->coursemodule), 'mod_page', 'content', 0,
                $conversor->usados);
            $cmids[] = $resultado->coursemodule;
            $anterior = $resultado->coursemodule;
        }

        $quizcm = self::cuestionario($p, $course, $cmids);
        $cmids[] = $quizcm;

        $completion = new \completion_info($course);
        $completion->clear_criteria(false);
        foreach ($cmids as $cmid) {
            $criterio = new \completion_criteria_activity();
            $datos = (object) ['id' => $course->id, 'criteria_activity' => [$cmid => 1]];
            $criterio->update_config($datos);
        }
        foreach ([null, COMPLETION_CRITERIA_TYPE_ACTIVITY] as $tipo) {
            $agregacion = new \completion_aggregation(['course' => $course->id, 'criteriatype' => $tipo]);
            $agregacion->setMethod(COMPLETION_AGGREGATION_ALL);
            $agregacion->save();
        }

        $destinatarios = curso::destinatarios((string) $p->meta('destinatarios', ''));
        $cfg = curso::guardar((object) [
            'courseid' => $course->id,
            'codigo' => $codigo,
            'version' => $version,
            'duracion' => (int) $p->meta('duracion'),
            'repetible' => paquete::si_no($p->meta('repetible', 'no')),
            'validez' => (int) $p->meta('validez_meses', 0),
            'audiencia' => trim((string) $p->meta('audiencia', 'todos')),
            'notificar' => paquete::si_no($p->meta('notificar', 'no')),
            'destinatarios' => implode('; ', array_map(fn($d) => $d['nombre'] . ' <' . $d['email'] . '>', $destinatarios)),
            'notificarresponsable' => paquete::si_no($p->meta('notificar_responsable', 'no')),
            'notaminima' => (int) $p->meta('nota_minima', 80),
            'origen' => 'importado',
            'activo' => 1,
        ]);
        if ($zip !== null && is_readable($zip)) {
            self::archivar_paquete($course->id, $codigo, $version, $zip);
        }
        rebuild_course_cache($course->id, true);
        \local_aulasegura\event\curso_importado::create([
            'objectid' => $cfg->id,
            'context' => \context_course::instance($course->id),
            'other' => ['curso' => $codigo, 'version' => $version],
        ])->trigger();
        return [
            'courseid' => $course->id,
            'url' => (new \moodle_url('/course/view.php', ['id' => $course->id]))->out(false),
            'acciones' => $acciones,
            'resumen' => $p->resumen(),
            'avisos' => $p->avisos,
        ];
    }

    protected static function categoria(string $nombre): \core_course_category {
        global $DB;
        $nombre = trim($nombre) !== '' ? trim($nombre) : get_string('categoriadefecto', 'local_aulasegura');
        $id = $DB->get_field('course_categories', 'id', ['name' => $nombre, 'parent' => 0], IGNORE_MULTIPLE);
        if ($id) {
            return \core_course_category::get($id, MUST_EXIST, true);
        }
        return \core_course_category::create(['name' => $nombre, 'parent' => 0, 'visible' => 1]);
    }

    protected static function modulo_base(string $modulo, \stdClass $course, int $seccion, string $nombre, ?int $anterior): \stdClass {
        global $DB;
        $info = (object) [
            'modulename' => $modulo,
            'module' => $DB->get_field('modules', 'id', ['name' => $modulo], MUST_EXIST),
            'course' => $course->id,
            'section' => $seccion,
            'visible' => 1,
            'visibleoncoursepage' => 1,
            'name' => \core_text::substr($nombre, 0, 255),
            'intro' => '',
            'introformat' => FORMAT_HTML,
            'cmidnumber' => '',
            'groupmode' => 0,
            'groupingid' => 0,
            'availability' => null,
            'completionexpected' => 0,
            'showdescription' => 0,
        ];
        if ($anterior) {
            $info->availability = json_encode([
                'op' => '&',
                'c' => [['type' => 'completion', 'cm' => (int) $anterior, 'e' => COMPLETION_COMPLETE]],
                'showc' => [true],
            ]);
        }
        return $info;
    }

    protected static function cuestionario(paquete $p, \stdClass $course, array $cmids): int {
        $nota = (int) $p->meta('nota_minima', 80);
        $intentos = (int) $p->meta('intentos', 3);
        $porintento = (int) $p->meta('preguntas', 0);
        $total = count($p->preguntas);
        $num = $porintento > 0 ? $porintento : $total;
        $info = self::modulo_base('quiz', $course, 2, get_string('evaluacionfinal', 'local_aulasegura'), null);
        if ($cmids) {
            $condiciones = array_map(fn($id) => ['type' => 'completion', 'cm' => (int) $id, 'e' => COMPLETION_COMPLETE], $cmids);
            $info->availability = json_encode(['op' => '&', 'c' => $condiciones, 'showc' => array_fill(0, count($cmids), true)]);
        }
        $info->intro = get_string('evaluacionintro', 'local_aulasegura', (object) ['nota' => $nota,
            'intentos' => $intentos ?: get_string('ilimitados', 'local_aulasegura'), 'preguntas' => $num]);
        $ajustes = [
            'timeopen' => 0, 'timeclose' => 0, 'timelimit' => 0, 'overduehandling' => 'autosubmit', 'graceperiod' => 0,
            'preferredbehaviour' => 'deferredfeedback', 'canredoquestions' => 0, 'attempts' => $intentos,
            'attemptonlast' => 0, 'grademethod' => QUIZ_GRADEHIGHEST, 'decimalpoints' => 0, 'questiondecimalpoints' => -1,
            'questionsperpage' => 5, 'navmethod' => QUIZ_NAVMETHOD_FREE, 'shuffleanswers' => 1, 'sumgrades' => 0,
            'grade' => 10, 'gradepass' => round($nota / 10, 2), 'quizpassword' => '', 'subnet' => '',
            'browsersecurity' => '-', 'delay1' => 0, 'delay2' => 0, 'showuserpicture' => 0, 'showblocks' => 0,
            'completionattemptsexhausted' => 0, 'completionminattempts' => 0, 'allowofflineattempts' => 0,
            'completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionusegrade' => 1, 'completionpassgrade' => 1,
            'completiongradeitemnumber' => 0, 'completionview' => 0,
        ];
        foreach ($ajustes as $k => $v) {
            $info->$k = $v;
        }
        foreach (['during', 'immediately', 'open', 'closed'] as $momento) {
            $ver = $momento !== 'during';
            foreach (['attempt', 'maxmarks', 'marks', 'overallfeedback'] as $campo) {
                $info->{$campo . $momento} = $ver ? 1 : 0;
            }
            $solocerrado = $momento === 'closed';
            foreach (['correctness', 'specificfeedback', 'generalfeedback'] as $campo) {
                $info->{$campo . $momento} = $solocerrado ? 1 : 0;
            }
            $info->{'rightanswer' . $momento} = 0;
        }
        $info->maxmarksduring = 1;
        $resultado = add_moduleinfo($info, $course);
        $quiz = \mod_quiz\quiz_settings::create($resultado->instance);
        $contexto = \context_module::instance($resultado->coursemodule);
        $categoria = question_get_default_category($contexto->id, true);

        $ids = [];
        foreach ($p->preguntas as $k => $pregunta) {
            $ids[] = self::pregunta($pregunta, $categoria, $k + 1);
        }
        $quizrecord = $quiz->get_quiz();
        if ($porintento > 0 && $porintento < $total) {
            $filtro = [
                'filter' => [
                    'category' => [
                        'jointype' => \core_question\local\bank\condition::JOINTYPE_DEFAULT,
                        'values' => [$categoria->id],
                        'filteroptions' => ['includesubcategories' => false],
                    ],
                ],
            ];
            $quiz->get_structure()->add_random_questions(0, $porintento, $filtro);
        } else {
            foreach ($ids as $i => $id) {
                quiz_add_quiz_question($id, $quizrecord, (int) floor($i / 5) + 1);
            }
        }
        \mod_quiz\quiz_settings::create($resultado->instance)->get_grade_calculator()->recompute_quiz_sumgrades();
        return (int) $resultado->coursemodule;
    }

    protected static function fracciones(int $n): float {
        $permitidas = [1.0, 0.5, 0.3333333, 0.25, 0.2];
        return $permitidas[$n - 1] ?? 0.2;
    }

    protected static function pregunta(array $pregunta, \stdClass $categoria, int $numero): int {
        $correctas = count(array_filter($pregunta['opciones'], fn($o) => $o['correcta']));
        $unica = $correctas === 1;
        $texto = trim($pregunta['texto']);
        $retro = trim(implode("\n", $pregunta['retro']));
        $form = new \stdClass();
        $form->category = $categoria->id . ',' . $categoria->contextid;
        $form->name = \core_text::substr(sprintf('%02d · %s', $numero, strip_tags(markdown_to_html(strtok($texto, "\n")))), 0, 255);
        $form->questiontext = ['text' => purify_html(markdown_to_html($texto)), 'format' => FORMAT_HTML];
        $form->generalfeedback = ['text' => $retro !== '' ? purify_html(markdown_to_html($retro)) : '', 'format' => FORMAT_HTML];
        $form->defaultmark = 1;
        $form->penalty = 0;
        $form->status = \core_question\local\bank\question_version_status::QUESTION_STATUS_READY;
        $form->shuffleanswers = 1;
        $form->answernumbering = 'abc';
        $form->showstandardinstruction = 1;
        $form->single = $unica ? '1' : '0';
        $form->shownumcorrect = $unica ? 0 : 1;
        $form->correctfeedback = ['text' => get_string('retro_correcta', 'local_aulasegura'), 'format' => FORMAT_HTML];
        $form->partiallycorrectfeedback = ['text' => get_string('retro_parcial', 'local_aulasegura'), 'format' => FORMAT_HTML];
        $form->incorrectfeedback = ['text' => get_string('retro_incorrecta', 'local_aulasegura'), 'format' => FORMAT_HTML];
        $form->noanswers = count($pregunta['opciones']);
        $form->answer = [];
        $form->fraction = [];
        $form->feedback = [];
        foreach ($pregunta['opciones'] as $opcion) {
            $form->answer[] = ['text' => $opcion['texto'], 'format' => FORMAT_PLAIN];
            if ($unica) {
                $form->fraction[] = $opcion['correcta'] ? '1.0' : '0.0';
            } else {
                $form->fraction[] = $opcion['correcta'] ? (string) self::fracciones($correctas) : '-1.0';
            }
            $form->feedback[] = ['text' => '', 'format' => FORMAT_HTML];
        }
        $q = new \stdClass();
        $q->category = $categoria->id;
        $q->qtype = 'multichoice';
        $q->createdby = 0;
        $q->idnumber = null;
        $guardada = \question_bank::get_qtype('multichoice')->save_question($q, $form);
        return (int) $guardada->id;
    }

    protected static function guardar_ficheros(\context $contexto, string $componente, string $area, int $item, array $ficheros): void {
        $fs = get_file_storage();
        foreach ($ficheros as $nombre => $ruta) {
            if ($fs->file_exists($contexto->id, $componente, $area, $item, '/', $nombre)) {
                continue;
            }
            $fs->create_file_from_pathname([
                'contextid' => $contexto->id,
                'component' => $componente,
                'filearea' => $area,
                'itemid' => $item,
                'filepath' => '/',
                'filename' => $nombre,
            ], $ruta);
        }
    }

    protected static function archivar_paquete(int $courseid, string $codigo, int $version, string $zip): void {
        $fs = get_file_storage();
        $contexto = \context_system::instance();
        $nombre = clean_filename($codigo . '-v' . $version . '-' . date('Ymd-His') . '.zip');
        $fs->create_file_from_pathname([
            'contextid' => $contexto->id,
            'component' => 'local_aulasegura',
            'filearea' => 'paquetes',
            'itemid' => $courseid,
            'filepath' => '/',
            'filename' => $nombre,
        ], $zip);
    }
}
