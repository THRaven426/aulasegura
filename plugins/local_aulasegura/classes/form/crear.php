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
 * Formulario del asistente de creación de cursos.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_aulasegura\form;

use local_aulasegura\curso;
use local_aulasegura\i18n;
use local_aulasegura\importador\constructor;
use local_aulasegura\importador\paquete;

defined('MOODLE_INTERNAL') || die();

require_once($GLOBALS['CFG']->libdir . '/formslib.php');

/**
 * Asistente de creación de cursos.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class crear extends \moodleform {
    /** @var int Opciones por pregunta. */
    const OPCIONES = 6;
    /** @var int Lecciones iniciales. */
    const LECCIONES = 3;
    /** @var int Preguntas iniciales. */
    const PREGUNTAS = 5;

    /**
     * Define los elementos del formulario.
     */
    protected function definition() {
        global $CFG;
        $mform = $this->_form;
        $mform->updateAttributes(['class' => $mform->getAttribute('class') . ' aulasegura-crear']);
        $editor = constructor::opciones_editor();
        $idiomas = i18n::idiomas_sitio();
        $texto = fn(string $nombre, string $clave, array $attr = ['size' => 60]) => $mform->createElement(
            'text',
            $nombre,
            get_string($clave, 'local_aulasegura'),
            $attr
        );

        $mform->addElement('header', 'datos', get_string('crear_datos', 'local_aulasegura'));
        $mform->addElement('static', 'ayuda', '', get_string('crear_ayuda', 'local_aulasegura'));
        $mform->addElement('select', 'idioma', get_string('crear_idioma', 'local_aulasegura'), $idiomas);
        $mform->setDefault('idioma', isset($idiomas[$CFG->lang]) ? $CFG->lang : array_key_first($idiomas));
        $mform->addElement('text', 'titulo', get_string('crear_titulo', 'local_aulasegura'), ['size' => 60, 'maxlength' => 200]);
        $mform->setType('titulo', PARAM_TEXT);
        $mform->addRule('titulo', null, 'required', null, 'client');
        $mform->addElement('text', 'codigo', get_string('codigo', 'local_aulasegura'), ['size' => 20, 'maxlength' => 31,
            'placeholder' => 'CIB-PHISHING']);
        $mform->setType('codigo', PARAM_ALPHANUMEXT);
        $mform->addRule('codigo', null, 'required', null, 'client');
        $mform->addHelpButton('codigo', 'codigo', 'local_aulasegura');
        $mform->addElement('text', 'categoria', get_string('crear_categoria', 'local_aulasegura'), ['size' => 40]);
        $mform->setType('categoria', PARAM_TEXT);
        $mform->setDefault('categoria', get_string('categoriadefecto', 'local_aulasegura'));
        $mform->addElement(
            'filemanager',
            'portada',
            get_string('crear_portada', 'local_aulasegura'),
            null,
            ['subdirs' => 0, 'maxfiles' => 1, 'maxbytes' => 5 * 1048576, 'accepted_types' => ['.png', '.jpg', '.jpeg', '.webp', '.gif']]
        );
        $mform->addHelpButton('portada', 'crear_portada', 'local_aulasegura');

        $mform->addElement('header', 'reglas', get_string('crear_reglas', 'local_aulasegura'));
        foreach (['duracion' => 30, 'nota_minima' => 80, 'intentos' => 3, 'preguntas' => 0, 'validez_meses' => 0] as $campo => $defecto) {
            $mform->addElement('text', $campo, get_string('crear_' . $campo, 'local_aulasegura'), ['size' => 4]);
            $mform->setType($campo, PARAM_INT);
            $mform->setDefault($campo, $defecto);
            $mform->addHelpButton($campo, 'crear_' . $campo, 'local_aulasegura');
        }
        $mform->addElement('advcheckbox', 'repetible', get_string('repetible', 'local_aulasegura'));
        $mform->addHelpButton('repetible', 'repetible', 'local_aulasegura');
        $mform->addElement('select', 'audiencia', get_string('audiencia', 'local_aulasegura'), [
            'todos' => get_string('audiencia_todos', 'local_aulasegura'),
            'voluntario' => get_string('audiencia_voluntario', 'local_aulasegura'),
            'departamentos' => get_string('audiencia_departamentos', 'local_aulasegura'),
        ]);
        $mform->addElement('text', 'departamentos', get_string('crear_departamentos', 'local_aulasegura'), ['size' => 60]);
        $mform->setType('departamentos', PARAM_TEXT);
        $mform->hideIf('departamentos', 'audiencia', 'neq', 'departamentos');
        $mform->addElement('advcheckbox', 'notificar', get_string('notificarhabilitado', 'local_aulasegura'));
        $mform->addHelpButton('notificar', 'notificarhabilitado', 'local_aulasegura');
        $mform->addElement('textarea', 'destinatarios', get_string('destinatarios', 'local_aulasegura'), ['rows' => 2, 'cols' => 60]);
        $mform->setType('destinatarios', PARAM_TEXT);
        $mform->addHelpButton('destinatarios', 'destinatarios', 'local_aulasegura');
        $mform->hideIf('destinatarios', 'notificar', 'notchecked');
        $mform->addElement('advcheckbox', 'notificar_responsable', get_string('notificarresponsable', 'local_aulasegura'));
        $mform->hideIf('notificar_responsable', 'notificar', 'notchecked');

        $mform->addElement('header', 'traduccion', get_string('crear_traduccion', 'local_aulasegura'));
        $mform->addElement('static', 'traduccion_ayuda', '', get_string('crear_traduccion_ayuda', 'local_aulasegura'));
        $mform->addElement('advcheckbox', 'traducir', get_string('crear_traducir', 'local_aulasegura'));
        $mform->addElement('select', 'idioma_tr', get_string('crear_idioma_tr', 'local_aulasegura'), $idiomas);
        $mform->setDefault('idioma_tr', isset($idiomas['en']) ? 'en' : array_key_last($idiomas));
        $mform->hideIf('idioma_tr', 'traducir', 'notchecked');
        $mform->addElement('text', 'titulo_tr', get_string('crear_titulo_tr', 'local_aulasegura'), ['size' => 60, 'maxlength' => 200]);
        $mform->setType('titulo_tr', PARAM_TEXT);
        $mform->hideIf('titulo_tr', 'traducir', 'notchecked');
        $mform->setExpanded('traduccion', false);

        $mform->addElement('header', 'presentacion', get_string('crear_presentacion', 'local_aulasegura'));
        $mform->addElement('editor', 'introduccion', get_string('crear_introduccion', 'local_aulasegura'), ['rows' => 6], $editor);
        $mform->setType('introduccion', PARAM_RAW);
        $mform->addHelpButton('introduccion', 'crear_introduccion', 'local_aulasegura');
        $mform->addElement(
            'editor',
            'introduccion_tr',
            get_string('crear_introduccion_tr', 'local_aulasegura'),
            ['rows' => 4],
            $editor
        );
        $mform->setType('introduccion_tr', PARAM_RAW);
        $mform->hideIf('introduccion_tr', 'traducir', 'notchecked');

        $mform->addElement('header', 'cab_lecciones', get_string('crear_cablecciones', 'local_aulasegura'));
        $mform->addElement('static', 'lecciones_ayuda', '', get_string('crear_lecciones_ayuda', 'local_aulasegura'));
        $elementos = [
            $mform->createElement('header', 'l_cabecera', get_string('crear_leccion', 'local_aulasegura', '{no}')),
            $texto('l_titulo', 'crear_leccion_titulo'),
            $mform->createElement(
                'editor',
                'l_contenido',
                get_string('crear_leccion_contenido', 'local_aulasegura'),
                ['rows' => 12],
                $editor
            ),
            $texto('l_titulo_tr', 'crear_leccion_titulo_tr'),
            $mform->createElement(
                'editor',
                'l_contenido_tr',
                get_string('crear_leccion_contenido_tr', 'local_aulasegura'),
                ['rows' => 8],
                $editor
            ),
        ];
        $opciones = [
            'l_titulo' => ['type' => PARAM_TEXT],
            'l_contenido' => ['type' => PARAM_RAW],
            'l_titulo_tr' => ['type' => PARAM_TEXT, 'hideif' => ['traducir', 'notchecked']],
            'l_contenido_tr' => ['type' => PARAM_RAW, 'hideif' => ['traducir', 'notchecked']],
            'l_cabecera' => ['expanded' => true],
        ];
        $this->repeat_elements(
            $elementos,
            self::LECCIONES,
            $opciones,
            'l_repeticiones',
            'l_anadir',
            1,
            get_string('crear_anadirleccion', 'local_aulasegura'),
            true
        );

        $mform->addElement('header', 'cab_preguntas', get_string('crear_cabpreguntas', 'local_aulasegura'));
        $mform->addElement('static', 'preguntas_ayuda', '', get_string('crear_preguntas_ayuda', 'local_aulasegura'));
        $elementos = [
            $mform->createElement('header', 'p_cabecera', get_string('crear_pregunta', 'local_aulasegura', '{no}')),
            $mform->createElement('textarea', 'p_texto', get_string('crear_enunciado', 'local_aulasegura'), ['rows' => 2, 'cols' => 70]),
        ];
        $opciones = [
            'p_texto' => ['type' => PARAM_TEXT],
            'p_texto_tr' => ['type' => PARAM_TEXT, 'hideif' => ['traducir', 'notchecked']],
            'p_retro' => ['type' => PARAM_TEXT],
            'p_retro_tr' => ['type' => PARAM_TEXT, 'hideif' => ['traducir', 'notchecked']],
            'p_cabecera' => ['expanded' => true],
        ];
        for ($j = 0; $j < self::OPCIONES; $j++) {
            $elementos[] = $mform->createElement('group', 'p_grupo_' . $j, get_string('crear_opcion', 'local_aulasegura', $j + 1), [
                $mform->createElement('text', 'p_opcion_' . $j, '', ['size' => 50]),
                $mform->createElement('advcheckbox', 'p_correcta_' . $j, '', get_string('crear_correcta', 'local_aulasegura')),
            ], ' ', false);
            $opciones['p_opcion_' . $j] = ['type' => PARAM_TEXT];
            $opciones['p_correcta_' . $j] = ['type' => PARAM_INT];
        }
        $elementos[] = $mform->createElement(
            'textarea',
            'p_retro',
            get_string('crear_explicacion', 'local_aulasegura'),
            ['rows' => 2, 'cols' => 70]
        );
        $elementos[] = $mform->createElement(
            'textarea',
            'p_texto_tr',
            get_string('crear_enunciado_tr', 'local_aulasegura'),
            ['rows' => 2, 'cols' => 70]
        );
        for ($j = 0; $j < self::OPCIONES; $j++) {
            $elementos[] = $mform->createElement(
                'text',
                'p_opcion_tr_' . $j,
                get_string('crear_opcion_tr', 'local_aulasegura', $j + 1),
                ['size' => 50]
            );
            $opciones['p_opcion_tr_' . $j] = ['type' => PARAM_TEXT, 'hideif' => ['traducir', 'notchecked']];
        }
        $elementos[] = $mform->createElement(
            'textarea',
            'p_retro_tr',
            get_string('crear_explicacion_tr', 'local_aulasegura'),
            ['rows' => 2, 'cols' => 70]
        );
        $this->repeat_elements(
            $elementos,
            self::PREGUNTAS,
            $opciones,
            'p_repeticiones',
            'p_anadir',
            1,
            get_string('crear_anadirpregunta', 'local_aulasegura'),
            true
        );

        foreach (['reglas', 'presentacion', 'cab_lecciones', 'cab_preguntas'] as $cabecera) {
            $mform->setExpanded($cabecera, true);
        }
        $mform->closeHeaderBefore('botones');
        $this->add_action_buttons(true, get_string('crear_guardar', 'local_aulasegura'));
    }

    /**
     * Valor de un campo, opcionalmente de una repetición.
     *
     * @param array $datos
     * @param string $campo
     * @param int|null $i
     * @return mixed
     */
    protected static function valor($datos, string $campo, ?int $i = null) {
        $v = $datos[$campo] ?? null;
        if ($i !== null) {
            $v = is_array($v) ? ($v[$i] ?? null) : null;
        }
        return $v;
    }

    /**
     * HTML saneado de un editor, o vacío si no tiene contenido.
     *
     * @param array|null $editor
     * @return string
     */
    protected static function html($editor): string {
        $texto = is_array($editor) ? purify_html((string) ($editor['text'] ?? '')) : '';
        return trim(html_to_text($texto, 0, false)) === '' && !preg_match('/<(img|video|audio)\b/i', $texto) ? '' : $texto;
    }

    /**
     * Área de borrador de un editor.
     *
     * @param array|null $editor
     * @return int
     */
    protected static function borrador($editor): int {
        return is_array($editor) ? (int) ($editor['itemid'] ?? 0) : 0;
    }

    /**
     * Índices de las lecciones rellenadas.
     *
     * @param array $d
     * @return array
     */
    public static function lecciones_usadas(array $d): array {
        $usadas = [];
        foreach ((array) ($d['l_titulo'] ?? []) as $i => $titulo) {
            if (trim((string) $titulo) !== '' || self::html(self::valor($d, 'l_contenido', $i)) !== '') {
                $usadas[] = $i;
            }
        }
        return $usadas;
    }

    /**
     * Índices de las preguntas rellenadas.
     *
     * @param array $d
     * @return array
     */
    public static function preguntas_usadas(array $d): array {
        $usadas = [];
        foreach ((array) ($d['p_texto'] ?? []) as $i => $texto) {
            $hayopcion = false;
            for ($j = 0; $j < self::OPCIONES; $j++) {
                $hayopcion = $hayopcion || trim((string) self::valor($d, 'p_opcion_' . $j, $i)) !== '';
            }
            if (trim((string) $texto) !== '' || $hayopcion) {
                $usadas[] = $i;
            }
        }
        return $usadas;
    }

    /**
     * Índices de las opciones rellenadas de una pregunta.
     *
     * @param array $d
     * @param int $i
     * @return array
     */
    public static function opciones_usadas(array $d, int $i): array {
        $usadas = [];
        for ($j = 0; $j < self::OPCIONES; $j++) {
            if (trim((string) self::valor($d, 'p_opcion_' . $j, $i)) !== '') {
                $usadas[] = $j;
            }
        }
        return $usadas;
    }

    /**
     * Convierte los datos del formulario en un paquete.
     *
     * @param array $d
     * @return paquete
     */
    public static function paquete(array $d): paquete {
        $p = new paquete();
        $audiencia = (string) ($d['audiencia'] ?? 'todos');
        if ($audiencia === 'departamentos') {
            $audiencia = 'departamentos: ' . trim((string) ($d['departamentos'] ?? ''));
        }
        $si = fn($campo) => !empty($d[$campo]) ? 'si' : 'no';
        $p->meta = [
            'codigo' => trim((string) ($d['codigo'] ?? '')),
            'titulo' => trim((string) ($d['titulo'] ?? '')),
            'categoria' => trim((string) ($d['categoria'] ?? '')),
            'version' => 1,
            'duracion' => (int) ($d['duracion'] ?? 0),
            'repetible' => $si('repetible'),
            'validez_meses' => (int) ($d['validez_meses'] ?? 0),
            'audiencia' => $audiencia,
            'notificar' => $si('notificar'),
            'destinatarios' => trim((string) ($d['destinatarios'] ?? '')),
            'notificar_responsable' => $si('notificar_responsable'),
            'nota_minima' => (int) ($d['nota_minima'] ?? 80),
            'intentos' => (int) ($d['intentos'] ?? 3),
            'preguntas' => (int) ($d['preguntas'] ?? 0),
            'idioma' => (string) ($d['idioma'] ?? 'es'),
        ];
        $p->introduccion = self::html($d['introduccion'] ?? null);
        $p->introduccionborrador = self::borrador($d['introduccion'] ?? null);
        $p->portadaborrador = (int) ($d['portada'] ?? 0);
        $traducir = !empty($d['traducir']) && ($d['idioma_tr'] ?? '') !== $p->meta['idioma'];
        $t = new paquete();
        $t->meta = ['titulo' => trim((string) ($d['titulo_tr'] ?? '')), 'idioma' => (string) ($d['idioma_tr'] ?? 'en')];
        $t->introduccion = self::html($d['introduccion_tr'] ?? null);
        $t->introduccionborrador = self::borrador($d['introduccion_tr'] ?? null);
        foreach (self::lecciones_usadas($d) as $i) {
            $p->lecciones[] = ['titulo' => trim((string) self::valor($d, 'l_titulo', $i)),
                'html' => self::html(self::valor($d, 'l_contenido', $i)), 'borrador' => self::borrador(self::valor($d, 'l_contenido', $i))];
            $t->lecciones[] = ['titulo' => trim((string) self::valor($d, 'l_titulo_tr', $i)),
                'html' => self::html(self::valor($d, 'l_contenido_tr', $i)),
                'borrador' => self::borrador(self::valor($d, 'l_contenido_tr', $i))];
        }
        foreach (self::preguntas_usadas($d) as $i) {
            $pregunta = ['texto' => trim((string) self::valor($d, 'p_texto', $i)), 'opciones' => [], 'retro' => []];
            $traducida = ['texto' => trim((string) self::valor($d, 'p_texto_tr', $i)), 'opciones' => [], 'retro' => []];
            foreach (self::opciones_usadas($d, $i) as $j) {
                $correcta = !empty(self::valor($d, 'p_correcta_' . $j, $i));
                $pregunta['opciones'][] = ['texto' => trim((string) self::valor($d, 'p_opcion_' . $j, $i)), 'correcta' => $correcta];
                $traducida['opciones'][] = ['texto' => trim((string) self::valor($d, 'p_opcion_tr_' . $j, $i)),
                    'correcta' => $correcta];
            }
            $retro = trim((string) self::valor($d, 'p_retro', $i));
            $pregunta['retro'] = $retro !== '' ? [$retro] : [];
            $retro = trim((string) self::valor($d, 'p_retro_tr', $i));
            $traducida['retro'] = $retro !== '' ? [$retro] : [];
            $p->preguntas[] = $pregunta;
            $t->preguntas[] = $traducida;
        }
        if ($traducir) {
            $p->traducciones[$t->meta['idioma']] = $t;
        }
        return $p;
    }

    /**
     * Valida los datos enviados.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        global $USER;
        $e = parent::validation($data, $files);
        $p = self::paquete($data);
        $p->validar();
        $lecciones = self::lecciones_usadas($data);
        $preguntas = self::preguntas_usadas($data);
        $campos = [
            'imp_codigo' => 'codigo', 'imp_titulo' => 'titulo', 'imp_duracion' => 'duracion', 'imp_version' => 'codigo',
            'imp_nota' => 'nota_minima', 'imp_intentos' => 'intentos', 'imp_validez' => 'validez_meses',
            'imp_validezrepetible' => 'repetible', 'imp_audiencia' => 'departamentos', 'imp_destinatarios' => 'destinatarios',
            'imp_sinlecciones' => 'l_titulo[0]', 'imp_pocaspreguntas' => 'p_texto[' . count($preguntas) . ']',
            'imp_preguntas' => 'preguntas', 'imp_idioma' => 'idioma',
        ];
        $porpregunta = ['imp_pregopciones', 'imp_pregsincorrecta', 'imp_pregmuchas', 'imp_pregtodas'];
        foreach ($p->errores as $error) {
            $campo = null;
            foreach ($campos as $clave => $destino) {
                if ($error === get_string($clave, 'local_aulasegura')) {
                    $campo = $destino;
                }
            }
            foreach ($porpregunta as $clave) {
                foreach ($preguntas as $n => $i) {
                    if ($error === get_string($clave, 'local_aulasegura', $n + 1)) {
                        $campo = 'p_texto[' . $i . ']';
                        $error = get_string($clave, 'local_aulasegura', $i + 1);
                    }
                }
            }
            $campo = $campo ?? 'codigo';
            if ($campo === 'p_texto[' . count($preguntas) . ']' && !isset($data['p_texto'][count($preguntas)])) {
                $campo = 'p_texto[0]';
            }
            $e[$campo] = isset($e[$campo]) ? $e[$campo] . ' ' . $error : $error;
        }
        if (empty($e['codigo']) && curso::vigente((string) $data['codigo'])) {
            $e['codigo'] = get_string('crear_existe', 'local_aulasegura');
        }
        foreach ($lecciones as $i) {
            if (trim((string) self::valor($data, 'l_titulo', $i)) === '') {
                $e['l_titulo[' . $i . ']'] = get_string('crear_faltatitulo', 'local_aulasegura');
            }
            if (self::html(self::valor($data, 'l_contenido', $i)) === '') {
                $e['l_contenido[' . $i . ']'] = get_string('crear_faltacontenido', 'local_aulasegura');
            }
        }
        foreach ($preguntas as $i) {
            if (trim((string) self::valor($data, 'p_texto', $i)) === '') {
                $e['p_texto[' . $i . ']'] = get_string('crear_faltaenunciado', 'local_aulasegura');
            }
            for ($j = 0; $j < self::OPCIONES; $j++) {
                if (!empty(self::valor($data, 'p_correcta_' . $j, $i)) && trim((string) self::valor($data, 'p_opcion_' . $j, $i)) === '') {
                    $e['p_grupo_' . $j . '[' . $i . ']'] = get_string('crear_correctavacia', 'local_aulasegura');
                }
            }
        }
        if (!empty($data['traducir'])) {
            $falta = get_string('crear_faltatraduccion', 'local_aulasegura');
            if (($data['idioma_tr'] ?? '') === ($data['idioma'] ?? '')) {
                $e['idioma_tr'] = get_string('crear_mismoidioma', 'local_aulasegura');
            }
            if (trim((string) ($data['titulo_tr'] ?? '')) === '') {
                $e['titulo_tr'] = $falta;
            }
            foreach ($lecciones as $i) {
                if (trim((string) self::valor($data, 'l_titulo_tr', $i)) === '') {
                    $e['l_titulo_tr[' . $i . ']'] = $falta;
                }
                if (self::html(self::valor($data, 'l_contenido_tr', $i)) === '') {
                    $e['l_contenido_tr[' . $i . ']'] = $falta;
                }
            }
            foreach ($preguntas as $i) {
                if (trim((string) self::valor($data, 'p_texto_tr', $i)) === '') {
                    $e['p_texto_tr[' . $i . ']'] = $falta;
                }
                foreach (self::opciones_usadas($data, $i) as $j) {
                    if (trim((string) self::valor($data, 'p_opcion_tr_' . $j, $i)) === '') {
                        $e['p_opcion_tr_' . $j . '[' . $i . ']'] = $falta;
                    }
                }
            }
        }
        $fs = get_file_storage();
        $contexto = \context_user::instance($USER->id);
        $areas = ['introduccion' => $data['introduccion'] ?? null, 'introduccion_tr' => $data['introduccion_tr'] ?? null];
        foreach ($lecciones as $i) {
            $areas['l_contenido[' . $i . ']'] = self::valor($data, 'l_contenido', $i);
            $areas['l_contenido_tr[' . $i . ']'] = self::valor($data, 'l_contenido_tr', $i);
        }
        foreach ($areas as $campo => $editor) {
            $borrador = self::borrador($editor);
            if (!$borrador) {
                continue;
            }
            foreach ($fs->get_area_files($contexto->id, 'user', 'draft', $borrador, 'id', false) as $f) {
                $ext = \core_text::strtolower(pathinfo($f->get_filename(), PATHINFO_EXTENSION));
                if (!in_array($ext, paquete::MEDIA, true)) {
                    $e[$campo] = get_string('imp_ficherotipo', 'local_aulasegura', s($f->get_filename()));
                }
            }
        }
        return $e;
    }

    /**
     * Copia los ficheros de un borrador a otro y ajusta las URL.
     *
     * @param int $destino
     * @param int $origen
     * @param string $html
     * @return string
     */
    public static function fusionar_borrador(int $destino, int $origen, string $html): string {
        global $USER, $CFG;
        if (!$origen || $origen === $destino || $html === '') {
            return $html;
        }
        $fs = get_file_storage();
        $contexto = \context_user::instance($USER->id);
        $base = $CFG->wwwroot . '/draftfile.php/' . $contexto->id . '/user/draft/';
        foreach ($fs->get_area_files($contexto->id, 'user', 'draft', $origen, 'id', false) as $f) {
            $nombre = $f->get_filename();
            $existente = $fs->get_file($contexto->id, 'user', 'draft', $destino, '/', $nombre);
            if ($existente && $existente->get_contenthash() === $f->get_contenthash()) {
                continue;
            }
            if ($existente) {
                $nuevo = $nombre;
                do {
                    $nuevo = 'tr-' . $nuevo;
                } while ($fs->file_exists($contexto->id, 'user', 'draft', $destino, '/', $nuevo));
                foreach ([rawurlencode($nombre) => rawurlencode($nuevo), $nombre => $nuevo] as $de => $a) {
                    $html = str_replace($base . $origen . '/' . $de, $base . $destino . '/' . $a, $html);
                }
                $nombre = $nuevo;
            }
            $fs->create_file_from_storedfile(['itemid' => $destino, 'filepath' => '/', 'filename' => $nombre], $f);
        }
        return str_replace($base . $origen . '/', $base . $destino . '/', $html);
    }

    /**
     * Prepara un paquete existente para editarlo en el formulario.
     *
     * @param paquete $p
     * @return paquete
     */
    public static function preparar(paquete $p): paquete {
        foreach ($p->traducciones as $t) {
            $t->introduccion = self::fusionar_borrador($p->introduccionborrador, $t->introduccionborrador, $t->introduccion);
            foreach ($t->lecciones as $k => $leccion) {
                $t->lecciones[$k]['html'] = self::fusionar_borrador(
                    (int) $p->lecciones[$k]['borrador'],
                    (int) $leccion['borrador'],
                    $leccion['html']
                );
            }
        }
        return $p;
    }
}
