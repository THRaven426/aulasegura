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
 * Panel de formación: personas y su estado de formación.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../config.php');

use local_aulasegura\acciones;
use local_aulasegura\informe;
use local_aulasegura\progreso;
use local_aulasegura\vista;

$filtros = [
    'q' => optional_param('q', '', PARAM_TEXT),
    'dep' => optional_param('dep', '', PARAM_TEXT),
    'estado' => optional_param('estado', '', PARAM_ALPHA),
    'curso' => optional_param('curso', 0, PARAM_INT),
    'cuenta' => optional_param('cuenta', '', PARAM_ALPHANUMEXT),
    'situacion' => optional_param('situacion', 'activos', PARAM_ALPHA),
    'agrupar' => optional_param('agrupar', '', PARAM_ALPHA),
];
// Compatibilidad con los enlaces antiguos (?filtro=pendientes|aldia).
$antiguo = optional_param('filtro', '', PARAM_ALPHA);
if ($filtros['estado'] === '' && in_array($antiguo, ['pendientes', 'aldia'], true)) {
    $filtros['estado'] = $antiguo;
}
if (!in_array($filtros['estado'], informe::ESTADOS_PERSONA, true)) {
    $filtros['estado'] = '';
}
if (!in_array($filtros['situacion'], ['activos', 'suspendidos', 'todos'], true)) {
    $filtros['situacion'] = 'activos';
}
if (!in_array($filtros['agrupar'], ['', 'dep', 'estado'], true)) {
    $filtros['agrupar'] = '';
}
$pagina = optional_param('page', 0, PARAM_INT);
$porpagina = optional_param('porpagina', 0, PARAM_INT);
if (!in_array($porpagina, informe::POR_PAGINA, true)) {
    $porpagina = (int) get_user_preferences('local_aulasegura_porpagina', 25);
    $porpagina = in_array($porpagina, informe::POR_PAGINA, true) ? $porpagina : 25;
} else {
    set_user_preference('local_aulasegura_porpagina', $porpagina);
}
$exportar = optional_param('exportar', '', PARAM_ALPHA);
$accion = optional_param('accion', '', PARAM_ALPHA);
$params = array_filter($filtros + ['porpagina' => $porpagina], fn($v) => $v !== '' && $v !== 0 && $v !== 'activos');

require_login(null, false);
vista::pagina_admin('usuarios.php', get_string('usuarios', 'local_aulasegura'), $params);
$contexto = context_system::instance();
$puedegestionar = has_capability('local/aulasegura:gestionar', $contexto);
$cursos = informe::cursos_obligatorios();

if ($accion !== '') {
    require_sesskey();
    require_capability('local/aulasegura:gestionar', $contexto);
    $ids = optional_param_array('usuarios', [], PARAM_INT);
    $volver = new moodle_url($PAGE->url, ['page' => $pagina]);
    if (!$ids) {
        redirect($volver, get_string('nadaseleccionado', 'local_aulasegura'), null, \core\output\notification::NOTIFY_INFO);
    }
    if ($accion === 'recordar') {
        $r = acciones::recordar($ids);
        redirect(
            $volver,
            get_string('recordatorios_hecho', 'local_aulasegura', (object) $r),
            null,
            \core\output\notification::NOTIFY_INFO
        );
    }
    if ($accion === 'matricular') {
        $destino = optional_param('destino', 0, PARAM_INT);
        if (!$destino) {
            redirect($volver, get_string('eligecurso', 'local_aulasegura'), null, \core\output\notification::NOTIFY_INFO);
        }
        $n = acciones::matricular($destino, $ids);
        redirect($volver, get_string('matricular_hecho', 'local_aulasegura', $n), null, \core\output\notification::NOTIFY_SUCCESS);
    }
}

