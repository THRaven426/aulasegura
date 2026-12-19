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

use local_aulasegura\importador\constructor;
use local_aulasegura\importador\paquete;

/**
 * Pruebas del curso que crea el importador.
 *
 * @package    local_aulasegura
 * @category   test
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_aulasegura\importador\constructor::class)]
final class importador_test extends \advanced_testcase {
    /**
     * Importa un curso con una imagen en la introducción.
     *
     * @return \stdClass Curso de Moodle.
     */
    private function importar(): \stdClass {
        global $CFG, $DB;
        $dir = make_request_directory();
        mkdir($dir . '/media');
        copy($CFG->dirroot . '/local/aulasegura/plantilla/media/ejemplo.png', $dir . '/media/ejemplo.png');
        $md = "---\ncodigo: CIB-GENERAL\ntitulo: Curso de prueba\nversion: 1\nduracion: 30\naudiencia: todos\n---\n\n"
            . "Introducción del curso.\n\n![Portada](media/ejemplo.png)\n\n# Lección uno\n\n"
            . str_repeat('Texto de la lección con contenido suficiente. ', 400) . "\n\n# Cuestionario\n\n";
        for ($i = 1; $i <= 5; $i++) {
            $md .= "## ¿Pregunta $i?\n- [x] Sí\n- [ ] No\n\n";
        }
        file_put_contents($dir . '/curso.md', $md);
        $p = paquete::desde_directorio($dir);
        $this->assertSame([], $p->errores);
        constructor::construir($p);
        return $DB->get_record('course', ['shortname' => 'CIB-GENERAL'], '*', MUST_EXIST);
    }

    public function test_introduccion_en_general(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->importar();

        $general = $DB->get_record('course_sections', ['course' => $course->id, 'section' => 0]);
        $this->assertStringContainsString('Introducción del curso.', $general->summary);
        $this->assertSame($course->summary, $general->summary);
        $this->assertEquals(FORMAT_HTML, $general->summaryformat);
        $this->assertStringContainsString('@@PLUGINFILE@@/ejemplo.png', $general->summary);

        // La imagen de la introducción también está en la sección, que es donde Moodle la busca.
        $contexto = \context_course::instance($course->id);
        $this->assertTrue(get_file_storage()->file_exists($contexto->id, 'course', 'section', $general->id, '/', 'ejemplo.png'));

        // Las lecciones y la evaluación siguen en sus secciones.
        $modinfo = get_fast_modinfo($course);
        $this->assertEmpty($modinfo->get_section_info(0)->sequence);
        $this->assertNotEmpty($modinfo->get_section_info(1)->sequence);
        $this->assertNotEmpty($modinfo->get_section_info(2)->sequence);

        // Volver a llamarla no duplica nada.
        $this->assertFalse(constructor::introduccion_en_general($course->id));
    }

    public function test_no_pisa_una_seccion_general_escrita(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->importar();
        $general = $DB->get_record('course_sections', ['course' => $course->id, 'section' => 0]);
        $DB->set_field('course_sections', 'summary', '<p>Texto propio</p>', ['id' => $general->id]);
        $this->assertFalse(constructor::introduccion_en_general($course->id));
        $this->assertSame('<p>Texto propio</p>', $DB->get_field('course_sections', 'summary', ['id' => $general->id]));

        // Un curso sin introducción tampoco toca General.
        $vacio = $this->getDataGenerator()->create_course(['summary' => '<p> </p>']);
        $this->assertFalse(constructor::introduccion_en_general($vacio->id));
        $this->assertSame('', (string) $DB->get_field('course_sections', 'summary', ['course' => $vacio->id, 'section' => 0]));
    }
}
