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
 * CLI: asigna o retira el rol de gestor de formación.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

[$opciones, $sobrantes] = cli_get_params([
    'anadir' => '',
    'quitar' => '',
    'listar' => false,
    'help' => false,
], ['h' => 'help']);

$rol = $DB->get_record('role', ['shortname' => 'gestorformacion']);
if (!$rol) {
    cli_error('No existe el rol gestorformacion. Ejecuta antes la configuración.');
}
$sistema = context_system::instance();
$buscar = function (string $id) use ($DB) {
    $usuarios = $DB->get_records_select(
        'user',
        'deleted = 0 AND (LOWER(email) = LOWER(?) OR LOWER(username) = LOWER(?))',
        [$id, $id]
    );
    if (!$usuarios) {
        cli_error('Usuario no encontrado: ' . $id . '. Debe haber iniciado sesión al menos una vez o estar sincronizado desde Entra ID.');
    }
    if (count($usuarios) > 1) {
        $usuarios = array_filter($usuarios, fn($u) => core_text::strtolower($u->username) === core_text::strtolower($id));
    }
    if (count($usuarios) !== 1) {
        cli_error('Hay varias cuentas que coinciden con ' . $id . ': indica el nombre de usuario exacto.');
    }
    return reset($usuarios);
};
\core\session\manager::set_user(get_admin());
if ($opciones['anadir'] !== '') {
    $u = $buscar($opciones['anadir']);
    role_assign($rol->id, $u->id, $sistema->id);
    cli_writeln('Asignado «Gestor de formación» a ' . fullname($u) . ' <' . $u->email . '>');
} else if ($opciones['quitar'] !== '') {
    $u = $buscar($opciones['quitar']);
    role_unassign($rol->id, $u->id, $sistema->id);
    cli_writeln('Retirado «Gestor de formación» a ' . fullname($u) . ' <' . $u->email . '>');
} else if ($opciones['listar']) {
    foreach (get_role_users($rol->id, $sistema, false, 'u.id, u.email, ' . implode(',', \core_user\fields::get_name_fields(true)) . ', u.lastaccess') as $u) {
        cli_writeln(sprintf('  %-40s %s', $u->email, fullname($u)));
    }
} else {
    cli_writeln("Gestiona el rol «Gestor de formación».\n\n  --anadir=EMAIL\n  --quitar=EMAIL\n  --listar");
}
