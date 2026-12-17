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
 * Panel de formación: catálogo de cursos.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../config.php');

use local_aulasegura\catalogo;
use local_aulasegura\vista;

$estado = optional_param('estado', '', PARAM_ALPHA);
$texto = optional_param('q', '', PARAM_TEXT);
$modo = optional_param('vista', '', PARAM_ALPHA);
if (!in_array($estado, catalogo::ESTADOS, true)) {
    $estado = '';
}
if (!in_array($modo, ['tarjetas', 'lista'], true)) {
    $modo = (string) get_user_preferences('local_aulasegura_vistacursos', 'tarjetas');
    $modo = $modo === 'lista' ? 'lista' : 'tarjetas';
} else {
    set_user_preference('local_aulasegura_vistacursos', $modo);
}
$params = array_filter(['estado' => $estado, 'q' => $texto]);

require_login(null, false);
vista::pagina_admin('cursos.php', get_string('cursos', 'local_aulasegura'), $params);
$contexto = context_system::instance();
$puedegestionar = has_capability('local/aulasegura:gestionar', $contexto);
$puedeimportar = has_capability('local/aulasegura:importar', $contexto);

$todos = catalogo::cursos('', '', $puedegestionar);
$recuento = catalogo::recuento($todos);
$filas = catalogo::cursos($estado, $texto, $puedegestionar);

$acciones = [];
if ($puedeimportar) {
    $acciones[] = vista::boton(new moodle_url('/local/aulasegura/admin/importar.php'), get_string('importar', 'local_aulasegura'));
    $acciones[] = vista::boton(new moodle_url('/local/aulasegura/admin/crear.php'), get_string('crearcurso', 'local_aulasegura'), true);
}
vista::cabecera_datos(get_string('cursos_subtitulo', 'local_aulasegura'), $acciones);

echo $OUTPUT->header();
echo vista::pestanas('cursos');

// Filtros por estado, búsqueda y modo de vista.
$chips = '';
$opciones = ['' => get_string('todos', 'local_aulasegura')];
foreach (catalogo::ESTADOS as $e) {
    if ($e === catalogo::SINCONFIGURAR && !$puedegestionar) {
        continue;
    }
    $opciones[$e] = get_string('catalogo_' . $e . '_plural', 'local_aulasegura');
}
foreach ($opciones as $clave => $etiqueta) {
    $n = $clave === '' ? count($todos) : $recuento[$clave];
    $url = new moodle_url('/local/aulasegura/admin/cursos.php', array_filter(['estado' => $clave, 'q' => $texto]));
    $chips .= html_writer::link(
        $url,
        s($etiqueta) . ' ' . html_writer::span($n, 'aulasegura-filtro-n'),
        ['class' => 'aulasegura-filtro' . ($clave === $estado ? ' active' : ''), 'aria-current' => $clave === $estado ? 'true' : null]
    );
}
$buscar = html_writer::start_tag('form', ['method' => 'get', 'class' => 'aulasegura-buscar', 'role' => 'search'])
    . ($estado !== '' ? html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'estado', 'value' => $estado]) : '')
    . html_writer::empty_tag('input', ['type' => 'search', 'name' => 'q', 'value' => $texto, 'class' => 'form-control',
        'placeholder' => get_string('buscarcurso', 'local_aulasegura'), 'aria-label' => get_string('buscarcurso', 'local_aulasegura')])
    . html_writer::end_tag('form');
$modos = '';
foreach (['tarjetas', 'lista'] as $m) {
    $modos .= html_writer::link(
        new moodle_url('/local/aulasegura/admin/cursos.php', $params + ['vista' => $m]),
        get_string('vista_' . $m, 'local_aulasegura'),
        ['class' => 'aulasegura-filtro' . ($m === $modo ? ' active' : ''), 'aria-pressed' => $m === $modo ? 'true' : 'false']
    );
}
echo html_writer::div(
    html_writer::div($chips, 'aulasegura-filtros') . $buscar . html_writer::div($modos, 'aulasegura-filtros aulasegura-modos'),
    'aulasegura-barra'
);

$lapiz = function (int $courseid, string $titulo): string {
    global $OUTPUT;
    return html_writer::link(
        new moodle_url('/local/aulasegura/admin/curso.php', ['courseid' => $courseid]),
        $OUTPUT->pix_icon('i/edit', '') . html_writer::span(get_string('editarcurso_a', 'local_aulasegura', $titulo), 'visually-hidden'),
        ['class' => 'btn btn-outline-primary aulasegura-lapiz', 'title' => get_string('editarcurso', 'local_aulasegura')]
    );
};

