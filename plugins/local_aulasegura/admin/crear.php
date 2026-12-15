<?php

require_once(__DIR__ . '/../../../config.php');

use local_aulasegura\form\crear;
use local_aulasegura\importador\constructor;
use local_aulasegura\vista;

vista::pagina_admin('crear.php', get_string('crearcurso', 'local_aulasegura'));
$contexto = context_system::instance();
require_capability('local/aulasegura:importar', $contexto);
core_php_time_limit::raise(600);
raise_memory_limit(MEMORY_EXTRA);

$hecho = optional_param('hecho', 0, PARAM_INT);
$form = new crear();
if ($form->is_cancelled()) {
    redirect(new moodle_url('/local/aulasegura/admin/cursos.php'));
}
$error = null;
if ($datos = $form->get_data()) {
    $p = crear::preparar(crear::paquete((array) $datos));
    $p->validar();
    if ($p->valido()) {
        try {
            $r = constructor::construir($p, constructor::CREAR);
            redirect(new moodle_url('/local/aulasegura/admin/crear.php', ['hecho' => $r['courseid']]));
        } catch (moodle_exception $e) {
            $error = $e->getMessage();
        }
    } else {
        $error = html_writer::alist(array_map('s', $p->errores));
    }
}

echo $OUTPUT->header();
echo vista::pestanas('crear');
if ($hecho && ($cfg = \local_aulasegura\curso::por_curso($hecho))) {
    $curso = get_course($hecho);
    $enlaces = [
        html_writer::link(new moodle_url('/course/view.php', ['id' => $hecho]), get_string('crear_vercurso', 'local_aulasegura'),
            ['class' => 'btn btn-primary']),
        html_writer::link(new moodle_url('/local/aulasegura/admin/exportar.php', ['id' => $hecho, 'sesskey' => sesskey()]),
            get_string('crear_descargarpaquete', 'local_aulasegura'), ['class' => 'btn btn-outline-secondary']),
        html_writer::link(new moodle_url('/local/aulasegura/admin/crear.php'), get_string('crear_otro', 'local_aulasegura'),
            ['class' => 'btn btn-link']),
    ];
    echo $OUTPUT->notification(get_string('crear_hecho', 'local_aulasegura', format_string($curso->fullname)), 'success', false);
    echo html_writer::div(implode(' ', $enlaces), 'd-flex flex-wrap gap-2 mb-4');
} else {
    echo html_writer::tag('p', get_string('crear_intro', 'local_aulasegura'), ['class' => 'lead']);
    if ($error !== null) {
        echo $OUTPUT->notification($error, 'error', false);
    }
    $form->display();
}
echo $OUTPUT->footer();
