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

use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use local_aulasegura\privacy\provider;

/**
 * Pruebas del proveedor de privacidad.
 *
 * @package    local_aulasegura
 * @category   test
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_aulasegura\privacy\provider::class)]
final class privacy_provider_test extends \core_privacy\tests\provider_testcase {
    /**
     * Crea un certificado y una notificación para el usuario.
     *
     * @param int $userid
     * @param int $revocadopor
     * @return \stdClass
     */
    protected function datos(int $userid, int $revocadopor = 0): \stdClass {
        global $DB;
        $cert = (object) ['codigo' => 'AS-TEST-' . $userid . '-' . random_string(4), 'userid' => $userid, 'courseid' => 2,
            'cursocodigo' => 'CIB-PRUEBA', 'cursotitulo' => 'Curso', 'cursoversion' => 1, 'duracion' => 30, 'nota' => 90,
            'nombre' => 'Ana', 'email' => 'ana@example.invalid', 'fechaemision' => 1790000000, 'estado' => 'valido',
            'revocadopor' => $revocadopor, 'firma' => str_repeat('a', 64), 'firmaversion' => 2];
        $cert->id = $DB->insert_record('local_aulasegura_cert', $cert);
        $DB->insert_record('local_aulasegura_notif', (object) ['certid' => $cert->id, 'userid' => $userid,
            'destinatarios' => 'rrhh@example.invalid', 'comentario' => 'Comentario privado', 'ip' => '10.0.0.1',
            'timecreated' => 1790000000]);
        dispositivo::registrar($userid, 'sid-' . $userid, '10.0.0.7', 'Mozilla/5.0 (X11; Linux x86_64; rv:133.0) Firefox/133.0');
        return $cert;
    }

    public function test_metadatos(): void {
        $this->resetAfterTest();
        $coleccion = provider::get_metadata(new \core_privacy\local\metadata\collection('local_aulasegura'));
        $nombres = array_map(fn($i) => $i->get_name(), $coleccion->get_collection());
        foreach (['local_aulasegura_cert', 'local_aulasegura_notif', 'local_aulasegura_acceso', 'email', 'syslog'] as $nombre) {
            $this->assertContains($nombre, $nombres);
        }
    }

    public function test_contextos(): void {
        $this->resetAfterTest();
        $con = $this->getDataGenerator()->create_user();
        $sin = $this->getDataGenerator()->create_user();
        $revisor = $this->getDataGenerator()->create_user();
        $this->datos($con->id, $revisor->id);
        $sistema = \context_system::instance();
        $this->assertEquals([$sistema->id], provider::get_contexts_for_userid($con->id)->get_contextids());
        $this->assertEquals([$sistema->id], provider::get_contexts_for_userid($revisor->id)->get_contextids());
        $this->assertEmpty(provider::get_contexts_for_userid($sin->id)->get_contextids());
        $lista = new userlist($sistema, 'local_aulasegura');
        provider::get_users_in_context($lista);
        $this->assertEqualsCanonicalizing([$con->id, $revisor->id], $lista->get_userids());
    }

    public function test_exportar(): void {
        $this->resetAfterTest();
        $usuario = $this->getDataGenerator()->create_user();
        $cert = $this->datos($usuario->id);
        $sistema = \context_system::instance();
        provider::export_user_data(new approved_contextlist($usuario, 'local_aulasegura', [$sistema->id]));
        $escritor = writer::with_context($sistema);
        $this->assertTrue($escritor->has_any_data());
        $datos = $escritor->get_data([get_string('pluginname', 'local_aulasegura')]);
        $this->assertCount(1, $datos->certificados);
        $this->assertSame($cert->codigo, $datos->certificados[0]->codigo);
        $this->assertSame('Comentario privado', $datos->notificaciones[0]->comentario);
        $this->assertSame('10.0.0.1', $datos->notificaciones[0]->ip);
        $this->assertObjectNotHasProperty('firma', $datos->certificados[0]);
        $this->assertCount(1, $datos->accesos);
        $this->assertSame('Firefox 133', $datos->accesos[0]->navegador);
        $this->assertSame('10.0.0.7', $datos->accesos[0]->ip);
        $this->assertObjectNotHasProperty('sidhash', $datos->accesos[0]);
    }

    public function test_borrar_usuario(): void {
        global $DB;
        $this->resetAfterTest();
        $usuario = $this->getDataGenerator()->create_user();
        $otro = $this->getDataGenerator()->create_user();
        $this->datos($usuario->id);
        $this->datos($otro->id);
        $sistema = \context_system::instance();
        provider::delete_data_for_user(new approved_contextlist($usuario, 'local_aulasegura', [$sistema->id]));
        $notif = $DB->get_record('local_aulasegura_notif', ['userid' => $usuario->id]);
        $this->assertSame('', (string) $notif->comentario);
        $this->assertSame('', (string) $notif->ip);
        $this->assertTrue($DB->record_exists('local_aulasegura_cert', ['userid' => $usuario->id]));
        $this->assertFalse($DB->record_exists('local_aulasegura_acceso', ['userid' => $usuario->id]));
        $notif = $DB->get_record('local_aulasegura_notif', ['userid' => $otro->id]);
        $this->assertSame('Comentario privado', $notif->comentario);
        $this->assertTrue($DB->record_exists('local_aulasegura_acceso', ['userid' => $otro->id]));

        provider::delete_data_for_users(new approved_userlist($sistema, 'local_aulasegura', [$otro->id]));
        $this->assertSame('', (string) $DB->get_field('local_aulasegura_notif', 'ip', ['userid' => $otro->id]));
        $this->assertFalse($DB->record_exists('local_aulasegura_acceso', ['userid' => $otro->id]));
    }

    public function test_contexto_solo_accesos(): void {
        $this->resetAfterTest();
        $usuario = $this->getDataGenerator()->create_user();
        dispositivo::registrar($usuario->id, 'sid', '10.0.0.8', '');
        $sistema = \context_system::instance();
        $this->assertEquals([$sistema->id], provider::get_contexts_for_userid($usuario->id)->get_contextids());
        $lista = new userlist($sistema, 'local_aulasegura');
        provider::get_users_in_context($lista);
        $this->assertContains((int) $usuario->id, array_map('intval', $lista->get_userids()));
    }

    public function test_borrar_contexto(): void {
        global $DB;
        $this->resetAfterTest();
        $usuario = $this->getDataGenerator()->create_user();
        $this->datos($usuario->id);
        provider::delete_data_for_all_users_in_context(\context_user::instance($usuario->id));
        $this->assertSame('10.0.0.1', $DB->get_field('local_aulasegura_notif', 'ip', ['userid' => $usuario->id]));
        $this->assertTrue($DB->record_exists('local_aulasegura_acceso', ['userid' => $usuario->id]));
        provider::delete_data_for_all_users_in_context(\context_system::instance());
        $this->assertSame('', (string) $DB->get_field('local_aulasegura_notif', 'ip', ['userid' => $usuario->id]));
        $this->assertSame(0, $DB->count_records('local_aulasegura_acceso'));
    }
}
