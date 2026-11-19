<?php

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

[$opciones, $sobrantes] = cli_get_params(['json' => false, 'help' => false], ['h' => 'help']);

$r = [
    'version_moodle' => $CFG->release,
    'version_aulasegura' => get_config('local_aulasegura', 'release') ?: core_plugin_manager::instance()
        ->get_plugin_info('local_aulasegura')->release,
    'mantenimiento' => !empty($CFG->maintenance_enabled) || file_exists($CFG->dataroot . '/climaintenance.html'),
    'cron_ultimo' => (int) get_config('tool_task', 'lastcronstart'),
    'usuarios' => $DB->count_records_select('user', 'deleted = 0 AND id > 2'),
    'cursos_activos' => $DB->count_records('local_aulasegura_curso', ['activo' => 1]),
    'certificados_validos' => $DB->count_records('local_aulasegura_cert', ['estado' => 'valido']),
    'certificados_total' => $DB->count_records('local_aulasegura_cert'),
    'notificaciones' => $DB->count_records('local_aulasegura_notif'),
    'entra_configurado' => (string) get_config('auth_oidc', 'clientid') !== '',
    'mfa' => (bool) get_config('tool_mfa', 'enabled'),
    'antivirus' => (string) get_config('core', 'antiviruses'),
    'auditoria_syslog' => (bool) get_config('local_aulasegura', 'auditoria_syslog'),
];
if ($opciones['json']) {
    cli_writeln(json_encode($r, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    exit(0);
}
foreach ($r as $k => $v) {
    if (is_bool($v)) {
        $v = $v ? 'sí' : 'no';
    }
    if ($k === 'cron_ultimo') {
        $v = $v ? date('Y-m-d H:i:s', $v) : 'nunca';
    }
    cli_writeln(sprintf('  %-22s %s', $k, $v));
}
