<?php

defined('MOODLE_INTERNAL') || die();

function xmldb_local_aulasegura_upgrade($oldversion) {
    global $DB;
    $dbman = $DB->get_manager();

    if ($oldversion < 2026112500) {
        $tabla = new xmldb_table('local_aulasegura_cert');
        $campo = new xmldb_field('firmaversion', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '1', 'firma');
        if (!$dbman->field_exists($tabla, $campo)) {
            $dbman->add_field($tabla, $campo);
        }
        \local_aulasegura\certificado::secreto();
        $legado = (string) get_config('local_aulasegura', 'secreto');
        $rs = $DB->get_recordset('local_aulasegura_cert', ['firmaversion' => 1]);
        foreach ($rs as $c) {
            if ($legado !== '' && hash_equals(\local_aulasegura\certificado::firma_legada($c, $legado), (string) $c->firma)) {
                $c->firma = \local_aulasegura\certificado::firma($c);
                $c->firmaversion = \local_aulasegura\certificado::FIRMA_VERSION;
                $DB->update_record('local_aulasegura_cert', $c);
            }
        }
        $rs->close();
        unset_config('secreto', 'local_aulasegura');
        upgrade_plugin_savepoint(true, 2026112500, 'local', 'aulasegura');
    }

    if ($oldversion < 2026121600) {
        if ($DB->record_exists('role', ['shortname' => \local_aulasegura\rol::GESTOR])) {
            \local_aulasegura\rol::configurar_gestor();
        }
        upgrade_plugin_savepoint(true, 2026121600, 'local', 'aulasegura');
    }

    return true;
}
