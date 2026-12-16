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
 * Envío de eventos de seguridad a syslog.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_aulasegura;

/**
 * Envío de eventos relevantes para la seguridad a syslog en JSON.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class auditoria {
    /** @var array Eventos que se registran siempre. */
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

    /** @var bool Si la conexión con syslog ya está abierta. */
    protected static $abierto = false;

    /** @var bool|null Si existe /dev/log (null mientras no se ha comprobado). */
    protected static $socket = null;

    /**
     * Si /dev/log es un socket de syslog.
     *
     * En los sistemas con systemd /dev/log es un enlace a /run/systemd/journal/dev-log, así que hay que
     * seguir el enlace (stat) en lugar de mirar el propio enlace (filetype devuelve «link»).
     *
     * @return bool
     */
    public static function syslog_disponible(): bool {
        $datos = @stat('/dev/log');
        return $datos !== false && ($datos['mode'] & 0170000) === 0140000;
    }

    /**
     * Registra un evento en syslog.
     *
     * @param \core\event\base $evento
     */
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
                self::$socket = self::syslog_disponible();
            }
            if (!self::$socket) {
                // phpcs:ignore moodle.PHP.ForbiddenFunctions.FoundWithAlternative -- Debe quedar en el registro del servidor.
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
                // phpcs:ignore moodle.PHP.ForbiddenFunctions.FoundWithAlternative -- Debe quedar en el registro del servidor.
                error_log('aulasegura auditoria (syslog falló): ' . $linea);
            }
        } catch (\Throwable $e) {
            // phpcs:ignore moodle.PHP.ForbiddenFunctions.FoundWithAlternative -- Debe quedar en el registro del servidor.
            error_log('local_aulasegura auditoria: ' . $e->getMessage());
        }
    }
}
