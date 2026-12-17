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
 * Panel de formación: listado y búsqueda de certificados emitidos.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../config.php');

use local_aulasegura\certificado;
use local_aulasegura\curso;
use local_aulasegura\vista;

$texto = optional_param('q', '', PARAM_TEXT);
$codigocurso = optional_param('curso', '', PARAM_ALPHANUMEXT);
$estado = optional_param('estado', '', PARAM_ALPHA);
$pagina = optional_param('page', 0, PARAM_INT);
$exportar = optional_param('exportar', '', PARAM_ALPHA);
$porpagina = 50;
$params = array_filter(['q' => $texto, 'curso' => $codigocurso, 'estado' => $estado]);

require_login(null, false);
vista::pagina_admin('certificados.php', get_string('certificados', 'local_aulasegura'), $params);
$contexto = context_system::instance();

$where = ['1 = 1'];
$sqlparams = [];
if ($texto !== '') {
    $partes = [];
    foreach (['nombre', 'email', 'codigo', 'departamento'] as $i => $campo) {
        $partes[] = $DB->sql_like($campo, ':t' . $i, false, false);
        $sqlparams['t' . $i] = '%' . $DB->sql_like_escape($texto) . '%';
    }
    $where[] = '(' . implode(' OR ', $partes) . ')';
}
if ($codigocurso !== '') {
    $where[] = 'cursocodigo = :curso';
    $sqlparams['curso'] = $codigocurso;
}
if ($estado === 'caducapronto') {
    $where[] = 'estado = :estado AND fechacaducidad > :ahora AND fechacaducidad <= :limite';
    $sqlparams += ['estado' => certificado::VALIDO, 'ahora' => time(),
        'limite' => time() + \local_aulasegura\catalogo::DIAS_AVISO * DAYSECS];
} else if (in_array($estado, [certificado::VALIDO, certificado::CADUCADO, certificado::REVOCADO, certificado::SUSTITUIDO], true)) {
    $where[] = 'estado = :estado';
    $sqlparams['estado'] = $estado;
}
$condicion = implode(' AND ', $where);

if ($exportar !== '' && in_array($exportar, ['csv', 'excel', 'ods'], true)) {
    require_sesskey();
    vista::auditar('certificados', $exportar);
    $registros = $DB->get_recordset_select('local_aulasegura_cert', $condicion, $sqlparams, 'fechaemision DESC');
    $columnas = ['codigo' => get_string('codigo', 'local_aulasegura'), 'nombre' => get_string('nombre', 'local_aulasegura'),
        'email' => 'Email', 'departamento' => get_string('departamento', 'local_aulasegura'),
        'curso' => get_string('curso', 'local_aulasegura'), 'version' => 'v', 'nota' => get_string('nota', 'local_aulasegura'),
        'emision' => get_string('emision', 'local_aulasegura'), 'caducidad' => get_string('caducidad', 'local_aulasegura'),
        'estado' => get_string('estado', 'local_aulasegura'), 'motivo' => get_string('motivo', 'local_aulasegura')];
    \core\dataformat::download_data('aulasegura-certificados-' . date('Ymd'), $exportar, $columnas, $registros, function ($c) {
        return ['codigo' => $c->codigo, 'nombre' => vista::celda($c->nombre), 'email' => vista::celda($c->email),
            'departamento' => vista::celda($c->departamento),
            'curso' => vista::celda($c->cursocodigo . ' - ' . $c->cursotitulo), 'version' => $c->cursoversion, 'nota' => $c->nota,
            'emision' => date('Y-m-d H:i', (int) $c->fechaemision),
            'caducidad' => $c->fechacaducidad ? date('Y-m-d', (int) $c->fechacaducidad) : '',
            'estado' => get_string('estado_' . $c->estado, 'local_aulasegura'), 'motivo' => vista::celda($c->motivo)];
    });
    $registros->close();
    die();
}

vista::auditar('certificados');
$total = $DB->count_records_select('local_aulasegura_cert', $condicion, $sqlparams);
$registros = $DB->get_records_select(
    'local_aulasegura_cert',
    $condicion,
    $sqlparams,
    'fechaemision DESC, id DESC',
    '*',
    $pagina * $porpagina,
    $porpagina
);

echo $OUTPUT->header();
echo vista::pestanas('certificados');

$cursos = [];
foreach (curso::todos(false) as $cfg) {
    $cursos[$cfg->codigo] = $cfg->codigo . ' · ' . format_string($cfg->fullname);
}
$estados = [];
foreach ([certificado::VALIDO, certificado::CADUCADO, certificado::REVOCADO, certificado::SUSTITUIDO] as $e) {
    $estados[$e] = get_string('estado_' . $e, 'local_aulasegura');
    if ($e === certificado::VALIDO) {
        $estados['caducapronto'] = get_string('estado_caducapronto', 'local_aulasegura');
    }
}
echo html_writer::start_tag('form', ['method' => 'get', 'class' => 'row g-2 mb-3 align-items-end']);
echo html_writer::div(html_writer::empty_tag('input', ['type' => 'search', 'name' => 'q', 'value' => $texto,
    'class' => 'form-control', 'placeholder' => get_string('buscarcert', 'local_aulasegura')]), 'col-md-4');
echo html_writer::div(html_writer::select(
    $cursos,
    'curso',
    $codigocurso,
    ['' => get_string('todoslos', 'local_aulasegura')],
    ['class' => 'form-select custom-select']
), 'col-md-3');
echo html_writer::div(html_writer::select(
    $estados,
    'estado',
    $estado,
    ['' => get_string('todos', 'local_aulasegura')],
    ['class' => 'form-select custom-select']
), 'col-md-2');
echo html_writer::div(html_writer::empty_tag('input', ['type' => 'submit', 'class' => 'btn btn-primary',
    'value' => get_string('filtrar', 'local_aulasegura')]), 'col-md-1');
echo html_writer::end_tag('form');

$puedegestionar = has_capability('local/aulasegura:gestionar', $contexto);
$tabla = new html_table();
$tabla->head = [get_string('codigo', 'local_aulasegura'), get_string('titular', 'local_aulasegura'),
    get_string('curso', 'local_aulasegura'), get_string('emision', 'local_aulasegura'), get_string('caducidad', 'local_aulasegura'),
    get_string('nota', 'local_aulasegura'), get_string('estado', 'local_aulasegura'), ''];
foreach ($registros as $c) {
    $acciones = html_writer::link(
        new moodle_url('/local/aulasegura/certificado.php', ['id' => $c->id]),
        get_string('pdf', 'local_aulasegura')
    );
    if ($puedegestionar && $c->estado === certificado::VALIDO) {
        $acciones .= ' · ' . html_writer::link(
            new moodle_url('/local/aulasegura/admin/revocar.php', ['id' => $c->id]),
            get_string('revocar', 'local_aulasegura'),
            ['class' => 'text-danger']
        );
    }
    $tabla->data[] = [
        html_writer::tag('code', s($c->codigo), ['class' => 'text-nowrap']),
        html_writer::link(new moodle_url('/local/aulasegura/admin/usuario.php', ['id' => $c->userid]), s($c->nombre))
            . html_writer::div(s($c->departamento), 'small text-muted'),
        s($c->cursocodigo) . ' v' . (int) $c->cursoversion,
        vista::fecha((int) $c->fechaemision),
        vista::fecha((int) $c->fechacaducidad),
        (int) $c->nota . ' %',
        vista::estado($c->estado),
        $acciones,
    ];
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
echo vista::pie();
