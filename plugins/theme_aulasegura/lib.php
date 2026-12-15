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

defined('MOODLE_INTERNAL') || die();

const THEME_AULASEGURA_COLOR = '#111111';
const THEME_AULASEGURA_TIPOS_IMAGEN = ['.png', '.jpg', '.jpeg', '.webp'];
const THEME_AULASEGURA_MAX_IMAGEN = 5242880;

function theme_aulasegura_color(?string $valor, string $defecto = ''): string {
    $valor = trim((string) $valor);
    if (preg_match('/^#([0-9a-fA-F])([0-9a-fA-F])([0-9a-fA-F])$/', $valor, $m)) {
        $valor = '#' . $m[1] . $m[1] . $m[2] . $m[2] . $m[3] . $m[3];
    }
    return preg_match('/^#[0-9a-fA-F]{6}$/', $valor) ? core_text::strtolower($valor) : $defecto;
}

function theme_aulasegura_get_main_scss_content($theme) {
    global $CFG;
    $scss = file_get_contents($CFG->dirroot . '/theme/boost/scss/preset/default.scss');
    return $scss . "\n" . file_get_contents(__DIR__ . '/scss/aulasegura.scss');
}

function theme_aulasegura_get_pre_scss($theme) {
    $principal = theme_aulasegura_color($theme->settings->colorprincipal ?? '', THEME_AULASEGURA_COLOR);
    $acento = theme_aulasegura_color($theme->settings->coloracento ?? '', $principal);
    $scss = '$primary: ' . $principal . ";\n";
    $scss .= '$as-acento: ' . $acento . ";\n";
    return $scss . file_get_contents(__DIR__ . '/scss/pre.scss');
}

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

function theme_aulasegura_organizacion(): string {
    global $SITE;
    $valor = trim((string) get_config('local_aulasegura', 'organizacion'));
    return $valor !== '' ? $valor : format_string($SITE->shortname, true, ['context' => context_system::instance()]);
}

function theme_aulasegura_texto_idioma(string $base): string {
    $idioma = substr(current_language(), 0, 2) === 'en' ? 'en' : 'es';
    $texto = trim((string) get_config('theme_aulasegura', $base . '_' . $idioma));
    if ($texto === '') {
        $texto = trim((string) get_config('theme_aulasegura', $base . '_' . ($idioma === 'en' ? 'es' : 'en')));
    }
    return $texto;
}

function theme_aulasegura_pie(): string {
    $texto = trim((string) get_config('theme_aulasegura', 'pie'));
    if ($texto === '') {
        return get_string('pie_defecto', 'theme_aulasegura', theme_aulasegura_organizacion());
    }
    return format_string($texto, true, ['context' => context_system::instance()]);
}

function theme_aulasegura_guardar(string $nombre, string $valor, string $plugin): void {
    $antes = get_config($plugin, $nombre);
    if ($antes !== false && (string) $antes === $valor) {
        return;
    }
    add_to_config_log($nombre, $antes === false ? null : (string) $antes, $valor, $plugin);
    set_config($nombre, $valor, $plugin);
}

function theme_aulasegura_aplicar_modo(): void {
    $modo = (string) get_config('theme_aulasegura', 'modocolor');
    if (!in_array($modo, \theme_boost\colour_mode::get_modes(), true)) {
        $modo = \theme_boost\colour_mode::AUTO;
    }
    set_config('enablecolourmodes', 1, 'theme_boost');
    set_config('defaultcolourmode', $modo, 'theme_boost');
    theme_reset_all_caches();
}
