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
 * Página de apariencia del sitio.
 *
 * @package    theme_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');
require_once(__DIR__ . '/lib.php');

$url = new moodle_url('/theme/aulasegura/apariencia.php');
$contexto = context_system::instance();
// Con el plugin local es una página más del panel de formación: su menú, sin la barra de la administración de Moodle.
$panel = class_exists('\local_aulasegura\vista');
if ($panel) {
    \local_aulasegura\vista::pagina_panel($url, get_string('apariencia', 'theme_aulasegura'), 'moodle/site:config');
    \local_aulasegura\vista::cabecera_datos(s(get_string('apariencia_ayuda', 'theme_aulasegura')));
} else {
    admin_externalpage_setup('theme_aulasegura_apariencia');
    require_capability('moodle/site:config', $contexto);
    $PAGE->set_url($url);
    $PAGE->set_title(get_string('apariencia', 'theme_aulasegura'));
    $PAGE->set_heading(get_string('apariencia', 'theme_aulasegura'));
}

$areas = [
    'logo' => ['core_admin', 'logo', 'core_admin'],
    'logocompact' => ['core_admin', 'logocompact', 'core_admin'],
    'favicon' => ['core_admin', 'favicon', 'core_admin'],
    'imagenacceso' => ['theme_aulasegura', 'imagenacceso', 'theme_aulasegura'],
];
$opciones = \theme_aulasegura\form\apariencia::opciones_imagen();

$datos = new stdClass();
foreach ($areas as $campo => [$componente, $area]) {
    $borrador = file_get_submitted_draft_itemid($campo);
    file_prepare_draft_area($borrador, $contexto->id, $componente, $area, 0, $opciones);
    $datos->$campo = $borrador;
}
$acento = theme_aulasegura_color(get_config('theme_aulasegura', 'coloracento'));
$datos->colorprincipal = theme_aulasegura_color(get_config('theme_aulasegura', 'colorprincipal'), THEME_AULASEGURA_COLOR);
$datos->usaracento = $acento !== '' ? 1 : 0;
$datos->coloracento = $acento !== '' ? $acento : $datos->colorprincipal;
$modo = (string) get_config('theme_boost', 'defaultcolourmode');
$datos->modocolor = \theme_boost\colour_mode::is_valid_mode($modo) ? $modo : \theme_boost\colour_mode::AUTO;
foreach (['bienvenida_es', 'bienvenida_en', 'pie'] as $clave) {
    $datos->$clave = (string) get_config('theme_aulasegura', $clave);
}

$formulario = new \theme_aulasegura\form\apariencia($url);
$formulario->set_data($datos);

if ($enviado = $formulario->get_data()) {
    $fs = get_file_storage();
    foreach ($areas as $campo => [$componente, $area, $plugin]) {
        file_save_draft_area_files($enviado->$campo, $contexto->id, $componente, $area, 0, $opciones);
        $ficheros = $fs->get_area_files($contexto->id, $componente, $area, 0, 'filename', false);
        $fichero = reset($ficheros);
        theme_aulasegura_guardar($area, $fichero ? $fichero->get_filepath() . $fichero->get_filename() : '', $plugin);
    }
    theme_aulasegura_guardar(
        'colorprincipal',
        theme_aulasegura_color($enviado->colorprincipal, THEME_AULASEGURA_COLOR),
        'theme_aulasegura'
    );
    theme_aulasegura_guardar(
        'coloracento',
        !empty($enviado->usaracento) ? theme_aulasegura_color($enviado->coloracento) : '',
        'theme_aulasegura'
    );
    theme_aulasegura_guardar('modocolor', (string) $enviado->modocolor, 'theme_aulasegura');
    foreach (['bienvenida_es', 'bienvenida_en', 'pie'] as $clave) {
        theme_aulasegura_guardar($clave, trim($enviado->$clave), 'theme_aulasegura');
    }
    theme_aulasegura_aplicar_modo();
    redirect($url, get_string('apariencia_guardada', 'theme_aulasegura'), null, \core\output\notification::NOTIFY_SUCCESS);
}

$PAGE->requires->js_amd_inline("
document.querySelectorAll('input[data-as-color]').forEach(function(texto) {
    var selector = document.createElement('input');
    selector.type = 'color';
    selector.className = 'form-control form-control-color me-2';
    selector.style.cssText = 'width: 3.25rem; height: 2.375rem; flex: 0 0 auto; padding: .25rem;';
    selector.setAttribute('aria-label', texto.closest('.fitem').querySelector('label').textContent.trim());
    var copiar = function() {
        if (/^#[0-9a-fA-F]{6}$/.test(texto.value)) {
            selector.value = texto.value.toLowerCase();
        }
    };
    copiar();
    selector.addEventListener('input', function() {
        texto.value = selector.value;
    });
    texto.addEventListener('input', copiar);
    texto.parentNode.insertBefore(selector, texto);
});");

echo $OUTPUT->header();
if ($panel) {
    echo \local_aulasegura\vista::pestanas('apariencia');
} else {
    echo html_writer::tag('p', get_string('apariencia_ayuda', 'theme_aulasegura'), ['class' => 'lead text-muted']);
}
$formulario->display();
echo $panel ? \local_aulasegura\vista::pie() : $OUTPUT->footer();
