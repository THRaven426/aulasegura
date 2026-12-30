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
#[\PHPUnit\Framework\Attributes\CoversClass(\local_aulasegura\event\cuenta_suspendida_mfa::class)]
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

    /**
     * Activa el plazo de una hora y crea una cuenta que lo empezó hace unos segundos dados.
     *
     * @param int $hace
     * @param array $datos
     * @return \stdClass
     */
    private function cuenta_en_plazo(int $hace, array $datos = []): \stdClass {
        global $DB;
        set_config('enabled', 1, 'tool_mfa');
        set_config('enabled', 1, 'factor_totp');
        set_config('enabled', 1, 'factor_grace');
        set_config('graceperiod', HOURSECS, 'factor_grace');
        set_config('goodauth', 'oidc', 'factor_auth');
        $usuario = $this->getDataGenerator()->create_user(['auth' => 'manual']);
        // El plugin auth_oidc puede no estar instalado al probar: el tipo de cuenta se pone a mano.
        foreach ($datos as $campo => $valor) {
            $DB->set_field('user', $campo, $valor, ['id' => $usuario->id]);
            $usuario->$campo = $valor;
        }
        $this->factor($usuario->id, 'grace', time() - $hace);
        return $usuario;
    }

    /**
     * Registra un factor.
     *
     * @param int $userid
     * @param string $factor
     * @param int $momento
     */
    private function factor(int $userid, string $factor, int $momento): void {
        global $DB;
        $DB->insert_record('tool_mfa', (object) ['userid' => $userid, 'factor' => $factor, 'timecreated' => $momento,
            'timemodified' => $momento, 'revoked' => 0, 'lockcounter' => 0]);
    }

    /**
     * HTML del aviso fijo para el usuario de la sesión.
     *
     * @return string
     */
    private function aviso(): string {
        global $PAGE;
        $hook = new \core\hook\output\before_standard_top_of_body_html_generation($PAGE->get_renderer('core'));
        mfa::aviso_fijo($hook);
        return $hook->get_output();
    }

    public function test_aviso_fijo_hasta_registrar_el_totp(): void {
        global $SESSION;
        $this->resetAfterTest();
        $usuario = $this->cuenta_en_plazo(60);
        $this->setUser($usuario);
        for ($i = 0; $i < 2; $i++) {
            $html = $this->aviso();
            $this->assertStringContainsString('aulasegura-mfa-aviso', $html);
            $this->assertStringContainsString('59 min', $html);
            $this->assertStringNotContainsString('btn-close', $html);
        }
        set_config('graceperiod', DAYSECS, 'factor_grace');
        $this->assertStringContainsString('23 h 59 min', $this->aviso());
        $this->factor($usuario->id, 'totp', time());
        unset($SESSION->local_aulasegura_totp_ok);
        $this->assertSame('', $this->aviso());
    }

    public function test_sin_aviso_para_entra_id(): void {
        $this->resetAfterTest();
        $this->setUser($this->cuenta_en_plazo(60, ['auth' => 'oidc']));
        $this->assertSame('', $this->aviso());
    }

    public function test_suspende_solo_las_cuentas_vencidas_sin_factor(): void {
        global $CFG, $DB;
        $this->resetAfterTest();
        $vencida = $this->cuenta_en_plazo(HOURSECS + 60);
        $enplazo = $this->cuenta_en_plazo(HOURSECS - 60);
        $contotp = $this->cuenta_en_plazo(HOURSECS + 60);
        $this->factor($contotp->id, 'totp', time());
        $conllave = $this->cuenta_en_plazo(HOURSECS + 60);
        $this->factor($conllave->id, 'webauthn', time());
        $entra = $this->cuenta_en_plazo(HOURSECS + 60, ['auth' => 'oidc']);
        $admin = $this->cuenta_en_plazo(HOURSECS + 60);
        set_config('siteadmins', $CFG->siteadmins . ',' . $admin->id);
        $sinentrar = $this->getDataGenerator()->create_user();

        $sink = $this->redirectEvents();
        $this->assertSame(1, mfa::suspender_vencidas());
        $eventos = array_filter($sink->get_events(), fn($e) => $e instanceof event\cuenta_suspendida_mfa);
        $this->assertCount(1, $eventos);
        $this->assertEquals($vencida->id, reset($eventos)->relateduserid);
        $this->assertEquals(1, $DB->get_field('user', 'suspended', ['id' => $vencida->id]));
        foreach ([$enplazo, $contotp, $conllave, $entra, $admin, $sinentrar] as $u) {
            $this->assertEquals(0, $DB->get_field('user', 'suspended', ['id' => $u->id]));
        }

        // Reactivada: no se vuelve a suspender hasta que empiece y venza un plazo nuevo.
        $DB->set_field('user', 'suspended', 0, ['id' => $vencida->id]);
        $this->assertSame(0, mfa::suspender_vencidas());
        $this->assertNull(mfa::limite($vencida->id));
    }

    public function test_borrar_el_totp_da_un_plazo_nuevo(): void {
        $this->resetAfterTest();
        $usuario = $this->cuenta_en_plazo(DAYSECS);
        $this->factor($usuario->id, 'totp', time() - DAYSECS);
        $this->setAdminUser();
        \tool_mfa\plugininfo\factor::get_factor('totp')->delete_factor_for_user($usuario);
        $this->assertSame(0, mfa::suspender_vencidas());
    }
}
