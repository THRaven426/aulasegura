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
 * Panel de formación: inicio con lo que necesita atención y el resumen del cumplimiento.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../config.php');

use local_aulasegura\catalogo;
use local_aulasegura\informe;
use local_aulasegura\vista;

require_login(null, false);
vista::pagina_admin('index.php', get_string('menu_inicio', 'local_aulasegura'));
$contexto = context_system::instance();
\local_aulasegura\event\panel_consultado::create(['context' => $contexto, 'other' => ['pagina' => 'resumen']])->trigger();
$puedegestionar = has_capability('local/aulasegura:gestionar', $contexto);
$puedeimportar = has_capability('local/aulasegura:importar', $contexto);

$filas = informe::usuarios(['situacion' => 'activos']);
$total = count($filas);
$porestado = array_fill_keys(informe::ESTADOS_PERSONA, 0);
foreach ($filas as $f) {
    $porestado[$f->estado]++;
}
$conpendientes = count(array_filter($filas, fn($f) => $f->pendientes > 0));
$asignados = $total - $porestado['sincursos'];
$validos = $DB->count_records('local_aulasegura_cert', ['estado' => \local_aulasegura\certificado::VALIDO]);
$cursos = catalogo::cursos('', '', $puedegestionar);
$recuento = catalogo::recuento($cursos);
$caducanpronto = catalogo::caducan_pronto();
$hayobligatorios = (bool) informe::cursos_obligatorios();

$acciones = [];
if ($puedeimportar) {
    $acciones[] = vista::boton(new moodle_url('/local/aulasegura/admin/importar.php'), get_string('importar', 'local_aulasegura'));
    $acciones[] = vista::boton(new moodle_url('/local/aulasegura/admin/crear.php'), get_string('crearcurso', 'local_aulasegura'), true);
}
vista::cabecera_datos(get_string('inicio_subtitulo', 'local_aulasegura'), $acciones);

echo $OUTPUT->header();
echo vista::pestanas('inicio');

// Lo que necesita atención: sólo se muestra lo que tiene algo.
$avisos = [];
$aviso = function (string $clase, int $n, string $clave, moodle_url $url) {
    return html_writer::link(
        $url,
        html_writer::span($n, 'aulasegura-aviso-n ' . $clase)
            . html_writer::div(
                html_writer::div(get_string('atencion_' . $clave, 'local_aulasegura', $n), 'aulasegura-aviso-titulo')
                . html_writer::div(get_string('atencion_' . $clave . '_detalle', 'local_aulasegura'), 'aulasegura-meta')
            ),
        ['class' => 'aulasegura-aviso-tarjeta']
    );
};
if ($porestado['caducados']) {
    $avisos[] = $aviso('peligro', $porestado['caducados'], 'caducados', new moodle_url(
        '/local/aulasegura/admin/usuarios.php',
        ['estado' => 'caducados']
    ));
}
if ($caducanpronto) {
    $avisos[] = $aviso('alerta', $caducanpronto, 'caducanpronto', new moodle_url(
        '/local/aulasegura/admin/certificados.php',
        ['estado' => 'caducapronto']
    ));
}
if ($hayobligatorios && $porestado['sincursos']) {
    $avisos[] = $aviso('info', $porestado['sincursos'], 'sincursos', new moodle_url(
        '/local/aulasegura/admin/usuarios.php',
        ['estado' => 'sincursos']
    ));
}
if ($puedegestionar && $recuento[catalogo::SINCONFIGURAR]) {
    $avisos[] = $aviso('neutro', $recuento[catalogo::SINCONFIGURAR], 'sinconfigurar', new moodle_url(
        '/local/aulasegura/admin/cursos.php',
        ['estado' => catalogo::SINCONFIGURAR]
    ));
}
echo $OUTPUT->heading(get_string('atencion', 'local_aulasegura'), 2, 'aulasegura-seccion');
echo $avisos ? html_writer::div(implode('', $avisos), 'aulasegura-avisos')
    : html_writer::div(get_string('atencion_nada', 'local_aulasegura'), 'aulasegura-vacio');

echo html_writer::div(
    vista::cifra(get_string('usuarios', 'local_aulasegura'), $total, '', get_string('cifra_conasignados', 'local_aulasegura', $asignados))
    . vista::cifra(
        get_string('usuariosaldia', 'local_aulasegura'),
        $porestado['aldia'],
        'text-success',
        $asignados ? round(100 * $porestado['aldia'] / $asignados) . ' %' : ''
    )
    . vista::cifra(get_string('usuariospendientes', 'local_aulasegura'), $conpendientes, $conpendientes ? 'text-warning' : '')
    . vista::cifra(get_string('certificadosvalidos', 'local_aulasegura'), $validos),
    'aulasegura-cifras'
);

$publicados = array_filter($cursos, fn($f) => $f->estado === catalogo::PUBLICADO);
echo html_writer::div(
    $OUTPUT->heading(get_string('cursospublicados', 'local_aulasegura'), 2, 'aulasegura-seccion')
    . html_writer::link(new moodle_url('/local/aulasegura/admin/cursos.php'), get_string('vercatalogo', 'local_aulasegura')),
    'aulasegura-seccion-cabecera'
);
if (!$publicados) {
    echo html_writer::div(get_string('sincursos', 'local_aulasegura'), 'aulasegura-vacio');
} else {
    $tabla = new html_table();
    $tabla->attributes['class'] = 'generaltable aulasegura-tabla';
    $tabla->head = [get_string('curso', 'local_aulasegura'), get_string('sepublicaa', 'local_aulasegura'),
        get_string('matriculados', 'local_aulasegura'), get_string('completados', 'local_aulasegura'),
        get_string('caducados', 'local_aulasegura'), get_string('avance', 'local_aulasegura')];
    foreach ($publicados as $f) {
        [$aud, $detalle] = catalogo::audiencia($f->cfg);
        $tabla->data[] = [
            html_writer::link(new moodle_url('/local/aulasegura/admin/curso.php', ['courseid' => $f->courseid]), s($f->titulo))
                . html_writer::div(s($f->cfg->codigo) . ' · v' . (int) $f->cfg->version, 'aulasegura-meta'),
            s($aud) . html_writer::div(nl2br(s($detalle), false), 'aulasegura-meta'),
            $f->matriculados,
            $f->completados,
            $f->caducados,
            html_writer::div(
                vista::barra($f->porcentaje) . html_writer::span($f->porcentaje . ' %', 'aulasegura-meta'),
                'aulasegura-avance-celda'
            ),
        ];
    }
    echo html_writer::div(html_writer::table($tabla), 'table-responsive');
}
echo vista::pie();
