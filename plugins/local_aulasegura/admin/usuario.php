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
 * Panel de formación: ficha de formación de un usuario.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../config.php');
require_once($CFG->dirroot . '/user/profile/lib.php');

use local_aulasegura\audiencia;
use local_aulasegura\certificado;
use local_aulasegura\curso;
use local_aulasegura\notificador;
use local_aulasegura\progreso;
use local_aulasegura\vista;

$id = required_param('id', PARAM_INT);
$reiniciar = optional_param('reiniciar', 0, PARAM_INT);

require_login(null, false);
vista::pagina_admin('usuario.php', get_string('usuarios', 'local_aulasegura'), ['id' => $id]);
$contexto = context_system::instance();
$usuario = core_user::get_user($id, '*', MUST_EXIST);
profile_load_custom_fields($usuario);
vista::titulo(fullname($usuario));
vista::migas(get_string('usuarios', 'local_aulasegura'), new moodle_url('/local/aulasegura/admin/usuarios.php'));
vista::cabecera_datos(implode(' · ', array_filter([s($usuario->email), s($usuario->department)])));

if ($reiniciar && confirm_sesskey()) {
    require_capability('local/aulasegura:gestionar', $contexto);
    progreso::reiniciar($id, $reiniciar);
    redirect($PAGE->url, get_string('reiniciadoadmin', 'local_aulasegura'), null, \core\output\notification::NOTIFY_SUCCESS);
}
\local_aulasegura\event\panel_consultado::create(['context' => $contexto, 'relateduserid' => $id,
    'other' => ['pagina' => 'usuario']])->trigger();

echo $OUTPUT->header();
echo vista::pestanas('usuarios');
$datos = new html_table();
$datos->attributes['class'] = 'generaltable table-sm w-auto aulasegura-datos-persona';
$datos->data = [
    ['Email', s($usuario->email)],
    [get_string('departamento', 'local_aulasegura'), s($usuario->department)],
    [get_string('puesto', 'local_aulasegura'), s($usuario->profile['puesto'] ?? '')],
    [get_string('responsable', 'local_aulasegura'), s($usuario->profile['responsable_email'] ?? '')],
    [get_string('autenticacion', 'local_aulasegura'), s(\local_aulasegura\audiencia::nombre_metodo((string) $usuario->auth))],
    [get_string('ultimoacceso', 'local_aulasegura'), $usuario->lastaccess ? userdate($usuario->lastaccess) : '-'],
];
echo html_writer::table($datos);

echo $OUTPUT->heading(get_string('cursos', 'local_aulasegura'), 2, 'aulasegura-seccion');
$tabla = new html_table();
$tabla->head = [get_string('curso', 'local_aulasegura'), get_string('estado', 'local_aulasegura'), '%', ''];
$puedegestionar = has_capability('local/aulasegura:gestionar', $contexto);
$norecibe = [];
foreach (curso::todos(true) as $cfg) {
    $matriculado = is_enrolled(context_course::instance($cfg->courseid), $usuario, '', true);
    if (!$matriculado) {
        $motivos = audiencia::motivos_exclusion($usuario, $cfg);
        if ($motivos) {
            $norecibe[] = [$cfg, $motivos];
        }
    }
    if (!$matriculado && !certificado::ultimo($id, $cfg->codigo)) {
        continue;
    }
    $e = progreso::estado($id, $cfg);
    $accion = '';
    if ($puedegestionar && $e['estado'] !== progreso::PENDIENTE) {
        $url = new moodle_url($PAGE->url, ['reiniciar' => $cfg->courseid, 'sesskey' => sesskey()]);
        $accion = $OUTPUT->action_link(
            $url,
            get_string('reiniciarprogreso', 'local_aulasegura'),
            new confirm_action(get_string('reiniciarconfirmar', 'local_aulasegura')),
            ['class' => 'btn btn-outline-danger btn-sm']
        );
    }
    $tabla->data[] = [format_string($cfg->fullname), vista::estado($e['estado']), $e['porcentaje'] . ' %', $accion];
}
echo $tabla->data ? html_writer::table($tabla) : html_writer::div(get_string('persona_sincursos_ficha', 'local_aulasegura'), 'aulasegura-vacio');

// Por qué no recibe los demás cursos del catálogo: el motivo más habitual es el tipo de cuenta o ser administrador.
if (is_siteadmin($usuario)) {
    echo $OUTPUT->notification(get_string('norecibe_administrador_ficha', 'local_aulasegura'), 'info', false);
} else if ($norecibe) {
    echo $OUTPUT->heading(get_string('norecibe', 'local_aulasegura'), 3, 'aulasegura-seccion');
    $tabla = new html_table();
    $tabla->attributes['class'] = 'generaltable aulasegura-norecibe';
    $tabla->head = [get_string('curso', 'local_aulasegura'), get_string('norecibe_motivo', 'local_aulasegura'), ''];
    foreach ($norecibe as [$cfg, $motivos]) {
        $textos = [];
        foreach ($motivos as $motivo) {
            $a = (object) [
                'tipo' => audiencia::nombre_metodo((string) $usuario->auth),
                'tipos' => implode(', ', array_map([audiencia::class, 'nombre_metodo'], audiencia::metodos_curso($cfg))),
                'departamento' => trim((string) $usuario->department) !== '' ? $usuario->department
                    : get_string('norecibe_sindepartamento', 'local_aulasegura'),
                'departamentos' => implode(', ', curso::departamentos((string) $cfg->audiencia) ?? []),
            ];
            $textos[] = s(get_string('norecibe_' . $motivo, 'local_aulasegura', $a));
        }
        $enlace = $puedegestionar ? html_writer::link(
            new moodle_url('/local/aulasegura/admin/curso.php', ['courseid' => $cfg->courseid, 'tab' => 'audiencia']),
            get_string('norecibe_cambiar', 'local_aulasegura')
        ) : '';
        $tabla->data[] = [format_string($cfg->fullname), implode('<br>', $textos), $enlace];
    }
    echo html_writer::table($tabla);
}

echo $OUTPUT->heading(get_string('certificados', 'local_aulasegura'), 2, 'aulasegura-seccion');
$tabla = new html_table();
$tabla->head = [get_string('codigo', 'local_aulasegura'), get_string('curso', 'local_aulasegura'),
    get_string('emision', 'local_aulasegura'), get_string('caducidad', 'local_aulasegura'), get_string('nota', 'local_aulasegura'),
    get_string('estado', 'local_aulasegura'), get_string('notificaciones', 'local_aulasegura'), ''];
foreach (certificado::del_usuario($id) as $c) {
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
    $envios = array_map(
        fn($n) => vista::fecha((int) $n->timecreated) . ': ' . s($n->destinatarios),
        notificador::enviadas((int) $c->id)
    );
    $tabla->data[] = [html_writer::tag('code', s($c->codigo), ['class' => 'text-nowrap']), s($c->cursotitulo) . ' v' . (int) $c->cursoversion,
        vista::fecha((int) $c->fechaemision), vista::fecha((int) $c->fechacaducidad), (int) $c->nota . ' %',
        vista::estado($c->estado) . ($c->motivo ? html_writer::div(s($c->motivo), 'small text-muted') : ''),
        $envios ? implode('<br>', $envios) : '-', $acciones];
}
echo $tabla->data ? html_writer::table($tabla) : html_writer::div(get_string('persona_sincertificados', 'local_aulasegura'), 'aulasegura-vacio');
echo vista::pie();
