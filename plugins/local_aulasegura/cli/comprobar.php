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
 * CLI: comprobación de los controles de seguridad de la instalación.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->libdir . '/filelib.php');

[$opciones, $sobrantes] = cli_get_params(['json' => false, 'help' => false], ['h' => 'help']);

/** @var string Resultado correcto. */
const OK = 'OK';
/** @var string Resultado con aviso. */
const AVISO = 'AVISO';
/** @var string Resultado fallido. */
const FALLA = 'FALLA';

$resultados = [];
$anotar = function (string $medida, string $texto, string $estado, string $detalle = '') use (&$resultados) {
    $resultados[] = ['medida' => $medida, 'control' => $texto, 'estado' => $estado, 'ok' => $estado === OK, 'detalle' => $detalle];
};
$comprobar = fn(string $medida, string $texto, bool $ok, string $detalle = '') => $anotar(
    $medida,
    $texto,
    $ok ? OK : FALLA,
    $detalle
);

$auths = array_filter(explode(',', (string) $CFG->auth));
$comprobar(
    'op.acc.1',
    'Métodos de inicio de sesión limitados a Entra ID (oidc) y cuentas locales',
    !array_diff($auths, ['oidc', 'manual']),
    implode(',', array_unique(array_merge(['manual'], $auths)))
);
$comprobar(
    'op.acc.6',
    'Inicio de sesión corporativo con Entra ID (MFA por acceso condicional)',
    in_array('oidc', $auths, true) && (string) get_config('auth_oidc', 'clientid') !== ''
);
$comprobar(
    'op.acc.6',
    'MFA de Moodle activo para cuentas locales (TOTP)',
    get_config('tool_mfa', 'enabled') && get_config('factor_totp', 'enabled')
);
$admins = array_filter(explode(',', $CFG->siteadmins));
$sintotp = [];
foreach ($admins as $id) {
    $u = core_user::get_user($id);
    if ($u && $u->auth !== 'oidc' && !$DB->record_exists('tool_mfa', ['userid' => $id, 'factor' => 'totp', 'revoked' => 0])) {
        $sintotp[] = $u->username;
    }
}
$comprobar('op.acc.6', 'Administradores locales con TOTP registrado', !$sintotp, implode(', ', $sintotp));
$comprobar('op.acc.6', 'Política de contraseñas (mín. 8, complejidad)', !empty($CFG->passwordpolicy) && $CFG->minpasswordlength >= 8);
$comprobar('op.acc.6', 'Bloqueo por intentos fallidos', (int) $CFG->lockoutthreshold > 0 && (int) $CFG->lockoutthreshold <= 10);
$comprobar(
    'op.acc.6',
    'Caducidad de sesión por inactividad entre 30 min y 4 h',
    (int) $CFG->sessiontimeout >= 1800 && (int) $CFG->sessiontimeout <= 14400,
    intdiv((int) $CFG->sessiontimeout, 60) . ' min'
);
$comprobar(
    'op.acc.6',
    'Sesiones simultáneas por usuario limitadas (1 a 3)',
    (int) ($CFG->limitconcurrentlogins ?? 0) >= 1 && (int) ($CFG->limitconcurrentlogins ?? 0) <= 3,
    (string) (int) ($CFG->limitconcurrentlogins ?? 0)
);
$comprobar('op.acc.1', 'Acceso sólo autenticado (forcelogin) y sin invitados', !empty($CFG->forcelogin) && empty($CFG->guestloginbutton));
$comprobar('op.acc.1', 'Sin autorregistro', empty($CFG->registerauth));
$comprobar('mp.com.2', 'Cookies sólo por HTTPS', !empty($CFG->cookiesecure) && str_starts_with($CFG->wwwroot, 'https://'));
$comprobar(
    'op.exp.8',
    'Registro de actividad de Moodle (logstore estándar)',
    str_contains((string) get_config('tool_log', 'enabled_stores'), 'logstore_standard')
);
$retencion = (int) get_config('logstore_standard', 'loglifetime');
$comprobar('op.exp.8', 'Retención de registros >= 365 días', $retencion === 0 || $retencion >= 365, $retencion . ' días');
$registroauditoria = '/var/log/aulasegura/auditoria.log';
$socketsyslog = \local_aulasegura\auditoria::syslog_disponible();
$ultimaauditoria = @filemtime($registroauditoria) ?: 0;
if (!get_config('local_aulasegura', 'auditoria_syslog')) {
    $anotar('op.exp.8', 'Auditoría a syslog', FALLA, 'AUDITORIA_SYSLOG desactivada');
} else if (!$socketsyslog) {
    $anotar('op.exp.8', 'Auditoría a syslog', FALLA, 'no existe /dev/log: el servicio rsyslog no está en marcha');
} else if ($ultimaauditoria < time() - DAYSECS) {
    $anotar('op.exp.8', 'Auditoría a syslog', FALLA, $registroauditoria . ' sin escrituras en las últimas 24 h'
        . ($ultimaauditoria ? ' (' . date('c', $ultimaauditoria) . ')' : ''));
} else {
    $anotar('op.exp.8', 'Auditoría a syslog', OK, $registroauditoria . ' ' . date('c', $ultimaauditoria));
}
$anotar(
    'op.exp.8',
    'Copia de la auditoría en un syslog remoto o SIEM',
    get_config('local_aulasegura', 'syslog_remoto') ? OK : AVISO,
    get_config('local_aulasegura', 'syslog_remoto') ? '' : 'SYSLOG_REMOTO vacío: la auditoría sólo se guarda en este servidor'
);
$comprobar('op.exp.6', 'Antivirus en subidas de ficheros', str_contains((string) $CFG->antiviruses, 'clamav'));
$comprobar('mp.s.2', 'Servicios web y app móvil desactivados', empty($CFG->enablewebservices) && empty($CFG->enablemobilewebservice));
$comprobar('mp.s.2', 'Sin incrustación en marcos de terceros', empty($CFG->allowframembedding));
$comprobar('op.exp.2', 'Cron sólo por línea de órdenes', !empty($CFG->cronclionly));
$comprobar('op.exp.2', 'Rutas ejecutables bloqueadas desde la web (preventexecpath)', !empty($CFG->preventexecpath));
$smtp = (string) $CFG->smtphosts;
if ($smtp === '') {
    $anotar('mp.com.2', 'Correo saliente cifrado (TLS)', AVISO, 'sin SMTP configurado: no se envían correos');
} else {
    $comprobar('mp.com.2', 'Correo saliente cifrado (TLS)', in_array((string) $CFG->smtpsecure, ['tls', 'ssl'], true)
        || preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/', $smtp), $smtp);
}
$ficheroclave = \local_aulasegura\certificado::fichero_clave();
$permisos = is_file($ficheroclave) ? fileperms($ficheroclave) & 0777 : 0;
$comprobar(
    'mp.com.3',
    'Clave de sellado de certificados fuera de la base de datos y protegida',
    is_readable($ficheroclave) && ($permisos & 0007) === 0 && ($permisos & 0222) === 0
    && get_config('local_aulasegura', 'secreto') === false,
    $ficheroclave === '' ? 'ruta de config.php fuera de /etc/aulasegura'
    : $ficheroclave . ' ' . decoct($permisos)
);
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
$comprobar('mp.per.3/4', 'Hay cursos obligatorios activos', $DB->record_exists_select(
    'local_aulasegura_curso',
    "activo = 1 AND audiencia <> 'voluntario'"
));

$comprobar('mp.s.2', 'Limpieza forzada del HTML mostrado (forceclean)', !empty($CFG->forceclean));
$comprobar(
    'RGPD',
    'Aviso de privacidad obligatorio y activo (tool_policy)',
    \local_aulasegura\politica::activa(),
    get_config('core', 'sitepolicyhandler') === 'tool_policy' ? '' : 'sitepolicyhandler no es tool_policy'
);
$comprobar(
    'RGPD',
    'Contacto con el delegado de protección de datos activado',
    (bool) get_config('tool_dataprivacy', 'contactdataprotectionofficer')
);

$justificadas = [\local_aulasegura\rol::GESTOR => ['local/aulasegura:importar']];
$admins = array_map('intval', $admins);
[$noadmin, $parametros] = $admins ? $DB->get_in_or_equal($admins, SQL_PARAMS_NAMED, 'adm', false) : ['<> 0', []];
$asignados = $DB->get_fieldset_sql("SELECT DISTINCT ra.roleid FROM {role_assignments} ra WHERE ra.userid $noadmin", $parametros);
$asignados = array_unique(array_merge(array_map('intval', $asignados), array_filter([(int) $CFG->defaultuserroleid,
    (int) ($CFG->defaultfrontpageroleid ?? 0), (int) ($CFG->guestroleid ?? 0)])));
$riesgos = [];
if ($asignados) {
    [$enroles, $parametros] = $DB->get_in_or_equal($asignados, SQL_PARAMS_NAMED, 'rol');
    $parametros += ['permitir' => CAP_ALLOW, 'xss' => RISK_XSS];
    $filas = $DB->get_recordset_sql("SELECT rc.id, r.shortname, rc.capability
                                       FROM {role_capabilities} rc
                                       JOIN {role} r ON r.id = rc.roleid
                                       JOIN {capabilities} c ON c.name = rc.capability
                                      WHERE rc.roleid $enroles AND rc.permission = :permitir
                                            AND " . $DB->sql_bitand('c.riskbitmask', ':xss') . " <> 0", $parametros);
    foreach ($filas as $f) {
        if (!in_array($f->capability, $justificadas[$f->shortname] ?? [], true)) {
            $riesgos[$f->shortname . ':' . $f->capability] = true;
        }
    }
    $filas->close();
}
$comprobar(
    'op.acc.4',
    'Roles de usuarios no administradores sin capacidades RISK_XSS no justificadas',
    !$riesgos,
    implode(', ', array_slice(array_keys($riesgos), 0, 10)) . (count($riesgos) > 10 ? ' …' : '')
);

$host = (string) parse_url($CFG->wwwroot, PHP_URL_HOST);
$autoconexion = null;
$motivoconexion = function () use ($host, &$autoconexion): string {
    global $CFG;
    if ($autoconexion === null) {
        if (gethostbyname($host) === $host && !filter_var($host, FILTER_VALIDATE_IP)) {
            $autoconexion = 'el servidor no resuelve su propio nombre (' . $host . ')';
        } else {
            // Conexión del servidor consigo mismo: la lista de bloqueo de Moodle (127.0.0.0/8, redes privadas)
            // impediría la prueba con un nombre que resuelve a 127.0.1.1 o a una IP interna.
            $curl = new curl(['ignoresecurity' => true]);
            $curl->head($CFG->wwwroot . '/login/index.php', ['CURLOPT_TIMEOUT' => 10, 'CURLOPT_CONNECTTIMEOUT' => 5]);
            $autoconexion = (int) ($curl->get_info()['http_code'] ?? 0) > 0 ? ''
                : 'el servidor no puede conectarse a ' . $CFG->wwwroot;
        }
    }
    return $autoconexion;
};
$estados = [
    \core\check\result::ERROR => FALLA,
    \core\check\result::CRITICAL => FALLA,
    \core\check\result::WARNING => AVISO,
    \core\check\result::UNKNOWN => AVISO,
];
foreach (\core\check\manager::get_security_checks() as $check) {
    $ref = $check->get_ref();
    try {
        $resultado = $check->get_result();
        $estado = $estados[$resultado->get_status()] ?? OK;
        $detalle = trim(preg_replace('/\s+/u', ' ', html_to_text((string) $resultado->get_summary(), 0, false)));
    } catch (\Throwable $e) {
        $estado = AVISO;
        $detalle = $e->getMessage();
    }
    if ($estado === FALLA && in_array($ref, ['core_publicpaths', 'core_router'], true) && ($motivo = $motivoconexion()) !== '') {
        $estado = AVISO;
        $detalle = $motivo . '; no se puede comprobar desde aquí. Compruébalo desde otro equipo o añade el nombre a /etc/hosts';
    }
    $anotar('moodle', 'Informe de seguridad de Moodle: ' . $ref, $estado, $detalle);
}

if ($opciones['json']) {
    cli_writeln(json_encode($resultados, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
} else {
    foreach ($resultados as $r) {
        $etiqueta = ['OK' => ' OK ', 'AVISO' => 'AVISO', 'FALLA' => 'FALLA'][$r['estado']];
        cli_writeln(sprintf(
            '  [%s] %-10s %s%s',
            $etiqueta,
            $r['medida'],
            $r['control'],
            $r['detalle'] !== '' ? ' (' . $r['detalle'] . ')' : ''
        ));
    }
}
exit(count(array_filter($resultados, fn($r) => $r['estado'] === FALLA)) > 0 ? 1 : 0);
