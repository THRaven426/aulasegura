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
 * CLI: aplica la configuración de Aula Segura.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->libdir . '/adminlib.php');
require_once($CFG->dirroot . '/user/profile/lib.php');
require_once($CFG->dirroot . '/user/profile/definelib.php');

[$opciones, $sobrantes] = cli_get_params([
    'fichero' => '/etc/aulasegura/aulasegura.conf',
    'secretos' => '/etc/aulasegura/secretos.conf',
    'antivirus-pendiente' => false,
    'help' => false,
], ['h' => 'help']);

if ($opciones['help']) {
    cli_writeln("Aplica la configuración de Aula Segura sobre Moodle.\n\n"
        . "  --fichero=RUTA   configuración (por defecto /etc/aulasegura/aulasegura.conf)\n"
        . "  --secretos=RUTA  secretos (por defecto /etc/aulasegura/secretos.conf)\n"
        . "  --antivirus-pendiente  clamd aún no está en marcha (instalación): se avisa sin dar error");
    exit(0);
}

$leer = function (string $ruta): array {
    if (!is_readable($ruta)) {
        return [];
    }
    $datos = parse_ini_file($ruta, false, INI_SCANNER_RAW);
    return array_map(fn($v) => trim((string) $v, " \t\"'"), $datos ?: []);
};
$c = $leer($opciones['fichero']) + $leer($opciones['secretos']);
if (!$c) {
    cli_error('No se pudo leer ' . $opciones['fichero']);
}
$v = fn(string $k, string $d = '') => isset($c[$k]) && $c[$k] !== '' ? $c[$k] : $d;
$si = fn(string $k, string $d = 'si') => in_array(core_text::strtolower($v($k, $d)), ['si', 'sí', 'yes', '1', 'true'], true);

\core\session\manager::set_user(get_admin());
$paso = fn(string $t) => cli_writeln('  · ' . $t);

$paso('Identidad del sitio');
$sitio = $DB->get_record('course', ['id' => SITEID]);
$sitio->fullname = $v('ORGANIZACION', 'Aula Segura') . ' · ' . get_string('pluginname', 'local_aulasegura');
$sitio->shortname = $v('NOMBRE_CORTO', 'AulaSegura');
$sitio->summary = '';
// La portada no tiene calificaciones: sin esto, el perfil enseña su «Total del curso» como «Error».
$sitio->showgrades = 0;
$DB->update_record('course', $sitio);

