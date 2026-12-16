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
 * Pruebas de «Mis dispositivos».
 *
 * @package    local_aulasegura
 * @category   test
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_aulasegura\dispositivo::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_aulasegura\observador::class)]
final class dispositivo_test extends \advanced_testcase {
    /**
     * Agentes de usuario reales y su resumen esperado.
     *
     * @return array
     */
    public static function agentes(): array {
        return [
            'chrome windows' => ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) '
                . 'Chrome/131.0.0.0 Safari/537.36', 'Chrome 131', 'Windows', 'escritorio'],
            'edge windows' => ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) '
                . 'Chrome/131.0.0.0 Safari/537.36 Edg/131.0.2903.86', 'Edge 131', 'Windows', 'escritorio'],
            'firefox linux' => ['Mozilla/5.0 (X11; Ubuntu; Linux x86_64; rv:133.0) Gecko/20100101 Firefox/133.0',
                'Firefox 133', 'Linux', 'escritorio'],
            'safari mac' => ['Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) '
                . 'Version/18.1 Safari/605.1.15', 'Safari 18', 'macOS', 'escritorio'],
            'safari iphone' => ['Mozilla/5.0 (iPhone; CPU iPhone OS 17_6_1 like Mac OS X) AppleWebKit/605.1.15 '
                . '(KHTML, like Gecko) Version/17.6 Mobile/15E148 Safari/604.1', 'Safari 17', 'iOS 17', 'movil'],
            'chrome iphone' => ['Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 '
                . '(KHTML, like Gecko) CriOS/131.0.6778.73 Mobile/15E148 Safari/604.1', 'Chrome 131', 'iOS 18', 'movil'],
            'chrome android' => ['Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) '
                . 'Chrome/131.0.0.0 Mobile Safari/537.36', 'Chrome 131', 'Android 14', 'movil'],
            'samsung tableta' => ['Mozilla/5.0 (Linux; Android 13; SM-X710) AppleWebKit/537.36 (KHTML, like Gecko) '
                . 'SamsungBrowser/26.0 Chrome/122.0.0.0 Safari/537.36', 'Samsung Internet 26', 'Android 13', 'tableta'],
            'ipad' => ['Mozilla/5.0 (iPad; CPU OS 16_6 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) '
                . 'Version/16.6 Mobile/15E148 Safari/604.1', 'Safari 16', 'iPadOS', 'tableta'],
            'opera' => ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) '
                . 'Chrome/130.0.0.0 Safari/537.36 OPR/115.0.0.0', 'Opera 115', 'Windows', 'escritorio'],
            'chromeos' => ['Mozilla/5.0 (X11; CrOS x86_64 14541.0.0) AppleWebKit/537.36 (KHTML, like Gecko) '
                . 'Chrome/131.0.0.0 Safari/537.36', 'Chrome 131', 'ChromeOS', 'escritorio'],
            'chrome sin interfaz' => ['Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) '
                . 'HeadlessChrome/131.0.6778.33 Safari/537.36', 'Chrome 131', 'Linux', 'escritorio'],
            'curl' => ['curl/8.5.0', '', '', 'escritorio'],
            'vacío' => ['', '', '', ''],
        ];
    }

    /**
     * Resumen del agente de usuario.
     *
     * @param string $agente
     * @param string $navegador
     * @param string $sistema
     * @param string $tipo
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('agentes')]
    public function test_analizar(string $agente, string $navegador, string $sistema, string $tipo): void {
        $this->assertSame(['navegador' => $navegador, 'sistema' => $sistema, 'tipo' => $tipo], dispositivo::analizar($agente));
    }

    public function test_analizar_no_guarda_el_agente(): void {
        $largo = 'Mozilla/5.0 <script>alert(1)</script> ' . str_repeat('x', 5000) . ' Firefox/99.0';
        $r = dispositivo::analizar($largo);
        foreach ($r as $valor) {
            $this->assertLessThanOrEqual(64, \core_text::strlen($valor));
            $this->assertStringNotContainsString('<', $valor);
        }
    }

    public function test_observador_registra_acceso(): void {
        global $DB;
        $this->resetAfterTest();
        $usuario = $this->getDataGenerator()->create_user();
        $evento = \core\event\user_loggedin::create([
            'userid' => $usuario->id,
            'objectid' => $usuario->id,
            'other' => ['username' => $usuario->username],
        ]);
        $evento->trigger();
        $registros = $DB->get_records(dispositivo::TABLA, ['userid' => $usuario->id]);
        $this->assertCount(1, $registros);
        $registro = reset($registros);
        $this->assertSame(session_id() === '' ? '' : hash('sha256', session_id()), (string) $registro->sidhash);
        $this->assertEqualsWithDelta(time(), (int) $registro->timecreated, 5);
    }

    public function test_observador_no_falla(): void {
        global $DB;
        $this->resetAfterTest();
        $usuario = $this->getDataGenerator()->create_user();
        $dbman = $DB->get_manager();
        $dbman->drop_table(new \xmldb_table(dispositivo::TABLA));
        try {
            \core\event\user_loggedin::create([
                'userid' => $usuario->id,
                'objectid' => $usuario->id,
                'other' => ['username' => $usuario->username],
            ])->trigger();
            $this->assertDebuggingCalled();
        } finally {
            $dbman->install_one_table_from_xmldb_file(__DIR__ . '/../db/install.xml', dispositivo::TABLA);
        }
    }

    /**
     * Crea una sesión de prueba.
     *
     * @param int $userid
     * @param string $sid
     */
    protected function sesion(int $userid, string $sid): void {
        global $DB;
        $DB->insert_record('sessions', (object) ['state' => 0, 'sid' => $sid, 'userid' => $userid, 'timecreated' => time() - 60,
            'timemodified' => time(), 'firstip' => '10.0.0.1', 'lastip' => '10.0.0.2']);
    }

    public function test_sesiones_y_cierre(): void {
        global $DB;
        $this->resetAfterTest();
        $ana = $this->getDataGenerator()->create_user();
        $luis = $this->getDataGenerator()->create_user();
        $this->sesion($ana->id, 'ana-actual');
        $this->sesion($ana->id, 'ana-movil');
        $this->sesion($ana->id, 'ana-tableta');
        $this->sesion($luis->id, 'luis-portatil');
        dispositivo::registrar($ana->id, 'ana-movil', '10.0.0.9', 'Mozilla/5.0 (Linux; Android 14; Pixel 8) '
            . 'AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Mobile Safari/537.36');

        $sesiones = dispositivo::sesiones($ana->id, 'ana-actual');
        $this->assertCount(3, $sesiones);
        $this->assertTrue($sesiones[0]->actual);
        $movil = array_values(array_filter($sesiones, fn($s) => $s->sidhash === dispositivo::resumen('ana-movil')))[0];
        $this->assertSame('movil', $movil->tipo);
        foreach ($sesiones as $s) {
            $this->assertObjectNotHasProperty('sid', $s);
        }

        $sink = $this->redirectEvents();
        $this->assertFalse(dispositivo::cerrar($ana->id, dispositivo::resumen('luis-portatil'), 'ana-actual'));
        $this->assertTrue($DB->record_exists('sessions', ['sid' => 'luis-portatil']));
        $this->assertFalse(dispositivo::cerrar($ana->id, dispositivo::resumen('ana-actual'), 'ana-actual'));
        $this->assertTrue($DB->record_exists('sessions', ['sid' => 'ana-actual']));
        $this->assertFalse(dispositivo::cerrar($ana->id, 'no-es-un-resumen', 'ana-actual'));
        $this->assertCount(0, $sink->get_events());

        $this->assertTrue(dispositivo::cerrar($ana->id, dispositivo::resumen('ana-movil'), 'ana-actual'));
        $this->assertFalse($DB->record_exists('sessions', ['sid' => 'ana-movil']));
        $eventos = $sink->get_events();
        $this->assertCount(1, $eventos);
        $this->assertInstanceOf(event\sesiones_cerradas::class, $eventos[0]);
        $this->assertEquals($ana->id, $eventos[0]->relateduserid);

        $this->assertSame(1, dispositivo::cerrar_otras($ana->id, 'ana-actual'));
        $this->assertTrue($DB->record_exists('sessions', ['sid' => 'ana-actual']));
        $this->assertFalse($DB->record_exists('sessions', ['sid' => 'ana-tableta']));
        $this->assertTrue($DB->record_exists('sessions', ['sid' => 'luis-portatil']));
        $this->assertSame(0, dispositivo::cerrar_otras($ana->id, 'ana-actual'));
        $sink->close();
    }

    public function test_recientes_y_limpieza(): void {
        global $DB;
        $this->resetAfterTest();
        $ana = $this->getDataGenerator()->create_user();
        $luis = $this->getDataGenerator()->create_user();
        for ($i = 0; $i < 25; $i++) {
            dispositivo::registrar($ana->id, 's' . $i, '192.0.2.' . $i, '', time() - $i * HOURSECS);
        }
        dispositivo::registrar($ana->id, 'viejo', '192.0.2.200', '', time() - 40 * DAYSECS);
        dispositivo::registrar($ana->id, 'caducado', '192.0.2.201', '', time() - 100 * DAYSECS);
        dispositivo::registrar($luis->id, 'luis', '198.51.100.1', '');
        dispositivo::registrar($luis->id, 'ip-mala', '<script>', '');

        $recientes = dispositivo::recientes($ana->id);
        $this->assertCount(dispositivo::VISIBLES_MAX, $recientes);
        $this->assertSame('192.0.2.0', $recientes[0]->ip);
        $this->assertSame('', (string) $DB->get_field(dispositivo::TABLA, 'ip', ['sidhash' => dispositivo::resumen('ip-mala')]));

        $this->assertSame(1, dispositivo::limpiar());
        $this->assertSame(26, $DB->count_records(dispositivo::TABLA, ['userid' => $ana->id]));

        delete_user($luis);
        $this->assertSame(0, $DB->count_records(dispositivo::TABLA, ['userid' => $luis->id]));
    }

    public function test_menu_usuario(): void {
        $this->resetAfterTest();
        set_config('customusermenuitems', "profile,moodle|/user/profile.php");
        dispositivo::menu_usuario();
        dispositivo::menu_usuario();
        $this->assertSame(
            "profile,moodle|/user/profile.php\ndispositivos,local_aulasegura|/local/aulasegura/dispositivos.php",
            get_config('core', 'customusermenuitems')
        );
    }
}