if ($exportar !== '' && in_array($exportar, ['csv', 'excel', 'ods'], true)) {
    require_sesskey();
    vista::auditar('usuarios', $exportar);
    $columnas = ['nombre' => get_string('nombre', 'local_aulasegura'), 'email' => 'Email',
        'departamento' => get_string('departamento', 'local_aulasegura'), 'cuenta' => get_string('cuenta', 'local_aulasegura'),
        'estado' => get_string('estado', 'local_aulasegura'), 'pendientes' => get_string('pendientes', 'local_aulasegura')];
    foreach ($cursos as $cfg) {
        $columnas['c' . $cfg->courseid] = $cfg->codigo;
        $columnas['f' . $cfg->courseid] = $cfg->codigo . ' ' . get_string('emision', 'local_aulasegura');
    }
    $datos = [];
    foreach (informe::usuarios($filtros) as $f) {
        $d = ['nombre' => vista::celda(fullname($f->usuario)), 'email' => vista::celda($f->usuario->email),
            'departamento' => vista::celda($f->usuario->department),
            'cuenta' => vista::celda(\local_aulasegura\audiencia::nombre_metodo($f->usuario->auth)),
            'estado' => get_string('persona_' . $f->estado, 'local_aulasegura'),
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
$filas = informe::usuarios($filtros, $pagina * $porpagina, $porpagina, $total);
$todas = informe::usuarios(['situacion' => 'activos']);
$resumen = array_fill_keys(informe::ESTADOS_PERSONA, 0);
foreach ($todas as $f) {
    $resumen[$f->estado]++;
}

$acciones = [];
if (has_capability('moodle/user:create', $contexto)) {
    $acciones[] = vista::boton(new moodle_url('/user/editadvanced.php', ['id' => -1]), get_string('anadirusuario', 'local_aulasegura'), true);
}
vista::cabecera_datos(get_string('usuarios_subtitulo', 'local_aulasegura', (object) ['total' => count($todas),
    'aldia' => $resumen['aldia'], 'pendientes' => $resumen['pendientes'] + $resumen['caducados'],
    'sincursos' => $resumen['sincursos']]), $acciones);

echo $OUTPUT->header();
echo vista::pestanas('usuarios');

// Filtros.
$select = fn(string $nombre, array $opciones, $valor, string $todos, string $etiqueta) => html_writer::div(
    html_writer::label($etiqueta, 'aulasegura-f-' . $nombre, false, ['class' => 'visually-hidden'])
    . html_writer::select(
        $opciones,
        $nombre,
        $valor,
        $todos === '' ? false : ['' => $todos],
        ['class' => 'form-select', 'id' => 'aulasegura-f-' . $nombre, 'data-aulasegura-auto' => 1]
    ),
    'aulasegura-filtro-campo'
);
$opcursos = [];
foreach ($cursos as $cfg) {
    $opcursos[$cfg->courseid] = $cfg->codigo . ' · ' . format_string($cfg->fullname);
}
$opestados = [];
foreach (informe::ESTADOS_PERSONA as $e) {
    $opestados[$e] = get_string('persona_' . $e . '_filtro', 'local_aulasegura');
}
echo html_writer::start_tag('form', ['method' => 'get', 'class' => 'aulasegura-filtros-form', 'id' => 'aulasegura-filtros']);
echo html_writer::div(
    html_writer::label(get_string('buscar', 'local_aulasegura'), 'aulasegura-f-q', false, ['class' => 'visually-hidden'])
    . html_writer::empty_tag('input', ['type' => 'search', 'name' => 'q', 'id' => 'aulasegura-f-q', 'value' => $filtros['q'],
        'class' => 'form-control', 'placeholder' => get_string('buscarpersona', 'local_aulasegura')]),
    'aulasegura-filtro-campo aulasegura-filtro-texto'
);
echo $select(
    'dep',
    informe::departamentos(),
    $filtros['dep'],
    get_string('todoslosdepartamentos', 'local_aulasegura'),
    get_string('departamento', 'local_aulasegura')
);
echo $select('estado', $opestados, $filtros['estado'], get_string('cualquierestado', 'local_aulasegura'), get_string('estado', 'local_aulasegura'));
echo $select('curso', $opcursos, $filtros['curso'] ?: '', get_string('todosloscursos', 'local_aulasegura'), get_string('curso', 'local_aulasegura'));
echo $select(
    'cuenta',
    informe::cuentas(),
    $filtros['cuenta'],
    get_string('cualquiercuenta', 'local_aulasegura'),
    get_string('cuenta', 'local_aulasegura')
);
echo $select('situacion', ['activos' => get_string('situacion_activos', 'local_aulasegura'),
    'suspendidos' => get_string('situacion_suspendidos', 'local_aulasegura'),
    'todos' => get_string('situacion_todos', 'local_aulasegura')], $filtros['situacion'], '', get_string('situacion', 'local_aulasegura'));
if ($filtros['agrupar'] !== '') {
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'agrupar', 'value' => $filtros['agrupar']]);
}
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'porpagina', 'value' => $porpagina]);
$botones = html_writer::tag('button', get_string('filtrar', 'local_aulasegura'), ['type' => 'submit', 'class' => 'btn btn-primary']);
if (array_filter($filtros, fn($v) => $v !== '' && $v !== 0 && $v !== 'activos')) {
    $botones .= html_writer::link(
        new moodle_url('/local/aulasegura/admin/usuarios.php'),
        get_string('limpiarfiltros', 'local_aulasegura'),
        ['class' => 'btn btn-outline-primary']
    );
}
echo html_writer::div($botones, 'aulasegura-filtros-botones');
echo html_writer::end_tag('form');

