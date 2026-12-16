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
 * Accesos y sesiones activas de cada usuario.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_aulasegura;

/**
 * Accesos y sesiones activas de cada usuario.
 *
 * Sólo se guarda una etiqueta corta del navegador y del sistema, nunca el agente de usuario completo,
 * y un resumen SHA-256 del identificador de sesión, nunca el identificador.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class dispositivo {
    /** @var string Tabla de accesos. */
    const TABLA = 'local_aulasegura_acceso';
    /** @var int Días que se conservan los accesos. */
    const RETENCION_DIAS = 90;
    /** @var int Días de accesos que se muestran al usuario. */
    const VISIBLES_DIAS = 30;
    /** @var int Accesos que se muestran como máximo. */
    const VISIBLES_MAX = 20;
    /** @var string Ordenador. */
    const ESCRITORIO = 'escritorio';
    /** @var string Teléfono móvil. */
    const MOVIL = 'movil';
    /** @var string Tableta. */
    const TABLETA = 'tableta';

    /**
     * Resume un agente de usuario en navegador, sistema y tipo de dispositivo.
     *
     * @param string $agente
     * @return array ['navegador' => string, 'sistema' => string, 'tipo' => string]
     */
    public static function analizar(string $agente): array {
        $agente = \core_text::substr(trim($agente), 0, 1024);
        if ($agente === '') {
            return ['navegador' => '', 'sistema' => '', 'tipo' => ''];
        }
        $version = function (string $patron) use ($agente): string {
            return preg_match($patron, $agente, $m) ? ' ' . $m[1] : '';
        };
        $navegadores = [
            ['/\b(?:Edg|Edge|EdgA|EdgiOS)\/(\d+)/', 'Edge'],
            ['/\b(?:OPR|OPiOS)\/(\d+)/', 'Opera'],
            ['/\bSamsungBrowser\/(\d+)/', 'Samsung Internet'],
            ['/\b(?:Firefox|FxiOS)\/(\d+)/', 'Firefox'],
            ['/\b(?:CriOS|Chrome|Chromium|HeadlessChrome)\/(\d+)/', 'Chrome'],
            ['/\bVersion\/(\d+)[^ ]* (?:Mobile\/\S+ )?Safari\//', 'Safari'],
            ['/\b(?:MSIE |Trident\/.*rv:)(\d+)/', 'Internet Explorer'],
        ];
        $navegador = '';
        foreach ($navegadores as [$patron, $nombre]) {
            if (preg_match($patron, $agente)) {
                $navegador = $nombre . $version($patron);
                break;
            }
        }
        if ($navegador === '' && preg_match('/\bSafari\//', $agente)) {
            $navegador = 'Safari';
        }

        if (preg_match('/Windows Phone/i', $agente)) {
            $sistema = 'Windows Phone';
        } else if (preg_match('/Windows NT/', $agente)) {
            $sistema = 'Windows';
        } else if (preg_match('/\biPad\b/', $agente)) {
            $sistema = 'iPadOS';
        } else if (preg_match('/\b(?:iPhone|iPod)\b/', $agente)) {
            $sistema = 'iOS' . preg_replace('/_\d+.*$/', '', $version('/\bOS (\d+(?:_\d+)?)/'));
        } else if (preg_match('/\bAndroid\b/', $agente)) {
            $sistema = 'Android' . $version('/\bAndroid (\d+)/');
        } else if (preg_match('/\bCrOS\b/', $agente)) {
            $sistema = 'ChromeOS';
        } else if (preg_match('/\b(?:Macintosh|Mac OS X)\b/', $agente)) {
            $sistema = 'macOS';
        } else if (preg_match('/\b(?:Linux|X11|Ubuntu|Fedora)\b/', $agente)) {
            $sistema = 'Linux';
        } else {
            $sistema = '';
        }

        if (preg_match('/\b(?:iPad|Tablet|PlayBook|Silk)\b/i', $agente) || preg_match('/\bAndroid\b(?!.*\bMobile\b)/', $agente)) {
            $tipo = self::TABLETA;
        } else if (preg_match('/\b(?:Mobi|Mobile|iPhone|iPod|Windows Phone)\b/i', $agente)) {
            $tipo = self::MOVIL;
        } else {
            $tipo = self::ESCRITORIO;
        }
        return [
            'navegador' => \core_text::substr($navegador, 0, 64),
            'sistema' => \core_text::substr($sistema, 0, 64),
            'tipo' => $tipo,
        ];
    }

    /**
     * Resumen del identificador de sesión.
     *
     * @param string $sid
     * @return string
     */
    public static function resumen(string $sid): string {
        return $sid === '' ? '' : hash('sha256', $sid);
    }

    /**
     * Guarda un acceso.
     *
     * @param int $userid
     * @param string $sid
     * @param string $ip
     * @param string $agente
     * @param int|null $fecha
     * @return int identificador del registro
     */
    public static function registrar(int $userid, string $sid, string $ip, string $agente, ?int $fecha = null): int {
        global $DB;
        $ip = trim($ip);
        $registro = (object) (self::analizar($agente) + [
            'userid' => $userid,
            'timecreated' => $fecha ?? time(),
            'ip' => filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '',
            'sidhash' => self::resumen($sid),
        ]);
        return (int) $DB->insert_record(self::TABLA, $registro);
    }

    /**
     * Sesiones activas del usuario, la actual primero.
     *
     * @param int $userid
     * @param string $actual identificador de la sesión actual
     * @return array
     */
    public static function sesiones(int $userid, string $actual): array {
        global $DB;
        $sesiones = [];
        foreach (\core\session\manager::get_sessions_by_userid($userid) as $s) {
            if ((int) $s->userid !== $userid) {
                continue;
            }
            $sidhash = self::resumen((string) $s->sid);
            $sesiones[$sidhash] = (object) [
                'sidhash' => $sidhash,
                'actual' => $actual !== '' && hash_equals((string) $s->sid, $actual),
                'timecreated' => (int) $s->timecreated,
                'timemodified' => (int) $s->timemodified,
                'ip' => (string) $s->lastip,
                'navegador' => '',
                'sistema' => '',
                'tipo' => '',
            ];
        }
        if ($sesiones) {
            [$en, $params] = $DB->get_in_or_equal(array_keys($sesiones), SQL_PARAMS_NAMED, 'sid');
            $params['userid'] = $userid;
            $accesos = $DB->get_records_select(
                self::TABLA,
                "userid = :userid AND sidhash $en",
                $params,
                'timecreated ASC',
                'id, sidhash, navegador, sistema, tipo'
            );
            foreach ($accesos as $a) {
                $sesiones[$a->sidhash]->navegador = $a->navegador;
                $sesiones[$a->sidhash]->sistema = $a->sistema;
                $sesiones[$a->sidhash]->tipo = $a->tipo;
            }
        }
        $sesiones = array_values($sesiones);
        usort($sesiones, fn($a, $b) => [$b->actual, $b->timemodified] <=> [$a->actual, $a->timemodified]);
        return $sesiones;
    }

    /**
     * Accesos recientes del usuario.
     *
     * @param int $userid
     * @param int $dias
     * @param int $maximo
     * @return array
     */
    public static function recientes(int $userid, int $dias = self::VISIBLES_DIAS, int $maximo = self::VISIBLES_MAX): array {
        global $DB;
        return array_values($DB->get_records_select(
            self::TABLA,
            'userid = :userid AND timecreated >= :desde',
            ['userid' => $userid, 'desde' => time() - $dias * DAYSECS],
            'timecreated DESC, id DESC',
            'id, timecreated, ip, navegador, sistema, tipo',
            0,
            $maximo
        ));
    }

    /**
     * Cierra una sesión del usuario que no sea la actual.
     *
     * @param int $userid
     * @param string $sidhash
     * @param string $actual identificador de la sesión actual
     * @return bool si se ha cerrado
     */
    public static function cerrar(int $userid, string $sidhash, string $actual): bool {
        if (!preg_match('/^[0-9a-f]{64}$/', $sidhash)) {
            return false;
        }
        foreach (\core\session\manager::get_sessions_by_userid($userid) as $s) {
            if ((int) $s->userid !== $userid || (string) $s->sid === $actual) {
                continue;
            }
            if (hash_equals(self::resumen((string) $s->sid), $sidhash)) {
                \core\session\manager::destroy((string) $s->sid);
                self::evento($userid, 1, false);
                return true;
            }
        }
        return false;
    }

    /**
     * Cierra todas las sesiones del usuario salvo la actual.
     *
     * @param int $userid
     * @param string $actual identificador de la sesión actual
     * @return int sesiones cerradas
     */
    public static function cerrar_otras(int $userid, string $actual): int {
        $n = 0;
        foreach (\core\session\manager::get_sessions_by_userid($userid) as $s) {
            if ((int) $s->userid === $userid && (string) $s->sid !== $actual) {
                \core\session\manager::destroy((string) $s->sid);
                $n++;
            }
        }
        if ($n > 0) {
            self::evento($userid, $n, true);
        }
        return $n;
    }

    /**
     * Registra el cierre de sesiones.
     *
     * @param int $userid
     * @param int $cantidad
     * @param bool $todas
     */
    protected static function evento(int $userid, int $cantidad, bool $todas): void {
        event\sesiones_cerradas::create([
            'context' => \context_user::instance($userid),
            'relateduserid' => $userid,
            'other' => ['cantidad' => $cantidad, 'todas' => $todas],
        ])->trigger();
    }

    /**
     * Borra los accesos antiguos.
     *
     * @return int registros borrados
     */
    public static function limpiar(): int {
        global $DB;
        $limite = time() - self::RETENCION_DIAS * DAYSECS;
        $n = $DB->count_records_select(self::TABLA, 'timecreated < ?', [$limite]);
        if ($n > 0) {
            $DB->delete_records_select(self::TABLA, 'timecreated < ?', [$limite]);
        }
        return $n;
    }

    /**
     * Añade «Mis dispositivos» al menú de usuario si no está.
     */
    public static function menu_usuario(): void {
        $lineas = preg_split('/\R/', (string) get_config('core', 'customusermenuitems'));
        foreach ($lineas as $linea) {
            if (str_contains($linea, '/local/aulasegura/dispositivos.php')) {
                return;
            }
        }
        $lineas = array_filter($lineas, fn($l) => trim($l) !== '');
        $lineas[] = 'dispositivos,local_aulasegura|/local/aulasegura/dispositivos.php';
        set_config('customusermenuitems', implode("\n", $lineas));
    }

    /**
     * Texto del dispositivo de un acceso o sesión.
     *
     * @param \stdClass $registro
     * @return string
     */
    public static function descripcion(\stdClass $registro): string {
        $partes = array_filter([(string) $registro->navegador, (string) $registro->sistema], fn($p) => $p !== '');
        if (!$partes) {
            return get_string('dispositivo_desconocido', 'local_aulasegura');
        }
        return count($partes) === 2
            ? get_string('dispositivo_en', 'local_aulasegura', (object) ['navegador' => $partes[0], 'sistema' => $partes[1]])
            : reset($partes);
    }

    /**
     * Texto del tipo de dispositivo.
     *
     * @param string $tipo
     * @return string
     */
    public static function tipo(string $tipo): string {
        return in_array($tipo, [self::ESCRITORIO, self::MOVIL, self::TABLETA], true)
            ? get_string('dispositivo_' . $tipo, 'local_aulasegura')
            : get_string('dispositivo_desconocido', 'local_aulasegura');
    }
}