$ajustes = [
    'forcelogin' => 1,
    'forceloginforprofiles' => 1,
    'forceloginforprofileimage' => 1,
    'opentowebcrawlers' => 0,
    'guestloginbutton' => 0,
    'autologinguests' => 0,
    'allowguestmymoodle' => 0,
    'registerauth' => '',
    'authpreventaccountcreation' => 0,
    'passwordpolicy' => 1,
    'minpasswordlength' => 8,
    'minpassworddigits' => 1,
    'minpasswordlower' => 1,
    'minpasswordupper' => 1,
    'minpasswordnonalphanum' => 1,
    'maxconsecutiveidentchars' => 3,
    'passwordreuselimit' => 10,
    'passwordchangelogout' => 1,
    'passwordchangetokendeletion' => 1,
    'checkpasswordstrength' => 1,
    'lockoutthreshold' => 5,
    'lockoutwindow' => 1800,
    'lockoutduration' => 1800,
    'protectusernames' => 1,
    'cookiesecure' => 1,
    'allowframembedding' => 0,
    'allowuserthemes' => 0,
    'allowcoursethemes' => 0,
    'allowcategorythemes' => 0,
    'allowthemechangeonurl' => 0,
    'allowuserblockhiding' => 1,
    'sessiontimeoutwarning' => 1200,
    'enablewebservices' => 0,
    'enablemobilewebservice' => 0,
    'enableblogs' => 0,
    'enablebadges' => 0,
    'enablenotes' => 0,
    'enableportfolios' => 0,
    'enablerssfeeds' => 0,
    'enablecourserequests' => 0,
    'enableanalytics' => 0,
    'enablegravatar' => 0,
    'enablecompletion' => 1,
    'enableavailability' => 1,
    'messaging' => 1,
    'messagingallusers' => 0,
    'emailchangeconfirmation' => 1,
    'cronclionly' => 1,
    'cronremotepassword' => '',
    'defaulthomepage' => '/local/aulasegura/index.php',
    'enabledashboard' => 0,
    'timezone' => $v('ZONA_HORARIA', 'Europe/Madrid'),
    'forcetimezone' => $v('ZONA_HORARIA', 'Europe/Madrid'),
    'country' => $v('PAIS', 'ES'),
    'supportemail' => $v('EMAIL_SOPORTE', $v('ADMIN_EMAIL')),
    'supportname' => $v('ORGANIZACION', 'Aula Segura'),
    'noreplyaddress' => $v('NOREPLY', 'noreply@' . $v('FQDN', 'localhost')),
    'emailfromvia' => 0,
    'showuseridentity' => 'email,department',
    'hiddenuserfields' => 'description,city,country,timezone,firstaccess,lastip,mycourses,groups,suspended',
    'block_html_allowcssclasses' => 0,
    'forceclean' => 1,
    'allowobjectembed' => 0,
    'enabletrusttext' => 0,
    'loglifetime' => 0,
    'profileroles' => '',
    'enableaccessibilitytools' => 1,
    'navshowallcourses' => 0,
    'allowindexing' => 2,
    'agedigitalconsentverification' => 0,
    'sitepolicyhandler' => 'tool_policy',
    'maxbytes' => 268435456,
    'usecomments' => 0,
    'usetags' => 0,
];
$paso('Bastionado de Moodle');
foreach ($ajustes as $k => $valor) {
    set_config($k, $valor);
}

$paso('Caducidad de sesión');
$minutos = $v('SESION_MINUTOS');
if ($minutos === '' && $v('SESION_HORAS') !== '') {
    $minutos = (string) \local_aulasegura\sesion::desde_horas((int) $v('SESION_HORAS'));
    cli_writeln('    aviso: SESION_HORAS está obsoleta; se usa SESION_MINUTOS=' . $minutos . '.');
}
if ($minutos === '') {
    $minutos = (string) \local_aulasegura\sesion::DEFECTO;
} else if (!ctype_digit($minutos) || !in_array((int) $minutos, \local_aulasegura\sesion::OPCIONES, true)) {
    cli_writeln('    aviso: SESION_MINUTOS no válido (' . $minutos . '); valores admitidos: '
        . implode(', ', \local_aulasegura\sesion::OPCIONES) . '. Se usa ' . \local_aulasegura\sesion::DEFECTO . '.');
    $minutos = (string) \local_aulasegura\sesion::DEFECTO;
}
$simultaneas = $v('SESIONES_SIMULTANEAS', (string) \local_aulasegura\sesion::SIMULTANEAS_DEFECTO);
if (
    !ctype_digit($simultaneas) || (int) $simultaneas < \local_aulasegura\sesion::SIMULTANEAS_MIN
        || (int) $simultaneas > \local_aulasegura\sesion::SIMULTANEAS_MAX
) {
    cli_writeln('    aviso: SESIONES_SIMULTANEAS no válido (' . $simultaneas . '); se usa '
        . \local_aulasegura\sesion::SIMULTANEAS_DEFECTO . '.');
    $simultaneas = (string) \local_aulasegura\sesion::SIMULTANEAS_DEFECTO;
}
set_config('sesion_minutos', (int) $minutos, 'local_aulasegura');
set_config('sesiones_simultaneas', (int) $simultaneas, 'local_aulasegura');
\local_aulasegura\sesion::aplicar();

