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

namespace local_aulasegura\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

defined('MOODLE_INTERNAL') || die();

class provider implements \core_privacy\local\metadata\provider, \core_privacy\local\request\core_userlist_provider, \core_privacy\local\request\plugin\provider, \core_privacy\local\request\user_preference_provider {
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('local_aulasegura_cert', [
            'codigo' => 'privacy:metadata:cert:codigo',
            'userid' => 'privacy:metadata:cert:userid',
            'cursotitulo' => 'privacy:metadata:cert:cursotitulo',
            'nombre' => 'privacy:metadata:cert:nombre',
            'email' => 'privacy:metadata:cert:email',
            'departamento' => 'privacy:metadata:cert:departamento',
            'puesto' => 'privacy:metadata:cert:puesto',
            'nota' => 'privacy:metadata:cert:nota',
            'fechaemision' => 'privacy:metadata:cert:fechaemision',
            'motivo' => 'privacy:metadata:cert:motivo',
            'revocadopor' => 'privacy:metadata:cert:revocadopor',
        ], 'privacy:metadata:cert');
        $collection->add_database_table('local_aulasegura_notif', [
            'certid' => 'privacy:metadata:notif:certid',
            'userid' => 'privacy:metadata:notif:userid',
            'destinatarios' => 'privacy:metadata:notif:destinatarios',
            'comentario' => 'privacy:metadata:notif:comentario',
            'ip' => 'privacy:metadata:notif:ip',
            'timecreated' => 'privacy:metadata:notif:timecreated',
        ], 'privacy:metadata:notif');
        $collection->add_external_location_link(
            'email',
            ['destinatarios' => 'privacy:metadata:notif:destinatarios'],
            'privacy:metadata:email'
        );
        $collection->add_external_location_link('syslog', [
            'usuario' => 'privacy:metadata:syslog:usuario',
            'afectado' => 'privacy:metadata:syslog:afectado',
            'ip' => 'privacy:metadata:syslog:ip',
            'evento' => 'privacy:metadata:syslog:evento',
            'fecha' => 'privacy:metadata:syslog:fecha',
        ], 'privacy:metadata:syslog');
        $collection->add_user_preference('local_aulasegura_reinicio', 'privacy:metadata:preferencia');
        $collection->add_user_preference('local_aulasegura_reiniciocert', 'privacy:metadata:preferenciacert');
        return $collection;
    }

    protected static function tiene_datos(int $userid): bool {
        global $DB;
        return $DB->record_exists_select('local_aulasegura_cert', 'userid = ? OR revocadopor = ?', [$userid, $userid])
            || $DB->record_exists('local_aulasegura_notif', ['userid' => $userid]);
    }

    public static function get_contexts_for_userid(int $userid): contextlist {
        $lista = new contextlist();
        if (self::tiene_datos($userid)) {
            $lista->add_system_context();
        }
        return $lista;
    }

    public static function get_users_in_context(userlist $userlist) {
        if ($userlist->get_context()->contextlevel !== CONTEXT_SYSTEM) {
            return;
        }
        $userlist->add_from_sql('userid', 'SELECT userid FROM {local_aulasegura_cert}', []);
        $userlist->add_from_sql('revocadopor', 'SELECT revocadopor FROM {local_aulasegura_cert} WHERE revocadopor > 0', []);
        $userlist->add_from_sql('userid', 'SELECT userid FROM {local_aulasegura_notif}', []);
    }

    public static function export_user_preferences(int $userid) {
        foreach (get_user_preferences(null, null, $userid) as $nombre => $valor) {
            if (str_starts_with($nombre, 'local_aulasegura_reinicio_')) {
                writer::export_user_preference(
                    'local_aulasegura',
                    $nombre,
                    transform::datetime((int) $valor),
                    get_string('privacy:metadata:preferencia', 'local_aulasegura')
                );
            } else if (str_starts_with($nombre, 'local_aulasegura_reiniciocert_')) {
                writer::export_user_preference(
                    'local_aulasegura',
                    $nombre,
                    (int) $valor,
                    get_string('privacy:metadata:preferenciacert', 'local_aulasegura')
                );
            }
        }
    }

    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;
        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $contexto) {
            if ($contexto->contextlevel !== CONTEXT_SYSTEM) {
                continue;
            }
            $certs = array_values($DB->get_records(
                'local_aulasegura_cert',
                ['userid' => $userid],
                'id',
                'id, codigo, cursocodigo, cursotitulo, cursoversion, duracion, nota, nombre, email, departamento, puesto,
                 fechaemision, fechacaducidad, estado, motivo, fecharevocacion'
            ));
            $revocados = array_values($DB->get_records(
                'local_aulasegura_cert',
                ['revocadopor' => $userid],
                'id',
                'id, codigo, cursocodigo, fecharevocacion, motivo'
            ));
            $notifs = array_values($DB->get_records(
                'local_aulasegura_notif',
                ['userid' => $userid],
                'id',
                'id, certid, destinatarios, comentario, ip, timecreated'
            ));
            writer::with_context($contexto)->export_data([get_string('pluginname', 'local_aulasegura')], (object) [
                'certificados' => self::fechas($certs),
                'revocados' => self::fechas($revocados),
                'notificaciones' => self::fechas($notifs),
            ]);
        }
    }

    protected static function fechas(array $registros): array {
        foreach ($registros as $registro) {
            foreach (['fechaemision', 'fechacaducidad', 'fecharevocacion', 'timecreated'] as $campo) {
                if (isset($registro->$campo)) {
                    $registro->$campo = (int) $registro->$campo > 0 ? transform::datetime((int) $registro->$campo) : '';
                }
            }
        }
        return $registros;
    }

    protected static function anonimizar(array $userids): void {
        global $DB;
        if (!$userids) {
            return;
        }
        [$sql, $params] = $DB->get_in_or_equal($userids);
        $DB->execute("UPDATE {local_aulasegura_notif} SET ip = '', comentario = '' WHERE userid $sql", $params);
    }

    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;
        if ($context->contextlevel !== CONTEXT_SYSTEM) {
            return;
        }
        $DB->execute("UPDATE {local_aulasegura_notif} SET ip = '', comentario = ''");
    }

    public static function delete_data_for_user(approved_contextlist $contextlist) {
        foreach ($contextlist->get_contexts() as $contexto) {
            if ($contexto->contextlevel === CONTEXT_SYSTEM) {
                self::anonimizar([(int) $contextlist->get_user()->id]);
            }
        }
    }

    public static function delete_data_for_users(approved_userlist $userlist) {
        if ($userlist->get_context()->contextlevel === CONTEXT_SYSTEM) {
            self::anonimizar(array_map('intval', $userlist->get_userids()));
        }
    }
}
