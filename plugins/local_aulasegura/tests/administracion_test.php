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
 * Pruebas del panel de administración: audiencia por tipo de cuenta, matrícula inmediata, acciones y catálogo.
 *
 * @package    local_aulasegura
 * @category   test
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_aulasegura\audiencia::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_aulasegura\acciones::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_aulasegura\catalogo::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_aulasegura\gestores::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_aulasegura\observador::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_aulasegura\form\audiencia::class)]
final class administracion_test extends \advanced_testcase {
    /**
     * Crea un curso de Moodle y lo añade al catálogo.
     *
     * @param array $datos
     * @return \stdClass Configuración del curso.
     */
    private function curso(array $datos = []): \stdClass {
        $course = $this->getDataGenerator()->create_course();
        return curso::guardar((object) ($datos + [
            'courseid' => $course->id, 'codigo' => 'PRUEBA-' . $course->id, 'audiencia' => 'todos',
        ]));
    }

    public function test_cuentas_por_curso(): void {
        $this->resetAfterTest();
        set_config('audiencia_auth', 'oidc', 'local_aulasegura');
        $gen = $this->getDataGenerator();
        $manual = $gen->create_user(['auth' => 'manual']);

        $general = (object) ['activo' => 1, 'audiencia' => 'todos', 'cuentas' => ''];
        $this->assertSame(['oidc'], audiencia::metodos_curso($general));
        $this->assertFalse(audiencia::es_objetivo($manual, $general));

        $conmanual = (object) ['activo' => 1, 'audiencia' => 'todos', 'cuentas' => 'oidc, manual,manual,nologin'];
        $this->assertSame(['oidc', 'manual'], audiencia::metodos_curso($conmanual));
        $this->assertTrue(audiencia::es_objetivo($manual, $conmanual));
        $this->assertArrayHasKey($manual->id, audiencia::usuarios_objetivo($conmanual));

        // Nunca administradores, invitados, suspendidas ni cursos voluntarios o archivados.
        $this->assertFalse(audiencia::es_objetivo(get_admin(), $conmanual));
        $this->assertFalse(audiencia::es_objetivo(guest_user(), $conmanual));
        $suspendida = $gen->create_user(['auth' => 'manual', 'suspended' => 1]);
        $this->assertFalse(audiencia::es_objetivo($suspendida, $conmanual));
        $this->assertFalse(audiencia::es_objetivo($manual, (object) ['activo' => 1, 'audiencia' => 'voluntario', 'cuentas' => 'manual']));
        $this->assertFalse(audiencia::es_objetivo($manual, (object) ['activo' => 0, 'audiencia' => 'todos', 'cuentas' => 'manual']));
    }

    public function test_motivos_de_exclusion(): void {
        $this->resetAfterTest();
        set_config('audiencia_auth', 'oidc', 'local_aulasegura');
        $gen = $this->getDataGenerator();
        $manual = $gen->create_user(['auth' => 'manual', 'department' => 'Ventas']);
        $todos = (object) ['activo' => 1, 'audiencia' => 'todos', 'cuentas' => ''];

        $this->assertSame(['tipo'], audiencia::motivos_exclusion($manual, $todos));
        $this->assertSame([], audiencia::motivos_exclusion($manual, (object) ['activo' => 1, 'audiencia' => 'todos',
            'cuentas' => 'manual']));
        $this->assertSame(['administrador'], audiencia::motivos_exclusion(get_admin(), (object) ['activo' => 1,
            'audiencia' => 'todos', 'cuentas' => 'manual']));
        $this->assertSame(['departamento'], audiencia::motivos_exclusion($manual, (object) ['activo' => 1,
            'audiencia' => 'departamentos: Sistemas', 'cuentas' => 'manual']));
        $this->assertSame(['archivado', 'voluntario', 'tipo'], audiencia::motivos_exclusion($manual, (object) ['activo' => 0,
            'audiencia' => 'voluntario', 'cuentas' => '']));
        $suspendida = $gen->create_user(['auth' => 'manual', 'suspended' => 1]);
        $this->assertSame(['cuenta'], audiencia::motivos_exclusion($suspendida, (object) ['activo' => 1,
            'audiencia' => 'todos', 'cuentas' => 'manual']));
        // es_objetivo es lo mismo que no tener motivos.
        $this->assertTrue(audiencia::es_objetivo($manual, (object) ['activo' => 1, 'audiencia' => 'todos', 'cuentas' => 'manual']));
    }

    public function test_matricula_inmediata_al_crear_y_cambiar(): void {
        $this->resetAfterTest();
        set_config('audiencia_auth', 'manual', 'local_aulasegura');
        $cfg = $this->curso(['audiencia' => 'departamentos: Sistemas']);
        $contexto = \context_course::instance($cfg->courseid);
        $gen = $this->getDataGenerator();

        // El observador matricula al crear la cuenta, sin esperar a la tarea.
        $nueva = $gen->create_user(['department' => 'sistemas']);
        $this->assertTrue(is_enrolled($contexto, $nueva));
        $otra = $gen->create_user(['department' => 'Ventas']);
        $this->assertFalse(is_enrolled($contexto, $otra));

        // Y al cambiar de departamento, entra o sale.
        $otra->department = 'Sistemas';
        \core\user::update_user($otra, false);
        $this->assertTrue(is_enrolled($contexto, $otra));
        $nueva->department = 'Ventas';
        \core\user::update_user($nueva, false);
        $this->assertFalse(is_enrolled($contexto, $nueva));
        $this->assertSame(['altas' => 0, 'bajas' => 0], audiencia::sincronizar_usuario((int) $otra->id));
    }

