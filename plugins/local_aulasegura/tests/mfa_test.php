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

namespace local_aulasegura;

/**
 * Pruebas del registro obligatorio del TOTP.
 *
 * @package    local_aulasegura
 * @category   test
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_aulasegura\mfa::class)]
final class mfa_test extends \advanced_testcase {
    /**
     * Prepara una cuenta local sin TOTP con la MFA activa en la página de inicio de Aula Segura.
     *
     * @param string $url ruta de la página
     */
    private function preparar(string $url): void {
        global $PAGE, $SESSION;
        set_config('enabled', 1, 'tool_mfa');
        set_config('enabled', 1, 'factor_totp');
        set_config('goodauth', 'oidc', 'factor_auth');
        $this->setUser($this->getDataGenerator()->create_user(['auth' => 'manual']));
        $SESSION->tool_mfa_authenticated = true;
        unset($SESSION->local_aulasegura_totp_ok);
        $PAGE->set_url($url);
    }

    /**
     * Llama al callback del gancho.
     */
    private function llamar(): void {
        global $PAGE;
        mfa::obligar_registro(new \core\hook\output\before_http_headers($PAGE->get_renderer('core')));
    }

    public function test_redirige_sin_totp(): void {
        global $USER;
        $this->resetAfterTest();
        $this->preparar('/local/aulasegura/index.php');
        $USER->policyagreed = 1;
        $this->expectException(\moodle_exception::class);
        $this->llamar();
    }

    public function test_aviso_de_privacidad_antes_que_el_totp(): void {
        global $CFG, $USER;
        $this->resetAfterTest();
        $CFG->sitepolicyhandler = 'tool_policy';
        $this->preparar('/local/aulasegura/index.php');
        $USER->policyagreed = 0;
        $this->llamar();
        $this->preparar('/admin/tool/policy/view.php');
        $USER->policyagreed = 1;
        $this->llamar();
        $this->assertTrue(true);
    }
}