if (!$filas) {
    echo html_writer::div(get_string($todos ? 'sinresultados' : 'sincursos', 'local_aulasegura'), 'aulasegura-vacio');
} else if ($modo === 'tarjetas') {
    $html = '';
    foreach ($filas as $f) {
        $cfg = $f->cfg;
        $cuerpo = html_writer::div(
            html_writer::tag('h2', s($f->titulo), ['class' => 'aulasegura-tarjeta-titulo'])
                . ($puedegestionar || $cfg ? $lapiz($f->courseid, $f->titulo) : ''),
            'aulasegura-tarjeta-cabecera'
        );
        $meta = $cfg ? s($cfg->codigo) . ' · v' . (int) $cfg->version . ' · ' . get_string('minutos', 'local_aulasegura', $cfg->duracion)
            : s($f->nombrecorto);
        $cuerpo .= html_writer::div(vista::estado_curso($f->estado) . html_writer::span($meta, 'aulasegura-meta'), 'aulasegura-tarjeta-estado');
        if ($cfg) {
            [$aud, $detalle] = catalogo::audiencia($cfg);
            $cuerpo .= html_writer::div(
                html_writer::span(get_string('sepublicaa', 'local_aulasegura'), 'aulasegura-etiqueta') . ' '
                . html_writer::tag('strong', s($aud)) . html_writer::div(nl2br(s($detalle), false), 'aulasegura-meta'),
                'aulasegura-tarjeta-audiencia'
            );
            $pie = html_writer::div(
                html_writer::span($f->matriculados
                    ? get_string('avance_curso', 'local_aulasegura', (object) ['p' => $f->porcentaje, 'n' => $f->matriculados])
                    : get_string('sinmatriculas', 'local_aulasegura'), 'aulasegura-meta') . vista::barra($f->porcentaje),
                'aulasegura-tarjeta-avance'
            );
            $extra = [$cfg->validez ? get_string('validez_meses', 'local_aulasegura', $cfg->validez)
                : get_string('sincaducidad', 'local_aulasegura')];
            if ($f->caducanpronto) {
                $extra[] = get_string('caducanpronto', 'local_aulasegura', $f->caducanpronto);
            }
            if ($f->caducados) {
                $extra[] = get_string('ncaducados', 'local_aulasegura', $f->caducados);
            }
            $pie .= html_writer::div(s(implode(' · ', $extra)), 'aulasegura-meta');
            $cuerpo .= html_writer::div($pie, 'aulasegura-tarjeta-pie');
        } else {
            $cuerpo .= html_writer::div(get_string('sinconfigurar_ayuda', 'local_aulasegura'), 'aulasegura-meta');
        }
        $html .= html_writer::tag('article', $cuerpo, ['class' => 'aulasegura-tarjeta aulasegura-tarjeta-' . $f->estado]);
    }
    echo html_writer::div($html, 'aulasegura-rejilla');
} else {
    $tabla = new html_table();
    $tabla->attributes['class'] = 'generaltable aulasegura-tabla';
    $tabla->head = [get_string('curso', 'local_aulasegura'), get_string('estado', 'local_aulasegura'),
        get_string('sepublicaa', 'local_aulasegura'), get_string('matriculados', 'local_aulasegura'),
        get_string('completados', 'local_aulasegura'), get_string('validez', 'local_aulasegura'), ''];
    foreach ($filas as $f) {
        $cfg = $f->cfg;
        [$aud, $detalle] = $cfg ? catalogo::audiencia($cfg) : ['—', ''];
        $tabla->data[] = [
            html_writer::link(new moodle_url('/local/aulasegura/admin/curso.php', ['courseid' => $f->courseid]), s($f->titulo))
                . html_writer::div($cfg ? s($cfg->codigo) . ' · v' . (int) $cfg->version : s($f->nombrecorto), 'aulasegura-meta'),
            vista::estado_curso($f->estado),
            s($aud) . ($detalle !== '' ? html_writer::div(nl2br(s($detalle), false), 'aulasegura-meta') : ''),
            $cfg ? $f->matriculados : '—',
            $cfg ? html_writer::div(
                vista::barra($f->porcentaje) . html_writer::span($f->porcentaje . ' %', 'aulasegura-meta'),
                'aulasegura-avance-celda'
            ) : '—',
            $cfg ? ($cfg->validez ? get_string('validez_meses', 'local_aulasegura', $cfg->validez)
                : get_string('sincaducidad', 'local_aulasegura')) : '—',
            $lapiz($f->courseid, $f->titulo),
        ];
    }
    echo html_writer::div(html_writer::table($tabla), 'table-responsive');
}

echo html_writer::div(
    html_writer::tag('strong', get_string('leyenda', 'local_aulasegura')) . ' ' . implode('', array_map(
        fn($e) => html_writer::span(vista::estado_curso($e) . ' ' . get_string('catalogo_' . $e . '_ayuda', 'local_aulasegura'), 'me-3'),
        $puedegestionar ? catalogo::ESTADOS : array_diff(catalogo::ESTADOS, [catalogo::SINCONFIGURAR])
    )),
    'aulasegura-leyenda'
);
echo vista::pie();
