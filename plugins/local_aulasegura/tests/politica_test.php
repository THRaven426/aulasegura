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

use tool_policy\policy_version;

/**
 * Pruebas del aviso de privacidad.
 *
 * @package    local_aulasegura
 * @category   test
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_aulasegura\politica::class)]
final class politica_test extends \advanced_testcase {
    /**
     * Datos de la organización de prueba.
     *
     * @param string $fichero
     * @return array
     */
    protected function datos(string $fichero = ''): array {
        return ['organizacion' => 'Org <b>Demo</b>', 'dpo' => 'dpo@example.invalid', 'registros' => 730, 'entra' => true,
            'fichero' => $fichero, 'idiomas' => ['es', 'en']];
    }

    public function test_plantilla(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('sitepolicyhandler', 'tool_policy');
        $this->assertNull(politica::actual());
        $this->assertFalse(politica::activa());

        $this->assertSame(politica::CREADA, politica::asegurar($this->datos()));
        $actual = politica::actual();
        $this->assertSame(policy_version::TYPE_PRIVACY, (int) $actual->type);
        $this->assertSame(policy_version::AUDIENCE_LOGGEDIN, (int) $actual->audience);
        $this->assertSame(policy_version::AGREEMENT_COMPULSORY, (int) $actual->optional);
        $this->assertSame(policy_version::AGREEMENTSTYLE_OWNPAGE, (int) $actual->agreementstyle);
        $this->assertStringContainsString('dpo@example.invalid', $actual->content);
        $this->assertStringContainsString('Org &lt;b&gt;Demo&lt;/b&gt;', $actual->content);
        $this->assertStringContainsString('aepd.es', $actual->content);
        $this->assertStringContainsString('lang="en"', $actual->content);
        $this->assertStringContainsString('Entra ID', $actual->content);
        $this->assertStringContainsString('class="multilang"', $actual->name);
        $this->assertTrue(politica::activa());

        $this->assertSame(politica::SIN_CAMBIOS, politica::asegurar($this->datos()));
        $this->assertSame(1, $DB->count_records('tool_policy_versions'));
    }

    public function test_fichero_propio(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $dir = make_request_directory();
        $ruta = $dir . '/politica-privacidad.md';
        file_put_contents($ruta, "# Privacidad\n\nTexto propio.\n\n<script>alert(1)</script>\n<img src=x onerror=alert(2)>");
        $this->assertSame(politica::CREADA, politica::asegurar($this->datos($ruta)));
        $actual = politica::actual();
        $this->assertStringContainsString('Texto propio', $actual->content);
        $this->assertStringNotContainsString('<script', $actual->content);
        $this->assertStringNotContainsString('onerror', $actual->content);

        $this->assertSame(politica::SIN_CAMBIOS, politica::asegurar($this->datos($ruta)));
        file_put_contents($ruta, "# Privacidad\n\nTexto revisado.");
        $this->assertSame(politica::ACTUALIZADA, politica::asegurar($this->datos($ruta)));
        $this->assertStringContainsString('Texto revisado', politica::actual()->content);
        $this->assertSame(2, $DB->count_records('tool_policy_versions', ['policyid' => $actual->policyid]));
        $this->assertSame(1, $DB->count_records('tool_policy'));
        $this->assertSame(politica::SIN_CAMBIOS, politica::asegurar($this->datos()));
    }

    public function test_fichero_no_valido(): void {
        $this->resetAfterTest();
        $dir = make_request_directory();
        file_put_contents($dir . '/politica.php', '<?php echo 1;');
        $this->expectException(\moodle_exception::class);
        politica::leer_fichero($dir . '/politica.php');
    }

    public function test_textos_aceptacion(): void {
        $this->resetAfterTest();
        $raiz = make_request_directory();
        $this->assertSame(2, politica::textos_aceptacion($raiz));
        $string = [];
        include($raiz . '/es_local/tool_policy.php');
        $this->assertSame('He leído el {$a}.', $string['iagree']);
        $this->assertSame(0, politica::textos_aceptacion($raiz));
        file_put_contents($raiz . '/en_local/tool_policy.php', "<?php\n\$string['iagree'] = 'Propio {\$a}';\n");
        $this->assertSame(0, politica::textos_aceptacion($raiz));
        $this->assertStringContainsString('Propio', file_get_contents($raiz . '/en_local/tool_policy.php'));
    }

    public function test_solo_identificados(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        politica::asegurar($this->datos());
        $actual = politica::actual();
        $DB->set_field('tool_policy_versions', 'audience', policy_version::AUDIENCE_ALL, ['id' => $actual->id]);
        $this->assertTrue(politica::solo_identificados());
        $this->assertSame(policy_version::AUDIENCE_LOGGEDIN, (int) politica::actual()->audience);
        $this->assertFalse(politica::solo_identificados());
        set_config('sitepolicyhandler', 'tool_policy');
        $this->assertTrue(politica::activa());
    }
}
