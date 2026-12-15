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
 * Pruebas de la audiencia por departamentos.
 *
 * @package    local_aulasegura
 * @category   test
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_aulasegura\audiencia::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_aulasegura\curso::class)]
final class audiencia_test extends \advanced_testcase {
    public function test_departamentos(): void {
        $this->assertNull(curso::departamentos('todos'));
        $this->assertNull(curso::departamentos('voluntario'));
        $this->assertSame(['sistemas', 'rrhh'], curso::departamentos('departamentos: Sistemas, RRHH ,'));
        $this->assertSame(['dirección'], curso::departamentos('Departamentos=DIRECCIÓN'));
        $this->assertTrue(curso::es_voluntario((object) ['audiencia' => ' Voluntario ']));
    }

    public function test_usuarios_objetivo(): void {
        $this->resetAfterTest();
        set_config('audiencia_auth', 'manual', 'local_aulasegura');
        $gen = $this->getDataGenerator();
        $sistemas = $gen->create_user(['department' => 'Sistemas']);
        $sistemas2 = $gen->create_user(['department' => ' sistemas ']);
        $rrhh = $gen->create_user(['department' => 'RRHH']);
        $otro = $gen->create_user(['department' => 'Ventas']);
        $suspendido = $gen->create_user(['department' => 'Sistemas', 'suspended' => 1]);
        $externo = $gen->create_user(['department' => 'Sistemas', 'auth' => 'nologin']);

        $cfg = (object) ['activo' => 1, 'audiencia' => 'departamentos: Sistemas, RRHH'];
        $objetivo = audiencia::usuarios_objetivo($cfg);
        $this->assertEqualsCanonicalizing([$sistemas->id, $sistemas2->id, $rrhh->id], array_values($objetivo));
        $this->assertArrayNotHasKey($otro->id, $objetivo);
        $this->assertArrayNotHasKey($suspendido->id, $objetivo);
        $this->assertArrayNotHasKey($externo->id, $objetivo);
        $this->assertArrayNotHasKey(get_admin()->id, $objetivo);

        $todos = audiencia::usuarios_objetivo((object) ['activo' => 1, 'audiencia' => 'todos']);
        $this->assertArrayHasKey($otro->id, $todos);
        $this->assertArrayNotHasKey($suspendido->id, $todos);
        $this->assertSame([], audiencia::usuarios_objetivo((object) ['activo' => 1, 'audiencia' => 'voluntario']));
        $this->assertSame([], audiencia::usuarios_objetivo((object) ['activo' => 0, 'audiencia' => 'todos']));
    }
}
