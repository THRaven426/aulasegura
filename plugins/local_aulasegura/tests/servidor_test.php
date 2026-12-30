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
 * Pruebas del aviso de cambio de IP del servidor.
 *
 * @package    local_aulasegura
 * @category   test
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_aulasegura\servidor::class)]
final class servidor_test extends \advanced_testcase {
    public function test_avisa_solo_a_los_administradores_activos(): void {
        global $CFG;
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $otro = $this->getDataGenerator()->create_user();
        $suspendido = $this->getDataGenerator()->create_user(['suspended' => 1]);
        $this->getDataGenerator()->create_user();
        set_config('siteadmins', $CFG->siteadmins . ',' . $otro->id . ',' . $suspendido->id);
        $sink = $this->redirectMessages();

        $r = servidor::avisar_cambio_ip('192.168.1.50', '192.168.1.61', 'formacion.empresa.local');

        $this->assertSame(['enviados' => 2, 'fallidos' => 0], $r);
        $mensajes = $sink->get_messages();
        $this->assertEqualsCanonicalizing([get_admin()->id, $otro->id], array_column($mensajes, 'useridto'));
        $this->assertSame('servidor', $mensajes[0]->eventtype);
        $this->assertStringContainsString('192.168.1.61', $mensajes[0]->subject);
        $this->assertStringContainsString('DNS', $mensajes[0]->fullmessage);
    }

    public function test_si_el_sitio_usa_la_ip_explica_como_cambiarla(): void {
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $sink = $this->redirectMessages();
        servidor::avisar_cambio_ip('192.168.1.50', '192.168.1.61', '192.168.1.50');
        $mensajes = $sink->get_messages();
        $this->assertStringContainsString('FQDN="192.168.1.61"', $mensajes[0]->fullmessage);
        $this->assertStringContainsString('aulasegura certificado', $mensajes[0]->fullmessage);
    }

    /**
     * Datos que no son IPv4 o una dirección de sitio.
     *
     * @return array
     */
    public static function datos_no_validos(): array {
        return [
            'anterior' => ['x', '192.168.1.61', 'a.local'],
            'actual' => ['192.168.1.50', '192.168.1.61;id', 'a.local'],
            'nombre' => ['192.168.1.50', '192.168.1.61', '<b>a</b>'],
            'salto de línea' => ['192.168.1.50', '192.168.1.61', "a.local\n"],
        ];
    }

    /**
     * No se envía nada con datos no válidos.
     *
     * @param string $anterior
     * @param string $actual
     * @param string $nombre
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('datos_no_validos')]
    public function test_rechaza_datos_no_validos(string $anterior, string $actual, string $nombre): void {
        $this->expectException(\invalid_parameter_exception::class);
        servidor::avisar_cambio_ip($anterior, $actual, $nombre);
    }
}
