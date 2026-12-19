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
 * Pruebas del envío de avisos.
 *
 * @package    local_aulasegura
 * @category   test
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_aulasegura\mensaje::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_aulasegura\task\enviar_mensaje::class)]
final class mensaje_test extends \advanced_testcase {
    /**
     * Aviso de prueba para un usuario.
     *
     * @param \stdClass $usuario
     * @return \core\message\message
     */
    private function aviso(\stdClass $usuario): \core\message\message {
        $mensaje = new \core\message\message();
        $mensaje->component = 'local_aulasegura';
        $mensaje->name = 'certificado';
        $mensaje->userfrom = \core_user::get_noreply_user();
        $mensaje->userto = $usuario;
        $mensaje->subject = 'Asunto';
        $mensaje->fullmessage = 'Cuerpo';
        $mensaje->fullmessageformat = FORMAT_PLAIN;
        $mensaje->fullmessagehtml = 'Cuerpo';
        $mensaje->smallmessage = 'Asunto';
        $mensaje->notification = 1;
        return $mensaje;
    }

    public function test_fuera_de_transaccion_se_envia_al_momento(): void {
        $this->resetAfterTest();
        // Sin la transacción con la que PHPUnit deshace cada prueba en PostgreSQL.
        $this->preventResetByRollback();
        $usuario = $this->getDataGenerator()->create_user();
        $sink = $this->redirectMessages();
        $this->assertTrue(mensaje::enviar($this->aviso($usuario)));
        $this->assertCount(1, $sink->get_messages());
        $this->assertCount(0, \core\task\manager::get_adhoc_tasks(task\enviar_mensaje::class));
    }

    public function test_dentro_de_transaccion_va_a_una_tarea(): void {
        global $DB;
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $usuario = $this->getDataGenerator()->create_user();
        $sink = $this->redirectMessages();

        $transaccion = $DB->start_delegated_transaction();
        $this->assertTrue(mensaje::enviar($this->aviso($usuario)));
        $transaccion->allow_commit();
        $this->assertCount(0, $sink->get_messages());
        $this->assertCount(1, \core\task\manager::get_adhoc_tasks(task\enviar_mensaje::class));

        $this->runAdhocTasks(task\enviar_mensaje::class);
        $enviados = $sink->get_messages();
        $this->assertCount(1, $enviados);
        $this->assertEquals($usuario->id, $enviados[0]->useridto);
        $this->assertSame('Asunto', $enviados[0]->subject);
        $this->assertSame('certificado', $enviados[0]->eventtype);
    }

    public function test_guardado_solo_avisos_propios_y_cuentas_activas(): void {
        $this->resetAfterTest();
        $sink = $this->redirectMessages();
        $activa = $this->getDataGenerator()->create_user();
        $suspendida = $this->getDataGenerator()->create_user(['suspended' => 1]);
        $datos = (object) ['userid' => $activa->id, 'name' => 'otro', 'subject' => 'x', 'fullmessage' => 'x',
            'notification' => 1];
        $this->assertFalse(mensaje::enviar_guardado($datos));
        $datos->name = 'recordatorio';
        $datos->userid = $suspendida->id;
        $this->assertFalse(mensaje::enviar_guardado($datos));
        $datos->userid = $activa->id;
        $this->assertTrue(mensaje::enviar_guardado($datos));
        $this->assertCount(1, $sink->get_messages());
    }
}
