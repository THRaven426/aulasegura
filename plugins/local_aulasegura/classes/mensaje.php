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
 * Envío de avisos (notificación y correo) a una persona.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_aulasegura;

/**
 * Envía los avisos de Aula Segura sin que un fallo del correo interrumpa lo que hace la persona.
 *
 * Moodle guarda los mensajes que se envían dentro de una transacción y los manda al confirmarla. Si el correo falla
 * en ese momento (sin SMTP, servidor caído…), lanza «Message was not sent» fuera de nuestro control, por ejemplo al
 * enviar la evaluación final, que emite el certificado dentro de la transacción del intento. Por eso, dentro de una
 * transacción el aviso se deja a una tarea ad hoc, que además se descarta si la transacción se deshace.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mensaje {
    /** @var array Campos de texto del mensaje que se guardan en la tarea. */
    const CAMPOS = ['name', 'subject', 'fullmessage', 'fullmessageformat', 'fullmessagehtml', 'smallmessage',
        'notification', 'contexturl', 'contexturlname', 'courseid'];

    /**
     * Envía un aviso de local_aulasegura desde la cuenta noreply.
     *
     * @param \core\message\message $mensaje Con component local_aulasegura y userto.
     * @return bool Si se ha enviado o dejado en cola.
     */
    public static function enviar(\core\message\message $mensaje): bool {
        global $DB;
        if ($DB->is_transaction_started()) {
            $datos = ['userid' => (int) $mensaje->userto->id];
            foreach (self::CAMPOS as $campo) {
                $datos[$campo] = $mensaje->$campo ?? null;
            }
            $tarea = new task\enviar_mensaje();
            $tarea->set_custom_data($datos);
            \core\task\manager::queue_adhoc_task($tarea);
            return true;
        }
        return self::enviar_ahora($mensaje);
    }

    /**
     * Envía el aviso en el momento; un fallo queda en el registro del servidor.
     *
     * @param \core\message\message $mensaje
     * @return bool
     */
    protected static function enviar_ahora(\core\message\message $mensaje): bool {
        try {
            return (bool) message_send($mensaje);
        } catch (\Throwable $e) {
            // phpcs:ignore moodle.PHP.ForbiddenFunctions.FoundWithAlternative -- Debe quedar en el registro del servidor.
            error_log('local_aulasegura: no se pudo enviar el aviso «' . $mensaje->name . '» al usuario '
                . (int) $mensaje->userto->id . ': ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Rehace y envía un aviso guardado por {@see enviar()} en una tarea.
     *
     * @param \stdClass $datos
     * @return bool
     */
    public static function enviar_guardado(\stdClass $datos): bool {
        $usuario = \core_user::get_user((int) ($datos->userid ?? 0));
        if (!$usuario || !empty($usuario->deleted) || !empty($usuario->suspended)) {
            return false;
        }
        $mensaje = new \core\message\message();
        $mensaje->component = 'local_aulasegura';
        $mensaje->userfrom = \core_user::get_noreply_user();
        $mensaje->userto = $usuario;
        $mensaje->fullmessageformat = FORMAT_PLAIN;
        $mensaje->fullmessagehtml = '';
        $mensaje->smallmessage = (string) ($datos->subject ?? '');
        foreach (self::CAMPOS as $campo) {
            if (isset($datos->$campo)) {
                $mensaje->$campo = $datos->$campo;
            }
        }
        if (!in_array($mensaje->name, ['certificado', 'caducidad', 'recordatorio', 'servidor'], true)) {
            return false;
        }
        // Ya fuera de la petición de la persona: se envía aquí aunque la tarea corra dentro de una transacción.
        return self::enviar_ahora($mensaje);
    }
}