    public function test_matricula_manual(): void {
        $this->resetAfterTest();
        set_config('audiencia_auth', 'oidc', 'local_aulasegura');
        $cfg = $this->curso();
        $contexto = \context_course::instance($cfg->courseid);
        $externo = $this->getDataGenerator()->create_user(['auth' => 'manual']);
        $this->assertFalse(is_enrolled($contexto, $externo));

        $this->assertSame(1, acciones::matricular((int) $cfg->courseid, [$externo->id, $externo->id, guest_user()->id, 0]));
        $this->assertTrue(is_enrolled($contexto, $externo));
        $this->assertTrue(acciones::es_manual((int) $cfg->courseid, (int) $externo->id));
        $this->assertSame(0, acciones::matricular((int) $cfg->courseid, [$externo->id]));

        $this->assertTrue(acciones::desmatricular((int) $cfg->courseid, (int) $externo->id));
        $this->assertFalse(is_enrolled($contexto, $externo));

        // Un curso archivado no admite matrículas.
        curso::guardar((object) ['courseid' => $cfg->courseid, 'activo' => 0]);
        $this->expectException(\moodle_exception::class);
        acciones::matricular((int) $cfg->courseid, [$externo->id]);
    }

    public function test_recordatorio(): void {
        $this->resetAfterTest();
        // Fuera de una transacción el aviso sale en el momento (dentro, lo envía una tarea: ver mensaje_test).
        $this->preventResetByRollback();
        set_config('audiencia_auth', 'manual', 'local_aulasegura');
        $gen = $this->getDataGenerator();
        $pendiente = $gen->create_user();
        $cfg = $this->curso();
        $sincursos = $gen->create_user(['auth' => 'nologin']);
        $this->assertTrue(is_enrolled(\context_course::instance($cfg->courseid), $pendiente));

        $mensajes = $this->redirectMessages();
        $r = acciones::recordar([$pendiente->id, $sincursos->id]);
        $this->assertSame(1, $r['enviados']);
        $this->assertCount(1, $mensajes->get_messages());
        $this->assertSame((int) $pendiente->id, (int) $mensajes->get_messages()[0]->useridto);

        // Una vez cada 24 horas como mucho.
        $r = acciones::recordar([$pendiente->id]);
        $this->assertSame(0, $r['enviados']);
        $this->assertCount(1, $mensajes->get_messages());
    }

    public function test_estado_y_audiencia_del_catalogo(): void {
        $this->resetAfterTest();
        set_config('audiencia_auth', 'oidc', 'local_aulasegura');
        $this->assertSame(catalogo::PUBLICADO, catalogo::estado((object) ['activo' => 1, 'visible' => 1]));
        $this->assertSame(catalogo::OCULTO, catalogo::estado((object) ['activo' => 1, 'visible' => 0]));
        $this->assertSame(catalogo::ARCHIVADO, catalogo::estado((object) ['activo' => 0, 'visible' => 1]));

        [$tipo, $detalle] = catalogo::audiencia((object) ['audiencia' => 'departamentos: Sistemas, RRHH', 'cuentas' => 'oidc,manual']);
        $this->assertSame(get_string('aud_tipo_departamentos', 'local_aulasegura'), $tipo);
        $this->assertStringContainsString('Sistemas, RRHH', $detalle);
        $this->assertSame(['Sistemas', 'RRHH'], catalogo::departamentos_originales('departamentos: Sistemas, RRHH,'));

        $cfg = $this->curso();
        acciones::visibilidad((int) $cfg->courseid, false);
        $filas = catalogo::cursos(catalogo::OCULTO);
        $this->assertArrayHasKey((int) $cfg->courseid, array_column($filas, null, 'courseid'));
        $sinconfigurar = $this->getDataGenerator()->create_course();
        $this->assertArrayHasKey((int) $sinconfigurar->id, array_column(catalogo::cursos(catalogo::SINCONFIGURAR), null, 'courseid'));
    }

    public function test_formulario_de_audiencia(): void {
        $this->resetAfterTest();
        set_config('audiencia_auth', 'oidc', 'local_aulasegura');
        $this->assertSame(['Sistemas', 'RR HH'], form\audiencia::limpiar_departamentos([' Sistemas ', 'sistemas', '', 'RR,HH']));
        $this->assertSame(['departamentos: Sistemas, Ventas', ''], form\audiencia::campos((object) [
            'tipo' => 'departamentos', 'departamentos' => ['Sistemas', 'Ventas'], 'cuentas' => ['oidc' => 1, 'manual' => 0]]));
        $this->assertSame(['todos', 'oidc,manual'], form\audiencia::campos((object) [
            'tipo' => 'todos', 'cuentas' => ['oidc' => 1, 'manual' => 1]]));
        $this->assertSame(['voluntario', ''], form\audiencia::campos((object) ['tipo' => 'voluntario', 'cuentas' => ['oidc' => 1]]));
    }

    public function test_gestores(): void {
        $this->resetAfterTest();
        rol::configurar_gestor('Gestor de formación', '');
        $persona = $this->getDataGenerator()->create_user();

        $this->setUser($persona);
        $this->assertFalse(gestores::puede_gestionar());
        $this->setAdminUser();
        $this->assertTrue(gestores::puede_gestionar());

        gestores::anadir((int) $persona->id);
        $this->assertArrayHasKey($persona->id, gestores::listar());
        $this->assertTrue(has_capability('local/aulasegura:gestionar', \context_system::instance(), $persona));
        // Un gestor no puede gestionar a otros gestores.
        $this->setUser($persona);
        $this->assertFalse(gestores::puede_gestionar());
        $this->setAdminUser();
        gestores::quitar((int) $persona->id);
        $this->assertArrayNotHasKey($persona->id, gestores::listar());
    }
}
