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
 * Notificación de la finalización de un curso.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_aulasegura\certificado;
use local_aulasegura\curso;
use local_aulasegura\notificador;
use local_aulasegura\vista;

$id = required_param('id', PARAM_INT);
require_login(null, false);

$volver = new moodle_url('/local/aulasegura/index.php');
$cert = certificado::por_id($id);
if (!$cert || (int) $cert->userid !== (int) $USER->id) {
    throw new moodle_exception('certnoexiste', 'local_aulasegura');
}
$cfg = curso::por_curso((int) $cert->courseid);
if (!$cfg || empty($cfg->notificar) || $cert->estado !== certificado::VALIDO || !certificado::integro($cert)) {
    redirect($volver, get_string('nonotificable', 'local_aulasegura'), null, \core\output\notification::NOTIFY_WARNING);
}

$PAGE->set_context(context_system::instance());
$PAGE->set_url(new moodle_url('/local/aulasegura/notificar.php', ['id' => $id]));
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('notificar', 'local_aulasegura'));
$PAGE->set_heading(get_string('miformacion', 'local_aulasegura'));
$PAGE->navbar->add(get_string('miformacion', 'local_aulasegura'), $volver);
$PAGE->navbar->add(get_string('notificar', 'local_aulasegura'));

$usuario = core_user::get_user($USER->id, '*', MUST_EXIST);
$opciones = notificador::opciones($cert, $cfg, $usuario);
if (!$opciones) {
    redirect($volver, get_string('sindestinatariosconfig', 'local_aulasegura'), null, \core\output\notification::NOTIFY_WARNING);
}
$form = new \local_aulasegura\form\notificar(null, ['id' => $id, 'opciones' => $opciones]);
if ($form->is_cancelled()) {
    redirect($volver);
}
if ($datos = $form->get_data()) {
    $enviados = notificador::enviar($cert, $form->seleccionados($datos), (string) $datos->comentario);
    redirect(
        $volver,
        get_string($enviados === 1 ? 'notificacionenviadauno' : 'notificacionenviada', 'local_aulasegura', $enviados),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('notificarcurso', 'local_aulasegura', s($cert->cursotitulo)));
$resumen = new html_table();
$resumen->attributes['class'] = 'generaltable table-sm w-auto';
$resumen->data = [
    [get_string('codigo', 'local_aulasegura'), html_writer::tag('code', s($cert->codigo), ['class' => 'text-nowrap'])],
    [get_string('emision', 'local_aulasegura'), vista::fecha((int) $cert->fechaemision)],
    [get_string('nota', 'local_aulasegura'), (int) $cert->nota . ' %'],
];
echo html_writer::table($resumen);
$enviadas = notificador::enviadas((int) $cert->id);
if ($enviadas) {
    $lineas = array_map(fn($n) => vista::fecha((int) $n->timecreated) . ' → ' . s($n->destinatarios), $enviadas);
    echo $OUTPUT->notification(get_string('yanotificado', 'local_aulasegura') . html_writer::alist($lineas), 'info', false);
}
$form->display();
echo $OUTPUT->footer();
