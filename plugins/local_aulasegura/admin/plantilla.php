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
 * Descarga la plantilla de curso en formato ZIP.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/filelib.php');

require_login(null, false);
$contexto = context_system::instance();
require_capability('local/aulasegura:importar', $contexto);

$base = realpath(__DIR__ . '/../plantilla');
$ficheros = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS));
foreach ($it as $f) {
    if ($f->isFile() && !$f->isLink()) {
        $ficheros['plantilla-curso/' . substr($f->getPathname(), strlen($base) + 1)] = $f->getPathname();
    }
}
ksort($ficheros);
$zip = make_request_directory() . '/plantilla-curso.zip';
get_file_packer('application/zip')->archive_to_pathname($ficheros, $zip);
send_file(file_get_contents($zip), 'plantilla-curso.zip', 0, 0, true, true, 'application/zip');