// Agrupar y acciones sobre la selección.
$grupos = '';
foreach (['' => 'agrupar_nada', 'dep' => 'agrupar_dep', 'estado' => 'agrupar_estado'] as $clave => $cadena) {
    $grupos .= html_writer::link(
        new moodle_url($PAGE->url, ['agrupar' => $clave, 'page' => 0]),
        get_string($cadena, 'local_aulasegura'),
        ['class' => 'aulasegura-filtro' . ($clave === $filtros['agrupar'] ? ' active' : '')]
    );
}
$formid = 'aulasegura-seleccion';
$masivas = '';
if ($puedegestionar) {
    $destinos = [];
    foreach (\local_aulasegura\curso::todos(true) as $cfg) {
        $destinos[$cfg->courseid] = $cfg->codigo . ' · ' . format_string($cfg->fullname);
    }
    $masivas = html_writer::tag('button', get_string('recordar', 'local_aulasegura'), ['type' => 'submit', 'form' => $formid,
        'name' => 'accion', 'value' => 'recordar', 'class' => 'btn btn-outline-primary'])
        . html_writer::div(
            html_writer::label(get_string('matricularen', 'local_aulasegura'), 'aulasegura-destino', false, ['class' => 'visually-hidden'])
            . html_writer::select(
                $destinos,
                'destino',
                '',
                ['' => get_string('matricularen', 'local_aulasegura')],
                ['class' => 'form-select', 'form' => $formid, 'id' => 'aulasegura-destino']
            )
            . html_writer::tag('button', get_string('matricular', 'local_aulasegura'), ['type' => 'submit', 'form' => $formid,
                'name' => 'accion', 'value' => 'matricular', 'class' => 'btn btn-outline-primary']),
            'aulasegura-grupo-boton'
        );
}
echo html_writer::div(
    html_writer::div(html_writer::span(get_string('agruparpor', 'local_aulasegura'), 'aulasegura-etiqueta') . $grupos, 'aulasegura-filtros')
    . ($masivas ? html_writer::div(
        html_writer::span(get_string('conseleccion', 'local_aulasegura'), 'aulasegura-etiqueta') . $masivas,
        'aulasegura-acciones-masivas'
    ) : ''),
    'aulasegura-barra'
);

