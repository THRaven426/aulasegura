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
 * Registro obligatorio del segundo factor.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_aulasegura;

/**
 * Registro obligatorio del segundo factor.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mfa {
    /** @var string Página de registro del TOTP. */
    const REGISTRO = '/admin/tool/mfa/action.php';

    /**
     * Si la cuenta de la sesión es local y todavía no ha registrado el TOTP.
     *
     * @return bool
     */
    protected static function pendiente(): bool {
        global $USER, $DB, $SESSION;
        if (during_initial_install() || !isloggedin() || isguestuser() || \core\session\manager::is_loggedinas()) {
            return false;
        }
        if (!empty($SESSION->local_aulasegura_totp_ok)) {
            return false;
        }
        if (!get_config('tool_mfa', 'enabled') || !get_config('factor_totp', 'enabled')) {
            return false;
        }
        if (in_array($USER->auth, self::accesos_exentos(), true)) {
            return false;
        }
        if ($DB->record_exists('tool_mfa', ['userid' => $USER->id, 'factor' => 'totp', 'revoked' => 0])) {
            $SESSION->local_aulasegura_totp_ok = true;
            return false;
        }
        return true;
    }

    /**
     * Tipos de cuenta que no necesitan el segundo factor de Moodle (Entra ID aplica el suyo).
     *
     * @return array
     */
    protected static function accesos_exentos(): array {
        return array_values(array_filter(explode(',', (string) get_config('factor_auth', 'goodauth'))));
    }

    /**
     * Obliga a registrar el TOTP a las cuentas locales que no lo tienen.
     *
     * Con el plazo vencido, suspende la cuenta y cierra la sesión. Si no, redirige al registro. Antes se deja aceptar
     * el aviso de privacidad: tool_policy y esta redirección se reenviarían la una a la otra sin fin.
     *
     * @param \core\hook\output\before_http_headers $hook
     */
    public static function obligar_registro(\core\hook\output\before_http_headers $hook): void {
        global $USER, $PAGE, $SESSION, $CFG;
        if (!self::pendiente()) {
            return;
        }
        self::quitar_aviso_de_moodle();
        $limite = self::limite((int) $USER->id);
        if ($limite !== null && $limite <= time() && self::suspender((int) $USER->id)) {
            // La sesión ya no existe, así que el motivo se muestra aquí mismo y no en la página de acceso.
            $idioma = current_language();
            require_logout();
            force_current_language($idioma);
            $PAGE->set_pagelayout('login');
            notice(
                get_string('mfa_suspendida', 'local_aulasegura'),
                new \moodle_url('/login/index.php', ['noredirect' => 1])
            );
        }
        if (empty($SESSION->tool_mfa_authenticated)) {
            return;
        }
        if (!empty($CFG->sitepolicyhandler) && empty($USER->policyagreed)) {
            return;
        }
        $ruta = $PAGE->has_set_url() ? $PAGE->url->get_path(false) : '';
        foreach (['/admin/tool/mfa/', '/admin/tool/policy/', '/login/logout.php', '/user/preferences.php'] as $permitida) {
            if (str_contains($ruta, $permitida)) {
                return;
            }
        }
        redirect(new \moodle_url(self::REGISTRO, ['action' => 'setup', 'factor' => 'totp']));
    }

    /**
     * Aviso fijo en todas las páginas mientras falte el TOTP, en el idioma en que se ve la página.
     *
     * Moodle sólo avisa del periodo de gracia una vez, al entrar: al cambiar de idioma o de página se perdía.
     *
     * @param \core\hook\output\before_standard_top_of_body_html_generation $hook
     */
    public static function aviso_fijo(\core\hook\output\before_standard_top_of_body_html_generation $hook): void {
        global $USER;
        if (!self::pendiente()) {
            return;
        }
        $limite = self::limite((int) $USER->id);
        $texto = get_string('mfa_obligatorio', 'local_aulasegura');
        if ($limite !== null) {
            $minutos = max(1, (int) ceil(($limite - time()) / MINSECS));
            $texto .= ' ' . get_string('mfa_plazo', 'local_aulasegura', (object) [
                'hora' => userdate($limite, get_string('strftimedatetimeshort', 'core_langconfig')),
                'queda' => ($minutos >= 60 ? intdiv($minutos, 60) . ' h ' : '') . ($minutos % 60) . ' min',
            ]);
        }
        $url = new \moodle_url(self::REGISTRO, ['action' => 'setup', 'factor' => 'totp']);
        $hook->add_html(\html_writer::div(
            \html_writer::span(s($texto)) . ' '
                . \html_writer::link($url, get_string('mfa_registrar', 'local_aulasegura'), ['class' => 'aulasegura-mfa-enlace']),
            'aulasegura-mfa-aviso',
            ['role' => 'alert']
        ));
    }

    /**
     * Quita el aviso pasajero de Moodle sobre el periodo de gracia: lo sustituye el aviso fijo.
     */
    protected static function quitar_aviso_de_moodle(): void {
        global $SESSION;
        if (empty($SESSION->notifications) || !is_array($SESSION->notifications)) {
            return;
        }
        $SESSION->notifications = array_values(array_filter(
            $SESSION->notifications,
            fn($n) => !str_contains((string) ($n->message ?? ''), '/admin/tool/mfa/user_preferences.php')
        ));
    }

    /**
     * Momento en que se suspende la cuenta si no registra un segundo factor.
     *
     * El plazo es el periodo de gracia de Moodle (factor_grace), que empieza en el primer acceso.
     *
     * @param int $userid
     * @return int|null null si no se suspende: administradores del sitio, otro factor registrado o plazo sin empezar.
     */
    public static function limite(int $userid): ?int {
        global $DB;
        $duracion = (int) get_config('factor_grace', 'graceperiod');
        if ($duracion <= 0 || !get_config('factor_grace', 'enabled') || is_siteadmin($userid)) {
            return null;
        }
        if ($DB->record_exists_select('tool_mfa', "userid = ? AND revoked = 0 AND factor IN ('totp', 'webauthn')", [$userid])) {
            return null;
        }
        $inicio = (int) $DB->get_field('tool_mfa', 'MAX(timecreated)', ['userid' => $userid, 'factor' => 'grace']);
        return $inicio > 0 ? $inicio + $duracion : null;
    }

    /**
     * Suspende una cuenta que no ha registrado el segundo factor a tiempo y cierra sus sesiones.
     *
     * El plazo se borra: si un administrador la reactiva, empieza otro en el siguiente acceso.
     *
     * @param int $userid
     * @return bool Si se ha suspendido.
     */
    public static function suspender(int $userid): bool {
        global $DB, $USER;
        $limite = self::limite($userid);
        $usuario = $DB->get_record('user', ['id' => $userid, 'deleted' => 0, 'suspended' => 0], 'id, auth');
        if (!$usuario || $limite === null || $limite > time() || in_array($usuario->auth, self::accesos_exentos(), true)) {
            return false;
        }
        \core\user::update_user((object) ['id' => $userid, 'suspended' => 1], false);
        self::reiniciar_plazo($userid);
        event\cuenta_suspendida_mfa::create([
            'context' => \context_system::instance(),
            'relateduserid' => $userid,
            'other' => ['motivo' => 'mfa_sin_registrar'],
        ])->trigger();
        // La sesión propia la cierra obligar_registro(), que después muestra el motivo.
        $propia = (int) $USER->id === $userid ? session_id() : null;
        \core\session\manager::destroy_user_sessions($userid, $propia ?: null);
        return true;
    }

    /**
     * Suspende las cuentas locales con el plazo vencido, hayan vuelto a entrar o no.
     *
     * @return int Cuentas suspendidas.
     */
    public static function suspender_vencidas(): int {
        global $DB;
        $duracion = (int) get_config('factor_grace', 'graceperiod');
        if (
            $duracion <= 0 || !get_config('tool_mfa', 'enabled') || !get_config('factor_totp', 'enabled')
            || !get_config('factor_grace', 'enabled')
        ) {
            return 0;
        }
        $ids = $DB->get_fieldset_sql("SELECT DISTINCT u.id
                                        FROM {user} u
                                        JOIN {tool_mfa} g ON g.userid = u.id AND g.factor = 'grace'
                                       WHERE u.deleted = 0 AND u.suspended = 0 AND g.timecreated <= :vencido
                                             AND NOT EXISTS (SELECT 1
                                                               FROM {tool_mfa} f
                                                              WHERE f.userid = u.id AND f.revoked = 0
                                                                    AND f.factor IN ('totp', 'webauthn'))
                                    ORDER BY u.id", ['vencido' => time() - $duracion]);
        $n = 0;
        foreach ($ids as $id) {
            $n += self::suspender((int) $id) ? 1 : 0;
        }
        return $n;
    }

    /**
     * El plazo vuelve a empezar en el siguiente acceso.
     *
     * @param int $userid
     */
    public static function reiniciar_plazo(int $userid): void {
        global $DB;
        $DB->delete_records('tool_mfa', ['userid' => $userid, 'factor' => 'grace']);
    }

    /**
     * Al borrar o revocar un segundo factor se da un plazo nuevo para registrar otro.
     *
     * @param \core\event\base $evento
     */
    public static function factor_retirado(\core\event\base $evento): void {
        $userid = (int) ($evento->relateduserid ?: $evento->userid);
        if ($userid > 0) {
            self::reiniciar_plazo($userid);
        }
    }
}
