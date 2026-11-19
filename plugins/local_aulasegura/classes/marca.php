<?php

namespace local_aulasegura;

defined('MOODLE_INTERNAL') || die();

class marca {

    public static function organizacion(): string {
        global $SITE;
        $valor = trim((string) get_config('local_aulasegura', 'organizacion'));
        return $valor !== '' ? $valor : format_string($SITE->fullname);
    }

    public static function color(): string {
        $valor = trim((string) get_config('local_aulasegura', 'color'));
        return preg_match('/^#[0-9a-fA-F]{6}$/', $valor) ? $valor : '#1f4e79';
    }

    public static function color_rgb(): array {
        $hex = ltrim(self::color(), '#');
        return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    }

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

    public static function fecha(int $marca): string {
        if ($marca <= 0) {
            return '';
        }
        $meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto',
            'septiembre', 'octubre', 'noviembre', 'diciembre'];
        $tz = \core_date::get_server_timezone_object();
        $d = (new \DateTime('@' . $marca))->setTimezone($tz);
        return $d->format('j') . ' de ' . $meses[(int) $d->format('n') - 1] . ' de ' . $d->format('Y');
    }
}