// Tablas: una por grupo dentro de la página.
$bloques = [];
foreach ($filas as $f) {
    $clave = '';
    if ($filtros['agrupar'] === 'dep') {
        $clave = (string) $f->usuario->department !== '' ? $f->usuario->department : get_string('sindepartamento', 'local_aulasegura');
    } else if ($filtros['agrupar'] === 'estado') {
        $clave = get_string('persona_' . $f->estado . '_filtro', 'local_aulasegura');
    }
    $bloques[$clave][] = $f;
}
$clases = ['caducados' => 'text-bg-danger', 'pendientes' => 'text-bg-warning', 'aldia' => 'text-bg-success', 'sincursos' => 'text-bg-info'];
$detalle = function (stdClass $f) use ($cursos): string {
    if ($f->estado === 'sincursos') {
        return get_string('detalle_sincursos', 'local_aulasegura');
    }
    if ($f->estado === 'caducados') {
        $codigos = [];
        foreach ($cursos as $cfg) {
            if (($f->cursos[$cfg->courseid]['estado'] ?? '') === progreso::CADUCADO) {
                $codigos[] = $cfg->codigo;
            }
        }
        return get_string('detalle_caducados', 'local_aulasegura', implode(', ', $codigos));
    }
    return get_string('detalle_avance', 'local_aulasegura', (object) ['hechos' => $f->completados, 'total' => $f->asignados]);
};
if ($puedegestionar) {
    echo html_writer::start_tag('form', ['method' => 'post', 'id' => $formid, 'action' => $PAGE->url->out(false)]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
}
echo html_writer::div(get_string($total === 1 ? 'totalresultado' : 'totalresultados', 'local_aulasegura', $total)
    . ($total > $porpagina ? ' · ' . get_string('mostrando', 'local_aulasegura', (object) ['desde' => $pagina * $porpagina + 1,
    'hasta' => min($total, ($pagina + 1) * $porpagina)]) : ''), 'aulasegura-meta mb-2');
if (!$filas) {
    echo html_writer::div(get_string('sinresultados', 'local_aulasegura'), 'aulasegura-vacio');
}
foreach ($bloques as $titulo => $lista) {
    if ($titulo !== '') {
        $aldia = count(array_filter($lista, fn($f) => $f->estado === 'aldia'));
        echo html_writer::div(
            html_writer::tag('h2', s($titulo), ['class' => 'aulasegura-grupo-titulo'])
            . html_writer::span(
                get_string('grupo_resumen', 'local_aulasegura', (object) ['n' => count($lista), 'aldia' => $aldia]),
                'aulasegura-meta'
            ),
            'aulasegura-grupo-cabecera'
        );
    }
    $condep = $filtros['agrupar'] !== 'dep';
    $tabla = new html_table();
    $tabla->attributes['class'] = 'generaltable aulasegura-tabla aulasegura-tabla-fija';
    $tabla->head = [];
    $tabla->colclasses = [];
    if ($puedegestionar) {
        $tabla->head[] = html_writer::empty_tag('input', ['type' => 'checkbox', 'class' => 'form-check-input',
            'data-aulasegura-todos' => $formid, 'aria-label' => get_string('seleccionartodos', 'local_aulasegura')]);
        $tabla->colclasses[] = 'aulasegura-col-check';
    }
    $tabla->head[] = get_string('persona', 'local_aulasegura');
    $tabla->colclasses[] = 'aulasegura-col-persona';
    if ($condep) {
        $tabla->head[] = get_string('departamento', 'local_aulasegura');
        $tabla->colclasses[] = 'aulasegura-col-dep';
    }
    array_push(
        $tabla->head,
        get_string('cuenta', 'local_aulasegura'),
        get_string('formacion', 'local_aulasegura'),
        get_string('ultimoacceso', 'local_aulasegura')
    );
    array_push($tabla->colclasses, 'aulasegura-col-cuenta', 'aulasegura-col-formacion', 'aulasegura-col-acceso');
    foreach ($lista as $f) {
        $u = $f->usuario;
        $fila = [];
        if ($puedegestionar) {
            $fila[] = html_writer::empty_tag('input', ['type' => 'checkbox', 'name' => 'usuarios[]', 'value' => $u->id,
                'class' => 'form-check-input', 'aria-label' => fullname($u)]);
        }
        $nombre = html_writer::link(new moodle_url('/local/aulasegura/admin/usuario.php', ['id' => $u->id]), s(fullname($u)))
            . html_writer::div(s($u->email), 'aulasegura-meta');
        if ($u->suspended) {
            $nombre .= html_writer::span(get_string('suspendido', 'local_aulasegura'), 'badge text-bg-secondary');
        }
        $fila[] = $nombre;
        if ($condep) {
            $fila[] = s($u->department);
        }
        $fila[] = html_writer::span(s(\local_aulasegura\audiencia::nombre_metodo($u->auth)), 'badge text-bg-light');
        $fila[] = html_writer::div(
            html_writer::span(get_string('persona_' . $f->estado, 'local_aulasegura'), 'badge ' . $clases[$f->estado])
            . html_writer::span(s($detalle($f)), 'aulasegura-meta'),
            'aulasegura-formacion-celda'
        );
        $fila[] = $u->lastaccess ? vista::fechahora((int) $u->lastaccess) : html_writer::span(get_string('nunca', 'local_aulasegura'), 'aulasegura-meta');
        $tabla->data[] = $fila;
    }
    echo html_writer::div(html_writer::table($tabla), 'table-responsive');
}
if ($puedegestionar) {
    echo html_writer::end_tag('form');
}

// Paginación, tamaño de página y exportación.
$tamanos = '';
foreach (informe::POR_PAGINA as $n) {
    $tamanos .= html_writer::link(
        new moodle_url($PAGE->url, ['porpagina' => $n, 'page' => 0]),
        get_string('porpagina', 'local_aulasegura', $n),
        ['class' => 'aulasegura-filtro' . ($n === $porpagina ? ' active' : '')]
    );
}
echo html_writer::div(
    html_writer::div($tamanos, 'aulasegura-filtros') . $OUTPUT->paging_bar($total, $pagina, $porpagina, new moodle_url($PAGE->url)),
    'aulasegura-barra aulasegura-paginacion'
);
echo $OUTPUT->download_dataformat_selector(
    get_string('exportar', 'local_aulasegura'),
    $PAGE->url->out_omit_querystring(),
    'exportar',
    $params + ['sesskey' => sesskey()]
);
$PAGE->requires->js_amd_inline("
document.querySelectorAll('[data-aulasegura-todos]').forEach(function(todos) {
    todos.addEventListener('change', function() {
        todos.closest('table').querySelectorAll('input[name=\"usuarios[]\"]').forEach(function(c) {
            c.checked = todos.checked;
        });
    });
});
document.querySelectorAll('[data-aulasegura-auto]').forEach(function(s) {
    s.addEventListener('change', function() {
        s.form.submit();
    });
});");
echo vista::pie();
