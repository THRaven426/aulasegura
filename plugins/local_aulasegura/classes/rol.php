<?php

namespace local_aulasegura;

defined('MOODLE_INTERNAL') || die();

class rol {

    const GESTOR = 'gestorformacion';

    const CAPACIDADES_GESTOR = [
        'local/aulasegura:ver',
        'local/aulasegura:gestionar',
        'local/aulasegura:importar',
        'moodle/category:viewcourselist',
        'moodle/course:view',
        'moodle/course:viewhiddencourses',
        'moodle/course:ignoreavailabilityrestrictions',
        'mod/quiz:view',
        'mod/quiz:preview',
        'moodle/question:useall',
    ];

    public static function configurar_gestor(string $nombre = '', string $descripcion = ''): int {
        global $DB;
        $sistema = \context_system::instance();
        $rol = $DB->get_record('role', ['shortname' => self::GESTOR]);
        if (!$rol) {
            $rolid = create_role($nombre, self::GESTOR, $descripcion, '');
        } else {
            $rolid = (int) $rol->id;
            $cambios = (object) ['id' => $rolid, 'archetype' => ''];
            if ($nombre !== '') {
                $cambios->name = $nombre;
                $cambios->description = $descripcion;
            }
            $DB->update_record('role', $cambios);
        }
        set_role_contextlevels($rolid, [CONTEXT_SYSTEM]);
        foreach (['role_allow_assign', 'role_allow_override', 'role_allow_switch', 'role_allow_view'] as $tabla) {
            $DB->delete_records($tabla, ['roleid' => $rolid]);
        }
        $DB->delete_records('role_capabilities', ['roleid' => $rolid]);
        foreach (self::CAPACIDADES_GESTOR as $cap) {
            if (get_capability_info($cap)) {
                assign_capability($cap, CAP_ALLOW, $rolid, $sistema->id, true);
            }
        }
        $sistema->mark_dirty();
        return $rolid;
    }
}
