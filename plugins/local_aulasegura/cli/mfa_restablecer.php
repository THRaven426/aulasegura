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
 * CLI: restablece el segundo factor de un usuario.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

[$opciones, $sobrantes] = cli_get_params(['usuario' => '', 'help' => false], ['h' => 'help']);
if ($opciones['help'] || $opciones['usuario'] === '') {
    cli_writeln("Borra los factores TOTP de un usuario para que vuelva a registrarlos.\n\n  --usuario=NOMBRE");
    exit($opciones['help'] ? 0 : 1);
}
$u = $DB->get_record('user', ['username' => $opciones['usuario'], 'deleted' => 0]);
if (!$u) {
    cli_error('Usuario no encontrado.');
}
\core\session\manager::set_user(get_admin());
$factor = \tool_mfa\plugininfo\factor::get_factor('totp');
$factor->delete_factor_for_user($u);
cli_writeln('Factores TOTP borrados para ' . $u->username);
