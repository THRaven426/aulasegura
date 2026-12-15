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
 * Datos de marca de la organización.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_aulasegura;

/**
 * Datos de marca.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class marca {
    /**
     * Nombre de la organización.
     *
     * @return string
     */
    public static function organizacion(): string {
        global $SITE;
        $valor = trim((string) get_config('local_aulasegura', 'organizacion'));
        return $valor !== '' ? $valor : format_string($SITE->fullname);
    }

    /**
     * Color principal.
     *
     * @return string
     */
    public static function color(): string {
        $valor = trim((string) get_config('local_aulasegura', 'color'));
        return preg_match('/^#[0-9a-fA-F]{6}$/', $valor) ? $valor : '#1f4e79';
    }

    /**
     * Color principal en RGB.
     *
     * @return array
     */
    public static function color_rgb(): array {
        $hex = ltrim(self::color(), '#');
        return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    }

    /**
     * Ruta del logotipo, si existe.
     *
     * @return string|null
     */
    public static function logo_fichero(): ?string {
        $fs = get_file_storage();
        $contexto = \context_system::instance();
        foreach (['logo', 'logocompact'] as $area) {
            $ficheros = $fs->get_area_files($contexto->id, 'core_admin', $area, 0, 'sortorder,filepath,filename', false);
            foreach ($ficheros as $f) {
                $mime = $f->get_mimetype();
                if (in_array($mime, ['image/png', 'image/jpeg'], true)) {
                    $ruta = make_request_directory() . '/logo' . ($mime === 'image/png' ? '.png' : '.jpg');
                    $f->copy_content_to($ruta);
                    return $ruta;
                }
            }
        }
        return null;
    }

    /**
     * Fecha en formato largo.
     *
     * @param int $marca
     * @return string
     */
    public static function fecha(int $marca): string {
        if ($marca <= 0) {
            return '';
        }
        return userdate($marca, get_string('formatofecha', 'local_aulasegura'), \core_date::get_server_timezone(), true);
    }
}
