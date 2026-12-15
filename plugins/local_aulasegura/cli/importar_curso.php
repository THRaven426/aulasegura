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

/**
 * CLI: importa un curso desde un directorio o un ZIP.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

use local_aulasegura\importador\constructor;
use local_aulasegura\importador\paquete;

[$opciones, $sobrantes] = cli_get_params([
    'ruta' => '',
    'validar' => false,
    'modo' => constructor::CREAR,
    'si-existe-omitir' => false,
    'json' => false,
    'help' => false,
], ['h' => 'help', 'r' => 'ruta']);

if ($opciones['help'] || $opciones['ruta'] === '') {
    cli_writeln("Importa un curso de Aula Segura desde una carpeta o un .zip.

  --ruta=RUTA            carpeta con curso.md o fichero .zip
  --validar              sólo valida, no crea nada
  --modo=crear|nueva_version|reemplazar
                         crear: falla si el código ya existe
                         nueva_version: archiva el curso actual y crea la nueva versión (requiere version mayor)
                         reemplazar: borra y recrea el curso (sólo si nadie ha empezado)
  --si-existe-omitir     no hace nada si ya existe un curso activo con ese código
  --json                 salida en JSON");
    exit($opciones['help'] ? 0 : 1);
}

\core\session\manager::set_user(get_admin());
core_php_time_limit::raise();
raise_memory_limit(MEMORY_HUGE);

$ruta = $opciones['ruta'];
$zip = null;
if (is_dir($ruta)) {
    $p = paquete::desde_directorio($ruta);
    $zip = make_request_directory() . '/paquete.zip';
    $packer = get_file_packer('application/zip');
    $ficheros = [];
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(realpath($ruta), FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        if ($f->isLink()) {
            continue;
        }
        $ficheros[substr($f->getPathname(), strlen(realpath($ruta)) + 1)] = $f->getPathname();
    }
    $packer->archive_to_pathname($ficheros, $zip);
} else if (is_file($ruta)) {
    $p = paquete::desde_zip($ruta);
    $zip = $ruta;
} else {
    cli_error('No existe: ' . $ruta);
}

$salida = ['resumen' => $p->resumen(), 'errores' => $p->errores, 'avisos' => $p->avisos];
$mostrar = function (array $s) use ($opciones) {
    if ($opciones['json']) {
        cli_writeln(json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        return;
    }
    foreach ($s['resumen'] as $k => $val) {
        cli_writeln(sprintf('  %-10s %s', $k, $val));
    }
    foreach ($s['errores'] as $e) {
        cli_writeln('  ERROR: ' . $e);
    }
    foreach ($s['avisos'] as $a) {
        cli_writeln('  AVISO: ' . $a);
    }
    foreach ($s['acciones'] ?? [] as $a) {
        cli_writeln('  ' . $a);
    }
    if (!empty($s['url'])) {
        cli_writeln('  Curso: ' . $s['url']);
    }
};

if (!$p->valido()) {
    $mostrar($salida);
    exit(2);
}
if ($opciones['validar']) {
    $mostrar($salida);
    exit(0);
}
if ($opciones['si-existe-omitir'] && \local_aulasegura\curso::vigente($p->meta('codigo'))) {
    $salida['acciones'] = ['Ya existe un curso activo con el código ' . $p->meta('codigo') . '; se omite.'];
    $mostrar($salida);
    exit(0);
}
try {
    $r = constructor::construir($p, $opciones['modo'], $zip);
} catch (moodle_exception $e) {
    $salida['errores'][] = $e->getMessage();
    $mostrar($salida);
    exit(3);
}
$salida['acciones'] = $r['acciones'];
$salida['url'] = $r['url'];
$salida['courseid'] = $r['courseid'];
$mostrar($salida);
exit(0);
