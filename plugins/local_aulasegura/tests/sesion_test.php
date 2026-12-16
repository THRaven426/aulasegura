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
 * Pruebas de la caducidad de las sesiones.
 *
 * @package    local_aulasegura
 * @category   test
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_aulasegura\sesion::class)]
final class sesion_test extends \advanced_testcase {
    public function test_opciones_en_rango(): void {
        $this->assertSame([30, 60, 120, 180, 240], array_keys(sesion::opciones()));
        $this->assertSame(sesion::MIN, min(sesion::OPCIONES));
        $this->assertSame(sesion::MAX, max(sesion::OPCIONES));
        $this->assertContains(sesion::DEFECTO, sesion::OPCIONES);
        $this->assertSame([1, 2, 3], array_keys(sesion::opciones_simultaneas()));
    }

    public function test_ajustar(): void {
        $casos = [0 => 60, -5 => 60, 1 => 30, 30 => 30, 45 => 30, 46 => 60, 60 => 60, 90 => 60, 91 => 120,
            150 => 120, 179 => 180, 240 => 240, 480 => 240, 100000 => 240];
        foreach ($casos as $entrada => $esperado) {
            $this->assertSame($esperado, sesion::ajustar($entrada), (string) $entrada);
        }
    }

    public function test_desde_horas(): void {
        $casos = [0 => 60, 1 => 60, 2 => 120, 3 => 180, 4 => 240, 8 => 240, 24 => 240];
        foreach ($casos as $horas => $esperado) {
            $this->assertSame($esperado, sesion::desde_horas($horas), (string) $horas);
        }
    }

    public function test_simultaneas(): void {
        $casos = [0 => 2, -1 => 2, 1 => 1, 2 => 2, 3 => 3, 4 => 3, 10 => 3];
        foreach ($casos as $entrada => $esperado) {
            $this->assertSame($esperado, sesion::ajustar_simultaneas($entrada), (string) $entrada);
        }
    }

    public function test_aplicar(): void {
        global $CFG;
        $this->resetAfterTest();
        unset_config('sesion_minutos', 'local_aulasegura');
        unset_config('sesiones_simultaneas', 'local_aulasegura');
        set_config('sessiontimeout', 8 * HOURSECS);
        set_config('limitconcurrentlogins', 0);
        $this->assertFalse(sesion::en_rango());
        $this->assertTrue(sesion::aplicar());
        $this->assertSame(3600, (int) $CFG->sessiontimeout);
        $this->assertSame(2, (int) $CFG->limitconcurrentlogins);
        $this->assertTrue(sesion::en_rango());
        $this->assertFalse(sesion::aplicar());

        set_config('sesion_minutos', 240, 'local_aulasegura');
        set_config('sesiones_simultaneas', 1, 'local_aulasegura');
        $this->assertTrue(sesion::aplicar('local_aulasegura/sesion_minutos'));
        $this->assertSame(14400, (int) $CFG->sessiontimeout);
        $this->assertSame(1, (int) $CFG->limitconcurrentlogins);

        set_config('sesion_minutos', 9999, 'local_aulasegura');
        set_config('sesiones_simultaneas', 50, 'local_aulasegura');
        set_config('sessiontimeout', 60);
        sesion::aplicar();
        $this->assertSame(14400, (int) $CFG->sessiontimeout);
        $this->assertSame(3, (int) $CFG->limitconcurrentlogins);
    }

    public function test_tarea_restablece(): void {
        global $CFG;
        $this->resetAfterTest();
        set_config('sesion_minutos', 30, 'local_aulasegura');
        set_config('sesiones_simultaneas', 2, 'local_aulasegura');
        set_config('sessiontimeout', 86400);
        set_config('limitconcurrentlogins', 0);
        $this->expectOutputRegex('/caducidad de sesión/');
        (new task\mantenimiento())->execute();
        $this->assertSame(1800, (int) $CFG->sessiontimeout);
        $this->assertSame(2, (int) $CFG->limitconcurrentlogins);
    }
}
