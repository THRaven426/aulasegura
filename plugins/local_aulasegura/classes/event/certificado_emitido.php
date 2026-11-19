<?php

namespace local_aulasegura\event;

defined('MOODLE_INTERNAL') || die();

class certificado_emitido extends \core\event\base {

    protected function init() {
        $this->data['crud'] = 'c';
        $this->data['edulevel'] = self::LEVEL_TEACHING;
        $this->data['objecttable'] = 'local_aulasegura_cert';
    }

    public static function get_name() {
        return get_string('evento_certificado_emitido', 'local_aulasegura');
    }

    public function get_description() {
        $otros = is_array($this->other) ? json_encode($this->other, JSON_UNESCAPED_UNICODE) : '';
        return "Usuario {$this->userid} · afectado {$this->relateduserid} · objeto {$this->objectid} · {$otros}";
    }

    public function get_url() {
        return new \moodle_url('/local/aulasegura/admin/index.php');
    }
}