$paso('Módulos, bloques y filtros sin uso');
$modulos = core_plugin_manager::resolve_plugininfo_class('mod');
foreach ($DB->get_fieldset('modules', 'name') as $modulo) {
    $modulos::enable_plugin($modulo, in_array($modulo, ['page', 'quiz', 'qbank'], true) ? 1 : 0);
}
$bloques = core_plugin_manager::resolve_plugininfo_class('block');
foreach (
    ['tag_flickr', 'tag_youtube', 'rss_client', 'globalsearch', 'blog_menu', 'blog_recent', 'blog_tags', 'badges',
        'online_users', 'login', 'mentees', 'social_activities', 'private_files', 'comments', 'tags'] as $bloque
) {
    if ($DB->record_exists('block', ['name' => $bloque])) {
        $bloques::enable_plugin($bloque, 0);
    }
}
require_once($CFG->libdir . '/filterlib.php');
foreach (['mathjaxloader', 'displayh5p'] as $filtro) {
    if (core_component::get_component_directory('filter_' . $filtro)) {
        filter_set_global_state($filtro, TEXTFILTER_DISABLED);
    }
}
require_once($CFG->dirroot . '/repository/lib.php');
foreach (['contentbank', 'url', 'user', 'wikimedia'] as $repositorio) {
    $tipo = repository::get_type_by_typename($repositorio);
    if ($tipo && $tipo->get_visible()) {
        $tipo->update_visibility(false);
    }
}
$tarea = \core\task\manager::get_scheduled_task(\core\task\h5p_get_content_types_task::class);
if ($tarea && !$tarea->get_disabled()) {
    $tarea->set_disabled(true);
    \core\task\manager::configure_scheduled_task($tarea);
}
foreach (array_unique([(int) $CFG->defaultuserroleid, (int) $DB->get_field('role', 'id', ['shortname' => 'user'])]) as $rolid) {
    if ($rolid) {
        unassign_capability('moodle/user:manageownfiles', $rolid, context_system::instance()->id);
    }
}
$menu = array_filter(
    preg_split('/\R/', (string) get_config('core', 'customusermenuitems')),
    fn($l) => trim($l) !== '' && !str_starts_with(trim($l), 'privatefiles,')
);
set_config('customusermenuitems', implode("\n", $menu));
\local_aulasegura\dispositivo::menu_usuario();

$paso('Idiomas');
require_once($CFG->libdir . '/filterlib.php');
$idioma = core_text::strtolower($v('IDIOMA', 'es'));
$idiomas = array_map(fn($l) => core_text::strtolower(trim($l)), explode(',', $v('IDIOMAS', 'es,en')));
array_unshift($idiomas, $idioma);
$sm = get_string_manager();
$disponibles = [];
foreach (array_unique(array_filter($idiomas)) as $l) {
    if (!\local_aulasegura\i18n::valido($l)) {
        cli_writeln('    aviso: código de idioma no válido: ' . $l);
    } else if (!$sm->translation_exists($l, false)) {
        cli_writeln('    aviso: el paquete de idioma «' . $l . '» no está instalado (aulasegura idioma ' . $l . ').');
    } else {
        $disponibles[] = $l;
    }
}
if (!in_array($idioma, $disponibles, true)) {
    $idioma = $disponibles[0] ?? 'en';
}
set_config('lang', $idioma);
set_config('autolang', 0);
set_config('langlist', count($disponibles) > 1 ? implode(',', $disponibles) : '');
set_config('langmenu', count($disponibles) > 1 ? 1 : 0);
set_config('langmenuinsecurelayout', count($disponibles) > 1 ? 1 : 0);
set_config('langstringcache', 1);
filter_set_global_state('multilang', TEXTFILTER_ON);
filter_set_applies_to_strings('multilang', true);
set_config('formatstringstriptags', 1);
$sm->reset_caches();
set_config('loglifetime', max(365, (int) $v('REGISTROS_DIAS', '730')), 'logstore_standard');
set_config('enabled_stores', 'logstore_standard', 'tool_log');
set_config('logguests', 0, 'logstore_standard');
set_config('unenrolaction', 3, 'enrol_cohort');
set_config('moodle_coursecompleted_disable', 1, 'message');
set_config('expiredaction', 3, 'enrol_self');

