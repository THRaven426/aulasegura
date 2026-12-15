<?php

require_once(__DIR__ . '/../../../config.php');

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
send_file($zip, 'plantilla-curso.zip', 0, 0, false, true, 'application/zip');
