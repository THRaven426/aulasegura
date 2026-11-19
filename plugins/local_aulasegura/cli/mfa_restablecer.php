<?php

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
