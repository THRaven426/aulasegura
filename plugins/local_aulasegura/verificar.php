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
 * Verificación pública de certificados.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// phpcs:ignore moodle.Files.RequireLogin.Missing -- Verificación pública; el acceso se controla con verificacion_publica.
require_once(__DIR__ . '/../../config.php');

use local_aulasegura\certificado;
use local_aulasegura\marca;
use local_aulasegura\vista;

$codigo = optional_param('codigo', '', PARAM_ALPHANUMEXT);

if (!get_config('local_aulasegura', 'verificacion_publica')) {
    require_login(null, false);
}

$PAGE->set_context(context_system::instance());
$PAGE->set_url(new moodle_url('/local/aulasegura/verificar.php'));
$PAGE->set_pagelayout(isloggedin() ? 'standard' : 'login');
$PAGE->set_title(get_string('verificar', 'local_aulasegura'));
$PAGE->set_heading(get_string('verificar', 'local_aulasegura'));

echo $OUTPUT->header();
echo html_writer::tag('p', get_string('verificar_intro', 'local_aulasegura', s(marca::organizacion())));
echo html_writer::start_tag('form', ['method' => 'get', 'action' => $PAGE->url->out(false), 'class' => 'd-flex gap-2 mb-4']);
echo html_writer::empty_tag('input', ['type' => 'text', 'name' => 'codigo', 'value' => $codigo, 'class' => 'form-control',
    'placeholder' => 'AS-XXXX-XXXX-XXXX', 'maxlength' => 20, 'autocomplete' => 'off', 'aria-label' => get_string('codigo', 'local_aulasegura')]);
echo html_writer::empty_tag('input', ['type' => 'submit', 'value' => get_string('verificarboton', 'local_aulasegura'),
    'class' => 'btn btn-primary']);
echo html_writer::end_tag('form');

if ($codigo !== '') {
    $cert = certificado::por_codigo($codigo);
    if (!$cert) {
        echo $OUTPUT->notification(get_string('verif_noexiste', 'local_aulasegura'), 'error', false);
    } else if (!certificado::integro($cert)) {
        echo $OUTPUT->notification(get_string('verif_alterado', 'local_aulasegura'), 'error', false);
    } else {
        $tipo = $cert->estado === certificado::VALIDO ? 'success' : ($cert->estado === certificado::REVOCADO ? 'error' : 'warning');
        echo $OUTPUT->notification(get_string('verif_' . $cert->estado, 'local_aulasegura'), $tipo, false);
        $vernombre = isloggedin() && !isguestuser() && ((int) $cert->userid === (int) $USER->id
            || has_capability('local/aulasegura:ver', context_system::instance()));
        $tabla = new html_table();
        $tabla->attributes['class'] = 'generaltable table-sm';
        $tabla->data = [
            [get_string('titular', 'local_aulasegura'), s($vernombre ? $cert->nombre : vista::iniciales($cert->nombre))],
            [get_string('curso', 'local_aulasegura'), s($cert->cursotitulo) . ' (v' . (int) $cert->cursoversion . ')'],
            [get_string('emision', 'local_aulasegura'), marca::fecha((int) $cert->fechaemision)],
            [get_string('caducidad', 'local_aulasegura'), (int) $cert->fechacaducidad > 0
                ? marca::fecha((int) $cert->fechacaducidad) : get_string('sincaducidad', 'local_aulasegura')],
            [get_string('estado', 'local_aulasegura'), vista::estado($cert->estado)],
            [get_string('codigo', 'local_aulasegura'), html_writer::tag('code', s($cert->codigo), ['class' => 'text-nowrap'])],
        ];
        echo html_writer::table($tabla);
    }
}
echo $OUTPUT->footer();
