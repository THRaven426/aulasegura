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
 * Panel de formación: registro de notificaciones de finalización.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../config.php');

use local_aulasegura\vista;

$pagina = optional_param('page', 0, PARAM_INT);
$exportar = optional_param('exportar', '', PARAM_ALPHA);
$porpagina = 50;

require_login(null, false);
vista::pagina_admin('notificaciones.php', get_string('notificaciones', 'local_aulasegura'));

$sql = "SELECT n.id, n.destinatarios, n.comentario, n.ip, n.timecreated, c.codigo, c.nombre, c.email, c.cursocodigo,
               c.cursotitulo, c.userid
          FROM {local_aulasegura_notif} n
          JOIN {local_aulasegura_cert} c ON c.id = n.certid
      ORDER BY n.timecreated DESC";

if ($exportar !== '' && in_array($exportar, ['csv', 'excel', 'ods'], true)) {
    require_sesskey();
    vista::auditar('notificaciones', $exportar);
    $rs = $DB->get_recordset_sql($sql);
    $columnas = ['fecha' => get_string('fecha', 'local_aulasegura'), 'nombre' => get_string('nombre', 'local_aulasegura'),
        'email' => 'Email', 'curso' => get_string('curso', 'local_aulasegura'), 'certificado' => get_string('codigo', 'local_aulasegura'),
        'destinatarios' => get_string('destinatarios', 'local_aulasegura'), 'comentario' => get_string('comentario', 'local_aulasegura'),
        'ip' => 'IP'];
    \core\dataformat::download_data('aulasegura-notificaciones-' . date('Ymd'), $exportar, $columnas, $rs, function ($n) {
        return ['fecha' => date('Y-m-d H:i', (int) $n->timecreated), 'nombre' => vista::celda($n->nombre),
            'email' => vista::celda($n->email), 'curso' => $n->cursocodigo, 'certificado' => $n->codigo,
            'destinatarios' => vista::celda($n->destinatarios), 'comentario' => vista::celda($n->comentario),
            'ip' => (string) $n->ip];
    });
    $rs->close();
    die();
}

vista::auditar('notificaciones');
$total = $DB->count_records('local_aulasegura_notif');
$registros = $DB->get_records_sql($sql, [], $pagina * $porpagina, $porpagina);

echo $OUTPUT->header();
echo vista::pestanas('notificaciones');
$tabla = new html_table();
$tabla->head = [get_string('fecha', 'local_aulasegura'), get_string('titular', 'local_aulasegura'),
    get_string('curso', 'local_aulasegura'), get_string('destinatarios', 'local_aulasegura'),
    get_string('comentario', 'local_aulasegura')];
foreach ($registros as $n) {
    $tabla->data[] = [
        userdate((int) $n->timecreated, get_string('strftimedatetimeshort', 'core_langconfig')),
        html_writer::link(new moodle_url('/local/aulasegura/admin/usuario.php', ['id' => $n->userid]), s($n->nombre)),
        s($n->cursocodigo) . html_writer::div(html_writer::tag('code', s($n->codigo), ['class' => 'text-nowrap']), 'small'),
        s($n->destinatarios),
        s($n->comentario),
    ];
}
echo html_writer::div(get_string((int) $total === 1 ? 'totalresultado' : 'totalresultados', 'local_aulasegura', $total), 'small text-muted mb-2');
echo html_writer::table($tabla);
echo $OUTPUT->paging_bar($total, $pagina, $porpagina, $PAGE->url);
echo $OUTPUT->download_dataformat_selector(
    get_string('exportar', 'local_aulasegura'),
    $PAGE->url->out_omit_querystring(),
    'exportar',
    ['sesskey' => sesskey()]
);
echo $OUTPUT->footer();
