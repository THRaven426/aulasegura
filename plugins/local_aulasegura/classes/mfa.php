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
    /**
     * Redirige a registrar el TOTP a las cuentas locales que no lo tienen.
     *
     * Antes se deja aceptar el aviso de privacidad: tool_policy y esta redirección se
     * reenviarían la una a la otra sin fin.
     *
     * @param \core\hook\output\before_http_headers $hook
     */
    public static function obligar_registro(\core\hook\output\before_http_headers $hook): void {
        global $USER, $DB, $PAGE, $SESSION, $CFG;
        if (!isloggedin() || isguestuser() || \core\session\manager::is_loggedinas() || during_initial_install()) {
            return;
        }
        if (!get_config('tool_mfa', 'enabled') || !get_config('factor_totp', 'enabled')) {
            return;
        }
        if (empty($SESSION->tool_mfa_authenticated)) {
            return;
        }
        $buenas = array_filter(explode(',', (string) get_config('factor_auth', 'goodauth')));
        if (in_array($USER->auth, $buenas, true)) {
            return;
        }
        if (!empty($CFG->sitepolicyhandler) && empty($USER->policyagreed)) {
            return;
        }
        if (!empty($SESSION->local_aulasegura_totp_ok)) {
            return;
        }
        if ($DB->record_exists('tool_mfa', ['userid' => $USER->id, 'factor' => 'totp', 'revoked' => 0])) {
            $SESSION->local_aulasegura_totp_ok = true;
            return;
        }
        $ruta = $PAGE->has_set_url() ? $PAGE->url->get_path(false) : '';
        foreach (['/admin/tool/mfa/', '/admin/tool/policy/', '/login/logout.php', '/user/preferences.php'] as $permitida) {
            if (str_contains($ruta, $permitida)) {
                return;
            }
        }
        redirect(
            new \moodle_url('/admin/tool/mfa/action.php', ['action' => 'setup', 'factor' => 'totp']),
            get_string('mfa_obligatorio', 'local_aulasegura'),
            null,
            \core\output\notification::NOTIFY_WARNING
        );
    }
}
