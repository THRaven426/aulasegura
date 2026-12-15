<?php

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->libdir . '/adminlib.php');
require_once($CFG->dirroot . '/user/profile/lib.php');
require_once($CFG->dirroot . '/user/profile/definelib.php');

[$opciones, $sobrantes] = cli_get_params([
    'fichero' => '/etc/aulasegura/aulasegura.conf',
    'secretos' => '/etc/aulasegura/secretos.conf',
    'help' => false,
], ['h' => 'help']);

if ($opciones['help']) {
    cli_writeln("Aplica la configuración de Aula Segura sobre Moodle.\n\n  --fichero=RUTA   configuración (por defecto /etc/aulasegura/aulasegura.conf)\n  --secretos=RUTA  secretos (por defecto /etc/aulasegura/secretos.conf)");
    exit(0);
}

$leer = function(string $ruta): array {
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
    'minpasswordlength' => 14,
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
    'sessiontimeout' => max(1, (int) $v('SESION_HORAS', '8')) * 3600,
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
    'loglifetime' => 0,
    'profileroles' => '',
    'enableaccessibilitytools' => 1,
    'navshowallcourses' => 0,
    'allowindexing' => 2,
    'agedigitalconsentverification' => 0,
    'sitepolicyhandler' => '',
];
$paso('Bastionado de Moodle');
foreach ($ajustes as $k => $valor) {
    set_config($k, $valor);
}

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
$imagen = function(string $ruta, string $componente, string $area, array $tipos) use ($fs, $sistema): bool {
    if ($ruta === '' || !is_readable($ruta) || filesize($ruta) > 5242880
            || !in_array(core_text::strtolower(pathinfo($ruta, PATHINFO_EXTENSION)), $tipos, true)) {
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
$cambio = function(string $marca, string $valor, callable $aplicar): void {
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
    $tema = fn(string $ajuste, string $valor) => $cambio('tema_' . $ajuste, $valor,
        fn() => set_config($ajuste, $valor, 'theme_aulasegura'));
    $modos = ['claro' => 'light', 'oscuro' => 'dark', 'auto' => 'auto', 'light' => 'light', 'dark' => 'dark'];
    $tema('colorprincipal', $color('COLOR', '#111111'));
    $tema('coloracento', $color('COLOR_ACENTO'));
    $tema('modocolor', $modos[core_text::strtolower($v('MODO_COLOR', 'auto'))] ?? 'auto');
    $tema('bienvenida_es', str_replace('\\n', "\n", $v('TEXTO_ACCESO')));
    $tema('bienvenida_en', str_replace('\\n', "\n", $v('TEXTO_ACCESO_EN')));
    $tema('pie', $v('PIE_TEXTO'));
    $cambio('imagenacceso', $huella($v('IMAGEN_ACCESO')),
        fn() => $imagen($v('IMAGEN_ACCESO'), 'theme_aulasegura', 'imagenacceso', $tipos));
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
\local_aulasegura\certificado::secreto();
unset_config('secreto', 'local_aulasegura');

$paso('Campos de perfil');
$categoria = $DB->get_record('user_info_category', ['name' => 'Aula Segura']);
if (!$categoria) {
    $categoria = (object) ['name' => 'Aula Segura', 'sortorder' => $DB->count_records('user_info_category') + 1];
    $categoria->id = $DB->insert_record('user_info_category', $categoria);
}
$multi = fn(string $clave) => \local_aulasegura\i18n::titulo(array_combine($disponibles,
    array_map(fn($l) => $sm->get_string($clave, 'local_aulasegura', null, $l), $disponibles)));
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
$rol = $DB->get_record('role', ['shortname' => 'gestorformacion']);
if (!$rol) {
    $rolid = create_role($multi('rol_gestor'), 'gestorformacion', $multi('rol_gestor_desc'), 'editingteacher');
} else {
    $rolid = $rol->id;
    $DB->update_record('role', (object) ['id' => $rolid, 'archetype' => 'editingteacher', 'name' => $multi('rol_gestor'),
        'description' => $multi('rol_gestor_desc')]);
}
set_role_contextlevels($rolid, [CONTEXT_SYSTEM]);
$DB->delete_records('role_capabilities', ['roleid' => $rolid]);
foreach (get_default_capabilities('editingteacher') as $cap => $permiso) {
    assign_capability($cap, $permiso, $rolid, $sistema->id, true);
}
foreach (['role_allow_assign' => 'roleid', 'role_allow_override' => 'roleid', 'role_allow_switch' => 'roleid'] as $tabla => $campo) {
    $DB->delete_records($tabla, [$campo => $rolid]);
}
foreach (['local/aulasegura:ver', 'local/aulasegura:gestionar', 'local/aulasegura:importar', 'moodle/course:create',
        'moodle/category:viewcourselist', 'moodle/course:viewhiddencourses', 'moodle/site:viewparticipants',
        'moodle/user:viewdetails'] as $cap) {
    assign_capability($cap, CAP_ALLOW, $rolid, $sistema->id, true);
}
foreach (['moodle/site:config', 'moodle/site:configview', 'moodle/role:manage', 'moodle/role:assign', 'moodle/role:override',
        'moodle/role:safeoverride', 'moodle/role:switchroles', 'moodle/user:create', 'moodle/user:update', 'moodle/user:delete',
        'moodle/user:editprofile', 'moodle/user:loginas', 'moodle/site:uploadusers', 'moodle/cohort:manage',
        'moodle/course:delete', 'moodle/restore:restorecourse', 'moodle/restore:restoreactivity', 'moodle/restore:restoresection',
        'moodle/restore:uploadfile', 'moodle/course:changecategory'] as $cap) {
    if (get_capability_info($cap)) {
        assign_capability($cap, CAP_PROHIBIT, $rolid, $sistema->id, true);
    }
}
$sistema->mark_dirty();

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
set_config('graceperiod', 3600, 'factor_grace');
foreach (['nosetup', 'iprange', 'email', 'token', 'cohort', 'role', 'admin', 'capability', 'sms'] as $f) {
    set_config('enabled', 0, 'factor_' . $f);
}
set_config('enabled', 0, 'factor_webauthn');
set_config('weight', 100, 'factor_webauthn');

$paso('Antivirus');
if ($si('ANTIVIRUS') && file_exists('/var/run/clamav/clamd.ctl')) {
    set_config('antiviruses', 'clamav');
    set_config('runningmethod', 'unixsocket', 'antivirus_clamav');
    set_config('pathtounixsocket', '/var/run/clamav/clamd.ctl', 'antivirus_clamav');
    set_config('clamfailureonupload', $v('ANTIVIRUS_FALLO', 'actlikevirus'), 'antivirus_clamav');
} else if ($si('ANTIVIRUS')) {
    cli_writeln('    aviso: ClamAV no está en marcha; el antivirus se activará en la siguiente ejecución.');
}

$paso('Entra ID (Microsoft 365)');
$tenant = $v('ENTRA_TENANT');
$cliente = $v('ENTRA_CLIENTE');
$secreto = $v('ENTRA_SECRETO');
$auths = array_filter(explode(',', (string) get_config('core', 'auth')));
if ($tenant !== '' && $cliente !== '' && $secreto !== '') {
    $base = 'https://login.microsoftonline.com/' . $tenant;
    $oidc = [
        'idptype' => 1,
        'clientid' => $cliente,
        'clientauthmethod' => 1,
        'clientsecret' => $secreto,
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
    foreach (['firstname', 'lastname', 'email', 'department', 'institution', 'profile_field_puesto',
            'profile_field_responsable_email'] as $campo) {
        $oidc['field_updatelocal_' . $campo] = 'always';
        $oidc['field_lock_' . $campo] = 'locked';
    }
    foreach ($oidc as $k => $valor) {
        set_config($k, $valor, 'auth_oidc');
    }
    if (!in_array('oidc', $auths, true)) {
        $auths[] = 'oidc';
    }
    set_config('usersync', 'create,update,suspend,reenable,disabledsyncsuspend,disabledsyncreenable,match,matchswitchauth',
        'local_o365');
    set_config('usersync_suspension_h', 2, 'local_o365');
    set_config('usersync_suspension_m', 0, 'local_o365');
    set_config('coursesync', 'off', 'local_o365');
    set_config('cohortsync', 0, 'local_o365');
} else {
    cli_writeln('    aviso: sin datos de Entra ID; sólo podrá entrar el usuario local de seguridad.');
}
set_config('auth', implode(',', array_unique($auths)));

$paso('Matriculación');
$enrols = array_filter(explode(',', (string) $CFG->enrol_plugins_enabled));
foreach (['manual', 'self', 'cohort'] as $e) {
    if (!in_array($e, $enrols, true)) {
        $enrols[] = $e;
    }
}
$enrols = array_values(array_diff($enrols, ['guest']));
set_config('enrol_plugins_enabled', implode(',', $enrols));

$paso('Cuenta local de seguridad');
$admin = get_admin();
if ($v('ADMIN_EMAIL') !== '') {
    $DB->set_field('user', 'email', $v('ADMIN_EMAIL'), ['id' => $admin->id]);
}
$DB->set_field('user', 'firstname', 'Seguridad', ['id' => $admin->id]);
$DB->set_field('user', 'lastname', $v('ORGANIZACION', 'Aula Segura'), ['id' => $admin->id]);

\local_aulasegura\audiencia::sincronizar_todo();
purge_all_caches();
cli_writeln('Configuración aplicada.');
