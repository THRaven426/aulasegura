<?php

defined('MOODLE_INTERNAL') || die();

function local_aulasegura_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    if ($context->contextlevel !== CONTEXT_SYSTEM || $filearea !== 'paquetes') {
        return false;
    }
    require_login();
    require_capability('local/aulasegura:importar', $context);
    $itemid = (int) array_shift($args);
    $nombre = array_pop($args);
    $ruta = $args ? '/' . implode('/', $args) . '/' : '/';
    $fichero = get_file_storage()->get_file($context->id, 'local_aulasegura', 'paquetes', $itemid, $ruta, $nombre);
    if (!$fichero) {
        return false;
    }
    send_stored_file($fichero, 0, 0, true, $options);
}
