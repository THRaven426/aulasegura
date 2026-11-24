<?php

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
$buscar = function(string $id) use ($DB) {
    $usuarios = $DB->get_records_select('user', 'deleted = 0 AND (LOWER(email) = LOWER(?) OR LOWER(username) = LOWER(?))',
        [$id, $id]);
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
