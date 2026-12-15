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
 * Panel de formación: estado de la formación por usuario.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../config.php');

use local_aulasegura\informe;
use local_aulasegura\vista;

$texto = optional_param('q', '', PARAM_TEXT);
$departamento = optional_param('dep', '', PARAM_TEXT);
$filtro = optional_param('filtro', '', PARAM_ALPHA);
$pagina = optional_param('page', 0, PARAM_INT);
$exportar = optional_param('exportar', '', PARAM_ALPHA);
$porpagina = 50;
$params = array_filter(['q' => $texto, 'dep' => $departamento, 'filtro' => $filtro]);

require_login(null, false);
vista::pagina_admin('usuarios.php', get_string('usuarios', 'local_aulasegura'), $params);
$cursos = informe::cursos_obligatorios();

if ($exportar !== '' && in_array($exportar, ['csv', 'excel', 'ods'], true)) {
    require_sesskey();
    vista::auditar('usuarios', $exportar);
    $columnas = ['nombre' => get_string('nombre', 'local_aulasegura'), 'email' => 'Email',
        'departamento' => get_string('departamento', 'local_aulasegura'), 'pendientes' => get_string('pendientes', 'local_aulasegura')];
    foreach ($cursos as $cfg) {
        $columnas['c' . $cfg->courseid] = $cfg->codigo;
        $columnas['f' . $cfg->courseid] = $cfg->codigo . ' ' . get_string('emision', 'local_aulasegura');
    }
    $filas = informe::usuarios($texto, $departamento, $filtro);
    $datos = [];
    foreach ($filas as $f) {
        $d = ['nombre' => vista::celda(fullname($f->usuario)), 'email' => vista::celda($f->usuario->email),
            'departamento' => vista::celda($f->usuario->department),
            'pendientes' => $f->pendientes];
        foreach ($cursos as $cfg) {
            $e = $f->cursos[$cfg->courseid];
            $d['c' . $cfg->courseid] = $e ? get_string('estado_' . $e['estado'], 'local_aulasegura') : get_string('noasignado', 'local_aulasegura');
            $d['f' . $cfg->courseid] = $e && $e['cert'] ? date('Y-m-d', (int) $e['cert']->fechaemision) : '';
        }
        $datos[] = $d;
    }
    \core\dataformat::download_data('aulasegura-usuarios-' . date('Ymd'), $exportar, $columnas, new ArrayIterator($datos));
    die();
}

vista::auditar('usuarios');
$total = 0;
$filas = informe::usuarios($texto, $departamento, $filtro, $pagina * $porpagina, $porpagina, $total);

echo $OUTPUT->header();
echo vista::pestanas('usuarios');

echo html_writer::start_tag('form', ['method' => 'get', 'class' => 'row g-2 mb-3 align-items-end']);
echo html_writer::div(html_writer::empty_tag('input', ['type' => 'search', 'name' => 'q', 'value' => $texto,
    'class' => 'form-control', 'placeholder' => get_string('buscar', 'local_aulasegura')]), 'col-md-4');
echo html_writer::div(html_writer::select(
    informe::departamentos(),
    'dep',
    $departamento,
    ['' => get_string('todoslosdepartamentos', 'local_aulasegura')],
    ['class' => 'form-select custom-select']
), 'col-md-3');
echo html_writer::div(html_writer::select(
    ['pendientes' => get_string('conpendientes', 'local_aulasegura'),
    'aldia' => get_string('aldia', 'local_aulasegura')],
    'filtro',
    $filtro,
    ['' => get_string('todos', 'local_aulasegura')],
    ['class' => 'form-select custom-select']
), 'col-md-2');
echo html_writer::div(html_writer::empty_tag('input', ['type' => 'submit', 'class' => 'btn btn-primary',
    'value' => get_string('filtrar', 'local_aulasegura')]), 'col-md-1');
echo html_writer::end_tag('form');

$tabla = new html_table();
$tabla->head = [get_string('nombre', 'local_aulasegura'), get_string('departamento', 'local_aulasegura')];
foreach ($cursos as $cfg) {
    $tabla->head[] = html_writer::span(s($cfg->codigo), '', ['title' => format_string($cfg->fullname)]);
}
$tabla->head[] = get_string('ultimoacceso', 'local_aulasegura');
foreach ($filas as $f) {
    $u = $f->usuario;
    $celda = html_writer::link(new moodle_url('/local/aulasegura/admin/usuario.php', ['id' => $u->id]), s(fullname($u)))
        . html_writer::div(s($u->email), 'small text-muted');
    if ($u->suspended) {
        $celda .= ' ' . html_writer::span(get_string('suspendido', 'local_aulasegura'), 'badge bg-dark');
    }
    $fila = [$celda, s($u->department)];
    foreach ($cursos as $cfg) {
        $e = $f->cursos[$cfg->courseid];
        $fila[] = $e ? vista::estado($e['estado']) : html_writer::span('—', 'text-muted', ['title' => get_string('noasignado', 'local_aulasegura')]);
    }
    $fila[] = $u->lastaccess ? userdate($u->lastaccess, get_string('strftimedatetimeshort', 'core_langconfig')) : '-';
    $tabla->data[] = $fila;
}
echo html_writer::div(get_string((int) $total === 1 ? 'totalresultado' : 'totalresultados', 'local_aulasegura', $total), 'small text-muted mb-2');
echo html_writer::table($tabla);
echo $OUTPUT->paging_bar($total, $pagina, $porpagina, new moodle_url($PAGE->url));
echo $OUTPUT->download_dataformat_selector(
    get_string('exportar', 'local_aulasegura'),
    $PAGE->url->out_omit_querystring(),
    'exportar',
    $params + ['sesskey' => sesskey()]
);
echo $OUTPUT->footer();