$paso('Correo');
if ($v('SMTP_HOST') !== '') {
    set_config('smtphosts', $v('SMTP_HOST') . ':' . $v('SMTP_PUERTO', '587'));
    $seg = core_text::strtolower($v('SMTP_SEGURIDAD', 'tls'));
    set_config('smtpsecure', in_array($seg, ['tls', 'ssl'], true) ? $seg : '');
    set_config('smtpauthtype', $v('SMTP_USUARIO') !== '' ? 'LOGIN' : '');
    set_config('smtpuser', $v('SMTP_USUARIO'));
    set_config('smtppass', $v('SMTP_CLAVE'));
}

$paso('Imagen corporativa');
$color = fn(string $k, string $d = '') => preg_match('/^#[0-9a-fA-F]{6}$/', $v($k)) ? core_text::strtolower($v($k)) : $d;
$fs = get_file_storage();
$sistema = context_system::instance();
$imagen = function (string $ruta, string $componente, string $area, array $tipos) use ($fs, $sistema): bool {
    if (
        $ruta === '' || !is_readable($ruta) || filesize($ruta) > 5242880
            || !in_array(core_text::strtolower(pathinfo($ruta, PATHINFO_EXTENSION)), $tipos, true)
    ) {
        if ($ruta !== '') {
            cli_problem('    Imagen no válida o ilegible: ' . $ruta);
        }
        return false;
    }
    $nombre = clean_filename(basename($ruta));
    $fs->delete_area_files($sistema->id, $componente, $area, 0);
    $fs->create_file_from_pathname(['contextid' => $sistema->id, 'component' => $componente, 'filearea' => $area,
        'itemid' => 0, 'filepath' => '/', 'filename' => $nombre], $ruta);
    set_config($area, '/' . $nombre, $componente);
    return true;
};
$tipos = ['png', 'jpg', 'jpeg', 'webp'];
set_config('organizacion', $v('ORGANIZACION'), 'local_aulasegura');
set_config('color', $color('COLOR', '#111111'), 'local_aulasegura');
set_config('firmante_nombre', $v('FIRMANTE_NOMBRE'), 'local_aulasegura');
set_config('firmante_cargo', $v('FIRMANTE_CARGO'), 'local_aulasegura');
$cambio = function (string $marca, string $valor, callable $aplicar): void {
    if (get_config('local_aulasegura', 'conf_' . $marca) !== $valor && $aplicar() !== false) {
        set_config('conf_' . $marca, $valor, 'local_aulasegura');
    }
};
$huella = fn(string $ruta) => $ruta !== '' && is_readable($ruta) ? $ruta . ':' . filesize($ruta) . ':' . filemtime($ruta) : '';
foreach (['logo', 'logocompact'] as $area) {
    $cambio($area, $huella($v('LOGO')), fn() => $imagen($v('LOGO'), 'core_admin', $area, $tipos));
}
$cambio('favicon', $huella($v('FAVICON')), fn() => $imagen($v('FAVICON'), 'core_admin', 'favicon', array_merge($tipos, ['ico'])));
if (core_component::get_component_directory('theme_aulasegura')) {
    require_once($CFG->dirroot . '/theme/aulasegura/lib.php');
    $tema = fn(string $ajuste, string $valor) => $cambio(
        'tema_' . $ajuste,
        $valor,
        fn() => set_config($ajuste, $valor, 'theme_aulasegura')
    );
    $modos = ['claro' => 'light', 'oscuro' => 'dark', 'auto' => 'auto', 'light' => 'light', 'dark' => 'dark'];
    $tema('colorprincipal', $color('COLOR', '#111111'));
    $tema('coloracento', $color('COLOR_ACENTO'));
    $tema('modocolor', $modos[core_text::strtolower($v('MODO_COLOR', 'auto'))] ?? 'auto');
    $tema('bienvenida_es', str_replace('\\n', "\n", $v('TEXTO_ACCESO')));
    $tema('bienvenida_en', str_replace('\\n', "\n", $v('TEXTO_ACCESO_EN')));
    $tema('pie', $v('PIE_TEXTO'));
    $cambio(
        'imagenacceso',
        $huella($v('IMAGEN_ACCESO')),
        fn() => $imagen($v('IMAGEN_ACCESO'), 'theme_aulasegura', 'imagenacceso', $tipos)
    );
    set_config('theme', 'aulasegura');
    unset_config('scss', 'theme_boost');
    unset_config('brandcolor', 'theme_boost');
    theme_aulasegura_aplicar_modo();
} else {
    set_config('brandcolor', $color('COLOR', '#1f4e79'), 'theme_boost');
    set_config('theme', 'boost');
}
foreach (['allowuserthemes', 'allowcoursethemes', 'allowcategorythemes', 'allowcohortthemes', 'allowthemechangeonurl'] as $k) {
    set_config($k, 0);
}
set_config('themelist', '');
$DB->set_field('tool_usertours_tours', 'enabled', 0);
cache::make('tool_usertours', 'tourdata')->purge();
theme_reset_all_caches();

