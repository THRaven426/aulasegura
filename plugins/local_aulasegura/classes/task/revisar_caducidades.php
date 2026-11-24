<?php

namespace local_aulasegura\task;

defined('MOODLE_INTERNAL') || die();

class revisar_caducidades extends \core\task\scheduled_task {

    public function get_name() {
        return get_string('tarea_caducidades', 'local_aulasegura');
    }

    public function execute() {
        $n = \local_aulasegura\certificado::caducar_vencidos();
        mtrace('Aula Segura: certificados caducados ' . $n);
        mtrace('Aula Segura: certificados pendientes emitidos ' . \local_aulasegura\progreso::pendientes_de_emitir());
    }
}
