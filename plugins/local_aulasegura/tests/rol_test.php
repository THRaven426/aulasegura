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
 * Pruebas de los permisos del rol «Gestor de formación».
 *
 * @package    local_aulasegura
 * @category   test
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_aulasegura\rol::class)]
final class rol_test extends \advanced_testcase {
    public function test_permisos_del_gestor(): void {
        global $DB;
        $this->resetAfterTest();
        $rolid = rol::configurar_gestor('Gestor de formación', '');
        $this->assertSame('', (string) $DB->get_field('role', 'archetype', ['id' => $rolid]));
        $this->assertSame($rolid, rol::configurar_gestor());

        $gestor = $this->getDataGenerator()->create_user();
        $sistema = \context_system::instance();
        role_assign($rolid, $gestor->id, $sistema->id);
        $curso = $this->getDataGenerator()->create_course();
        $contexto = \context_course::instance($curso->id);
        $portada = \context_course::instance(SITEID);

        foreach (['local/aulasegura:ver', 'local/aulasegura:gestionar', 'local/aulasegura:importar', 'moodle/question:useall'] as $cap) {
            $this->assertTrue(has_capability($cap, $sistema, $gestor), $cap);
        }
        $this->assertTrue(has_capability('moodle/course:view', $contexto, $gestor));
        $prohibidas = [
            ['moodle/site:trustcontent', $sistema], ['moodle/site:trustcontent', $contexto],
            ['moodle/course:manageactivities', $portada], ['moodle/course:manageactivities', $contexto],
            ['moodle/site:readallmessages', $sistema], ['moodle/grade:edit', $contexto],
            ['moodle/course:overridecompletion', $contexto], ['moodle/course:update', $contexto],
            ['moodle/course:create', $sistema], ['moodle/site:config', $sistema], ['moodle/role:assign', $sistema],
            ['moodle/user:update', $sistema], ['moodle/user:loginas', $sistema], ['moodle/backup:userinfo', $contexto],
            ['moodle/restore:restorecourse', $contexto], ['moodle/question:add', $contexto],
        ];
        foreach ($prohibidas as [$cap, $ctx]) {
            $this->assertFalse(has_capability($cap, $ctx, $gestor), $cap . ' en ' . $ctx->get_context_name());
        }

        $riesgos = $DB->get_records_sql("SELECT c.name, c.riskbitmask
                                            FROM {role_capabilities} rc
                                            JOIN {capabilities} c ON c.name = rc.capability
                                           WHERE rc.roleid = ? AND rc.permission = ?", [$rolid, CAP_ALLOW]);
        foreach ($riesgos as $c) {
            if (!str_starts_with($c->name, 'local/aulasegura:')) {
                $this->assertSame(0, $c->riskbitmask & (RISK_XSS | RISK_CONFIG | RISK_DATALOSS), $c->name);
            }
        }
        $this->assertEqualsCanonicalizing(
            array_values(array_filter(rol::CAPACIDADES_GESTOR, 'get_capability_info')),
            array_keys($riesgos)
        );
    }
}