$paso('Ajustes de la plataforma');
set_config('audiencia_auth', $v('AUDIENCIA_AUTH', 'oidc'), 'local_aulasegura');
set_config('aviso_dias', (int) $v('AVISO_DIAS', '30'), 'local_aulasegura');
set_config('verificacion_publica', $si('VERIFICACION_PUBLICA') ? 1 : 0, 'local_aulasegura');
set_config('auditoria_syslog', $si('AUDITORIA_SYSLOG') ? 1 : 0, 'local_aulasegura');
set_config('syslog_remoto', $v('SYSLOG_REMOTO') !== '' ? 1 : 0, 'local_aulasegura');
\local_aulasegura\certificado::secreto();
unset_config('secreto', 'local_aulasegura');

$paso('Campos de perfil');
$categoria = $DB->get_record('user_info_category', ['name' => 'Aula Segura']);
if (!$categoria) {
    $categoria = (object) ['name' => 'Aula Segura', 'sortorder' => $DB->count_records('user_info_category') + 1];
    $categoria->id = $DB->insert_record('user_info_category', $categoria);
}
$multi = fn(string $clave) => \local_aulasegura\i18n::titulo(array_combine(
    $disponibles,
    array_map(fn($l) => $sm->get_string($clave, 'local_aulasegura', null, $l), $disponibles)
));
foreach (['puesto' => $multi('campo_puesto'), 'responsable_email' => $multi('campo_responsable')] as $corto => $nombre) {
    if ($DB->record_exists('user_info_field', ['shortname' => $corto])) {
        $DB->set_field('user_info_field', 'name', $nombre, ['shortname' => $corto]);
        continue;
    }
    $campo = (object) [
        'shortname' => $corto, 'name' => $nombre, 'datatype' => 'text', 'description' => '', 'descriptionformat' => FORMAT_HTML,
        'categoryid' => $categoria->id, 'sortorder' => $DB->count_records('user_info_field', ['categoryid' => $categoria->id]) + 1,
        'required' => 0, 'locked' => 1, 'visible' => PROFILE_VISIBLE_PRIVATE, 'forceunique' => 0, 'signup' => 0,
        'defaultdata' => '', 'defaultdataformat' => 0, 'param1' => 30, 'param2' => 255, 'param3' => 0, 'param4' => '', 'param5' => '',
    ];
    $DB->insert_record('user_info_field', $campo);
}

$paso('Rol «Gestor de formación»');
\local_aulasegura\rol::configurar_gestor($multi('rol_gestor'), $multi('rol_gestor_desc'));

