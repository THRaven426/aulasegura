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
     * Ruta del logotipo, si existe, como PNG o JPG que TCPDF pueda leer.
     *
     * Moodle deduce el tipo del fichero por su extensión, así que se comprueba el contenido: un fichero que no es una
     * imagen (un SVG o un fichero vacío renombrado a .jpg, por ejemplo) se omite en lugar de impedir emitir el
     * certificado. WebP y otros formatos que GD sabe leer se convierten a PNG.
     *
     * @return string|null
     */
    public static function logo_fichero(): ?string {
        $fs = get_file_storage();
        $contexto = \context_system::instance();
        foreach (['logo', 'logocompact'] as $area) {
            $ficheros = $fs->get_area_files($contexto->id, 'core_admin', $area, 0, 'sortorder,filepath,filename', false);
            foreach ($ficheros as $f) {
                $ruta = self::imagen_pdf($f->get_content());
                if ($ruta !== null) {
                    return $ruta;
                }
                debugging('Logotipo ' . $area . '/' . $f->get_filename() . ' no válido: no se incluye en el certificado.', DEBUG_NORMAL);
            }
        }
        return null;
    }

    /**
     * Guarda una imagen en un fichero temporal PNG o JPG que TCPDF pueda leer.
     *
     * @param string $contenido Bytes de la imagen.
     * @return string|null Ruta del fichero, o null si no es una imagen válida.
     */
    public static function imagen_pdf(string $contenido): ?string {
        if ($contenido === '') {
            return null;
        }
        $info = @getimagesizefromstring($contenido);
        if (!$info || empty($info[0]) || empty($info[1])) {
            return null;
        }
        if ($info[2] === IMAGETYPE_JPEG || $info[2] === IMAGETYPE_PNG) {
            $ruta = make_request_directory() . '/logo' . ($info[2] === IMAGETYPE_PNG ? '.png' : '.jpg');
            file_put_contents($ruta, $contenido);
            return $ruta;
        }
        if (!function_exists('imagecreatefromstring')) {
            return null;
        }
        $imagen = @imagecreatefromstring($contenido);
        if (!$imagen) {
            return null;
        }
        imagesavealpha($imagen, true);
        $ruta = make_request_directory() . '/logo.png';
        $ok = imagepng($imagen, $ruta);
        imagedestroy($imagen);
        return $ok ? $ruta : null;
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
