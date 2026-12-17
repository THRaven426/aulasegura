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
 * Panel de formación: un curso, con sus opciones en pestañas.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../config.php');
require_once($CFG->dirroot . '/user/lib.php');

use local_aulasegura\acciones;
use local_aulasegura\audiencia;
use local_aulasegura\catalogo;
use local_aulasegura\curso;
use local_aulasegura\informe;
use local_aulasegura\progreso;
use local_aulasegura\vista;

$courseid = required_param('courseid', PARAM_INT);
$tab = optional_param('tab', '', PARAM_ALPHA);
$accion = optional_param('accion', '', PARAM_ALPHA);
if ($courseid == SITEID) {
    throw new moodle_exception('invalidcourseid');
}
require_login(null, false);
$course = get_course($courseid);
$cfg = curso::por_curso($courseid);
$pestanas = $cfg ? ['resumen', 'audiencia', 'personas', 'ajustes', 'contenido', 'historial'] : ['ajustes'];
if (!in_array($tab, $pestanas, true)) {
    $tab = $pestanas[0];
}
vista::pagina_admin('curso.php', format_string($course->fullname, true, ['escape' => false]), ['courseid' => $courseid, 'tab' => $tab]);
$sistema = context_system::instance();
$puedegestionar = has_capability('local/aulasegura:gestionar', $sistema);
$puedeimportar = has_capability('local/aulasegura:importar', $sistema);
if (!$cfg || in_array($tab, ['ajustes', 'audiencia'], true)) {
    require_capability('local/aulasegura:gestionar', $sistema);
}
$url = fn(string $t, array $p = []) => new moodle_url('/local/aulasegura/admin/curso.php', ['courseid' => $courseid, 'tab' => $t] + $p);
$exito = \core\output\notification::NOTIFY_SUCCESS;
$info = \core\output\notification::NOTIFY_INFO;

// Acciones de la cabecera y de la pestaña Personas (POST con sesskey).
if ($accion !== '' && $cfg) {
    require_sesskey();
    require_capability('local/aulasegura:gestionar', $sistema);
    switch ($accion) {
        case 'ocultar':
        case 'mostrar':
            acciones::visibilidad($courseid, $accion === 'mostrar');
            redirect($url($tab), get_string('curso_' . $accion . '_hecho', 'local_aulasegura'), null, $exito);
            break;
        case 'archivar':
        case 'reactivar':
            curso::guardar((object) ['courseid' => $courseid, 'activo' => $accion === 'reactivar' ? 1 : 0]);
            redirect($url($tab), get_string('curso_' . $accion . '_hecho', 'local_aulasegura'), null, $exito);
            break;
        case 'recordarsel':
        case 'recordar':
            $ids = $accion === 'recordarsel' ? optional_param_array('usuarios', [], PARAM_INT) : [];
            if ($accion === 'recordarsel' && !$ids) {
                redirect($url('personas'), get_string('nadaseleccionado', 'local_aulasegura'), null, $info);
            }
            if ($accion === 'recordar') {
                $ids = array_map(fn($f) => (int) $f->usuario->id, array_filter(
                    informe::usuarios(['curso' => $courseid, 'situacion' => 'activos']),
                    fn($f) => $f->cursos[$courseid] && $f->cursos[$courseid]['estado'] !== progreso::COMPLETADO
                ));
            }
            $r = acciones::recordar($ids, $courseid);
            redirect($url('personas'), get_string('recordatorios_hecho', 'local_aulasegura', (object) $r), null, $info);
            break;
        case 'matricular':
            $n = acciones::matricular($courseid, [required_param('userid', PARAM_INT)]);
            redirect($url('personas'), get_string('matricular_hecho', 'local_aulasegura', $n), null, $exito);
            break;
        case 'desmatricular':
            acciones::desmatricular($courseid, required_param('userid', PARAM_INT));
            redirect($url('personas'), get_string('desmatricular_hecho', 'local_aulasegura'), null, $exito);
            break;
    }
}

