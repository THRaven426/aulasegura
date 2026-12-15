<?php

namespace local_aulasegura\event;

defined('MOODLE_INTERNAL') || die();

class curso_configurado extends \core\event\base {

    protected function init() {
        $this->data['crud'] = 'u';
        $this->data['edulevel'] = self::LEVEL_OTHER;
        $this->data['objecttable'] = 'local_aulasegura_curso';
    }

    public static function get_name() {
        return get_string('evento_curso_configurado', 'local_aulasegura');
    }

    public function get_description() {
        $otros = is_array($this->other) ? json_encode($this->other, JSON_UNESCAPED_UNICODE) : '';
        return "Usuario {$this->userid} · afectado {$this->relateduserid} · objeto {$this->objectid} · {$otros}";
    }

    public function get_url() {
        return new \moodle_url('/local/aulasegura/admin/cursos.php');
    }
}
