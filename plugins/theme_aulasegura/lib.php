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
 * Funciones de biblioteca del tema Aula Segura.
 *
 * @package    theme_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/** @var string Color principal por defecto. */
const THEME_AULASEGURA_COLOR = '#111111';
/** @var array Tipos de imagen admitidos. */
const THEME_AULASEGURA_TIPOS_IMAGEN = ['.png', '.jpg', '.jpeg', '.webp'];
/** @var int Tamaño máximo de imagen. */
const THEME_AULASEGURA_MAX_IMAGEN = 5242880;

/**
 * Color hexadecimal validado.
 *
 * @param string|null $valor
 * @param string $defecto
 * @return string
 */
function theme_aulasegura_color(?string $valor, string $defecto = ''): string {
    $valor = trim((string) $valor);
    if (preg_match('/^#([0-9a-fA-F])([0-9a-fA-F])([0-9a-fA-F])$/', $valor, $m)) {
        $valor = '#' . $m[1] . $m[1] . $m[2] . $m[2] . $m[3] . $m[3];
    }
    return preg_match('/^#[0-9a-fA-F]{6}$/', $valor) ? core_text::strtolower($valor) : $defecto;
}

/**
 * Comprueba que el contenido de una imagen subida es realmente del tipo que indica su extensión.
 *
 * Moodle sólo mira la extensión: un SVG, un fichero vacío o dañado renombrado a .jpg se aceptaría y fallaría después
 * (por ejemplo, al dibujar el logotipo en el certificado PDF).
 *
 * @param string $contenido Bytes del fichero.
 * @param string $extension Extensión con punto, en minúsculas (.png, .jpg, .jpeg o .webp).
 * @return bool
 */
function theme_aulasegura_imagen_valida(string $contenido, string $extension): bool {
    $tipos = ['.png' => IMAGETYPE_PNG, '.jpg' => IMAGETYPE_JPEG, '.jpeg' => IMAGETYPE_JPEG, '.webp' => IMAGETYPE_WEBP];
    if ($contenido === '' || !isset($tipos[$extension])) {
        return false;
    }
    $info = @getimagesizefromstring($contenido);
    return $info && !empty($info[0]) && !empty($info[1]) && $info[2] === $tipos[$extension];
}

/**
 * SCSS principal.
 *
 * @param \theme_config $theme
 * @return string
 */
function theme_aulasegura_get_main_scss_content($theme) {
    global $CFG;
    $scss = file_get_contents($CFG->dirroot . '/theme/boost/scss/preset/default.scss');
    return $scss . "\n" . file_get_contents(__DIR__ . '/scss/aulasegura.scss');
}

/**
 * Variables SCSS previas.
 *
 * @param \theme_config $theme
 * @return string
 */
function theme_aulasegura_get_pre_scss($theme) {
    $principal = theme_aulasegura_color($theme->settings->colorprincipal ?? '', THEME_AULASEGURA_COLOR);
    $acento = theme_aulasegura_color($theme->settings->coloracento ?? '', $principal);
    $scss = '$primary: ' . $principal . ";\n";
    $scss .= '$as-acento: ' . $acento . ";\n";
    return $scss . file_get_contents(__DIR__ . '/scss/pre.scss');
}

/**
 * SCSS adicional.
 *
 * @param \theme_config $theme
 * @return string
 */
function theme_aulasegura_get_extra_scss($theme) {
    $panel = 'body.pagelayout-login #page .login-layout-left';
    $scss = "$panel::after { content: none; display: none; }\n";
    $url = $theme->setting_file_url('imagenacceso', 'imagenacceso');
    if (empty($url)) {
        return $scss . "$panel { background-image: radial-gradient(circle at 18% 20%, rgba(255, 255, 255, .08), transparent 45%), " .
            "linear-gradient(rgba(255, 255, 255, .035) 1px, transparent 1px), " .
            "linear-gradient(90deg, rgba(255, 255, 255, .035) 1px, transparent 1px); " .
            "background-size: auto, 48px 48px, 48px 48px; background-position: 0 0; }\n";
    }
    $url = str_replace(["'", '\\', "\n", "\r"], '', (string) $url);
    return $scss . "$panel { background-image: url('$url'); background-size: cover; background-position: center; }\n" .
        "$panel::before { content: ''; position: absolute; inset: 0; " .
        "background: linear-gradient(180deg, rgba(0, 0, 0, .3) 0%, rgba(0, 0, 0, .8) 100%); }\n";
}

/**
 * Sirve los ficheros del tema.
 *
 * @param \stdClass $course
 * @param \stdClass|null $cm
 * @param \context $context
 * @param string $filearea
 * @param array $args
 * @param bool $forcedownload
 * @param array $options
 * @return bool
 */
function theme_aulasegura_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    if ($context->contextlevel == CONTEXT_SYSTEM && $filearea === 'imagenacceso') {
        $theme = theme_config::load('aulasegura');
        if (!array_key_exists('cacheability', $options)) {
            $options['cacheability'] = 'public';
        }
        return $theme->setting_file_serve($filearea, $args, $forcedownload, $options);
    }
    send_file_not_found();
}

/**
 * Nombre de la organización.
 *
 * @return string
 */
function theme_aulasegura_organizacion(): string {
    global $SITE;
    $valor = trim((string) get_config('local_aulasegura', 'organizacion'));
    return $valor !== '' ? $valor : format_string($SITE->shortname, true, ['context' => context_system::instance()]);
}

/**
 * Ajuste en el idioma actual.
 *
 * @param string $base
 * @return string
 */
function theme_aulasegura_texto_idioma(string $base): string {
    $idioma = substr(current_language(), 0, 2) === 'en' ? 'en' : 'es';
    $texto = trim((string) get_config('theme_aulasegura', $base . '_' . $idioma));
    if ($texto === '') {
        $texto = trim((string) get_config('theme_aulasegura', $base . '_' . ($idioma === 'en' ? 'es' : 'en')));
    }
    return $texto;
}

/**
 * Texto del pie.
 *
 * @return string
 */
function theme_aulasegura_pie(): string {
    $texto = trim((string) get_config('theme_aulasegura', 'pie'));
    if ($texto === '') {
        return get_string('pie_defecto', 'theme_aulasegura', theme_aulasegura_organizacion());
    }
    return format_string($texto, true, ['context' => context_system::instance()]);
}

/**
 * Guarda un ajuste y lo anota en el registro de cambios.
 *
 * @param string $nombre
 * @param string $valor
 * @param string $plugin
 */
function theme_aulasegura_guardar(string $nombre, string $valor, string $plugin): void {
    $antes = get_config($plugin, $nombre);
    if ($antes !== false && (string) $antes === $valor) {
        return;
    }
    add_to_config_log($nombre, $antes === false ? null : (string) $antes, $valor, $plugin);
    set_config($nombre, $valor, $plugin);
}

/**
 * Aplica el modo de color elegido.
 */
function theme_aulasegura_aplicar_modo(): void {
    $modo = (string) get_config('theme_aulasegura', 'modocolor');
    if (!in_array($modo, \theme_boost\colour_mode::get_modes(), true)) {
        $modo = \theme_boost\colour_mode::AUTO;
    }
    set_config('enablecolourmodes', 1, 'theme_boost');
    set_config('defaultcolourmode', $modo, 'theme_boost');
    theme_reset_all_caches();
}