// Formularios.
$formajustes = null;
$formaudiencia = null;
if ($tab === 'ajustes') {
    $formajustes = new \local_aulasegura\form\curso($url('ajustes'), ['nuevo' => !$cfg]);
    if ($cfg) {
        $formajustes->set_data($cfg);
    } else {
        $formajustes->set_data(['courseid' => $courseid, 'codigo' => core_text::strtoupper(preg_replace(
            '/[^A-Za-z0-9-]/',
            '-',
            $course->shortname
        ))]);
    }
    if ($formajustes->is_cancelled()) {
        redirect($cfg ? $url('resumen') : new moodle_url('/local/aulasegura/admin/cursos.php'));
    }
    if ($datos = $formajustes->get_data()) {
        $existentes = array_filter(curso::por_codigo($datos->codigo), fn($c) => (int) $c->courseid !== $courseid && $c->activo);
        if ($existentes && !empty($datos->activo)) {
            redirect($url('ajustes'), get_string('codigoenuso', 'local_aulasegura'), null, \core\output\notification::NOTIFY_ERROR);
        }
        $datos->courseid = $courseid;
        if (isset($datos->audiencia)) {
            $datos->audiencia = trim($datos->audiencia);
        }
        unset($datos->tab);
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
        redirect($url($cfg ? 'ajustes' : 'resumen'), get_string('guardado', 'local_aulasegura'), null, $exito);
    }
}
if ($tab === 'audiencia') {
    $formaudiencia = new \local_aulasegura\form\audiencia($url('audiencia'), [
        'departamentos' => catalogo::departamentos_originales((string) $cfg->audiencia)]);
    $formaudiencia->set_data(\local_aulasegura\form\audiencia::datos($cfg));
    if ($datos = $formaudiencia->get_data()) {
        [$aud, $cuentas] = \local_aulasegura\form\audiencia::campos($datos);
        $antes = $cfg->cohortid ? $DB->count_records('cohort_members', ['cohortid' => $cfg->cohortid]) : 0;
        $nuevo = curso::guardar((object) ['courseid' => $courseid, 'audiencia' => $aud, 'cuentas' => $cuentas]);
        $despues = $nuevo->cohortid ? $DB->count_records('cohort_members', ['cohortid' => $nuevo->cohortid]) : 0;
        redirect($url('audiencia'), get_string('aud_guardado', 'local_aulasegura', (object) ['antes' => $antes,
            'despues' => $despues]), null, $exito);
    }
}

// Cabecera: estado y acciones.
$estado = $cfg ? catalogo::estado((object) ['activo' => $cfg->activo, 'visible' => $course->visible]) : catalogo::SINCONFIGURAR;
$botones = [];
$botones[] = vista::boton(new moodle_url('/course/view.php', ['id' => $courseid]), get_string('vercomoalumno', 'local_aulasegura'));
if ($cfg && $puedegestionar) {
    $botones[] = vista::boton_post(
        $url($tab, ['accion' => $course->visible ? 'ocultar' : 'mostrar']),
        get_string($course->visible ? 'curso_ocultar' : 'curso_mostrar', 'local_aulasegura')
    );
    $botones[] = vista::boton_post(
        $url($tab, ['accion' => $cfg->activo ? 'archivar' : 'reactivar']),
        get_string($cfg->activo ? 'curso_archivar' : 'curso_reactivar', 'local_aulasegura')
    );
}
$chips = vista::estado_curso($estado);
if ($cfg) {
    $chips .= html_writer::span(s($cfg->codigo) . ' · ' . get_string('versioncurso', 'local_aulasegura') . ' ' . (int) $cfg->version, 'badge text-bg-light');
    $chips .= html_writer::span(get_string('minutos', 'local_aulasegura', $cfg->duracion), 'badge text-bg-light');
    if ($cfg->repetible) {
        $chips .= html_writer::span($cfg->validez ? get_string('repetible_caduca', 'local_aulasegura', $cfg->validez)
            : get_string('repetible', 'local_aulasegura'), 'badge text-bg-light');
    }
}
vista::cabecera_datos(html_writer::div($chips, 'aulasegura-chips'), $botones);
vista::migas(get_string('cursos', 'local_aulasegura'), new moodle_url('/local/aulasegura/admin/cursos.php'));

