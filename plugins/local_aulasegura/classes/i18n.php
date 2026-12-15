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
 * Utilidades para contenido en varios idiomas.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_aulasegura;

/**
 * Contenido en varios idiomas.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class i18n {
    /** @var array Idiomas con reglas CSS de selección. */
    const IDIOMAS_CSS = ['es', 'en', 'ca', 'gl', 'eu', 'fr', 'pt'];

    /**
     * Indica si un código de idioma es válido.
     *
     * @param string $idioma
     * @return bool
     */
    public static function valido(string $idioma): bool {
        return (bool) preg_match('/^[a-z]{2,3}(_[a-z0-9]{2,})*$/', $idioma);
    }

    /**
     * Idiomas disponibles en el sitio.
     *
     * @return array
     */
    public static function idiomas_sitio(): array {
        $lista = array_filter(array_map('trim', explode(',', (string) get_config('core', 'langlist'))));
        $instalados = get_string_manager()->get_list_of_translations();
        $resultado = [];
        foreach ($lista ?: array_keys($instalados) as $l) {
            if (isset($instalados[$l])) {
                $resultado[$l] = $instalados[$l];
            }
        }
        return $resultado ?: $instalados;
    }

    /**
     * Texto con variantes multilang.
     *
     * @param array $variantes
     * @return string
     */
    public static function texto(array $variantes): string {
        $variantes = array_filter(array_map(fn($t) => trim(strip_tags((string) $t)), $variantes), fn($t) => $t !== '');
        if (count($variantes) <= 1) {
            return (string) reset($variantes);
        }
        $html = '';
        foreach ($variantes as $idioma => $texto) {
            $html .= '<span lang="' . $idioma . '" class="multilang">' . $texto . '</span>';
        }
        return $html;
    }

    /**
     * Título multilang recortado a la longitud máxima.
     *
     * @param array $variantes
     * @param int $max
     * @return string
     */
    public static function titulo(array $variantes, int $max = 254): string {
        $variantes = array_filter(array_map(fn($t) => trim(strip_tags((string) $t)), $variantes), fn($t) => $t !== '');
        if (count($variantes) <= 1) {
            return \core_text::substr((string) reset($variantes), 0, $max);
        }
        $html = self::texto($variantes);
        if (\core_text::strlen($html) <= $max) {
            return $html;
        }
        $marcas = \core_text::strlen($html) - array_sum(array_map(fn($t) => \core_text::strlen($t), $variantes));
        $cupo = max(1, intdiv($max - $marcas, count($variantes)));
        return self::texto(array_map(fn($t) => \core_text::substr($t, 0, $cupo), $variantes));
    }

    /**
     * Bloque HTML con una variante por idioma.
     *
     * @param array $variantes
     * @param bool $enlinea
     * @return string
     */
    public static function bloque(array $variantes, bool $enlinea = false): string {
        $variantes = array_filter($variantes, fn($t) => trim((string) $t) !== '');
        if (count($variantes) <= 1) {
            return (string) reset($variantes);
        }
        $etiqueta = $enlinea ? 'span' : 'div';
        $html = '';
        $primero = true;
        foreach ($variantes as $idioma => $contenido) {
            $html .= '<' . $etiqueta . ' lang="' . $idioma . '"' . ($primero ? ' class="aulasegura-i18n-defecto"' : '') . '>'
                . $contenido . '</' . $etiqueta . '>';
            $primero = false;
        }
        return '<' . $etiqueta . ' class="aulasegura-i18n" data-idiomas="' . implode(' ', array_keys($variantes)) . '">'
            . $html . '</' . $etiqueta . '>';
    }

    /**
     * Cadena en varios idiomas.
     *
     * @param string $clave
     * @param array $idiomas
     * @param mixed $a
     * @return array
     */
    public static function cadena(string $clave, array $idiomas, $a = null): array {
        $sm = get_string_manager();
        $resultado = [];
        foreach ($idiomas as $idioma) {
            $resultado[$idioma] = $sm->get_string($clave, 'local_aulasegura', $a, $idioma);
        }
        return $resultado;
    }

    /**
     * Ejecuta una función con otro idioma activo.
     *
     * @param string $idioma
     * @param callable $funcion
     * @return mixed
     */
    public static function en_idioma(string $idioma, callable $funcion) {
        if ($idioma === '' || !get_string_manager()->translation_exists($idioma, false)) {
            return $funcion();
        }
        $anterior = force_current_language($idioma);
        try {
            return $funcion();
        } finally {
            force_current_language($anterior);
        }
    }
}
