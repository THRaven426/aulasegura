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
 * Panel de formación: gestores de formación.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../config.php');

use local_aulasegura\gestores;
use local_aulasegura\informe;
use local_aulasegura\vista;

$accion = optional_param('accion', '', PARAM_ALPHA);
$buscar = optional_param('persona', '', PARAM_TEXT);

require_login(null, false);
vista::pagina_admin('gestores.php', get_string('menu_gestores', 'local_aulasegura'));
if (!gestores::puede_gestionar()) {
    throw new required_capability_exception(context_system::instance(), 'moodle/role:assign', 'nopermissions', '');
}
$url = new moodle_url('/local/aulasegura/admin/gestores.php');

if ($accion !== '') {
    require_sesskey();
    $userid = required_param('userid', PARAM_INT);
    if ($accion === 'anadir') {
        gestores::anadir($userid);
        redirect($url, get_string('gestor_anadido', 'local_aulasegura'), null, \core\output\notification::NOTIFY_SUCCESS);
    } else if ($accion === 'quitar') {
        gestores::quitar($userid);
        redirect($url, get_string('gestor_quitado', 'local_aulasegura'), null, \core\output\notification::NOTIFY_SUCCESS);
    }
}

vista::cabecera_datos(get_string('gestores_subtitulo', 'local_aulasegura'));
echo $OUTPUT->header();
echo vista::pestanas('gestores');

if (!gestores::rol()) {
    echo $OUTPUT->notification(get_string('sinrolgestor', 'local_aulasegura'), 'warning', false);
    echo vista::pie();
    die();
}

$lista = gestores::listar();
$tabla = new html_table();
$tabla->attributes['class'] = 'generaltable aulasegura-tabla';
$tabla->head = [get_string('persona', 'local_aulasegura'), get_string('departamento', 'local_aulasegura'),
    get_string('cuenta', 'local_aulasegura'), get_string('ultimoacceso', 'local_aulasegura'), ''];
foreach ($lista as $u) {
    $tabla->data[] = [
        s(fullname($u)) . html_writer::div(s($u->email), 'aulasegura-meta'),
        s($u->department),
        html_writer::span(s(\local_aulasegura\audiencia::nombre_metodo($u->auth)), 'badge text-bg-light'),
        $u->lastaccess ? vista::fechahora((int) $u->lastaccess) : get_string('nunca', 'local_aulasegura'),
        vista::boton_post(new moodle_url($url, ['accion' => 'quitar', 'userid' => $u->id]), get_string('quitar', 'local_aulasegura')),
    ];
}
echo $lista ? html_writer::div(html_writer::table($tabla), 'table-responsive')
    : html_writer::div(get_string('singestores', 'local_aulasegura'), 'aulasegura-vacio');

echo $OUTPUT->heading(get_string('gestor_anadir', 'local_aulasegura'), 2, 'aulasegura-seccion mt-4');
echo html_writer::div(get_string('gestor_ayuda', 'local_aulasegura'), 'aulasegura-meta mb-2');
echo html_writer::start_tag('form', ['method' => 'get', 'class' => 'aulasegura-buscar mb-3', 'role' => 'search'])
    . html_writer::empty_tag('input', ['type' => 'search', 'name' => 'persona', 'value' => $buscar, 'class' => 'form-control',
        'placeholder' => get_string('buscarpersona', 'local_aulasegura'), 'aria-label' => get_string('gestor_anadir', 'local_aulasegura')])
    . html_writer::tag('button', get_string('buscarboton', 'local_aulasegura'), ['type' => 'submit', 'class' => 'btn btn-primary'])
    . html_writer::end_tag('form');
if (core_text::strlen(trim($buscar)) >= 2) {
    $candidatos = array_slice(array_filter(
        informe::usuarios(['q' => $buscar, 'situacion' => 'activos']),
        fn($f) => !isset($lista[$f->usuario->id])
    ), 0, 10);
    if (!$candidatos) {
        echo html_writer::div(get_string('sinresultados', 'local_aulasegura'), 'aulasegura-vacio');
    }
    foreach ($candidatos as $f) {
        $u = $f->usuario;
        echo html_writer::div(
            html_writer::div(s(fullname($u)) . html_writer::div(
                s($u->email . ($u->department ? ' · ' . $u->department : '')),
                'aulasegura-meta'
            ))
            . vista::boton_post(
                new moodle_url($url, ['accion' => 'anadir', 'userid' => $u->id]),
                get_string('gestor_hacer', 'local_aulasegura'),
                true
            ),
            'aulasegura-candidato'
        );
    }
}
echo vista::pie();
