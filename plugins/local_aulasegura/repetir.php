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
 * Reinicio de un curso repetible.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_aulasegura\curso;
use local_aulasegura\progreso;

$courseid = required_param('id', PARAM_INT);
$confirmar = optional_param('confirmar', 0, PARAM_BOOL);

require_login(null, false);
$cfg = curso::por_curso($courseid);
$volver = new moodle_url('/local/aulasegura/index.php');
if (!$cfg || !is_enrolled(context_course::instance($courseid), $USER, '', true)) {
    redirect($volver);
}
$PAGE->set_context(context_system::instance());
$PAGE->set_url(new moodle_url('/local/aulasegura/repetir.php', ['id' => $courseid]));
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('repetir', 'local_aulasegura'));
$PAGE->set_heading(get_string('miformacion', 'local_aulasegura'));

if (!progreso::puede_repetir((int) $USER->id, $cfg)) {
    redirect($volver, get_string('norepetible', 'local_aulasegura'), null, \core\output\notification::NOTIFY_WARNING);
}
if ($confirmar && confirm_sesskey()) {
    progreso::reiniciar((int) $USER->id, $courseid);
    redirect(
        new moodle_url('/course/view.php', ['id' => $courseid]),
        get_string('reiniciado', 'local_aulasegura'),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}
echo $OUTPUT->header();
echo $OUTPUT->confirm(
    get_string('repetirconfirmar', 'local_aulasegura', format_string(get_course($courseid)->fullname)),
    new moodle_url($PAGE->url, ['confirmar' => 1, 'sesskey' => sesskey()]),
    $volver
);
echo $OUTPUT->footer();
