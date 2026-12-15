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

use local_aulasegura\importador\conversor;
use local_aulasegura\importador\paquete;

/**
 * Pruebas del conversor de Markdown a HTML saneado.
 *
 * @package    local_aulasegura
 * @category   test
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_aulasegura\importador\conversor::class)]
final class conversor_test extends \advanced_testcase {
    /**
     * Conversor sobre un paquete con una imagen.
     *
     * @return conversor
     */
    protected function conversor(): conversor {
        $dir = make_request_directory();
        mkdir($dir . '/media');
        file_put_contents($dir . '/media/imagen.png', 'png');
        $p = new paquete();
        $p->directorio = $dir;
        return new conversor($p);
    }

    public function test_formato_basico(): void {
        $this->resetAfterTest();
        $html = $this->conversor()->html("# Título\n\nTexto en **negrita** y *cursiva*.\n\n- uno\n- dos");
        $this->assertStringContainsString('<strong>negrita</strong>', $html);
        $this->assertStringContainsString('<em>cursiva</em>', $html);
        $this->assertStringContainsString('<li>uno</li>', $html);
        $this->assertMatchesRegularExpression('#<h1[^>]*>Título</h1>#', $html);
    }

    public function test_saneado(): void {
        $this->resetAfterTest();
        $md = "<script>alert(1)</script>\n\n<img src=x onerror=alert(2)>\n\n[enlace](javascript:alert(3))\n\n"
            . "<iframe src=\"https://ataque.example/\"></iframe>\n\n<a href=\"https://example.org\" onclick=\"alert(4)\">ok</a>\n\n"
            . "<div style=\"position:fixed\">x</div>\n\n<object data=\"x.swf\"></object>";
        $html = $this->conversor()->html($md);
        foreach (['<script', 'onerror', 'javascript:', '<iframe', 'onclick', '<object', 'position:fixed'] as $prohibido) {
            $this->assertStringNotContainsStringIgnoringCase($prohibido, $html);
        }
        $this->assertStringContainsString('href="https://example.org" target="_blank" rel="noopener noreferrer"', $html);
    }

    public function test_ficheros_del_paquete(): void {
        $this->resetAfterTest();
        $conversor = $this->conversor();
        $html = $conversor->html("![Imagen](media/imagen.png)\n\n![Fuera](../../etc/passwd)");
        $this->assertStringContainsString('src="@@PLUGINFILE@@/imagen.png"', $html);
        $this->assertStringContainsString('class="img-fluid"', $html);
        $this->assertStringNotContainsString('passwd', $html);
        $this->assertSame(['imagen.png'], array_keys($conversor->usados));
    }

    public function test_videos(): void {
        $this->resetAfterTest();
        $html = $this->conversor()->html(":::video https://contoso.sharepoint.com/sites/x/stream.aspx?id=1 Vídeo interno\n\n"
            . ":::video https://www.youtube.com/watch?v=abc Vídeo externo\n\n:::video http://contoso.sharepoint.com/x Sin TLS");
        $this->assertStringNotContainsString('<iframe', $html);
        $this->assertStringContainsString(
            '<a class="aulasegura-incrustado" href="https://contoso.sharepoint.com/sites/x/stream.aspx?id=1"',
            $html
        );
        $this->assertStringContainsString('<a href="https://www.youtube.com/watch?v=abc">', $html);
        $this->assertSame(1, substr_count($html, 'aulasegura-incrustado'));
        $this->assertTrue(conversor::incrustable('https://x.sharepoint.com/a'));
        $this->assertFalse(conversor::incrustable('https://sharepoint.com.ataque.example/a'));
        $this->assertFalse(conversor::incrustable('http://x.sharepoint.com/a'));
    }

    public function test_iframes_a_enlaces(): void {
        $html = '<p>a</p><div class="ratio ratio-16x9"><iframe src="https://x.sharepoint.com/v?a=1&amp;b=2" title="Vídeo">'
            . '</iframe></div><iframe src="https://otro.example/v"></iframe><iframe src="javascript:alert(1)"></iframe>';
        $resultado = conversor::iframes_a_enlaces($html);
        $this->assertStringNotContainsString('<iframe', $resultado);
        $this->assertStringContainsString('<a class="aulasegura-incrustado" href="https://x.sharepoint.com/v?a=1&amp;b=2"', $resultado);
        $this->assertStringContainsString('>Vídeo</a>', $resultado);
        $this->assertStringContainsString('<a href="https://otro.example/v" target="_blank">', $resultado);
        $this->assertStringNotContainsString('javascript', $resultado);
        $this->assertSame('<p>sin marcos</p>', conversor::iframes_a_enlaces('<p>sin marcos</p>'));
    }
}
