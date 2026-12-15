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
 * Pruebas del sello y la integridad de los certificados y de los códigos de verificación.
 *
 * @package    local_aulasegura
 * @category   test
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_aulasegura\certificado::class)]
final class certificado_test extends \advanced_testcase {
    /**
     * Omite la prueba si no hay clave de sellado legible.
     */
    protected function exigir_clave(): void {
        $ruta = certificado::fichero_clave();
        if ($ruta === '' || !is_readable($ruta)) {
            $this->markTestSkipped('No hay clave de sellado legible en ' . certificado::FICHERO_CLAVE);
        }
    }

    /**
     * Inserta un certificado sellado.
     *
     * @param int $userid
     * @return \stdClass
     */
    protected function crear_certificado(int $userid): \stdClass {
        global $DB;
        $c = (object) [
            'codigo' => certificado::generar_codigo(),
            'userid' => $userid,
            'courseid' => 2,
            'cursocodigo' => 'CIB-PRUEBA',
            'cursotitulo' => 'Curso de prueba',
            'cursoversion' => 1,
            'duracion' => 30,
            'nota' => 90,
            'nombre' => 'Ana Prueba',
            'email' => 'ana@example.invalid',
            'departamento' => 'Sistemas',
            'puesto' => 'Técnica',
            'fechaemision' => 1790000000,
            'fechacaducidad' => 0,
            'estado' => certificado::VALIDO,
            'motivo' => null,
            'revocadopor' => 0,
            'fecharevocacion' => 0,
            'firmaversion' => certificado::FIRMA_VERSION,
        ];
        $c->firma = certificado::firma($c);
        $c->id = $DB->insert_record(certificado::TABLA, $c);
        return certificado::por_id($c->id);
    }

    public function test_codigo_formato_y_unicidad(): void {
        $this->resetAfterTest();
        $codigos = [];
        for ($i = 0; $i < 200; $i++) {
            $codigo = certificado::generar_codigo();
            $this->assertMatchesRegularExpression('/^AS-[A-HJ-NP-Z2-9]{4}-[A-HJ-NP-Z2-9]{4}-[A-HJ-NP-Z2-9]{4}$/', $codigo);
            $codigos[$codigo] = true;
        }
        $this->assertCount(200, $codigos);
        foreach (array_keys($codigos) as $codigo) {
            $this->assertSame($codigo, clean_param($codigo, PARAM_ALPHANUMEXT));
        }
    }

    public function test_sello_integro(): void {
        $this->resetAfterTest();
        $this->exigir_clave();
        $usuario = $this->getDataGenerator()->create_user();
        $c = $this->crear_certificado($usuario->id);
        $this->assertTrue(certificado::integro($c));
        $this->assertSame(64, strlen($c->firma));
        $this->assertSame($c->firma, certificado::firma($c));
        $this->assertEquals($c, certificado::por_codigo($c->codigo));
    }

    /**
     * Cambios que invalidan el sello.
     *
     * @return array
     */
    public static function manipulaciones(): array {
        return [
            'nota' => ['nota', 100],
            'nombre' => ['nombre', 'Otra Persona'],
            'usuario' => ['userid', 999999],
            'estado' => ['estado', certificado::REVOCADO],
            'caducidad' => ['fechacaducidad', 1],
            'curso' => ['cursocodigo', 'OTRO'],
            'firma' => ['firma', str_repeat('0', 64)],
            'version de firma' => ['firmaversion', 1],
        ];
    }

    /**
     * Cualquier manipulación de los datos sellados se detecta.
     *
     * @param string $campo
     * @param mixed $valor
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('manipulaciones')]
    public function test_manipulacion_detectada(string $campo, $valor): void {
        global $DB;
        $this->resetAfterTest();
        $this->exigir_clave();
        $usuario = $this->getDataGenerator()->create_user();
        $c = $this->crear_certificado($usuario->id);
        $DB->set_field(certificado::TABLA, $campo, $valor, ['id' => $c->id]);
        $this->assertFalse(certificado::integro(certificado::por_id($c->id)));
    }

    public function test_revocar_resella(): void {
        $this->resetAfterTest();
        $this->exigir_clave();
        $this->setAdminUser();
        $usuario = $this->getDataGenerator()->create_user();
        $c = $this->crear_certificado($usuario->id);
        certificado::revocar($c->id, 'Prueba');
        $revocado = certificado::por_id($c->id);
        $this->assertSame(certificado::REVOCADO, $revocado->estado);
        $this->assertTrue(certificado::integro($revocado));
    }

    public function test_clave_solo_bajo_etc_aulasegura(): void {
        global $CFG;
        $this->resetAfterTest();
        $anterior = $CFG->config_php_settings['local_aulasegura_sello'] ?? null;
        $CFG->config_php_settings['local_aulasegura_sello'] = '/tmp/sello.key';
        $this->assertSame('', certificado::fichero_clave());
        $CFG->config_php_settings['local_aulasegura_sello'] = '/etc/aulasegura/../passwd';
        $this->assertSame('', certificado::fichero_clave());
        unset($CFG->config_php_settings['local_aulasegura_sello']);
        $CFG->local_aulasegura_sello = '/tmp/sello.key';
        $this->assertSame(certificado::FICHERO_CLAVE, certificado::fichero_clave());
        if ($anterior !== null) {
            $CFG->config_php_settings['local_aulasegura_sello'] = $anterior;
        }
    }
}
