<?php

require_once(__DIR__ . '/../../../config.php');

use local_aulasegura\informe;
use local_aulasegura\vista;

vista::pagina_admin('index.php', get_string('resumen', 'local_aulasegura'));
$contexto = context_system::instance();
\local_aulasegura\event\panel_consultado::create(['context' => $contexto, 'other' => ['pagina' => 'resumen']])->trigger();

$cursos = informe::resumen_cursos();
$filas = informe::usuarios();
$totalusuarios = count($filas);
$aldia = count(array_filter($filas, fn($f) => $f->asignados > 0 && $f->pendientes === 0));
$conpendientes = count(array_filter($filas, fn($f) => $f->pendientes > 0));
$validos = $DB->count_records('local_aulasegura_cert', ['estado' => \local_aulasegura\certificado::VALIDO]);
$notifs = $DB->count_records('local_aulasegura_notif');

echo $OUTPUT->header();
echo vista::pestanas('resumen');

$tarjeta = fn(string $titulo, $valor, string $clase = '') => html_writer::div(html_writer::div(
    html_writer::div(s($titulo), 'text-muted small') . html_writer::div((string) $valor, 'h2 mb-0 ' . $clase), 'card-body'),
    'card shadow-sm h-100');
echo html_writer::start_div('row mb-4');
foreach ([
    [get_string('usuarios', 'local_aulasegura'), $totalusuarios, ''],
    [get_string('usuariosaldia', 'local_aulasegura'), $aldia, 'text-success'],
    [get_string('usuariospendientes', 'local_aulasegura'), $conpendientes, $conpendientes ? 'text-warning' : ''],
    [get_string('certificadosvalidos', 'local_aulasegura'), $validos, ''],
    [get_string('notificaciones', 'local_aulasegura'), $notifs, ''],
] as [$t, $v, $c]) {
    echo html_writer::div($tarjeta($t, $v, $c), 'col-6 col-lg mb-3');
}
echo html_writer::end_div();

echo $OUTPUT->heading(get_string('cursos', 'local_aulasegura'), 3);
$tabla = new html_table();
$tabla->head = [get_string('curso', 'local_aulasegura'), get_string('codigo', 'local_aulasegura'),
    get_string('audiencia', 'local_aulasegura'), get_string('matriculados', 'local_aulasegura'),
    get_string('completados', 'local_aulasegura'), get_string('caducados', 'local_aulasegura'), '%'];
foreach ($cursos as $f) {
    $cfg = $f->cfg;
    $nombre = html_writer::link(new moodle_url('/course/view.php', ['id' => $cfg->courseid]), format_string($cfg->fullname));
    if (empty($cfg->activo)) {
        $nombre .= ' ' . html_writer::span(get_string('archivado', 'local_aulasegura'), 'badge bg-secondary');
    }
    $tabla->data[] = [$nombre, s($cfg->codigo) . ' v' . (int) $cfg->version, s(\local_aulasegura\curso::audiencia_texto((string) $cfg->audiencia)), $f->matriculados,
        $f->completados, $f->caducados, vista::barra($f->porcentaje) . html_writer::span($f->porcentaje . ' %', 'small')];
}
if (!$cursos) {
    echo html_writer::tag('p', get_string('sincursos', 'local_aulasegura'), ['class' => 'text-muted']);
} else {
    echo html_writer::table($tabla);
}
echo $OUTPUT->footer();