echo $OUTPUT->header();
echo vista::pestanas('cursos');

$filas = [];
foreach ($pestanas as $p) {
    $filas[] = new tabobject($p, $url($p), get_string('tab_' . $p, 'local_aulasegura'));
}
echo html_writer::div(print_tabs([$filas], $tab, null, null, true), 'aulasegura-pestanas-curso');

/**
 * Tarjeta de la ficha.
 *
 * @param string $titulo
 * @param string $cuerpo
 * @return string
 */
function aulasegura_bloque(string $titulo, string $cuerpo): string {
    return html_writer::div(html_writer::div(s($titulo), 'aulasegura-bloque-titulo') . $cuerpo, 'aulasegura-bloque-ficha');
}

switch ($tab) {
    case 'resumen':
        $cifras = catalogo::cifras()[$courseid] ?? ['matriculados' => 0, 'completados' => 0, 'caducados' => 0, 'caducanpronto' => 0];
        [$aud, $detalle] = catalogo::audiencia($cfg);
        $objetivo = count(audiencia::usuarios_objetivo($cfg));
        $fuera = vista::fuera_de_audiencia($cfg);
        $cuerpoaud = html_writer::div(s($aud), 'aulasegura-bloque-valor') . html_writer::div(nl2br(s($detalle), false), 'aulasegura-meta');
        if (!curso::es_voluntario($cfg)) {
            $cuerpoaud .= html_writer::div(get_string('aud_llega', 'local_aulasegura', $objetivo), 'mt-2');
        }
        if ($fuera > 0) {
            $cuerpoaud .= html_writer::div(get_string('aud_fuera', 'local_aulasegura', $fuera), 'aulasegura-aviso mt-2');
        }
        if ($puedegestionar) {
            $cuerpoaud .= html_writer::div(vista::boton($url('audiencia'), get_string('aud_cambiar', 'local_aulasegura')), 'aulasegura-bloque-pie');
        }
        $pendientes = max(0, $cifras['matriculados'] - $cifras['completados']);
        $cuerpoprog = html_writer::div(
            vista::cifra(get_string('matriculados', 'local_aulasegura'), $cifras['matriculados'])
            . vista::cifra(get_string('completados', 'local_aulasegura'), $cifras['completados'], 'text-success')
            . vista::cifra(get_string('pendientes', 'local_aulasegura'), $pendientes, $pendientes ? 'text-warning' : '')
            . vista::cifra(get_string('caducados', 'local_aulasegura'), $cifras['caducados'], $cifras['caducados'] ? 'text-danger' : ''),
            'aulasegura-cifras-mini'
        );
        if ($cifras['caducanpronto']) {
            $cuerpoprog .= html_writer::div(get_string('caducanpronto', 'local_aulasegura', $cifras['caducanpronto']), 'aulasegura-meta mt-2');
        }
        $cuerpoprog .= html_writer::div(vista::boton($url('personas'), get_string('verpersonas', 'local_aulasegura')), 'aulasegura-bloque-pie');
        $reglas = [
            get_string('regla_nota', 'local_aulasegura', $cfg->notaminima),
            $cfg->validez ? get_string('validez_meses', 'local_aulasegura', $cfg->validez) : get_string('sincaducidad', 'local_aulasegura'),
            $cfg->repetible ? get_string('regla_repetible', 'local_aulasegura') : get_string('regla_norepetible', 'local_aulasegura'),
        ];
        if ($cfg->notificar) {
            $dest = array_map(fn($d) => $d['email'], curso::destinatarios($cfg->destinatarios));
            if ($cfg->notificarresponsable) {
                $dest[] = get_string('responsable', 'local_aulasegura');
            }
            $reglas[] = get_string('regla_notificar', 'local_aulasegura', implode(', ', $dest));
        }
        $reglas[] = get_string('regla_origen', 'local_aulasegura', get_string_manager()->string_exists('origen_' . $cfg->origen, 'local_aulasegura')
            ? get_string('origen_' . $cfg->origen, 'local_aulasegura') : $cfg->origen);
        $cuerporeglas = html_writer::alist(array_map('s', $reglas), ['class' => 'aulasegura-reglas']);
        if ($puedegestionar) {
            $cuerporeglas .= html_writer::div(vista::boton($url('ajustes'), get_string('cambiarajustes', 'local_aulasegura')), 'aulasegura-bloque-pie');
        }
        if (!curso::actividades($courseid)) {
            echo $OUTPUT->notification(get_string('sinactividadesfinalizacion', 'local_aulasegura'), 'warning', false);
        }
        echo html_writer::div(
            aulasegura_bloque(get_string('sepublicaa', 'local_aulasegura'), $cuerpoaud)
            . aulasegura_bloque(get_string('progreso', 'local_aulasegura'), $cuerpoprog)
            . aulasegura_bloque(get_string('reglas', 'local_aulasegura'), $cuerporeglas),
            'aulasegura-ficha'
        );
        break;

    case 'audiencia':
        $objetivo = count(audiencia::usuarios_objetivo($cfg));
        echo html_writer::div(get_string('aud_intro', 'local_aulasegura'), 'aulasegura-intro');
        if (!curso::es_voluntario($cfg)) {
            echo $OUTPUT->notification(get_string('aud_llega_ahora', 'local_aulasegura', $objetivo), 'info', false);
        }
        $formaudiencia->display();
        break;

    case 'personas':
        $estadofiltro = optional_param('estado', '', PARAM_ALPHA);
        $texto = optional_param('q', '', PARAM_TEXT);
        $pagina = optional_param('page', 0, PARAM_INT);
        $buscarpersona = optional_param('persona', '', PARAM_TEXT);
        $porpagina = 25;
        $filtros = ['' => 'todos', progreso::PENDIENTE => 'pendientes_curso', progreso::COMPLETADO => 'completados',
            progreso::CADUCADO => 'caducados', progreso::REVOCADO => 'revocados'];
        if (!array_key_exists($estadofiltro, $filtros)) {
            $estadofiltro = '';
        }
        $todas = array_values(array_filter(
            informe::usuarios(['curso' => $courseid, 'q' => $texto, 'situacion' => 'todos']),
            function ($f) use ($courseid, $estadofiltro) {
                $e = $f->cursos[$courseid]['estado'] ?? '';
                if ($estadofiltro === progreso::PENDIENTE) {
                    return in_array($e, [progreso::PENDIENTE, progreso::ENCURSO], true);
                }
                return $estadofiltro === '' || $e === $estadofiltro;
            }
        ));
        $total = count($todas);
        $lista = array_slice($todas, $pagina * $porpagina, $porpagina);

        $chips = '';
        foreach ($filtros as $clave => $cadena) {
            $chips .= html_writer::link(
                $url('personas', array_filter(['estado' => $clave, 'q' => $texto])),
                get_string($cadena, 'local_aulasegura'),
                ['class' => 'aulasegura-filtro' . ($clave === $estadofiltro ? ' active' : '')]
            );
        }
        $buscar = html_writer::start_tag('form', ['method' => 'get', 'class' => 'aulasegura-buscar', 'role' => 'search'])
            . html_writer::input_hidden_params($url('personas', array_filter(['estado' => $estadofiltro])))
            . html_writer::empty_tag('input', ['type' => 'search', 'name' => 'q', 'value' => $texto, 'class' => 'form-control',
                'placeholder' => get_string('buscar', 'local_aulasegura'), 'aria-label' => get_string('buscar', 'local_aulasegura')])
            . html_writer::end_tag('form');
        echo html_writer::div(html_writer::div($chips, 'aulasegura-filtros') . $buscar, 'aulasegura-barra');

        $formid = 'aulasegura-personas';
        if ($puedegestionar) {
            echo html_writer::start_tag('form', ['method' => 'post', 'id' => $formid, 'action' => $url('personas')->out(false)]);
            echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
            echo html_writer::div(
                html_writer::tag('button', get_string('recordar_seleccionados', 'local_aulasegura'), ['type' => 'submit',
                    'class' => 'btn btn-outline-primary', 'name' => 'accion', 'value' => 'recordarsel'])
                . html_writer::tag('button', get_string('recordar_pendientes', 'local_aulasegura'), ['type' => 'submit',
                    'class' => 'btn btn-outline-primary', 'name' => 'accion', 'value' => 'recordar']),
                'aulasegura-acciones-masivas'
            );
        }
        $tabla = new html_table();
        $tabla->attributes['class'] = 'generaltable aulasegura-tabla aulasegura-tabla-fija aulasegura-tabla-curso';
        $tabla->head = [];
        $tabla->colclasses = array_merge($puedegestionar ? ['aulasegura-col-check'] : [], ['aulasegura-col-persona',
            'aulasegura-col-dep', 'aulasegura-col-estado', 'aulasegura-col-progreso', 'aulasegura-col-cert', 'aulasegura-col-matricula']);
        if ($puedegestionar) {
            $tabla->head[] = html_writer::empty_tag('input', ['type' => 'checkbox', 'class' => 'form-check-input',
                'data-aulasegura-todos' => $formid, 'aria-label' => get_string('seleccionartodos', 'local_aulasegura')]);
        }
        array_push(
            $tabla->head,
            get_string('persona', 'local_aulasegura'),
            get_string('departamento', 'local_aulasegura'),
            get_string('estado', 'local_aulasegura'),
            get_string('progreso', 'local_aulasegura'),
            get_string('certificado', 'local_aulasegura'),
            get_string('matricula', 'local_aulasegura')
        );
        foreach ($lista as $f) {
            $u = $f->usuario;
            $e = $f->cursos[$courseid];
            $manual = acciones::es_manual($courseid, (int) $u->id);
            $fila = [];
            if ($puedegestionar) {
                $fila[] = html_writer::empty_tag('input', ['type' => 'checkbox', 'name' => 'usuarios[]', 'value' => $u->id,
                    'class' => 'form-check-input', 'aria-label' => fullname($u)]);
            }
            $cert = $e['cert'];
            $certtexto = '—';
            if ($cert) {
                $certtexto = s($cert->codigo) . html_writer::div(
                    (int) $cert->fechacaducidad > 0 ? get_string('caduca_el', 'local_aulasegura', vista::fecha((int) $cert->fechacaducidad))
                        : get_string('emitido_el', 'local_aulasegura', vista::fecha((int) $cert->fechaemision)),
                    'aulasegura-meta'
                );
            }
            $mat = html_writer::span($manual ? get_string('matricula_manual', 'local_aulasegura')
                : get_string('matricula_audiencia', 'local_aulasegura'), 'aulasegura-matricula');
            if ($manual && $puedegestionar) {
                $mat .= ' ' . html_writer::tag('button', get_string('quitar', 'local_aulasegura'), ['type' => 'submit',
                    'class' => 'btn btn-link btn-sm p-0 align-baseline', 'name' => 'accion', 'value' => 'desmatricular',
                    'formaction' => $url('personas', ['userid' => $u->id])->out(false)]);
            }
            $fila = array_merge($fila, [
                html_writer::link(new moodle_url('/local/aulasegura/admin/usuario.php', ['id' => $u->id]), s(fullname($u)))
                    . html_writer::div(s($u->email), 'aulasegura-meta'),
                s($u->department),
                vista::estado($e['estado']),
                html_writer::div(
                    vista::barra((int) $e['porcentaje']) . html_writer::span((int) $e['porcentaje'] . ' %', 'aulasegura-meta'),
                    'aulasegura-avance-celda'
                ),
                $certtexto,
                $mat,
            ]);
            $tabla->data[] = $fila;
        }
        echo html_writer::div(get_string($total === 1 ? 'totalresultado' : 'totalresultados', 'local_aulasegura', $total), 'aulasegura-meta mb-2');
        echo $total ? html_writer::div(html_writer::table($tabla), 'table-responsive')
            : html_writer::div(get_string('sinresultados', 'local_aulasegura'), 'aulasegura-vacio');
        if ($puedegestionar) {
            echo html_writer::end_tag('form');
        }
        echo $OUTPUT->paging_bar($total, $pagina, $porpagina, $url('personas', array_filter(['estado' => $estadofiltro, 'q' => $texto])));

        if ($puedegestionar && !empty($cfg->activo)) {
            echo $OUTPUT->heading(get_string('matricular_titulo', 'local_aulasegura'), 3, 'mt-4');
            echo html_writer::div(get_string('matricular_ayuda', 'local_aulasegura'), 'aulasegura-meta mb-2');
            echo html_writer::start_tag('form', ['method' => 'get', 'class' => 'aulasegura-buscar mb-3', 'role' => 'search'])
                . html_writer::input_hidden_params($url('personas'))
                . html_writer::empty_tag('input', ['type' => 'search', 'name' => 'persona', 'value' => $buscarpersona,
                    'class' => 'form-control', 'placeholder' => get_string('buscar', 'local_aulasegura'),
                    'aria-label' => get_string('matricular_titulo', 'local_aulasegura')])
                . html_writer::tag('button', get_string('buscarboton', 'local_aulasegura'), ['type' => 'submit', 'class' => 'btn btn-primary'])
                . html_writer::end_tag('form');
            if (core_text::strlen(trim($buscarpersona)) >= 2) {
                $candidatos = array_slice(array_filter(
                    informe::usuarios(['q' => $buscarpersona, 'situacion' => 'activos']),
                    fn($f) => empty($f->cursos[$courseid])
                ), 0, 10);
                if (!$candidatos) {
                    echo html_writer::div(get_string('sinresultados', 'local_aulasegura'), 'aulasegura-vacio');
                }
                $items = [];
                foreach ($candidatos as $f) {
                    $u = $f->usuario;
                    $items[] = html_writer::div(
                        html_writer::div(s(fullname($u)) . html_writer::div(
                            s($u->email . ($u->department ? ' · ' . $u->department : '')),
                            'aulasegura-meta'
                        )) . vista::boton_post(
                            $url('personas', ['accion' => 'matricular', 'userid' => $u->id]),
                            get_string('matricular', 'local_aulasegura'),
                            true
                        ),
                        'aulasegura-candidato'
                    );
                }
                echo implode('', $items);
            }
        }
        $PAGE->requires->js_amd_inline("
document.querySelectorAll('[data-aulasegura-todos]').forEach(function(todos) {
    todos.addEventListener('change', function() {
        document.querySelectorAll('#' + todos.dataset.aulaseguraTodos + ' input[name=\"usuarios[]\"]').forEach(function(c) {
            c.checked = todos.checked;
        });
    });
});");
        break;

    case 'ajustes':
        if (!$cfg) {
            echo html_writer::div(get_string('sinconfigurar_intro', 'local_aulasegura'), 'aulasegura-intro');
        }
        $formajustes->display();
        break;

    case 'contenido':
        $acts = curso::actividades($courseid);
        $enlaces = [vista::boton(new moodle_url('/course/view.php', ['id' => $courseid]), get_string('vercomoalumno', 'local_aulasegura'))];
        $ccontexto = context_course::instance($courseid);
        if (has_capability('moodle/course:update', $ccontexto)) {
            $enlaces[] = vista::boton(
                new moodle_url('/course/view.php', ['id' => $courseid, 'edit' => 'on', 'sesskey' => sesskey()]),
                get_string('editarcontenido', 'local_aulasegura')
            );
            $enlaces[] = vista::boton(new moodle_url('/course/edit.php', ['id' => $courseid]), get_string('editarmoodle', 'local_aulasegura'));
        }
        if ($puedeimportar) {
            $fs = get_file_storage();
            $paquetes = $fs->get_area_files($sistema->id, 'local_aulasegura', 'paquetes', $courseid, 'timecreated DESC', false);
            if ($f = reset($paquetes)) {
                $enlaces[] = vista::boton(moodle_url::make_pluginfile_url(
                    $sistema->id,
                    'local_aulasegura',
                    'paquetes',
                    $courseid,
                    '/',
                    $f->get_filename(),
                    true
                ), get_string('paquete', 'local_aulasegura'));
            }
            $enlaces[] = vista::boton(
                new moodle_url('/local/aulasegura/admin/exportar.php', ['id' => $courseid, 'sesskey' => sesskey()]),
                get_string('crear_descargarpaquete', 'local_aulasegura')
            );
        }
        echo html_writer::div(implode('', $enlaces), 'aulasegura-botones mb-4');
        echo $OUTPUT->heading(get_string('actividades', 'local_aulasegura'), 3);
        if (!$acts) {
            echo $OUTPUT->notification(get_string('sinactividadesfinalizacion', 'local_aulasegura'), 'warning', false);
        } else {
            $lista = [];
            foreach ($acts as $cm) {
                $lista[] = html_writer::img($cm->get_icon_url(), '', ['class' => 'icon me-2'])
                    . html_writer::link($cm->url, format_string($cm->name)) . ' '
                    . html_writer::span(get_string('pluginname', 'mod_' . $cm->modname), 'aulasegura-meta');
            }
            echo html_writer::alist($lista, ['class' => 'aulasegura-actividades']);
        }
        break;

    case 'historial':
        $eventos = $DB->get_records_select(
            'logstore_standard_log',
            'eventname = ? AND courseid = ?',
            ['\\local_aulasegura\\event\\curso_configurado', $courseid],
            'timecreated DESC, id DESC',
            'id, userid, timecreated, other',
            0,
            100
        );
        if (!$eventos) {
            echo html_writer::div(get_string('historial_vacio', 'local_aulasegura'), 'aulasegura-vacio');
            break;
        }
        $nombres = user_get_users_by_id(array_unique(array_map(fn($e) => (int) $e->userid, $eventos)));
        $tabla = new html_table();
        $tabla->attributes['class'] = 'generaltable aulasegura-tabla';
        $tabla->head = [get_string('fecha', 'local_aulasegura'), get_string('quien', 'local_aulasegura'),
            get_string('cambios', 'local_aulasegura')];
        foreach ($eventos as $e) {
            $otros = \tool_log\local\privacy\helper::decode_other($e->other);
            $cambios = [];
            foreach ((array) ($otros['despues'] ?? []) as $campo => $valor) {
                $antes = $otros['antes'][$campo] ?? '';
                $cambios[] = html_writer::tag('strong', s($campo)) . ': ' . s(core_text::substr((string) $antes, 0, 120))
                    . ' → ' . s(core_text::substr((string) $valor, 0, 120));
            }
            $tabla->data[] = [vista::fechahora((int) $e->timecreated),
                isset($nombres[$e->userid]) ? s(fullname($nombres[$e->userid])) : '-', implode('<br>', $cambios)];
        }
        echo html_writer::div(html_writer::table($tabla), 'table-responsive');
        break;
}
echo vista::pie();
