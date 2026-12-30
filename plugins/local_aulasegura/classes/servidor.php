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
 * Avisos sobre el servidor a los administradores del sitio.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_aulasegura;

/**
 * Avisos sobre el servidor a los administradores del sitio.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class servidor {
    /**
     * Avisa a cada administrador activo de que ha cambiado la IP del servidor.
     *
     * @param string $anterior IPv4 que tenía.
     * @param string $actual IPv4 que tiene ahora.
     * @param string $nombre Dirección del sitio: nombre DNS o IPv4.
     * @return array enviados, fallidos
     */
    public static function avisar_cambio_ip(string $anterior, string $actual, string $nombre): array {
        foreach ([$anterior, $actual] as $ip) {
            if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                throw new \invalid_parameter_exception('IP no válida');
            }
        }
        if (!preg_match('/^[A-Za-z0-9.-]{1,253}$/D', $nombre)) {
            throw new \invalid_parameter_exception('Nombre no válido');
        }
        $resultado = ['enviados' => 0, 'fallidos' => 0];
        $datos = (object) ['anterior' => $anterior, 'actual' => $actual, 'nombre' => $nombre];
        $cuerpo = filter_var($nombre, FILTER_VALIDATE_IP) ? 'msg_ip_cuerpo_ip' : 'msg_ip_cuerpo_dns';
        foreach (get_admins() as $admin) {
            if (!empty($admin->suspended) || !empty($admin->deleted)) {
                continue;
            }
            $enviado = i18n::en_idioma((string) $admin->lang, fn() => self::enviar($admin, $cuerpo, $datos));
            $resultado[$enviado ? 'enviados' : 'fallidos']++;
        }
        return $resultado;
    }

    /**
     * Envía el aviso a un administrador en el idioma activo.
     *
     * @param \stdClass $admin
     * @param string $cuerpo Cadena de idioma del cuerpo.
     * @param \stdClass $datos
     * @return bool
     */
    protected static function enviar(\stdClass $admin, string $cuerpo, \stdClass $datos): bool {
        $mensaje = new \core\message\message();
        $mensaje->component = 'local_aulasegura';
        $mensaje->name = 'servidor';
        $mensaje->userfrom = \core_user::get_noreply_user();
        $mensaje->userto = $admin;
        $mensaje->subject = get_string('msg_ip_asunto', 'local_aulasegura', $datos);
        $mensaje->fullmessage = get_string($cuerpo, 'local_aulasegura', $datos);
        $mensaje->fullmessageformat = FORMAT_PLAIN;
        $mensaje->fullmessagehtml = text_to_html(s($mensaje->fullmessage), false, false, true);
        $mensaje->smallmessage = $mensaje->subject;
        $mensaje->notification = 1;
        return mensaje::enviar($mensaje);
    }
}
