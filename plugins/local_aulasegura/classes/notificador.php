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
 * Notificación de finalización por correo.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_aulasegura;

/**
 * Notificación de finalización por correo.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class notificador {
    /** @var string Tabla de notificaciones. */
    const TABLA = 'local_aulasegura_notif';
    /** @var int Segundos de espera entre notificaciones del mismo certificado. */
    const ESPERA = 600;

    /**
     * Destinatarios que puede elegir el usuario.
     *
     * @param \stdClass $cert
     * @param \stdClass $cfg
     * @param \stdClass $usuario
     * @return array
     */
    public static function opciones(\stdClass $cert, \stdClass $cfg, \stdClass $usuario): array {
        global $CFG;
        require_once($CFG->dirroot . '/user/profile/lib.php');
        $opciones = [];
        foreach (curso::destinatarios($cfg->destinatarios) as $d) {
            $opciones[$d['email']] = $d['nombre'] . ' <' . $d['email'] . '>';
        }
        if (!empty($cfg->notificarresponsable)) {
            profile_load_custom_fields($usuario);
            $responsable = trim((string) ($usuario->profile['responsable_email'] ?? ''));
            if ($responsable !== '' && validate_email($responsable)) {
                $responsable = \core_text::strtolower($responsable);
                $opciones[$responsable] = get_string('miresponsable', 'local_aulasegura') . ' <' . $responsable . '>';
            }
        }
        return $opciones;
    }

    /**
     * Notificaciones enviadas de un certificado.
     *
     * @param int $certid
     * @return array
     */
    public static function enviadas(int $certid): array {
        global $DB;
        return $DB->get_records(self::TABLA, ['certid' => $certid], 'timecreated DESC');
    }

    /**
     * Envía la notificación y la registra.
     *
     * @param \stdClass $cert
     * @param array $emails
     * @param string $comentario
     * @return int
     */
    public static function enviar(\stdClass $cert, array $emails, string $comentario): int {
        global $DB, $USER, $CFG;
        $cfg = curso::por_curso($cert->courseid);
        $usuario = \core_user::get_user($cert->userid, '*', MUST_EXIST);
        $validos = self::opciones($cert, $cfg, $usuario);
        $emails = array_values(array_intersect(array_map('core_text::strtolower', $emails), array_keys($validos)));
        if (!$emails) {
            throw new \moodle_exception('sindestinatarios', 'local_aulasegura');
        }
        if ($DB->record_exists_select(self::TABLA, 'certid = ? AND timecreated > ?', [$cert->id, time() - self::ESPERA])) {
            throw new \moodle_exception('notificacionreciente', 'local_aulasegura', '', self::ESPERA / MINSECS);
        }
        $dir = make_unique_writable_directory(make_temp_directory('local_aulasegura'));
        $ruta = $dir . '/' . certificado::nombre_fichero($cert);
        file_put_contents($ruta, certificado::pdf($cert));

        $datos = (object) [
            'nombre' => $cert->nombre,
            'email' => $cert->email,
            'departamento' => $cert->departamento ?: '-',
            'curso' => $cert->cursotitulo,
            'version' => $cert->cursoversion,
            'fecha' => marca::fecha((int) $cert->fechaemision),
            'nota' => $cert->nota,
            'codigo' => $cert->codigo,
            'url' => certificado::url_verificacion($cert->codigo)->out(false),
            'comentario' => trim($comentario) !== '' ? trim($comentario) : '-',
            'organizacion' => marca::organizacion(),
        ];
        $asunto = get_string('notif_asunto', 'local_aulasegura', $datos);
        $texto = get_string('notif_cuerpo', 'local_aulasegura', $datos);
        $html = text_to_html(s($texto), false, false, true);

        $enviados = 0;
        try {
            foreach ($emails as $email) {
                $destino = clone \core_user::get_noreply_user();
                $destino->email = $email;
                $destino->firstname = preg_match('/^(.+?)\s*<[^>]+>$/', $validos[$email], $m) && $m[1] !== $email
                    && $m[1] !== get_string('miresponsable', 'local_aulasegura') ? $m[1] : $email;
                $destino->lastname = '';
                $destino->mailformat = 1;
                $destino->emailstop = 0;
                if (
                    email_to_user(
                        $destino,
                        $usuario,
                        $asunto,
                        $texto,
                        $html,
                        $ruta,
                        certificado::nombre_fichero($cert),
                        false,
                        $usuario->email,
                        fullname($usuario)
                    )
                ) {
                    $enviados++;
                }
            }
            email_to_user(
                $usuario,
                \core_user::get_noreply_user(),
                get_string('notif_copia', 'local_aulasegura', $datos),
                $texto,
                $html,
                $ruta,
                certificado::nombre_fichero($cert)
            );
        } finally {
            @unlink($ruta);
            @rmdir($dir);
        }

        $registro = (object) [
            'certid' => $cert->id,
            'userid' => $USER->id,
            'destinatarios' => implode(', ', $emails),
            'comentario' => trim($comentario),
            'ip' => getremoteaddr(),
            'timecreated' => time(),
        ];
        $registro->id = $DB->insert_record(self::TABLA, $registro);
        event\finalizacion_notificada::create([
            'objectid' => $registro->id,
            'context' => \context_course::instance($cert->courseid),
            'relateduserid' => $cert->userid,
            'other' => ['codigo' => $cert->codigo, 'curso' => $cert->cursocodigo, 'destinatarios' => array_values($emails)],
        ])->trigger();
        return $enviados;
    }
}
