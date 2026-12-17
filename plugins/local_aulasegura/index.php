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
 * Mi formación: cursos y certificados del usuario.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_aulasegura\certificado;
use local_aulasegura\curso;
use local_aulasegura\notificador;
use local_aulasegura\progreso;
use local_aulasegura\vista;

require_login(null, false);
if (isguestuser()) {
    throw new require_login_exception('');
}

$contexto = context_system::instance();
$PAGE->set_context($contexto);
$PAGE->set_url(new moodle_url('/local/aulasegura/index.php'));
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('miformacion', 'local_aulasegura'));
$PAGE->set_heading(get_string('miformacion', 'local_aulasegura'));

$obligatorios = [];
$voluntarios = [];
$disponibles = [];
foreach (curso::todos(true) as $cfg) {
    if (!$cfg->visible && !has_capability('moodle/course:viewhiddencourses', context_course::instance($cfg->courseid))) {
        continue;
    }
    $ccontexto = context_course::instance($cfg->courseid);
    $matriculado = is_enrolled($ccontexto, $USER, '', true);
    if (curso::es_voluntario($cfg)) {
        if ($matriculado) {
            $voluntarios[] = $cfg;
        } else {
            $disponibles[] = $cfg;
        }
    } else if ($matriculado) {
        $obligatorios[] = $cfg;
    }
}

$portada = function (int $courseid): string {
    global $CFG;
    require_once($CFG->dirroot . '/course/lib.php');
    $elemento = new core_course_list_element(get_course($courseid));
    foreach ($elemento->get_course_overviewfiles() as $f) {
        if ($f->is_valid_image()) {
            $url = moodle_url::make_pluginfile_url(
                $f->get_contextid(),
                $f->get_component(),
                $f->get_filearea(),
                null,
                $f->get_filepath(),
                $f->get_filename()
            );
            return html_writer::div('', 'aulasegura-portada', ['style' => 'background-image: url("' . $url->out() . '")']);
        }
    }
    return '';
};

