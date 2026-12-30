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
 * Evento de cuenta suspendida por no registrar el segundo factor a tiempo.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_aulasegura\event;

/**
 * Evento de cuenta suspendida por no registrar el segundo factor a tiempo.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class cuenta_suspendida_mfa extends \core\event\base {
    /**
     * Inicializa los datos del evento.
     */
    protected function init() {
        $this->data['crud'] = 'u';
        $this->data['edulevel'] = self::LEVEL_OTHER;
    }

    /**
     * Nombre localizado.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('evento_cuenta_suspendida_mfa', 'local_aulasegura');
    }

    /**
     * Descripción no localizada para los registros.
     *
     * @return string
     */
    public function get_description() {
        $otros = is_array($this->other) ? json_encode($this->other, JSON_UNESCAPED_UNICODE) : '';
        return "Usuario {$this->userid} · afectado {$this->relateduserid} · {$otros}";
    }

    /**
     * URL relacionada con el evento.
     *
     * @return \moodle_url
     */
    public function get_url() {
        return new \moodle_url('/local/aulasegura/admin/usuario.php', ['id' => $this->relateduserid]);
    }

    /**
     * Valida los datos del evento.
     */
    protected function validate_data() {
        parent::validate_data();
        if (!isset($this->relateduserid)) {
            throw new \coding_exception('Falta relateduserid.');
        }
        if (!isset($this->other['motivo'])) {
            throw new \coding_exception('Falta other[motivo].');
        }
    }
}
