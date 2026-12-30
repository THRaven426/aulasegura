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
 * Pasos de actualización de local_aulasegura.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Actualiza local_aulasegura.
 *
 * @param int $oldversion
 * @return bool
 */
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

    if ($oldversion < 2026121601) {
        $conversor = [\local_aulasegura\importador\conversor::class, 'iframes_a_enlaces'];
        $rs = $DB->get_recordset_sql("SELECT p.id, p.content FROM {page} p
                                        JOIN {local_aulasegura_curso} a ON a.courseid = p.course
                                       WHERE " . $DB->sql_like('p.content', ':marca', false), ['marca' => '%<iframe%']);
        foreach ($rs as $pagina) {
            $DB->set_field('page', 'content', $conversor($pagina->content), ['id' => $pagina->id]);
        }
        $rs->close();
        $rs = $DB->get_recordset_sql("SELECT c.id, c.summary FROM {course} c
                                        JOIN {local_aulasegura_curso} a ON a.courseid = c.id
                                       WHERE " . $DB->sql_like('c.summary', ':marca', false), ['marca' => '%<iframe%']);
        foreach ($rs as $curso) {
            $DB->set_field('course', 'summary', $conversor($curso->summary), ['id' => $curso->id]);
        }
        $rs->close();
        upgrade_plugin_savepoint(true, 2026121601, 'local', 'aulasegura');
    }

    if ($oldversion < 2026121603) {
        if ($DB->record_exists('role', ['shortname' => \local_aulasegura\rol::GESTOR])) {
            \local_aulasegura\rol::configurar_gestor();
        }
        upgrade_plugin_savepoint(true, 2026121603, 'local', 'aulasegura');
    }

    if ($oldversion < 2026121700) {
        $tabla = new xmldb_table('local_aulasegura_acceso');
        $tabla->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $tabla->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $tabla->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $tabla->add_field('ip', XMLDB_TYPE_CHAR, '45', null, null, null, null);
        $tabla->add_field('navegador', XMLDB_TYPE_CHAR, '64', null, null, null, null);
        $tabla->add_field('sistema', XMLDB_TYPE_CHAR, '64', null, null, null, null);
        $tabla->add_field('tipo', XMLDB_TYPE_CHAR, '16', null, null, null, null);
        $tabla->add_field('sidhash', XMLDB_TYPE_CHAR, '64', null, null, null, null);
        $tabla->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $tabla->add_index('userid', XMLDB_INDEX_NOTUNIQUE, ['userid']);
        $tabla->add_index('sidhash', XMLDB_INDEX_NOTUNIQUE, ['sidhash']);
        $tabla->add_index('timecreated', XMLDB_INDEX_NOTUNIQUE, ['timecreated']);
        if (!$dbman->table_exists($tabla)) {
            $dbman->create_table($tabla);
        }
        if (get_config('local_aulasegura', 'sesion_minutos') === false) {
            $actual = (int) get_config('core', 'sessiontimeout');
            set_config(
                'sesion_minutos',
                $actual > 0 ? \local_aulasegura\sesion::ajustar(intdiv($actual, 60)) : \local_aulasegura\sesion::DEFECTO,
                'local_aulasegura'
            );
        }
        if (get_config('local_aulasegura', 'sesiones_simultaneas') === false) {
            set_config('sesiones_simultaneas', \local_aulasegura\sesion::SIMULTANEAS_DEFECTO, 'local_aulasegura');
        }
        \local_aulasegura\sesion::aplicar();
        \local_aulasegura\dispositivo::menu_usuario();
        upgrade_plugin_savepoint(true, 2026121700, 'local', 'aulasegura');
    }

    if ($oldversion < 2026121701) {
        \local_aulasegura\politica::solo_identificados();
        upgrade_plugin_savepoint(true, 2026121701, 'local', 'aulasegura');
    }

    if ($oldversion < 2026121800) {
        $tabla = new xmldb_table('local_aulasegura_curso');
        $campo = new xmldb_field('cuentas', XMLDB_TYPE_CHAR, '255', null, null, null, null, 'audiencia');
        if (!$dbman->field_exists($tabla, $campo)) {
            $dbman->add_field($tabla, $campo);
        }
        upgrade_plugin_savepoint(true, 2026121800, 'local', 'aulasegura');
    }

    if ($oldversion < 2026121900) {
        // Los cursos importados dejaban vacía la sección General: se copia en ella la introducción del curso.
        // Sólo los creados por el importador o el asistente (idnumber aulasegura:...), no los hechos a mano en Moodle.
        $ids = $DB->get_fieldset_sql("SELECT DISTINCT c.id
                                        FROM {course} c
                                        JOIN {local_aulasegura_curso} a ON a.courseid = c.id
                                       WHERE " . $DB->sql_like('c.idnumber', ':marca'), ['marca' => 'aulasegura:%']);
        foreach ($ids as $courseid) {
            \local_aulasegura\importador\constructor::introduccion_en_general((int) $courseid);
        }
        // La portada no tiene calificaciones: su «Total del curso» salía como «Error» en el perfil.
        $DB->set_field('course', 'showgrades', 0, ['id' => SITEID]);
        rebuild_course_cache(SITEID, true);
        upgrade_plugin_savepoint(true, 2026121900, 'local', 'aulasegura');
    }

    if ($oldversion < 2026123001) {
        // Las cuentas locales sin segundo factor se suspenden al acabar el plazo: las que ya lo tenían vencido
        // empiezan uno nuevo en su siguiente acceso, para que vean el aviso antes.
        $DB->delete_records_select('tool_mfa', "factor = 'grace'");
        upgrade_plugin_savepoint(true, 2026123001, 'local', 'aulasegura');
    }

    return true;
}