$tarjeta = function (stdClass $cfg) use ($USER, $OUTPUT, $portada): string {
    $estado = progreso::estado((int) $USER->id, $cfg);
    $cert = $estado['cert'];
    $urlcurso = new moodle_url('/course/view.php', ['id' => $cfg->courseid]);
    $cuerpo = html_writer::tag('h5', format_string($cfg->fullname), ['class' => 'card-title mb-1']);
    $cuerpo .= html_writer::div(vista::estado($estado['estado']) . ' ' .
        html_writer::span(get_string('minutos', 'local_aulasegura', $cfg->duracion), 'text-muted small ms-2 ml-2'), 'mb-2');
    $acciones = [];
    switch ($estado['estado']) {
        case progreso::PENDIENTE:
        case progreso::ENCURSO:
            $cuerpo .= vista::barra($estado['porcentaje']);
            $acciones[] = html_writer::link($urlcurso, get_string(
                $estado['estado'] === progreso::PENDIENTE ? 'empezar' : 'continuar',
                'local_aulasegura'
            ), ['class' => 'btn btn-primary']);
            break;
        case progreso::COMPLETADO:
            $cuerpo .= html_writer::div(get_string('completadoel', 'local_aulasegura', (object) [
                'fecha' => vista::fecha((int) $cert->fechaemision), 'nota' => $cert->nota]), 'small');
            if ((int) $cert->fechacaducidad > 0) {
                $cuerpo .= html_writer::div(
                    get_string('validohasta', 'local_aulasegura', vista::fecha((int) $cert->fechacaducidad)),
                    'small text-muted'
                );
            }
            $acciones[] = html_writer::link(
                new moodle_url('/local/aulasegura/certificado.php', ['id' => $cert->id]),
                get_string('descargarcertificado', 'local_aulasegura'),
                ['class' => 'btn btn-primary']
            );
            if (!empty($cfg->notificar)) {
                $enviadas = notificador::enviadas((int) $cert->id);
                if ($enviadas) {
                    $ultima = reset($enviadas);
                    $cuerpo .= html_writer::div(get_string('notificadoel', 'local_aulasegura', (object) [
                        'fecha' => vista::fecha((int) $ultima->timecreated), 'a' => s($ultima->destinatarios)]), 'small text-success');
                }
                $acciones[] = html_writer::link(
                    new moodle_url('/local/aulasegura/notificar.php', ['id' => $cert->id]),
                    get_string($enviadas ? 'notificardenuevo' : 'notificar', 'local_aulasegura'),
                    ['class' => $enviadas ? 'btn btn-outline-primary' : 'btn btn-outline-primary']
                );
            }
            if (!empty($cfg->repetible)) {
                $acciones[] = html_writer::link(
                    new moodle_url('/local/aulasegura/repetir.php', ['id' => $cfg->courseid]),
                    get_string('repetir', 'local_aulasegura'),
                    ['class' => 'btn btn-outline-primary']
                );
            }
            $acciones[] = html_writer::link(
                $urlcurso,
                get_string('vercontenido', 'local_aulasegura'),
                ['class' => 'btn btn-outline-primary']
            );
            break;
        case progreso::CADUCADO:
            $cuerpo .= html_writer::div(
                get_string('caducadoel', 'local_aulasegura', vista::fecha((int) $cert->fechacaducidad)),
                'small text-warning'
            );
            if (!empty($cfg->repetible)) {
                $acciones[] = html_writer::link(
                    new moodle_url('/local/aulasegura/repetir.php', ['id' => $cfg->courseid]),
                    get_string('repetir', 'local_aulasegura'),
                    ['class' => 'btn btn-primary']
                );
            } else {
                $cuerpo .= html_writer::div(get_string('contactaadmin', 'local_aulasegura'), 'small');
            }
            break;
        case progreso::REVOCADO:
            $cuerpo .= html_writer::div(get_string('revocadoaviso', 'local_aulasegura'), 'small text-danger');
            break;
    }
    $cuerpo .= html_writer::div(implode('', $acciones), 'aulasegura-tarjeta-acciones');
    return html_writer::div(
        $portada((int) $cfg->courseid) . html_writer::div($cuerpo, 'card-body d-flex flex-column'),
        'card h-100 aulasegura-curso'
    );
};

$rejilla = function (array $lista) use ($tarjeta): string {
    $html = '';
    foreach ($lista as $cfg) {
        $html .= html_writer::div($tarjeta($cfg), 'col-md-6 col-lg-4 mb-3');
    }
    return html_writer::div($html, 'row');
};

echo $OUTPUT->header();
$pendientes = 0;
foreach ($obligatorios as $cfg) {
    $e = progreso::estado((int) $USER->id, $cfg)['estado'];
    if ($e !== progreso::COMPLETADO) {
        $pendientes++;
    }
}
// Resumen de la persona: saludo, avance global y cifras.
$hechos = count($obligatorios) - $pendientes;
$validos = count(array_filter(certificado::del_usuario((int) $USER->id), fn($c) => $c->estado === certificado::VALIDO));
$mensaje = !$obligatorios ? get_string('sinobligatoria', 'local_aulasegura')
    : ($pendientes > 0 ? get_string($pendientes === 1 ? 'tienespendiente' : 'tienespendientes', 'local_aulasegura', $pendientes)
    : get_string('todocompletado', 'local_aulasegura'));
