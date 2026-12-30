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
 * CLI: avisa a los administradores de que ha cambiado la IP del servidor.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

[$opciones, $sobrantes] = cli_get_params(
    ['anterior' => '', 'actual' => '', 'nombre' => '', 'help' => false],
    ['h' => 'help']
);
if ($opciones['help'] || $sobrantes) {
    cli_writeln("Avisa a los administradores del sitio de que ha cambiado la IP del servidor.\n\n"
        . '  --anterior=IP --actual=IP --nombre=DIRECCION_DEL_SITIO');
    exit($opciones['help'] ? 0 : 1);
}
try {
    $r = \local_aulasegura\servidor::avisar_cambio_ip(
        (string) $opciones['anterior'],
        (string) $opciones['actual'],
        (string) $opciones['nombre']
    );
} catch (\invalid_parameter_exception $e) {
    cli_error($e->getMessage());
}
// Un correo fallido no es un error de la orden: el aviso ya está en la plataforma y repetirla lo duplicaría.
cli_writeln('Avisos de cambio de IP: ' . $r['enviados'] . ' enviados, ' . $r['fallidos'] . ' con error.');
