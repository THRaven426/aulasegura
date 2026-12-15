<?php

require_once(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/formslib.php');

use local_aulasegura\importador\constructor;
use local_aulasegura\importador\paquete;
use local_aulasegura\vista;

vista::pagina_admin('importar.php', get_string('importar', 'local_aulasegura'));
$contexto = context_system::instance();
require_capability('local/aulasegura:importar', $contexto);
core_php_time_limit::raise(600);
raise_memory_limit(MEMORY_EXTRA);

const MODOS = [constructor::CREAR, constructor::NUEVA_VERSION, constructor::REEMPLAZAR];

$form = new class($PAGE->url) extends moodleform {
    protected function definition() {
        $mform = $this->_form;
        $mform->addElement('filepicker', 'paquete', get_string('paquetezip', 'local_aulasegura'), null,
            ['accepted_types' => ['.zip'], 'maxbytes' => 0]);
        $mform->addRule('paquete', null, 'required', null, 'client');
        $mform->addElement('select', 'modo', get_string('modoimportacion', 'local_aulasegura'), [
            constructor::CREAR => get_string('modo_crear', 'local_aulasegura'),
            constructor::NUEVA_VERSION => get_string('modo_nueva_version', 'local_aulasegura'),
            constructor::REEMPLAZAR => get_string('modo_reemplazar', 'local_aulasegura'),
        ]);
        $mform->addHelpButton('modo', 'modoimportacion', 'local_aulasegura');
        $this->add_action_buttons(false, get_string('vistaprevia', 'local_aulasegura'));
    }
};

$zipborrador = function(int $borrador): ?stored_file {
    global $USER;
    $fs = get_file_storage();
    $ficheros = $fs->get_area_files(context_user::instance($USER->id)->id, 'user', 'draft', $borrador, 'id DESC', false);
    foreach ($ficheros as $f) {
        if (core_text::strtolower(pathinfo($f->get_filename(), PATHINFO_EXTENSION)) === 'zip') {
            return $f;
        }
    }
    return null;
};
$huella = fn(stored_file $f, int $borrador) => hash_hmac('sha256', $f->get_contenthash() . '|' . $borrador, sesskey());
$cargar = function(stored_file $f): array {
    $tmp = make_request_directory() . '/paquete.zip';
    $f->copy_content_to($tmp);
    return [paquete::desde_zip($tmp), $tmp];
};

$vistaprevia = function(paquete $p): string {
    global $OUTPUT;
    $r = $p->resumen();
    $html = '';
    $titulos = $p->variantes(fn($x) => $x->meta('titulo', ''));
    $cabecera = html_writer::tag('h4', s($r['titulo'] ?: '-'), ['class' => 'card-title mb-1']);
    foreach ($titulos as $idioma => $titulo) {
        if ($idioma !== $p->idioma()) {
            $cabecera .= html_writer::div(html_writer::span(s($idioma), 'badge bg-secondary me-1') . s($titulo), 'text-muted small');
        }
    }
    $datos = [
        get_string('codigo', 'local_aulasegura') => html_writer::tag('code', s($r['codigo'])) . ' v' . (int) $r['version'],
        get_string('res_idiomas', 'local_aulasegura') => implode(' ', array_map(fn($l) => html_writer::span(s($l),
            'badge text-bg-primary'), $p->idiomas())),
        get_string('res_duracion', 'local_aulasegura') => get_string('minutos', 'local_aulasegura', $r['duracion'])
            . html_writer::span(' (' . get_string('res_estimado', 'local_aulasegura') . ': '
            . get_string('minutos', 'local_aulasegura', $r['estimado']) . ')', 'text-muted'),
        get_string('res_lecciones', 'local_aulasegura') => (int) $r['lecciones'],
        get_string('res_preguntas', 'local_aulasegura') => (int) $r['preguntas'] . ((int) $p->meta('preguntas', 0) > 0
            ? ' ' . html_writer::span('(' . get_string('vp_porintento', 'local_aulasegura', (int) $p->meta('preguntas')) . ')',
            'text-muted') : ''),
        get_string('res_ficheros', 'local_aulasegura') => (int) $r['ficheros'],
        get_string('notaminima', 'local_aulasegura') => (int) $p->meta('nota_minima', 80) . ' %',
        get_string('audiencia', 'local_aulasegura') => s(\local_aulasegura\curso::audiencia_texto((string) $p->meta('audiencia',
            'todos'))),
    ];
    $dl = '';
    foreach ($datos as $k => $v) {
        $dl .= html_writer::tag('dt', $k, ['class' => 'col-sm-4']) . html_writer::tag('dd', $v, ['class' => 'col-sm-8 mb-1']);
    }
    $cuerpo = $cabecera . html_writer::tag('dl', $dl, ['class' => 'row mt-3 mb-0']);
    $html .= html_writer::div(html_writer::div($cuerpo, 'card-body'), 'card mb-3');

    if ($p->lecciones) {
        $tabla = new html_table();
        $tabla->attributes['class'] = 'generaltable table-sm';
        $tabla->head = ['#', get_string('vp_leccion', 'local_aulasegura'), get_string('vp_imagenes', 'local_aulasegura'),
            get_string('vp_videos', 'local_aulasegura'), get_string('vp_audios', 'local_aulasegura')];
        foreach ($p->lecciones as $k => $l) {
            $m = paquete::medios($l);
            $titulo = s($l['titulo']);
            foreach ($p->traducciones as $idioma => $t) {
                if (isset($t->lecciones[$k])) {
                    $titulo .= html_writer::div(html_writer::span(s($idioma), 'badge bg-secondary me-1') . s($t->lecciones[$k]['titulo']),
                        'small text-muted');
                }
            }
            $tabla->data[] = [$k + 1, $titulo, $m['imagenes'] ?: '-', $m['videos'] ?: '-', $m['audios'] ?: '-'];
        }
        $html .= $OUTPUT->heading(get_string('res_lecciones', 'local_aulasegura'), 4) . html_writer::table($tabla);
    }
    foreach ($p->errores as $e) {
        $html .= $OUTPUT->notification($e, 'error', false);
    }
    foreach ($p->avisos as $a) {
        $html .= $OUTPUT->notification($a, 'warning', false);
    }
    return $html;
};

$ayuda = function(): string {
    global $OUTPUT;
    $plantilla = html_writer::link(new moodle_url('/local/aulasegura/admin/plantilla.php'),
        $OUTPUT->pix_icon('f/archive', '') . get_string('descargarplantilla', 'local_aulasegura'), ['class' => 'btn btn-outline-secondary']);
    $crear = html_writer::link(new moodle_url('/local/aulasegura/admin/crear.php'), get_string('crearcurso', 'local_aulasegura'),
        ['class' => 'btn btn-link']);
    return html_writer::div(get_string('importar_ayuda', 'local_aulasegura')
        . html_writer::div($plantilla . ' ' . $crear, 'd-flex flex-wrap gap-2 mt-2'), 'alert alert-light border mb-4');
};

$accion = optional_param('accion', '', PARAM_ALPHA);
echo $OUTPUT->header();
echo vista::pestanas('importar');

if ($accion === 'confirmar') {
    require_sesskey();
    $borrador = required_param('borrador', PARAM_INT);
    $modo = required_param('modo', PARAM_ALPHAEXT);
    $f = in_array($modo, MODOS, true) ? $zipborrador($borrador) : null;
    $esperada = $SESSION->local_aulasegura_importar[$borrador] ?? '';
    if (!$f || $esperada === '' || !hash_equals($esperada, $huella($f, $borrador))) {
        echo $OUTPUT->notification(get_string('imp_caducado', 'local_aulasegura'), 'error', false);
    } else {
        [$p, $tmp] = $cargar($f);
        if (!$p->valido()) {
            echo $vistaprevia($p);
        } else {
            try {
                $resultado = constructor::construir($p, $modo, $tmp);
                unset($SESSION->local_aulasegura_importar[$borrador]);
                get_file_storage()->delete_area_files(context_user::instance($USER->id)->id, 'user', 'draft', $borrador);
                foreach ($resultado['acciones'] as $a) {
                    echo $OUTPUT->notification($a, 'info', false);
                }
                foreach ($p->avisos as $a) {
                    echo $OUTPUT->notification($a, 'warning', false);
                }
                echo $OUTPUT->notification(get_string('importado', 'local_aulasegura', $resultado['url']), 'success', false);
                echo html_writer::link(new moodle_url('/course/view.php', ['id' => $resultado['courseid']]),
                    get_string('crear_vercurso', 'local_aulasegura'), ['class' => 'btn btn-primary me-2']);
                echo html_writer::link($PAGE->url, get_string('importarotro', 'local_aulasegura'), ['class' => 'btn btn-link']);
                echo $OUTPUT->footer();
                exit;
            } catch (moodle_exception $e) {
                echo $OUTPUT->notification($e->getMessage(), 'error', false);
            }
        }
    }
} else if ($datos = $form->get_data()) {
    $borrador = (int) $datos->paquete;
    $f = $zipborrador($borrador);
    if ($f) {
        [$p, $tmp] = $cargar($f);
        echo $OUTPUT->heading(get_string('vistaprevia', 'local_aulasegura'), 3);
        echo $vistaprevia($p);
        if ($p->valido()) {
            if (!isset($SESSION->local_aulasegura_importar) || !is_array($SESSION->local_aulasegura_importar)) {
                $SESSION->local_aulasegura_importar = [];
            }
            $SESSION->local_aulasegura_importar[$borrador] = $huella($f, $borrador);
            $existe = \local_aulasegura\curso::vigente((string) $p->meta('codigo'));
            if ($existe && $datos->modo === constructor::CREAR) {
                echo $OUTPUT->notification(get_string('vp_existe', 'local_aulasegura', s($p->meta('codigo'))), 'warning', false);
            }
            echo $OUTPUT->notification(get_string('paquetevalido', 'local_aulasegura'), 'success', false);
            $boton = html_writer::start_tag('form', ['method' => 'post', 'action' => $PAGE->url->out(false), 'class' => 'd-inline']);
            foreach (['accion' => 'confirmar', 'borrador' => $borrador, 'modo' => $datos->modo, 'sesskey' => sesskey()] as $k => $v) {
                $boton .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => $k, 'value' => $v]);
            }
            $boton .= html_writer::tag('button', get_string('importarconfirmar', 'local_aulasegura', get_string('modo_' . $datos->modo,
                'local_aulasegura')), ['type' => 'submit', 'class' => 'btn btn-primary']);
            $boton .= html_writer::end_tag('form');
            echo html_writer::div($boton . ' ' . html_writer::link($PAGE->url, get_string('cancel'), ['class' => 'btn btn-secondary']),
                'd-flex gap-2 mb-4');
            echo $OUTPUT->footer();
            exit;
        }
    }
}
echo $ayuda();
$form->display();
echo $OUTPUT->footer();
