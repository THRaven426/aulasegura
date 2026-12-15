<?php

require_once(__DIR__ . '/../../../config.php');

use local_aulasegura\curso;
use local_aulasegura\vista;

vista::pagina_admin('cursos.php', get_string('cursos', 'local_aulasegura'));
$contexto = context_system::instance();
$puedegestionar = has_capability('local/aulasegura:gestionar', $contexto);
$puedeimportar = has_capability('local/aulasegura:importar', $contexto);
$fs = get_file_storage();

echo $OUTPUT->header();
echo vista::pestanas('cursos');

$tabla = new html_table();
$tabla->head = [get_string('curso', 'local_aulasegura'), get_string('codigo', 'local_aulasegura'),
    get_string('duracion', 'local_aulasegura'), get_string('audiencia', 'local_aulasegura'),
    get_string('repetible', 'local_aulasegura'), get_string('validez', 'local_aulasegura'),
    get_string('notificarhabilitado', 'local_aulasegura'), get_string('origen', 'local_aulasegura'), ''];
$configurados = [];
foreach (curso::todos(false) as $cfg) {
    $configurados[$cfg->courseid] = true;
    $acciones = [html_writer::link(new moodle_url('/course/view.php', ['id' => $cfg->courseid]), get_string('ver', 'local_aulasegura'))];
    if ($puedegestionar) {
        $acciones[] = html_writer::link(new moodle_url('/local/aulasegura/admin/curso.php', ['courseid' => $cfg->courseid]),
            get_string('configurar', 'local_aulasegura'));
    }
    if (has_capability('moodle/course:update', context_course::instance($cfg->courseid))) {
        $acciones[] = html_writer::link(new moodle_url('/course/edit.php', ['id' => $cfg->courseid]),
            get_string('editarmoodle', 'local_aulasegura'));
    }
    if ($puedeimportar) {
        $paquetes = $fs->get_area_files($contexto->id, 'local_aulasegura', 'paquetes', $cfg->courseid, 'timecreated DESC', false);
        foreach ($paquetes as $f) {
            $url = moodle_url::make_pluginfile_url($contexto->id, 'local_aulasegura', 'paquetes', $cfg->courseid, '/',
                $f->get_filename(), true);
            $acciones[] = html_writer::link($url, get_string('paquete', 'local_aulasegura'), ['title' => $f->get_filename()]);
            break;
        }
        $acciones[] = html_writer::link(new moodle_url('/local/aulasegura/admin/exportar.php', ['id' => $cfg->courseid,
            'sesskey' => sesskey()]), get_string('crear_descargarpaquete', 'local_aulasegura'));
    }
    $nombre = format_string($cfg->fullname);
    if (empty($cfg->activo)) {
        $nombre .= ' ' . html_writer::span(get_string('archivado', 'local_aulasegura'), 'badge bg-secondary');
    }
    $tabla->data[] = [
        $nombre,
        s($cfg->codigo) . ' v' . (int) $cfg->version,
        get_string('minutos', 'local_aulasegura', $cfg->duracion),
        s(\local_aulasegura\curso::audiencia_texto((string) $cfg->audiencia)),
        $cfg->repetible ? get_string('yes') : get_string('no'),
        $cfg->validez ? get_string('meses', 'local_aulasegura', $cfg->validez) : '-',
        $cfg->notificar ? get_string('yes') : get_string('no'),
        get_string_manager()->string_exists('origen_' . $cfg->origen, 'local_aulasegura')
            ? get_string('origen_' . $cfg->origen, 'local_aulasegura') : s($cfg->origen),
        implode(' · ', $acciones),
    ];
}
echo html_writer::table($tabla);

if ($puedegestionar) {
    $otros = $DB->get_records_select('course', 'id <> ?', [SITEID], 'fullname', 'id, fullname, shortname, visible');
    $otros = array_filter($otros, fn($c) => empty($configurados[$c->id]));
    if ($otros) {
        echo $OUTPUT->heading(get_string('cursossinconfigurar', 'local_aulasegura'), 4);
        echo html_writer::tag('p', get_string('cursossinconfigurar_desc', 'local_aulasegura'), ['class' => 'text-muted']);
        $lista = [];
        foreach ($otros as $c) {
            $lista[] = format_string($c->fullname) . ' (' . s($c->shortname) . ') · ' .
                html_writer::link(new moodle_url('/local/aulasegura/admin/curso.php', ['courseid' => $c->id]),
                    get_string('activarcurso', 'local_aulasegura'));
        }
        echo html_writer::alist($lista);
    }
}
$categoria = core_course_category::get_default();
echo html_writer::div(
    (has_capability('moodle/course:create', $categoria->get_context())
        ? html_writer::link(new moodle_url('/course/edit.php', ['category' => $categoria->id]),
        get_string('crearcursomanual', 'local_aulasegura'), ['class' => 'btn btn-outline-primary me-2 mr-2']) : '') .
    ($puedeimportar ? html_writer::link(new moodle_url('/local/aulasegura/admin/importar.php'),
        get_string('importar', 'local_aulasegura'), ['class' => 'btn btn-primary']) : ''), 'mt-3');
echo $OUTPUT->footer();
