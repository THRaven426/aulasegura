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

namespace local_aulasegura;

defined('MOODLE_INTERNAL') || die();

class vista {
    const CLASES = [
        progreso::PENDIENTE => 'text-bg-light border',
        progreso::ENCURSO => 'text-bg-info',
        progreso::COMPLETADO => 'text-bg-success',
        progreso::CADUCADO => 'text-bg-warning',
        progreso::REVOCADO => 'text-bg-danger',
        certificado::VALIDO => 'text-bg-success',
        certificado::SUSTITUIDO => 'text-bg-secondary',
    ];

    public static function iniciales(string $nombre): string {
        $partes = preg_split('/\s+/u', trim($nombre), -1, PREG_SPLIT_NO_EMPTY);
        return implode(' ', array_map(fn($p) => \core_text::strtoupper(\core_text::substr($p, 0, 1)) . '.', $partes));
    }

    public static function celda($valor): string {
        $valor = (string) $valor;
        return preg_match('/^[=+\-@\t\r]/', $valor) ? "'" . $valor : $valor;
    }

    public static function auditar(string $pagina, string $exportar = ''): void {
        event\panel_consultado::create(['context' => \context_system::instance(),
            'other' => ['pagina' => $pagina, 'exportar' => $exportar]])->trigger();
    }

    public static function estado(string $estado): string {
        $clase = self::CLASES[$estado] ?? 'text-bg-secondary';
        return \html_writer::span(get_string('estado_' . $estado, 'local_aulasegura'), 'badge ' . $clase);
    }

    public static function barra(int $porcentaje): string {
        $porcentaje = max(0, min(100, $porcentaje));
        return \html_writer::div(
            \html_writer::div('', 'progress-bar', ['role' => 'progressbar', 'style' => 'width: ' . $porcentaje . '%',
                'aria-valuenow' => $porcentaje, 'aria-valuemin' => 0, 'aria-valuemax' => 100]),
            'progress',
            ['style' => 'height: 6px', 'title' => $porcentaje . ' %']
        );
    }

    public static function fecha(int $marca): string {
        return $marca > 0 ? userdate($marca, get_string('strftimedatefullshort', 'core_langconfig')) : '-';
    }

    public static function pestanas(string $actual): string {
        $contexto = \context_system::instance();
        $pestanas = [
            new \tabobject('resumen', new \moodle_url('/local/aulasegura/admin/index.php'), get_string('resumen', 'local_aulasegura')),
            new \tabobject('usuarios', new \moodle_url('/local/aulasegura/admin/usuarios.php'), get_string('usuarios', 'local_aulasegura')),
            new \tabobject(
                'certificados',
                new \moodle_url('/local/aulasegura/admin/certificados.php'),
                get_string('certificados', 'local_aulasegura')
            ),
            new \tabobject(
                'notificaciones',
                new \moodle_url('/local/aulasegura/admin/notificaciones.php'),
                get_string('notificaciones', 'local_aulasegura')
            ),
            new \tabobject('cursos', new \moodle_url('/local/aulasegura/admin/cursos.php'), get_string('cursos', 'local_aulasegura')),
        ];
        if (has_capability('local/aulasegura:importar', $contexto)) {
            $pestanas[] = new \tabobject(
                'crear',
                new \moodle_url('/local/aulasegura/admin/crear.php'),
                get_string('crearcurso', 'local_aulasegura')
            );
            $pestanas[] = new \tabobject(
                'importar',
                new \moodle_url('/local/aulasegura/admin/importar.php'),
                get_string('importar', 'local_aulasegura')
            );
        }
        if (has_capability('moodle/site:config', $contexto) && \core_component::get_component_directory('theme_aulasegura')) {
            $pestanas[] = new \tabobject(
                'apariencia',
                new \moodle_url('/theme/aulasegura/apariencia.php'),
                get_string('apariencia', 'local_aulasegura')
            );
        }
        return print_tabs([$pestanas], $actual, null, null, true);
    }

    public static function pagina_admin(string $pagina, string $titulo, array $params = []): void {
        global $PAGE;
        require_login(null, false);
        $contexto = \context_system::instance();
        require_capability('local/aulasegura:ver', $contexto);
        $PAGE->set_context($contexto);
        $PAGE->set_url(new \moodle_url('/local/aulasegura/admin/' . $pagina, $params));
        $PAGE->set_pagelayout('standard');
        $PAGE->set_title($titulo . ' · ' . get_string('panel', 'local_aulasegura'));
        $PAGE->set_heading(get_string('panel', 'local_aulasegura'));
        $PAGE->navbar->add(get_string('panel', 'local_aulasegura'), new \moodle_url('/local/aulasegura/admin/index.php'));
        $PAGE->navbar->add($titulo);
    }
}