$paso('MFA');
set_config('enabled', 1, 'tool_mfa');
set_config('lockout', 10, 'tool_mfa');
set_config('enabled', 1, 'factor_totp');
set_config('weight', 100, 'factor_totp');
set_config('window', 1, 'factor_totp');
set_config('enabled', 1, 'factor_auth');
set_config('weight', 100, 'factor_auth');
set_config('goodauth', 'oidc', 'factor_auth');
set_config('enabled', 1, 'factor_grace');
set_config('weight', 100, 'factor_grace');
set_config('forcesetup', 1, 'factor_grace');
set_config('graceperiod', DAYSECS, 'factor_grace');
foreach (['nosetup', 'iprange', 'email', 'token', 'cohort', 'role', 'admin', 'capability', 'sms'] as $f) {
    set_config('enabled', 0, 'factor_' . $f);
}
set_config('enabled', 1, 'factor_webauthn');
set_config('weight', 100, 'factor_webauthn');
set_config('userverification', 'preferred', 'factor_webauthn');
set_config('authenticatortypes', 'usb,nfc,ble,hybrid,internal', 'factor_webauthn');
set_config('factor_order', 'totp,webauthn,auth,grace', 'tool_mfa');

$paso('Antivirus');
set_config('notifyemail', $v('ADMIN_EMAIL'), 'antivirus');
if ($si('ANTIVIRUS') && file_exists('/var/run/clamav/clamd.ctl')) {
    set_config('antiviruses', 'clamav');
    set_config('runningmethod', 'unixsocket', 'antivirus_clamav');
    set_config('pathtounixsocket', '/var/run/clamav/clamd.ctl', 'antivirus_clamav');
    set_config('clamfailureonupload', $v('ANTIVIRUS_FALLO', 'actlikevirus'), 'antivirus_clamav');
} else if ($si('ANTIVIRUS') && $opciones['antivirus-pendiente']) {
    cli_writeln('    clamd aún no está en marcha: el antivirus se activa al terminar la instalación.');
} else if ($si('ANTIVIRUS')) {
    cli_problem('    ERROR: ANTIVIRUS=si pero no existe el socket de clamd (/var/run/clamav/clamd.ctl): las subidas de ficheros '
        . 'no se analizan. Arranca clamav-daemon y vuelve a ejecutar «aulasegura configurar».');
}

$paso('Entra ID (Microsoft 365)');
$tenant = $v('ENTRA_TENANT');
$cliente = $v('ENTRA_CLIENTE');
$secreto = $v('ENTRA_SECRETO');
$auths = [];
$concertificado = $v('ENTRA_AUTENTICACION') === 'certificado';
if ($tenant !== '' && $cliente !== '' && ($secreto !== '' || $concertificado)) {
    $base = 'https://login.microsoftonline.com/' . $tenant;
    $oidc = [
        'idptype' => 1,
        'clientid' => $cliente,
        'clientauthmethod' => 1,
        'clientsecret' => $concertificado ? '' : $secreto,
        'authendpoint' => $base . '/oauth2/authorize',
        'tokenendpoint' => $base . '/oauth2/token',
        'oidcresource' => 'https://graph.microsoft.com',
        'oidcscope' => 'openid profile email',
        'opname' => $v('ENTRA_BOTON', 'Cuenta corporativa (Microsoft 365)'),
        'forceredirect' => $si('ENTRA_FORZAR', 'si') ? 1 : 0,
        'usepkce' => 1,
        'secretexpiryrecipients' => $v('ADMIN_EMAIL'),
        'microsoftcloud' => 1,
        'single_sign_off' => 1,
        'logoutendpoint' => $base . '/oauth2/logout',
        'field_map_firstname' => 'givenName',
        'field_map_lastname' => 'surname',
        'field_map_email' => 'mail',
        'field_map_department' => 'department',
        'field_map_institution' => 'companyName',
        'field_map_profile_field_puesto' => 'jobTitle',
        'field_map_profile_field_responsable_email' => 'manager_email',
    ];
    foreach (
        ['firstname', 'lastname', 'email', 'department', 'institution', 'profile_field_puesto',
            'profile_field_responsable_email'] as $campo
    ) {
        $oidc['field_updatelocal_' . $campo] = 'always';
        $oidc['field_lock_' . $campo] = 'locked';
    }
    foreach ($oidc as $k => $valor) {
        set_config($k, $valor, 'auth_oidc');
    }
    $auths[] = 'oidc';
    set_config(
        'usersync',
        'create,update,suspend,reenable,disabledsyncsuspend,disabledsyncreenable,match,matchswitchauth',
        'local_o365'
    );
    set_config('usersync_suspension_h', 2, 'local_o365');
    set_config('usersync_suspension_m', 0, 'local_o365');
    set_config('coursesync', 'off', 'local_o365');
    set_config('cohortsync', 0, 'local_o365');
} else {
    cli_writeln('    aviso: sin datos de Entra ID; sólo podrá entrar el usuario local de seguridad.');
}
set_config('auth', implode(',', $auths));

