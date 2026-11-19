<?php

namespace local_aulasegura;

defined('MOODLE_INTERNAL') || die();

class navegacion {

    public static function principal(\core\hook\navigation\primary_extend $hook): void {
        if (!isloggedin() || isguestuser()) {
            return;
        }
        $vista = $hook->get_primaryview();
        $vista->add(get_string('miformacion', 'local_aulasegura'), new \moodle_url('/local/aulasegura/index.php'),
            \navigation_node::TYPE_CUSTOM, null, 'aulasegura_miformacion');
        if (has_capability('local/aulasegura:ver', \context_system::instance())) {
            $vista->add(get_string('panel', 'local_aulasegura'), new \moodle_url('/local/aulasegura/admin/index.php'),
                \navigation_node::TYPE_CUSTOM, null, 'aulasegura_panel');
        }
    }
}
