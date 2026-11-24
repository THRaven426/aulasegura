<?php

namespace local_aulasegura\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

defined('MOODLE_INTERNAL') || die();

class provider implements
        \core_privacy\local\metadata\provider,
        \core_privacy\local\request\plugin\provider,
        \core_privacy\local\request\core_userlist_provider,
        \core_privacy\local\request\user_preference_provider {

    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('local_aulasegura_cert', [
            'userid' => 'privacy:metadata:cert:userid',
            'nombre' => 'privacy:metadata:cert:nombre',
            'email' => 'privacy:metadata:cert:email',
            'departamento' => 'privacy:metadata:cert:departamento',
            'puesto' => 'privacy:metadata:cert:puesto',
            'nota' => 'privacy:metadata:cert:nota',
            'fechaemision' => 'privacy:metadata:cert:fechaemision',
        ], 'privacy:metadata:cert');
        $collection->add_database_table('local_aulasegura_notif', [
            'userid' => 'privacy:metadata:notif:userid',
            'destinatarios' => 'privacy:metadata:notif:destinatarios',
            'comentario' => 'privacy:metadata:notif:comentario',
            'ip' => 'privacy:metadata:notif:ip',
            'timecreated' => 'privacy:metadata:notif:timecreated',
        ], 'privacy:metadata:notif');
        $collection->add_external_location_link('email', ['destinatarios' => 'privacy:metadata:notif:destinatarios'],
            'privacy:metadata:email');
        $collection->add_user_preference('local_aulasegura_reinicio', 'privacy:metadata:preferencia');
        $collection->add_user_preference('local_aulasegura_reiniciocert', 'privacy:metadata:preferenciacert');
        return $collection;
    }

    public static function get_contexts_for_userid(int $userid): contextlist {
        $lista = new contextlist();
        $lista->add_system_context();
        return $lista;
    }

    public static function get_users_in_context(userlist $userlist) {
        if ($userlist->get_context()->contextlevel !== CONTEXT_SYSTEM) {
            return;
        }
        $userlist->add_from_sql('userid', 'SELECT userid FROM {local_aulasegura_cert}', []);
        $userlist->add_from_sql('userid', 'SELECT userid FROM {local_aulasegura_notif}', []);
    }

    public static function export_user_preferences(int $userid) {
        foreach (get_user_preferences(null, null, $userid) as $nombre => $valor) {
            if (str_starts_with($nombre, 'local_aulasegura_reinicio_')) {
                writer::export_user_preference('local_aulasegura', $nombre, transform::datetime((int) $valor),
                    get_string('privacy:metadata:preferencia', 'local_aulasegura'));
            } else if (str_starts_with($nombre, 'local_aulasegura_reiniciocert_')) {
                writer::export_user_preference('local_aulasegura', $nombre, (int) $valor,
                    get_string('privacy:metadata:preferenciacert', 'local_aulasegura'));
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
            $certs = array_values($DB->get_records('local_aulasegura_cert', ['userid' => $userid]));
            $notifs = array_values($DB->get_records('local_aulasegura_notif', ['userid' => $userid]));
            writer::with_context($contexto)->export_data([get_string('pluginname', 'local_aulasegura')],
                (object) ['certificados' => $certs, 'notificaciones' => $notifs]);
        }
    }

    public static function delete_data_for_all_users_in_context(\context $context) {
    }

    public static function delete_data_for_user(approved_contextlist $contextlist) {
    }

    public static function delete_data_for_users(approved_userlist $userlist) {
    }
}