$porcentaje = $obligatorios ? (int) round(100 * $hechos / count($obligatorios)) : 0;
echo html_writer::div(
    html_writer::div(
        html_writer::div(get_string('hola', 'local_aulasegura', s($USER->firstname)), 'aulasegura-hola-saludo')
        . html_writer::div(s($mensaje), 'aulasegura-hola-mensaje')
        . ($obligatorios ? html_writer::div(vista::barra($porcentaje) . html_writer::span(
            get_string('hola_avance', 'local_aulasegura', (object) ['hechos' => $hechos, 'total' => count($obligatorios)]),
            'aulasegura-meta text-nowrap'
        ), 'aulasegura-tarjeta-avance') : ''),
        'aulasegura-hola-texto'
    )
    . html_writer::div(
        vista::cifra(get_string('pendientes', 'local_aulasegura'), $pendientes, $pendientes ? 'text-warning' : '')
        . vista::cifra(get_string('completados', 'local_aulasegura'), $hechos, $hechos ? 'text-success' : '')
        . vista::cifra(get_string('certificadosvalidos', 'local_aulasegura'), $validos),
        'aulasegura-hola-cifras'
    ),
    'aulasegura-hola' . ($pendientes > 0 ? ' aulasegura-hola-pendiente' : '')
);

if ($obligatorios) {
    echo $OUTPUT->heading(get_string('obligatoria', 'local_aulasegura'), 2, 'aulasegura-seccion mt-4 mb-3');
    echo $rejilla($obligatorios);
}

if ($voluntarios) {
    echo $OUTPUT->heading(get_string('voluntaria', 'local_aulasegura'), 2, 'aulasegura-seccion mt-4 mb-3');
    echo $rejilla($voluntarios);
}
if ($disponibles) {
    echo $OUTPUT->heading(get_string('disponible', 'local_aulasegura'), 2, 'aulasegura-seccion mt-4 mb-3');
    $html = '';
    foreach ($disponibles as $cfg) {
        $cuerpo = html_writer::tag('h5', format_string($cfg->fullname), ['class' => 'card-title']);
        $cuerpo .= html_writer::div(get_string('minutos', 'local_aulasegura', $cfg->duracion), 'small text-muted mb-2');
        $cuerpo .= html_writer::link(
            new moodle_url('/enrol/index.php', ['id' => $cfg->courseid]),
            get_string('inscribirme', 'local_aulasegura'),
            ['class' => 'btn btn-outline-primary']
        );
        $html .= html_writer::div(
            html_writer::div($portada((int) $cfg->courseid) . html_writer::div($cuerpo, 'card-body'), 'card h-100'),
            'col-md-6 col-lg-4 mb-3'
        );
    }
    echo html_writer::div($html, 'row');
}

$historial = certificado::del_usuario((int) $USER->id);
if ($historial) {
    echo $OUTPUT->heading(get_string('miscertificados', 'local_aulasegura'), 2, 'aulasegura-seccion mt-4 mb-3');
    $tabla = new html_table();
    $tabla->head = [get_string('curso', 'local_aulasegura'), get_string('codigo', 'local_aulasegura'),
        get_string('emision', 'local_aulasegura'), get_string('caducidad', 'local_aulasegura'),
        get_string('estado', 'local_aulasegura'), ''];
    foreach ($historial as $c) {
        $tabla->data[] = [
            s($c->cursotitulo) . ' ' . html_writer::span('v' . $c->cursoversion, 'text-muted small'),
            html_writer::tag('code', s($c->codigo), ['class' => 'text-nowrap']),
            vista::fecha((int) $c->fechaemision),
            vista::fecha((int) $c->fechacaducidad),
            vista::estado($c->estado),
            html_writer::link(
                new moodle_url('/local/aulasegura/certificado.php', ['id' => $c->id]),
                $OUTPUT->pix_icon('f/pdf', '') . get_string('pdf', 'local_aulasegura')
            ),
        ];
    }
    echo html_writer::table($tabla);
}
echo html_writer::tag('p', get_string('dispositivos_enlace', 'local_aulasegura') . ' ' . html_writer::link(
    new moodle_url('/local/aulasegura/dispositivos.php'),
    get_string('dispositivos', 'local_aulasegura')
), ['class' => 'small text-muted mt-4']);
echo $OUTPUT->footer();
