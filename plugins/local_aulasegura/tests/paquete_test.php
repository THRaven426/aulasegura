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

use local_aulasegura\importador\paquete;

/**
 * Pruebas de validación de paquetes del importador.
 *
 * @package    local_aulasegura
 * @category   test
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_aulasegura\importador\paquete::class)]
final class paquete_test extends \advanced_testcase {
    /**
     * Markdown de un curso válido.
     *
     * @param string $extra Texto añadido a la primera lección.
     * @param bool $sincorrecta Si la primera pregunta no tiene respuesta correcta.
     * @return string
     */
    protected static function markdown(string $extra = '', bool $sincorrecta = false): string {
        $md = "---\ncodigo: CIB-PRUEBA\ntitulo: Curso de prueba\nversion: 1\nduracion: 30\naudiencia: todos\n---\n\n"
            . "Introducción.\n\n# Lección uno\n\n" . str_repeat('Texto de la lección con contenido suficiente. ', 400)
            . "\n\n" . $extra . "\n\n# Cuestionario\n\n";
        for ($i = 1; $i <= 5; $i++) {
            $md .= "## ¿Pregunta $i?\n" . ($sincorrecta && $i === 1 ? "- [ ] Sí\n" : "- [x] Sí\n") . "- [ ] No\n\n";
        }
        return $md;
    }

    /**
     * Crea un paquete en un directorio temporal.
     *
     * @param string $md
     * @param array $ficheros Ruta relativa => contenido.
     * @return string Directorio.
     */
    protected static function directorio(string $md, array $ficheros = []): string {
        $dir = make_request_directory();
        file_put_contents($dir . '/curso.md', $md);
        foreach ($ficheros as $ruta => $contenido) {
            @mkdir(dirname($dir . '/' . $ruta), 0777, true);
            file_put_contents($dir . '/' . $ruta, $contenido);
        }
        return $dir;
    }

    /**
     * Crea un ZIP con las entradas indicadas.
     *
     * @param array $entradas Nombre => contenido.
     * @return string Ruta del ZIP.
     */
    protected static function zip(array $entradas): string {
        $ruta = make_request_directory() . '/paquete.zip';
        $zip = new \ZipArchive();
        $zip->open($ruta, \ZipArchive::CREATE);
        foreach ($entradas as $nombre => $contenido) {
            $zip->addFromString($nombre, $contenido);
        }
        $zip->close();
        return $ruta;
    }

    public function test_paquete_valido(): void {
        global $CFG;
        $this->resetAfterTest();
        $png = file_get_contents($CFG->dirroot . '/local/aulasegura/plantilla/media/ejemplo.png');
        $p = paquete::desde_directorio(self::directorio(
            self::markdown('![Imagen](media/ejemplo.png)'),
            ['media/ejemplo.png' => $png]
        ));
        $this->assertSame([], $p->errores);
        $this->assertTrue($p->valido());
        $this->assertCount(1, $p->lecciones);
        $this->assertCount(5, $p->preguntas);
        $this->assertArrayHasKey('media/ejemplo.png', $p->ficheros);
        $this->assertSame('CIB-PRUEBA', $p->meta('codigo'));
    }

    public function test_plantilla_incluida_valida(): void {
        global $CFG;
        $this->resetAfterTest();
        $p = paquete::desde_directorio($CFG->dirroot . '/local/aulasegura/plantilla');
        $this->assertSame([], $p->errores);
    }

    public function test_zip_valido(): void {
        $this->resetAfterTest();
        $p = paquete::desde_zip(self::zip(['curso.md' => self::markdown()]));
        $this->assertSame([], $p->errores);
        $this->assertTrue($p->valido());
    }

    public function test_zip_slip(): void {
        $this->resetAfterTest();
        $marca = 'aulasegura-zipslip-' . random_string(8) . '.txt';
        $zip = self::zip([
            'curso.md' => self::markdown('![x](media/../../../' . $marca . ')'),
            '../../../' . $marca => 'fuera',
            '/tmp/' . $marca => 'absoluta',
        ]);
        $p = paquete::desde_zip($zip);
        $this->assertFalse($p->valido());
        $this->assertContains(get_string('imp_ficherofalta', 'local_aulasegura', s('media/../../../' . $marca)), $p->errores);
        $this->assertFileDoesNotExist('/tmp/' . $marca);
        $this->assertFileDoesNotExist(dirname(make_request_directory(), 2) . '/' . $marca);
        $this->assertNull($p->resolver('/etc/passwd'));
        $this->assertNull($p->resolver('media/../../etc/passwd'));
    }

    public function test_tipo_no_permitido(): void {
        $this->resetAfterTest();
        $p = paquete::desde_directorio(self::directorio(
            self::markdown('[Descarga](media/programa.exe)'),
            ['media/programa.exe' => 'MZ']
        ));
        $this->assertFalse($p->valido());
        $this->assertContains(get_string('imp_ficherotipo', 'local_aulasegura', 'media/programa.exe'), $p->errores);
    }

    public function test_pregunta_sin_respuesta_correcta(): void {
        $this->resetAfterTest();
        $p = paquete::desde_directorio(self::directorio(self::markdown('', true)));
        $this->assertFalse($p->valido());
        $this->assertContains(get_string('imp_pregsincorrecta', 'local_aulasegura', 1), $p->errores);
    }

    public function test_cabecera_invalida(): void {
        $this->resetAfterTest();
        $md = str_replace(['codigo: CIB-PRUEBA', 'duracion: 30'], ['codigo: x', 'duracion: 5'], self::markdown());
        $p = paquete::desde_directorio(self::directorio($md));
        $this->assertContains(get_string('imp_codigo', 'local_aulasegura'), $p->errores);
        $this->assertContains(get_string('imp_duracion', 'local_aulasegura'), $p->errores);
    }

    public function test_limite_de_tamano(): void {
        $this->assertLessThanOrEqual(paquete::MAX_BYTES, paquete::limite_bytes(make_request_directory()));
        $this->assertSame(1073741824, paquete::MAX_BYTES);
    }
}
