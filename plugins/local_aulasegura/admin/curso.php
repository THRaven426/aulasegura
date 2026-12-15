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
 * Panel de formación: configuración de un curso obligatorio.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../config.php');

use local_aulasegura\curso;
use local_aulasegura\vista;

$courseid = required_param('courseid', PARAM_INT);
require_login(null, false);
vista::pagina_admin('curso.php', get_string('configurar', 'local_aulasegura'), ['courseid' => $courseid]);
require_capability('local/aulasegura:gestionar', context_system::instance());
if ($courseid == SITEID) {
    throw new moodle_exception('invalidcourseid');
}
$course = get_course($courseid);
$volver = new moodle_url('/local/aulasegura/admin/cursos.php');

$cfg = curso::por_curso($courseid);
$form = new \local_aulasegura\form\curso($PAGE->url);
if ($cfg) {
    $form->set_data($cfg);
} else {
    $form->set_data(['courseid' => $courseid, 'codigo' => core_text::strtoupper(preg_replace(
        '/[^A-Za-z0-9-]/',
        '-',
        $course->shortname
    ))]);
}
if ($form->is_cancelled()) {
    redirect($volver);
}
if ($datos = $form->get_data()) {
    $existentes = array_filter(curso::por_codigo($datos->codigo), fn($c) => (int) $c->courseid !== $courseid && $c->activo);
    if ($existentes && !empty($datos->activo)) {
        redirect($PAGE->url, get_string('codigoenuso', 'local_aulasegura'), null, \core\output\notification::NOTIFY_ERROR);
    }
    $datos->courseid = $courseid;
    $datos->audiencia = trim($datos->audiencia);
    $datos->destinatarios = implode('; ', array_map(
        fn($d) => $d['nombre'] . ' <' . $d['email'] . '>',
        curso::destinatarios($datos->destinatarios)
    ));
    if (!$cfg) {
        $datos->origen = 'manual';
    }
    if (!$course->enablecompletion) {
        $DB->set_field('course', 'enablecompletion', 1, ['id' => $courseid]);
        rebuild_course_cache($courseid, true);
    }
    curso::guardar($datos);
    redirect($volver, get_string('guardado', 'local_aulasegura'), null, \core\output\notification::NOTIFY_SUCCESS);
}
echo $OUTPUT->header();
echo vista::pestanas('cursos');
echo $OUTPUT->heading(format_string($course->fullname), 3);
if (!curso::actividades($courseid)) {
    echo $OUTPUT->notification(get_string('sinactividadesfinalizacion', 'local_aulasegura'), 'warning', false);
}
$form->display();
echo $OUTPUT->footer();
