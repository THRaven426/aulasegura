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
 * Conversión de Markdown a HTML saneado.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_aulasegura\importador;

/**
 * Markdown a HTML saneado.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class conversor {
    /** @var array Clases de los bloques destacados. */
    const CLASES = [
        'aviso' => 'alert alert-warning',
        'importante' => 'alert alert-danger',
        'consejo' => 'alert alert-success',
        'ejemplo' => 'alert alert-secondary',
        'nota' => 'alert alert-info',
        'warning' => 'alert alert-warning',
        'important' => 'alert alert-danger',
        'tip' => 'alert alert-success',
        'example' => 'alert alert-secondary',
        'note' => 'alert alert-info',
    ];

    /** @var paquete Paquete de origen. */
    protected $paquete;
    /** @var array Ficheros referenciados. */
    public $usados = [];

    /**
     * Constructor.
     *
     * @param paquete $paquete
     */
    public function __construct(paquete $paquete) {
        $this->paquete = $paquete;
    }

    /**
     * Convierte Markdown en HTML saneado.
     *
     * @param string $markdown
     * @return string
     */
    public function html(string $markdown): string {
        $lineas = explode("\n", $markdown);
        $salida = '';
        $bufer = [];
        $n = count($lineas);
        for ($i = 0; $i < $n; $i++) {
            $linea = $lineas[$i];
            if (preg_match('/^:::(video|audio)\s+(\S+)(?:\s+(.*))?$/u', trim($linea), $m)) {
                $salida .= $this->markdown(implode("\n", $bufer));
                $bufer = [];
                $salida .= $this->medio($m[1], $m[2], trim($m[3] ?? ''));
                continue;
            }
            if (preg_match('/^:::(\w+)\s*(.*)$/u', trim($linea), $m) && isset(self::CLASES[$m[1]])) {
                $salida .= $this->markdown(implode("\n", $bufer));
                $bufer = [];
                $interior = [];
                for ($i++; $i < $n && trim($lineas[$i]) !== ':::'; $i++) {
                    $interior[] = $lineas[$i];
                }
                $titulo = trim($m[2]);
                $contenido = ($titulo !== '' ? '<p class="font-weight-bold fw-bold mb-1">' . s($titulo) . '</p>' : '')
                    . $this->markdown(implode("\n", $interior));
                $salida .= '<div class="aulasegura-bloque ' . self::CLASES[$m[1]] . '" role="note">' . $contenido . '</div>';
                continue;
            }
            $bufer[] = $linea;
        }
        $salida .= $this->markdown(implode("\n", $bufer));
        return $salida;
    }

    /**
     * Conversión de un fragmento de Markdown.
     *
     * @param string $texto
     * @return string
     */
    protected function markdown(string $texto): string {
        if (trim($texto) === '') {
            return '';
        }
        $html = purify_html(markdown_to_html($texto));
        $html = preg_replace_callback('/\b(src|href)="([^"]+)"/u', function ($m) {
            $ref = html_entity_decode($m[2]);
            if (preg_match('#^(https?:|mailto:|\#)#i', $ref)) {
                if ($m[1] === 'href' && preg_match('#^https?:#i', $ref)) {
                    return $m[0] . ' target="_blank" rel="noopener noreferrer"';
                }
                return $m[0];
            }
            $nombre = $this->registrar($ref);
            if ($nombre === null) {
                return '';
            }
            return $m[1] . '="@@PLUGINFILE@@/' . rawurlencode($nombre) . '"';
        }, $html);
        $html = str_replace('<img ', '<img class="img-fluid" ', $html);
        $html = str_replace('<table>', '<table class="table table-striped">', $html);
        return $html;
    }

    /**
     * Registra un fichero del paquete y devuelve su nombre.
     *
     * @param string $ref
     * @return string|null
     */
    protected function registrar(string $ref): ?string {
        $ruta = $this->paquete->ficheros[$ref] ?? $this->paquete->resolver($ref);
        if ($ruta === null || !in_array(strtolower(pathinfo($ruta, PATHINFO_EXTENSION)), paquete::MEDIA, true)) {
            return null;
        }
        $nombre = clean_filename(basename($ruta));
        if (isset($this->usados[$nombre]) && $this->usados[$nombre] !== $ruta) {
            $nombre = substr(sha1($ruta), 0, 8) . '-' . $nombre;
        }
        $this->usados[$nombre] = $ruta;
        return $nombre;
    }

    /**
     * HTML de un vídeo o audio.
     *
     * @param string $tipo
     * @param string $ref
     * @param string $titulo
     * @return string
     */
    protected function medio(string $tipo, string $ref, string $titulo): string {
        $cabecera = $titulo !== '' ? '<p class="font-weight-bold fw-bold mb-1">' . s($titulo) . '</p>' : '';
        if (preg_match('#^https?://#i', $ref)) {
            if (!self::incrustable($ref)) {
                return '<div class="aulasegura-video mb-3">' . $cabecera . '<a href="' . s($ref) . '">' . s($ref) . '</a></div>';
            }
            return '<div class="aulasegura-video mb-3">' . $cabecera . self::enlace_incrustado($ref, $titulo) . '</div>';
        }
        $nombre = $this->registrar($ref);
        if ($nombre === null) {
            return '';
        }
        $src = '@@PLUGINFILE@@/' . rawurlencode($nombre);
        $mime = mimeinfo('type', $nombre);
        if ($tipo === 'audio') {
            return '<div class="aulasegura-audio mb-3">' . $cabecera . '<audio controls preload="metadata" class="w-100">'
                . '<source src="' . $src . '" type="' . s($mime) . '"></audio></div>';
        }
        return '<div class="aulasegura-video mb-3">' . $cabecera . '<video controls preload="metadata" class="w-100" '
            . 'controlslist="nodownload"><source src="' . $src . '" type="' . s($mime) . '"></video></div>';
    }

    /**
     * Indica si la URL es de SharePoint o Stream.
     *
     * @param string $url
     * @return bool
     */
    public static function incrustable(string $url): bool {
        $host = \core_text::strtolower((string) parse_url($url, PHP_URL_HOST));
        return preg_match('#^https://#i', $url) === 1 && preg_match('/(^|\.)(sharepoint\.com|microsoftstream\.com)$/', $host) === 1;
    }

    /**
     * Enlace que el navegador sustituye por el reproductor.
     *
     * @param string $url
     * @param string $titulo
     * @return string
     */
    public static function enlace_incrustado(string $url, string $titulo): string {
        return '<a class="aulasegura-incrustado" href="' . s($url) . '" target="_blank">' . s($titulo !== '' ? $titulo : $url) . '</a>';
    }

    /**
     * Sustituye los iframes por enlaces.
     *
     * @param string $html
     * @return string
     */
    public static function iframes_a_enlaces(string $html): string {
        if (stripos($html, '<iframe') === false) {
            return $html;
        }
        $cambiar = function (array $m): string {
            $atributos = $m[1];
            if (!preg_match('/\bsrc="([^"]*)"/i', $atributos, $src)) {
                return '';
            }
            $url = html_entity_decode($src[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $titulo = preg_match('/\btitle="([^"]*)"/i', $atributos, $t)
                ? html_entity_decode($t[1], ENT_QUOTES | ENT_HTML5, 'UTF-8') : '';
            if (!preg_match('#^https?://#i', $url)) {
                return '';
            }
            if (!self::incrustable($url)) {
                return '<a href="' . s($url) . '" target="_blank">' . s($titulo !== '' ? $titulo : $url) . '</a>';
            }
            return self::enlace_incrustado($url, $titulo === 'video' ? '' : $titulo);
        };
        $html = preg_replace_callback('#<div class="ratio ratio-16x9">\s*<iframe\b([^>]*)>\s*</iframe>\s*</div>#i', $cambiar, $html);
        return preg_replace_callback('#<iframe\b([^>]*)>.*?</iframe>#is', $cambiar, $html);
    }
}
