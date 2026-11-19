<?php

namespace local_aulasegura\task;

defined('MOODLE_INTERNAL') || die();

class sincronizar_audiencias extends \core\task\scheduled_task {

    public function get_name() {
        return get_string('tarea_audiencias', 'local_aulasegura');
    }

    public function execute() {
        $r = \local_aulasegura\audiencia::sincronizar_todo();
        mtrace('Aula Segura: altas ' . $r['altas'] . ', bajas ' . $r['bajas']);
    }
}
