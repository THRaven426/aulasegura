<?php

namespace local_aulasegura;

defined('MOODLE_INTERNAL') || die();

class auditoria {

    const SIEMPRE = [
        '\core\event\user_loggedin',
        '\core\event\user_loggedout',
        '\core\event\user_login_failed',
        '\core\event\user_loggedinas',
        '\core\event\user_password_updated',
        '\tool_mfa\event\user_failed_mfa',
        '\tool_mfa\event\user_passed_mfa',
        '\local_aulasegura\event\certificado_descargado',
        '\local_aulasegura\event\panel_consultado',
    ];

    protected static $abierto = false;

    protected static $socket = null;

    public static function registrar(\core\event\base $evento): void {
        try {
            if (!get_config('local_aulasegura', 'auditoria_syslog')) {
                return;
            }
            $nombre = $evento->eventname;
            if ($evento->crud === 'r' && !in_array($nombre, self::SIEMPRE, true)) {
                return;
            }
            $datos = $evento->get_data();
            $registro = [
                'fecha' => gmdate('c', (int) $datos['timecreated']),
                'evento' => $nombre,
                'componente' => $datos['component'],
                'accion' => $datos['action'],
                'crud' => $datos['crud'],
                'usuario' => (int) $datos['userid'],
                'usuario_real' => (int) ($datos['realuserid'] ?? 0),
                'afectado' => (int) ($datos['relateduserid'] ?? 0),
                'curso' => (int) $datos['courseid'],
                'contexto' => (int) $datos['contextid'],
                'objeto' => $datos['objecttable'] ? $datos['objecttable'] . ':' . (int) $datos['objectid'] : '',
                'ip' => getremoteaddr(''),
                'origen' => $datos['origin'] ?? '',
            ];
            if (!empty($datos['other']) && is_array($datos['other'])) {
                $otros = array_intersect_key($datos['other'], array_flip(['username', 'reason', 'codigo', 'curso', 'motivo',
                    'name', 'plugin', 'oldvalue', 'newvalue', 'pagina', 'exportar', 'destinatarios', 'antes', 'despues']));
                if ($otros) {
                    $registro['otros'] = $otros;
                }
            }
            $linea = json_encode($registro, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if (self::$socket === null) {
                self::$socket = @filetype('/dev/log') === 'socket';
            }
            if (!self::$socket) {
                error_log('aulasegura auditoria (sin /dev/log): ' . $linea);
                return;
            }
            if (!self::$abierto) {
                openlog('aulasegura', LOG_PID | LOG_NDELAY, LOG_LOCAL5);
                self::$abierto = true;
            }
            $prioridad = $nombre === '\core\event\user_login_failed' || $nombre === '\tool_mfa\event\user_failed_mfa'
                ? LOG_WARNING : LOG_INFO;
            if (!syslog($prioridad, $linea)) {
                error_log('aulasegura auditoria (syslog falló): ' . $linea);
            }
        } catch (\Throwable $e) {
            error_log('local_aulasegura auditoria: ' . $e->getMessage());
        }
    }
}