$paso('Matriculación');
$enrols = array_filter(explode(',', (string) $CFG->enrol_plugins_enabled));
foreach (['manual', 'self', 'cohort'] as $e) {
    if (!in_array($e, $enrols, true)) {
        $enrols[] = $e;
    }
}
$enrols = array_values(array_diff($enrols, ['guest']));
set_config('enrol_plugins_enabled', implode(',', $enrols));

$paso('Campos bloqueados en cuentas locales');
foreach (['firstname', 'lastname', 'email', 'department'] as $campo) {
    set_config('field_lock_' . $campo, 'locked', 'auth_manual');
}

$paso('Cuenta local de seguridad');
$admin = get_admin();
if ($v('ADMIN_EMAIL') !== '') {
    $DB->set_field('user', 'email', $v('ADMIN_EMAIL'), ['id' => $admin->id]);
}
$DB->set_field('user', 'firstname', 'Seguridad', ['id' => $admin->id]);
$DB->set_field('user', 'lastname', $v('ORGANIZACION', 'Aula Segura'), ['id' => $admin->id]);

$paso('Aviso de privacidad y delegado de protección de datos');
set_config('contactdataprotectionofficer', 1, 'tool_dataprivacy');
set_config('showdataretentionsummary', 1, 'tool_dataprivacy');
set_config('dporoles', '', 'tool_dataprivacy');
$dpo = $v('DPO_EMAIL', $v('EMAIL_SOPORTE', $v('ADMIN_EMAIL')));
if ($dpo !== '' && !validate_email($dpo)) {
    cli_writeln('    aviso: DPO_EMAIL no es una dirección válida: ' . $dpo);
    $dpo = $v('EMAIL_SOPORTE', $v('ADMIN_EMAIL'));
}
\local_aulasegura\politica::textos_aceptacion();
$politica = $v('POLITICA_PRIVACIDAD');
$datospolitica = [
    'organizacion' => $v('ORGANIZACION', 'Aula Segura'),
    'dpo' => $dpo,
    'registros' => max(365, (int) $v('REGISTROS_DIAS', '730')),
    'entra' => in_array('oidc', $auths, true),
    'idiomas' => $disponibles ?: [$idioma],
];
$mensajes = [
    \local_aulasegura\politica::CREADA => 'política de privacidad creada',
    \local_aulasegura\politica::ACTUALIZADA => 'nueva versión de la política de privacidad (deberá aceptarse de nuevo)',
    \local_aulasegura\politica::SIN_CAMBIOS => 'la política de privacidad ya existe; no se modifica',
];
try {
    cli_writeln('    ' . $mensajes[\local_aulasegura\politica::asegurar($datospolitica + ['fichero' => $politica])]);
} catch (\moodle_exception $e) {
    cli_problem('    ERROR: no se pudo aplicar POLITICA_PRIVACIDAD (' . $politica . '): debe ser un fichero .html o .md legible, '
        . 'en UTF-8 y de 1 MB como máximo. Se mantiene la política actual.');
    if (!\local_aulasegura\politica::actual()) {
        cli_writeln('    ' . $mensajes[\local_aulasegura\politica::asegurar($datospolitica)] . ' con la plantilla');
    }
}

\local_aulasegura\audiencia::sincronizar_todo();
purge_all_caches();
cli_writeln('Configuración aplicada.');
