<?php

require_once(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/filelib.php');

use local_aulasegura\importador\exportador;

$id = required_param('id', PARAM_INT);
require_login(null, false);
require_sesskey();
require_capability('local/aulasegura:importar', context_system::instance());
core_php_time_limit::raise(600);
raise_memory_limit(MEMORY_EXTRA);
$cfg = \local_aulasegura\curso::por_curso($id);
if (!$cfg) {
    throw new moodle_exception('exportar_error', 'local_aulasegura');
}
$zip = exportador::zip($id);
$nombre = clean_filename(core_text::strtolower($cfg->codigo) . '-v' . (int) $cfg->version . '.zip');
send_file(file_get_contents($zip), $nombre, 0, 0, true, true, 'application/zip');
