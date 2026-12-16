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
 * Mis dispositivos: sesiones activas y accesos recientes del usuario.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_aulasegura\dispositivo;
use local_aulasegura\vista;

$accion = optional_param('accion', '', PARAM_ALPHA);
$sidhash = optional_param('sid', '', PARAM_ALPHANUM);
$confirmar = optional_param('confirmar', 0, PARAM_BOOL);

require_login(null, false);
if (isguestuser()) {
    throw new require_login_exception('');
}

$userid = (int) $USER->id;
$actual = (string) session_id();
$url = new moodle_url('/local/aulasegura/dispositivos.php');
$PAGE->set_context(context_system::instance());
$PAGE->set_url($url);
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('dispositivos', 'local_aulasegura'));
$PAGE->set_heading(get_string('dispositivos', 'local_aulasegura'));
$PAGE->navbar->add(get_string('dispositivos', 'local_aulasegura'), $url);

$suplantado = \core\session\manager::is_loggedinas();
$sesiones = dispositivo::sesiones($userid, $actual);
$otras = array_filter($sesiones, fn($s) => !$s->actual);
$elegida = null;
foreach ($otras as $s) {
    if ($sidhash !== '' && hash_equals($s->sidhash, $sidhash)) {
        $elegida = $s;
    }
}

if ($accion !== '' && !$suplantado) {
    if ($accion === 'cerrar' && !$elegida) {
        redirect($url, get_string('sesionnoencontrada', 'local_aulasegura'), null, \core\output\notification::NOTIFY_WARNING);
    }
    if (!in_array($accion, ['cerrar', 'cerrarotras'], true) || ($accion === 'cerrarotras' && !$otras)) {
        redirect($url);
    }
    if ($confirmar) {
        require_sesskey();
        if ($accion === 'cerrar') {
            $hecho = dispositivo::cerrar($userid, $elegida->sidhash, $actual);
            $mensaje = get_string($hecho ? 'sesioncerrada' : 'sesionnoencontrada', 'local_aulasegura');
        } else {
            $hecho = dispositivo::cerrar_otras($userid, $actual);
            $mensaje = get_string('sesionescerradas', 'local_aulasegura', $hecho);
        }
        redirect(
            $url,
            $mensaje,
            null,
            $hecho ? \core\output\notification::NOTIFY_SUCCESS : \core\output\notification::NOTIFY_WARNING
        );
    }
    echo $OUTPUT->header();
    $texto = $accion === 'cerrar'
        ? get_string('cerrarsesion_confirmar', 'local_aulasegura', s(dispositivo::descripcion($elegida)))
        : get_string('cerrarotras_confirmar', 'local_aulasegura', count($otras));
    $parametros = ['accion' => $accion, 'confirmar' => 1, 'sesskey' => sesskey()];
    if ($accion === 'cerrar') {
        $parametros['sid'] = $elegida->sidhash;
    }
    echo $OUTPUT->confirm($texto, new moodle_url($url, $parametros), $url);
    echo $OUTPUT->footer();
    die();
}

$equipo = function (stdClass $r): string {
    return html_writer::div(s(dispositivo::descripcion($r)), 'fw-semibold')
        . html_writer::div(s(dispositivo::tipo((string) $r->tipo)), 'small text-muted');
};

echo $OUTPUT->header();
echo html_writer::tag('p', get_string('dispositivos_intro', 'local_aulasegura'), ['class' => 'text-muted']);
if ($suplantado) {
    echo $OUTPUT->notification(get_string('dispositivos_suplantado', 'local_aulasegura'), 'info', false);
}

echo $OUTPUT->heading(get_string('sesionesactivas', 'local_aulasegura'), 3);
echo html_writer::tag('p', get_string('sesion_caduca', 'local_aulasegura', format_time((int) $CFG->sessiontimeout)), [
    'class' => 'small text-muted',
]);
$tabla = new html_table();
$tabla->attributes['class'] = 'generaltable aulasegura-dispositivos';
$tabla->head = [get_string('dispositivo', 'local_aulasegura'), get_string('inicio', 'local_aulasegura'),
    get_string('ultimaactividad', 'local_aulasegura'), get_string('ip', 'local_aulasegura')];
foreach ($sesiones as $s) {
    $accionfila = '';
    if ($s->actual) {
        $accionfila = html_writer::span(get_string('dispositivo_actual', 'local_aulasegura'), 'badge text-bg-primary');
    } else if (!$suplantado) {
        $accionfila = html_writer::link(
            new moodle_url($url, ['accion' => 'cerrar', 'sid' => $s->sidhash]),
            get_string('cerrarsesion', 'local_aulasegura'),
            ['class' => 'btn btn-outline-secondary btn-sm']
        );
    }
    $tabla->data[] = [
        $equipo($s) . ($accionfila !== '' ? html_writer::div($accionfila, 'mt-2') : ''),
        vista::fechahora($s->timecreated),
        vista::fechahora($s->timemodified),
        html_writer::tag('code', s($s->ip)),
    ];
}
if ($sesiones) {
    echo html_writer::div(html_writer::table($tabla), 'table-responsive mb-3');
} else {
    echo html_writer::tag('p', get_string('sinsesiones', 'local_aulasegura'), ['class' => 'text-muted']);
}
if ($otras && !$suplantado) {
    echo html_writer::div(html_writer::link(
        new moodle_url($url, ['accion' => 'cerrarotras']),
        get_string('cerrarotras', 'local_aulasegura'),
        ['class' => 'btn btn-primary']
    ), 'mb-4');
}

echo $OUTPUT->heading(get_string('accesosrecientes', 'local_aulasegura'), 3);
echo html_writer::tag('p', get_string('accesosrecientes_desc', 'local_aulasegura', (object) [
    'dias' => dispositivo::VISIBLES_DIAS, 'max' => dispositivo::VISIBLES_MAX, 'retencion' => dispositivo::RETENCION_DIAS,
]), ['class' => 'small text-muted']);
$accesos = dispositivo::recientes($userid);
if ($accesos) {
    $tabla = new html_table();
    $tabla->attributes['class'] = 'generaltable aulasegura-dispositivos';
    $tabla->head = [get_string('fecha', 'local_aulasegura'), get_string('dispositivo', 'local_aulasegura'),
        get_string('ip', 'local_aulasegura')];
    foreach ($accesos as $a) {
        $tabla->data[] = [vista::fechahora((int) $a->timecreated), $equipo($a), html_writer::tag('code', s($a->ip))];
    }
    echo html_writer::div(html_writer::table($tabla), 'table-responsive');
} else {
    echo html_writer::tag('p', get_string('sinaccesos', 'local_aulasegura'), ['class' => 'text-muted']);
}
echo $OUTPUT->footer();
