<?php

require_once(__DIR__ . '/../../config.php');

use local_aulasegura\certificado;

$id = required_param('id', PARAM_INT);
require_login(null, false);
$cert = certificado::por_id($id);
if (!$cert || !certificado::integro($cert)) {
    throw new moodle_exception('certnoexiste', 'local_aulasegura');
}
$contexto = context_system::instance();
if ((int) $cert->userid !== (int) $USER->id) {
    require_capability('local/aulasegura:ver', $contexto);
}
\local_aulasegura\event\certificado_descargado::create([
    'objectid' => $cert->id,
    'context' => $contexto,
    'relateduserid' => $cert->userid,
    'other' => ['codigo' => $cert->codigo],
])->trigger();
$pdf = certificado::pdf($cert);
\core\session\manager::write_close();
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . certificado::nombre_fichero($cert) . '"');
header('Content-Length: ' . strlen($pdf));
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
echo $pdf;
