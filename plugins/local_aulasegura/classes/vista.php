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
 * Utilidades de presentación del panel de formación.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_aulasegura;

/**
 * Presentación del panel.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class vista {
    /** @var array Clases CSS de cada estado. */
    const CLASES = [
        progreso::PENDIENTE => 'text-bg-light border',
        progreso::ENCURSO => 'text-bg-info',
        progreso::COMPLETADO => 'text-bg-success',
        progreso::CADUCADO => 'text-bg-warning',
        progreso::REVOCADO => 'text-bg-danger',
        certificado::VALIDO => 'text-bg-success',
        certificado::SUSTITUIDO => 'text-bg-secondary',
    ];

    /**
     * Iniciales de un nombre.
     *
     * @param string $nombre
     * @return string
     */
    public static function iniciales(string $nombre): string {
        $partes = preg_split('/\s+/u', trim($nombre), -1, PREG_SPLIT_NO_EMPTY);
        return implode(' ', array_map(fn($p) => \core_text::strtoupper(\core_text::substr($p, 0, 1)) . '.', $partes));
    }

    /**
     * Valor escapado para una celda.
     *
     * @param mixed $valor
     * @return string
     */
    public static function celda($valor): string {
        $valor = (string) $valor;
        return preg_match('/^[=+\-@\t\r]/', $valor) ? "'" . $valor : $valor;
    }

    /**
     * Registra la consulta del panel.
     *
     * @param string $pagina
     * @param string $exportar
     */
    public static function auditar(string $pagina, string $exportar = ''): void {
        event\panel_consultado::create(['context' => \context_system::instance(),
            'other' => ['pagina' => $pagina, 'exportar' => $exportar]])->trigger();
    }

    /**
     * Etiqueta de un estado.
     *
     * @param string $estado
     * @return string
     */
    public static function estado(string $estado): string {
        $clase = self::CLASES[$estado] ?? 'text-bg-secondary';
        return \html_writer::span(get_string('estado_' . $estado, 'local_aulasegura'), 'badge ' . $clase);
    }

    /** @var array Clases CSS del estado de un curso en el catálogo. */
    const CLASES_CURSO = [
        catalogo::PUBLICADO => 'text-bg-success',
        catalogo::OCULTO => 'text-bg-secondary',
        catalogo::SINCONFIGURAR => 'text-bg-info',
        catalogo::ARCHIVADO => 'text-bg-warning',
    ];

    /**
     * Etiqueta del estado de un curso.
     *
     * @param string $estado
     * @return string
     */
    public static function estado_curso(string $estado): string {
        return \html_writer::span(get_string('catalogo_' . $estado, 'local_aulasegura'), 'badge ' . (self::CLASES_CURSO[$estado] ?? 'text-bg-secondary'));
    }

    /**
     * Fija el título de la cabecera cuando la página no usa pagina_admin().
     *
     * @param string $titulo
     */
    public static function titulo(string $titulo): void {
        self::$titulo = $titulo;
    }

    /**
     * Barra de progreso.
     *
     * @param int $porcentaje
     * @return string
     */
    public static function barra(int $porcentaje): string {
        $porcentaje = max(0, min(100, $porcentaje));
        return \html_writer::div(
            \html_writer::div('', 'progress-bar', ['role' => 'progressbar', 'style' => 'width: ' . $porcentaje . '%',
                'aria-valuenow' => $porcentaje, 'aria-valuemin' => 0, 'aria-valuemax' => 100]),
            'progress',
            ['style' => 'height: 6px', 'title' => $porcentaje . ' %']
        );
    }

    /**
     * Fecha corta.
     *
     * @param int $marca
     * @return string
     */
    public static function fecha(int $marca): string {
        return $marca > 0 ? userdate($marca, get_string('strftimedatefullshort', 'core_langconfig')) : '-';
    }

    /**
     * Fecha y hora cortas.
     *
     * @param int $marca
     * @return string
     */
    public static function fechahora(int $marca): string {
        return $marca > 0 ? userdate($marca, get_string('strftimedatetimeshort', 'core_langconfig')) : '-';
    }

    /** @var bool Si se ha abierto el diseño con menú lateral. */
    protected static $abierto = false;

    /** @var string Título de la página actual del panel. */
    protected static $titulo = '';

    /** @var string Subtítulo de la página actual del panel. */
    protected static $subtitulo = '';

    /** @var array Botones de la cabecera de la página actual. */
    protected static $acciones = [];

    /** @var array Migas propias de la página: [texto, url]. */
    protected static $migas = [];

    /** @var array Equivalencias de las claves antiguas de las pestañas. */
    const ALIAS = ['resumen' => 'inicio', 'crear' => 'cursos', 'importar' => 'cursos'];

    /**
     * Grupos y enlaces del menú lateral, según las capacidades del usuario.
     *
     * @return array
     */
    public static function menu(): array {
        $contexto = \context_system::instance();
        $admin = has_capability('moodle/site:config', $contexto);
        $u = fn(string $ruta, array $p = []) => new \moodle_url($ruta, $p);
        $grupos = [
            'general' => ['inicio' => $u('/local/aulasegura/admin/index.php')],
            'cursos' => ['cursos' => $u('/local/aulasegura/admin/cursos.php')],
            'personas' => ['usuarios' => $u('/local/aulasegura/admin/usuarios.php')],
            'certificados' => [
                'certificados' => $u('/local/aulasegura/admin/certificados.php'),
                'notificaciones' => $u('/local/aulasegura/admin/notificaciones.php'),
            ],
            'configuracion' => [],
        ];
        if (gestores::puede_gestionar()) {
            $grupos['personas']['gestores'] = $u('/local/aulasegura/admin/gestores.php');
        }
        if ($admin && \core_component::get_component_directory('theme_aulasegura')) {
            $grupos['configuracion']['apariencia'] = $u('/theme/aulasegura/apariencia.php');
        }
        if ($admin) {
            $grupos['configuracion']['ajustes'] = $u('/local/aulasegura/admin/ajustes.php');
        }
        $grupos['configuracion']['ayuda'] = new \moodle_url(self::MANUAL);
        return array_filter($grupos);
    }

    /** @var string Manual de uso. */
    const MANUAL = 'https://github.com/THRaven426/aulasegura/blob/main/docs/manual/README.md';

    /**
     * Abre el diseño del panel: menú lateral y cabecera de la página.
     *
     * Se mantiene el nombre por compatibilidad con las páginas que lo usaban para las pestañas.
     *
     * @param string $actual
     * @return string
     */
    public static function pestanas(string $actual): string {
        $actual = self::ALIAS[$actual] ?? $actual;
        $menu = '';
        foreach (self::menu() as $grupo => $enlaces) {
            $menu .= \html_writer::div(get_string('menu_' . $grupo, 'local_aulasegura'), 'aulasegura-menu-grupo');
            foreach ($enlaces as $clave => $url) {
                $atributos = ['class' => 'aulasegura-menu-enlace' . ($clave === $actual ? ' active' : '')];
                if ($clave === $actual) {
                    $atributos['aria-current'] = 'page';
                }
                if ($clave === 'ayuda') {
                    $atributos['target'] = '_blank';
                    $atributos['rel'] = 'noopener';
                }
                $menu .= \html_writer::link($url, get_string('menu_' . $clave, 'local_aulasegura'), $atributos);
            }
        }
        self::$abierto = true;
        return \html_writer::start_div('aulasegura-admin')
            . \html_writer::tag('nav', $menu, ['class' => 'aulasegura-menu', 'aria-label' => get_string('panel', 'local_aulasegura')])
            . \html_writer::start_div('aulasegura-contenido')
            . self::cabecera();
    }

    /**
     * Define el subtítulo y los botones de la cabecera antes de llamar a pestanas().
     *
     * @param string $subtitulo
     * @param array $acciones Enlaces ya formados (html).
     */
    public static function cabecera_datos(string $subtitulo, array $acciones = []): void {
        self::$subtitulo = $subtitulo;
        self::$acciones = $acciones;
    }

    /**
     * Añade un enlace de vuelta encima del título (por ejemplo, Cursos / Nombre del curso).
     *
     * @param string $texto
     * @param \moodle_url $url
     */
    public static function migas(string $texto, \moodle_url $url): void {
        self::$migas[] = [$texto, $url];
    }

    /**
     * Botón que envía una acción por POST con sesskey.
     *
     * @param \moodle_url $url Con los parámetros de la acción.
     * @param string $texto
     * @param bool $principal
     * @return string
     */
    public static function boton_post(\moodle_url $url, string $texto, bool $principal = false): string {
        $campos = \html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
        foreach ($url->params() as $clave => $valor) {
            $campos .= \html_writer::empty_tag('input', ['type' => 'hidden', 'name' => $clave, 'value' => $valor]);
        }
        $boton = \html_writer::tag('button', $texto, ['type' => 'submit', 'class' => 'btn ' . ($principal ? 'btn-primary' : 'btn-outline-primary')]);
        return \html_writer::tag('form', $campos . $boton, ['method' => 'post', 'action' => $url->out_omit_querystring(),
            'class' => 'aulasegura-form-boton']);
    }

    /**
     * Personas activas que, por su tipo de cuenta, no reciben un curso que les correspondería por departamento.
     *
     * @param \stdClass $cfg
     * @return int
     */
    public static function fuera_de_audiencia(\stdClass $cfg): int {
        global $DB, $CFG;
        if (empty($cfg->activo) || curso::es_voluntario($cfg)) {
            return 0;
        }
        [$insql, $params] = $DB->get_in_or_equal(audiencia::metodos_curso($cfg), SQL_PARAMS_NAMED, 'au', false);
        $params += ['guest' => $CFG->siteguest, 'nologin' => 'nologin'];
        $usuarios = $DB->get_records_sql("SELECT id, department FROM {user}
                                           WHERE deleted = 0 AND suspended = 0 AND confirmed = 1 AND id <> :guest
                                             AND auth <> :nologin AND auth $insql", $params);
        $admins = array_map('intval', explode(',', (string) $CFG->siteadmins));
        $departamentos = curso::departamentos((string) $cfg->audiencia);
        $n = 0;
        foreach ($usuarios as $u) {
            if (in_array((int) $u->id, $admins, true)) {
                continue;
            }
            if ($departamentos !== null && !in_array(\core_text::strtolower(trim((string) $u->department)), $departamentos, true)) {
                continue;
            }
            $n++;
        }
        return $n;
    }

    /**
     * Cabecera de la página: título, subtítulo y botones.
     *
     * @return string
     */
    protected static function cabecera(): string {
        if (self::$titulo === '') {
            return '';
        }
        $texto = '';
        if (self::$migas) {
            $texto .= \html_writer::div(
                implode(' / ', array_map(fn($m) => \html_writer::link($m[1], s($m[0])), self::$migas)),
                'aulasegura-migas'
            );
        }
        $texto .= \html_writer::tag('h1', s(self::$titulo), ['class' => 'aulasegura-titulo']);
        if (self::$subtitulo !== '') {
            $texto .= \html_writer::div(self::$subtitulo, 'aulasegura-subtitulo');
        }
        $html = \html_writer::div($texto, 'aulasegura-cabecera-texto');
        if (self::$acciones) {
            $html .= \html_writer::div(implode('', self::$acciones), 'aulasegura-cabecera-acciones');
        }
        return \html_writer::div($html, 'aulasegura-cabecera');
    }

    /**
     * Botón con aspecto uniforme.
     *
     * @param \moodle_url $url
     * @param string $texto
     * @param bool $principal
     * @param array $atributos
     * @return string
     */
    public static function boton(\moodle_url $url, string $texto, bool $principal = false, array $atributos = []): string {
        $atributos['class'] = trim('btn ' . ($principal ? 'btn-primary' : 'btn-outline-primary') . ' ' . ($atributos['class'] ?? ''));
        return \html_writer::link($url, $texto, $atributos);
    }

    /**
     * Tarjeta con una cifra.
     *
     * @param string $titulo
     * @param int|string $valor
     * @param string $clase
     * @param string $detalle
     * @return string
     */
    public static function cifra(string $titulo, $valor, string $clase = '', string $detalle = ''): string {
        return \html_writer::div(
            \html_writer::div(s($titulo), 'aulasegura-cifra-titulo')
            . \html_writer::div(s((string) $valor), 'aulasegura-cifra-valor ' . $clase)
            . ($detalle !== '' ? \html_writer::div(s($detalle), 'aulasegura-cifra-detalle') : ''),
            'aulasegura-cifra'
        );
    }

    /**
     * Cierra el diseño del panel y pinta el pie de la página.
     *
     * @return string
     */
    public static function pie(): string {
        global $OUTPUT;
        $html = self::$abierto ? \html_writer::end_div() . \html_writer::end_div() : '';
        self::$abierto = false;
        return $html . $OUTPUT->footer();
    }

    /**
     * Prepara una página del panel y comprueba el acceso.
     *
     * @param string $pagina
     * @param string $titulo
     * @param array $params
     */
    public static function pagina_admin(string $pagina, string $titulo, array $params = []): void {
        self::pagina_panel(new \moodle_url('/local/aulasegura/admin/' . $pagina, $params), $titulo);
    }

    /**
     * Prepara como página del panel cualquier dirección (por ejemplo, la Apariencia del tema).
     *
     * @param \moodle_url $url
     * @param string $titulo
     * @param string $capacidad Permiso que exige, además de ver el panel.
     */
    public static function pagina_panel(\moodle_url $url, string $titulo, string $capacidad = ''): void {
        global $PAGE;
        require_login(null, false);
        $contexto = \context_system::instance();
        require_capability('local/aulasegura:ver', $contexto);
        if ($capacidad !== '') {
            require_capability($capacidad, $contexto);
        }
        $PAGE->set_context($contexto);
        $PAGE->set_url($url);
        $PAGE->set_pagelayout('standard');
        $PAGE->set_title($titulo . ' · ' . get_string('panel', 'local_aulasegura'));
        $PAGE->set_heading('');
        $PAGE->add_body_class('aulasegura-panel');
        $PAGE->set_primary_active_tab('aulasegura_panel');
        self::$titulo = $titulo;
        $PAGE->navbar->add(get_string('panel', 'local_aulasegura'), new \moodle_url('/local/aulasegura/admin/index.php'));
        $PAGE->navbar->add($titulo);
    }
}
