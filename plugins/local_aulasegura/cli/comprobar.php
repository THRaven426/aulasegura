<?php

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

[$opciones, $sobrantes] = cli_get_params(['json' => false, 'help' => false], ['h' => 'help']);

$resultados = [];
$comprobar = function(string $medida, string $texto, bool $ok, string $detalle = '') use (&$resultados) {
    $resultados[] = ['medida' => $medida, 'control' => $texto, 'ok' => $ok, 'detalle' => $detalle];
};

$auths = array_filter(explode(',', (string) $CFG->auth));
$comprobar('op.acc.6', 'Inicio de sesión corporativo con Entra ID (MFA por acceso condicional)',
    in_array('oidc', $auths, true) && (string) get_config('auth_oidc', 'clientid') !== '');
$comprobar('op.acc.6', 'MFA de Moodle activo para cuentas locales (TOTP)',
    get_config('tool_mfa', 'enabled') && get_config('factor_totp', 'enabled'));
$admins = array_filter(explode(',', $CFG->siteadmins));
$sintotp = [];
foreach ($admins as $id) {
    $u = core_user::get_user($id);
    if ($u && $u->auth !== 'oidc' && !$DB->record_exists('tool_mfa', ['userid' => $id, 'factor' => 'totp', 'revoked' => 0])) {
        $sintotp[] = $u->username;
    }
}
$comprobar('op.acc.6', 'Administradores locales con TOTP registrado', !$sintotp, implode(', ', $sintotp));
$comprobar('op.acc.6', 'Política de contraseñas (mín. 14, complejidad)', !empty($CFG->passwordpolicy) && $CFG->minpasswordlength >= 14);
$comprobar('op.acc.6', 'Bloqueo por intentos fallidos', (int) $CFG->lockoutthreshold > 0 && (int) $CFG->lockoutthreshold <= 10);
$comprobar('op.acc.6', 'Caducidad de sesión por inactividad <= 8 h', (int) $CFG->sessiontimeout <= 8 * 3600);
$comprobar('op.acc.1', 'Acceso sólo autenticado (forcelogin) y sin invitados', !empty($CFG->forcelogin) && empty($CFG->guestloginbutton));
$comprobar('op.acc.1', 'Sin autorregistro', empty($CFG->registerauth));
$comprobar('mp.com.2', 'Cookies sólo por HTTPS', !empty($CFG->cookiesecure) && str_starts_with($CFG->wwwroot, 'https://'));
$comprobar('op.exp.8', 'Registro de actividad de Moodle (logstore estándar)',
    str_contains((string) get_config('tool_log', 'enabled_stores'), 'logstore_standard'));
$retencion = (int) get_config('logstore_standard', 'loglifetime');
$comprobar('op.exp.8', 'Retención de registros >= 365 días', $retencion === 0 || $retencion >= 365, $retencion . ' días');
$comprobar('op.exp.8', 'Auditoría a syslog (envío a SIEM)', (bool) get_config('local_aulasegura', 'auditoria_syslog'));
$comprobar('op.exp.6', 'Antivirus en subidas de ficheros', str_contains((string) $CFG->antiviruses, 'clamav'));
$comprobar('mp.s.2', 'Servicios web y app móvil desactivados', empty($CFG->enablewebservices) && empty($CFG->enablemobilewebservice));
$comprobar('mp.s.2', 'Sin incrustación en marcos de terceros', empty($CFG->allowframembedding));
$comprobar('op.exp.2', 'Cron sólo por línea de órdenes', !empty($CFG->cronclionly));
$comprobar('op.exp.2', 'Rutas ejecutables bloqueadas desde la web (preventexecpath)', !empty($CFG->preventexecpath));
$smtp = (string) $CFG->smtphosts;
$comprobar('mp.com.2', 'Correo saliente cifrado (TLS)', $smtp === '' || in_array((string) $CFG->smtpsecure, ['tls', 'ssl'], true)
    || preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/', $smtp), $smtp ?: 'sin SMTP');
$ficheroclave = \local_aulasegura\certificado::fichero_clave();
$permisos = is_file($ficheroclave) ? fileperms($ficheroclave) & 0777 : 0;
$comprobar('mp.com.3', 'Clave de sellado de certificados fuera de la base de datos y protegida',
    is_readable($ficheroclave) && ($permisos & 0007) === 0 && ($permisos & 0222) === 0
    && get_config('local_aulasegura', 'secreto') === false, $ficheroclave . ' ' . decoct($permisos));
$alterados = 0;
$rs = $DB->get_recordset('local_aulasegura_cert');
foreach ($rs as $cert) {
    $alterados += \local_aulasegura\certificado::integro($cert) ? 0 : 1;
}
$rs->close();
$comprobar('mp.info.4', 'Todos los certificados conservan su sello', $alterados === 0, $alterados . ' alterados');
$ultimo = (int) get_config('tool_task', 'lastcronstart');
$comprobar('op.exp.2', 'Cron ejecutado en los últimos 10 minutos', $ultimo > time() - 600, $ultimo ? date('c', $ultimo) : 'nunca');
$debug = (int) $CFG->debug;
$comprobar('op.exp.2', 'Depuración desactivada en producción', $debug === 0 || $debug === DEBUG_MINIMAL);
$comprobar('mp.per.3/4', 'Hay cursos obligatorios activos', $DB->record_exists_select('local_aulasegura_curso',
    "activo = 1 AND audiencia <> 'voluntario'"));

if ($opciones['json']) {
    cli_writeln(json_encode($resultados, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
} else {
    foreach ($resultados as $r) {
        cli_writeln(sprintf('  [%s] %-10s %s%s', $r['ok'] ? ' OK ' : 'FALLA', $r['medida'], $r['control'],
            $r['detalle'] !== '' ? ' (' . $r['detalle'] . ')' : ''));
    }
}
exit(count(array_filter($resultados, fn($r) => !$r['ok'])) > 0 ? 1 : 0);
