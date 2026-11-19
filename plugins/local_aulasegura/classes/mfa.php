<?php

namespace local_aulasegura;

defined('MOODLE_INTERNAL') || die();

class mfa {

    public static function obligar_registro(\core\hook\output\before_http_headers $hook): void {
        global $USER, $DB, $PAGE, $SESSION;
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
        if (!empty($SESSION->local_aulasegura_totp_ok)) {
            return;
        }
        if ($DB->record_exists('tool_mfa', ['userid' => $USER->id, 'factor' => 'totp', 'revoked' => 0])) {
            $SESSION->local_aulasegura_totp_ok = true;
            return;
        }
        $ruta = $PAGE->has_set_url() ? $PAGE->url->get_path(false) : '';
        foreach (['/admin/tool/mfa/', '/login/logout.php', '/user/preferences.php'] as $permitida) {
            if (str_contains($ruta, $permitida)) {
                return;
            }
        }
        redirect(new \moodle_url('/admin/tool/mfa/action.php', ['action' => 'setup', 'factor' => 'totp']),
            get_string('mfa_obligatorio', 'local_aulasegura'), null, \core\output\notification::NOTIFY_WARNING);
    }
}
