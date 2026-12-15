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

namespace local_aulasegura;

defined('MOODLE_INTERNAL') || die();

class certificado {
    const TABLA = 'local_aulasegura_cert';
    const VALIDO = 'valido';
    const CADUCADO = 'caducado';
    const REVOCADO = 'revocado';
    const SUSTITUIDO = 'sustituido';

    public static function generar_codigo(): string {
        global $DB;
        $alfabeto = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        do {
            $bytes = random_bytes(12);
            $cadena = '';
            for ($i = 0; $i < 12; $i++) {
                $cadena .= $alfabeto[ord($bytes[$i]) % 32];
            }
            $codigo = 'AS-' . substr($cadena, 0, 4) . '-' . substr($cadena, 4, 4) . '-' . substr($cadena, 8, 4);
        } while ($DB->record_exists(self::TABLA, ['codigo' => $codigo]));
        return $codigo;
    }

    const FIRMA_VERSION = 2;
    const FICHERO_CLAVE = '/etc/aulasegura/sello.key';

    const DIRECTORIO_CLAVE = '/etc/aulasegura/';

    public static function fichero_clave(): string {
        global $CFG;
        $ruta = (string) ($CFG->config_php_settings['local_aulasegura_sello'] ?? '');
        if ($ruta === '') {
            return self::FICHERO_CLAVE;
        }
        $real = realpath($ruta);
        if ($real !== false) {
            $ruta = $real;
        }
        if (!str_starts_with($ruta, self::DIRECTORIO_CLAVE) || preg_match('#/\.\.?(/|$)#', $ruta)) {
            error_log('local_aulasegura: $CFG->local_aulasegura_sello debe estar en ' . self::DIRECTORIO_CLAVE . ': ' . $ruta);
            return '';
        }
        return $ruta;
    }

    public static function secreto(): string {
        static $secreto = null;
        if ($secreto === null) {
            $ruta = self::fichero_clave();
            $leido = $ruta !== '' && is_readable($ruta) ? trim((string) file_get_contents($ruta)) : '';
            if (!preg_match('/^[0-9a-f]{64,}$/', $leido)) {
                error_log('local_aulasegura: falta la clave de sellado de certificados o no es válida: ' . $ruta);
                throw new \moodle_exception('sinclavesello', 'local_aulasegura');
            }
            $secreto = $leido;
        }
        return $secreto;
    }

    public static function firma(\stdClass $c): string {
        $campos = [
            'codigo' => (string) $c->codigo,
            'userid' => (int) $c->userid,
            'courseid' => (int) $c->courseid,
            'cursocodigo' => (string) $c->cursocodigo,
            'cursoversion' => (int) $c->cursoversion,
            'cursotitulo' => (string) $c->cursotitulo,
            'nombre' => (string) $c->nombre,
            'email' => (string) $c->email,
            'departamento' => (string) ($c->departamento ?? ''),
            'puesto' => (string) ($c->puesto ?? ''),
            'duracion' => (int) $c->duracion,
            'nota' => (int) $c->nota,
            'fechaemision' => (int) $c->fechaemision,
            'fechacaducidad' => (int) $c->fechacaducidad,
            'estado' => (string) $c->estado,
            'motivo' => (string) ($c->motivo ?? ''),
            'revocadopor' => (int) ($c->revocadopor ?? 0),
            'fecharevocacion' => (int) ($c->fecharevocacion ?? 0),
        ];
        return hash_hmac(
            'sha256',
            'aulasegura-v' . self::FIRMA_VERSION . "\n" . json_encode($campos, JSON_UNESCAPED_UNICODE),
            self::secreto()
        );
    }

    public static function integro(\stdClass $c): bool {
        if ((int) ($c->firmaversion ?? 1) !== self::FIRMA_VERSION) {
            return false;
        }
        return hash_equals(self::firma($c), (string) $c->firma);
    }

    public static function firma_legada(\stdClass $c, string $secreto): string {
        $campos = [$c->codigo, $c->userid, $c->cursocodigo, $c->cursoversion, $c->cursotitulo, $c->nombre,
            $c->email, $c->duracion, $c->nota, $c->fechaemision, $c->fechacaducidad];
        return hash_hmac('sha256', implode('|', $campos), $secreto);
    }

    protected static function actualizar_sellado(\stdClass $c): void {
        global $DB;
        $c->firma = self::firma($c);
        $c->firmaversion = self::FIRMA_VERSION;
        $DB->update_record(self::TABLA, $c);
    }

    public static function por_id(int $id): ?\stdClass {
        global $DB;
        return $DB->get_record(self::TABLA, ['id' => $id]) ?: null;
    }

    public static function por_codigo(string $codigo): ?\stdClass {
        global $DB;
        $codigo = \core_text::strtoupper(trim($codigo));
        if (!preg_match('/^AS-[A-Z0-9]{4}-[A-Z0-9]{4}-[A-Z0-9]{4}$/', $codigo)) {
            return null;
        }
        return $DB->get_record(self::TABLA, ['codigo' => $codigo]) ?: null;
    }

    public static function ultimo(int $userid, string $cursocodigo): ?\stdClass {
        global $DB;
        $r = $DB->get_records(
            self::TABLA,
            ['userid' => $userid, 'cursocodigo' => $cursocodigo],
            'fechaemision DESC, id DESC',
            '*',
            0,
            1
        );
        return $r ? reset($r) : null;
    }

    public static function vigente(int $userid, string $cursocodigo): ?\stdClass {
        global $DB;
        $r = $DB->get_records(
            self::TABLA,
            ['userid' => $userid, 'cursocodigo' => $cursocodigo, 'estado' => self::VALIDO],
            'fechaemision DESC, id DESC',
            '*',
            0,
            1
        );
        return $r ? reset($r) : null;
    }

    public static function del_usuario(int $userid): array {
        global $DB;
        return $DB->get_records(self::TABLA, ['userid' => $userid], 'fechaemision DESC, id DESC');
    }

    public static function nota(int $userid, int $courseid): ?float {
        global $DB, $CFG;
        require_once($CFG->dirroot . '/mod/quiz/lib.php');
        $cuestionarios = $DB->get_records('quiz', ['course' => $courseid]);
        $notas = [];
        foreach ($cuestionarios as $q) {
            if ((float) $q->grade <= 0) {
                continue;
            }
            $mejor = quiz_get_best_grade($q, $userid);
            if ($mejor === null) {
                return null;
            }
            $notas[] = ((float) $mejor / (float) $q->grade) * 100;
        }
        return $notas ? array_sum($notas) / count($notas) : null;
    }

    public static function emitir(int $userid, int $courseid): ?\stdClass {
        $cfg = curso::por_curso($courseid);
        if (!$cfg || empty($cfg->activo)) {
            return null;
        }
        $cerrojo = \core\lock\lock_config::get_lock_factory('local_aulasegura')
            ->get_lock('emitir_' . $userid . '_' . $cfg->codigo, 60);
        if (!$cerrojo) {
            throw new \moodle_exception('locktimeout');
        }
        try {
            return self::emitir_sin_cerrojo($userid, $courseid, $cfg);
        } finally {
            $cerrojo->release();
        }
    }

    protected static function emitir_sin_cerrojo(int $userid, int $courseid, \stdClass $cfg): ?\stdClass {
        global $DB, $CFG;
        require_once($CFG->dirroot . '/user/profile/lib.php');
        $ultimo = self::ultimo($userid, $cfg->codigo);
        if ($ultimo && progreso::emitido_tras_reinicio($ultimo, $userid, $cfg->codigo)) {
            return $ultimo->estado === self::VALIDO ? $ultimo : null;
        }
        [$hechas, $total] = progreso::actividades_completas($userid, $courseid);
        $nota = self::nota($userid, $courseid);
        if ($total === 0 || $hechas < $total || $nota === null || $nota + 0.0001 < (float) $cfg->notaminima) {
            return null;
        }
        $usuario = \core_user::get_user($userid, '*', MUST_EXIST);
        profile_load_custom_fields($usuario);
        $course = get_course($courseid);
        $ahora = time();
        $c = (object) [
            'codigo' => self::generar_codigo(),
            'userid' => $userid,
            'courseid' => $courseid,
            'cursocodigo' => $cfg->codigo,
            'cursotitulo' => \core_text::substr(i18n::en_idioma((string) $usuario->lang, fn() => format_string(
                $course->fullname,
                true,
                ['escape' => false, 'context' => \context_course::instance($courseid)]
            )), 0, 255),
            'cursoversion' => (int) $cfg->version,
            'duracion' => (int) $cfg->duracion,
            'nota' => min(100, (int) round($nota)),
            'nombre' => \core_text::substr(fullname($usuario), 0, 255),
            'email' => \core_text::substr((string) $usuario->email, 0, 100),
            'departamento' => \core_text::substr((string) $usuario->department, 0, 255),
            'puesto' => \core_text::substr((string) ($usuario->profile['puesto'] ?? ''), 0, 255),
            'fechaemision' => $ahora,
            'fechacaducidad' => (int) $cfg->validez > 0 ? strtotime('+' . (int) $cfg->validez . ' months', $ahora) : 0,
            'estado' => self::VALIDO,
            'motivo' => null,
            'revocadopor' => 0,
            'fecharevocacion' => 0,
            'avisocaducidad' => 0,
            'timemodified' => $ahora,
        ];
        $c->firma = self::firma($c);
        $c->firmaversion = self::FIRMA_VERSION;
        $transaccion = $DB->start_delegated_transaction();
        $anteriores = $DB->get_records(self::TABLA, ['userid' => $userid, 'cursocodigo' => $cfg->codigo, 'estado' => self::VALIDO]);
        foreach ($anteriores as $anterior) {
            $anterior->estado = self::SUSTITUIDO;
            $anterior->timemodified = $ahora;
            self::actualizar_sellado($anterior);
        }
        $c->id = $DB->insert_record(self::TABLA, $c);
        $transaccion->allow_commit();
        event\certificado_emitido::create([
            'objectid' => $c->id,
            'context' => \context_course::instance($courseid),
            'relateduserid' => $userid,
            'other' => ['codigo' => $c->codigo, 'curso' => $cfg->codigo],
        ])->trigger();
        self::avisar_emision($c, $cfg);
        return $c;
    }

    protected static function avisar_emision(\stdClass $c, \stdClass $cfg): void {
        $usuario = \core_user::get_user($c->userid);
        if (!$usuario) {
            return;
        }
        i18n::en_idioma((string) $usuario->lang, fn() => self::enviar_emision($c, $cfg, $usuario));
    }

    protected static function enviar_emision(\stdClass $c, \stdClass $cfg, \stdClass $usuario): void {
        $url = new \moodle_url('/local/aulasegura/index.php');
        $datos = (object) ['curso' => $c->cursotitulo, 'codigo' => $c->codigo, 'url' => $url->out(false)];
        $mensaje = new \core\message\message();
        $mensaje->component = 'local_aulasegura';
        $mensaje->name = 'certificado';
        $mensaje->userfrom = \core_user::get_noreply_user();
        $mensaje->userto = $usuario;
        $mensaje->subject = get_string('msg_emitido_asunto', 'local_aulasegura', $datos);
        $clave = !empty($cfg->notificar) ? 'msg_emitido_cuerpo_notificar' : 'msg_emitido_cuerpo';
        $mensaje->fullmessage = get_string($clave, 'local_aulasegura', $datos);
        $mensaje->fullmessageformat = FORMAT_PLAIN;
        $mensaje->fullmessagehtml = text_to_html(s($mensaje->fullmessage), false, false, true);
        $mensaje->smallmessage = $mensaje->subject;
        $mensaje->notification = 1;
        $mensaje->contexturl = $url->out(false);
        $mensaje->contexturlname = get_string('miformacion', 'local_aulasegura');
        $mensaje->courseid = $c->courseid;
        try {
            message_send($mensaje);
        } catch (\Throwable $e) {
            debugging($e->getMessage(), DEBUG_DEVELOPER);
        }
    }

    public static function revocar(int $id, string $motivo): void {
        global $DB, $USER;
        $c = self::por_id($id);
        if (!$c || $c->estado === self::REVOCADO) {
            return;
        }
        $c->estado = self::REVOCADO;
        $c->motivo = $motivo;
        $c->revocadopor = $USER->id;
        $c->fecharevocacion = time();
        $c->timemodified = time();
        self::actualizar_sellado($c);
        event\certificado_revocado::create([
            'objectid' => $c->id,
            'context' => \context_system::instance(),
            'relateduserid' => $c->userid,
            'other' => ['codigo' => $c->codigo, 'motivo' => \core_text::substr($motivo, 0, 200)],
        ])->trigger();
    }

    public static function caducar_vencidos(): int {
        global $DB;
        $ahora = time();
        $vencidos = $DB->get_records_select(
            self::TABLA,
            'estado = ? AND fechacaducidad > 0 AND fechacaducidad < ?',
            [self::VALIDO, $ahora]
        );
        foreach ($vencidos as $c) {
            $c->estado = self::CADUCADO;
            $c->timemodified = $ahora;
            self::actualizar_sellado($c);
            self::avisar_caducidad($c, true);
        }
        $dias = max(0, (int) get_config('local_aulasegura', 'aviso_dias'));
        if ($dias > 0) {
            $limite = $ahora + $dias * DAYSECS;
            $proximos = $DB->get_records_select(
                self::TABLA,
                'estado = ? AND fechacaducidad > ? AND fechacaducidad < ? AND avisocaducidad = 0',
                [self::VALIDO, $ahora, $limite]
            );
            foreach ($proximos as $c) {
                $DB->set_field(self::TABLA, 'avisocaducidad', $ahora, ['id' => $c->id]);
                self::avisar_caducidad($c, false);
            }
        }
        return count($vencidos);
    }

    protected static function avisar_caducidad(\stdClass $c, bool $caducado): void {
        $usuario = \core_user::get_user($c->userid);
        if (!$usuario || $usuario->deleted || $usuario->suspended) {
            return;
        }
        i18n::en_idioma((string) $usuario->lang, fn() => self::enviar_caducidad($c, $caducado, $usuario));
    }

    protected static function enviar_caducidad(\stdClass $c, bool $caducado, \stdClass $usuario): void {
        $url = new \moodle_url('/local/aulasegura/index.php');
        $datos = (object) ['curso' => $c->cursotitulo, 'fecha' => marca::fecha((int) $c->fechacaducidad),
            'url' => $url->out(false)];
        $mensaje = new \core\message\message();
        $mensaje->component = 'local_aulasegura';
        $mensaje->name = 'caducidad';
        $mensaje->userfrom = \core_user::get_noreply_user();
        $mensaje->userto = $usuario;
        $mensaje->subject = get_string($caducado ? 'msg_caducado_asunto' : 'msg_porcaducar_asunto', 'local_aulasegura', $datos);
        $mensaje->fullmessage = get_string($caducado ? 'msg_caducado_cuerpo' : 'msg_porcaducar_cuerpo', 'local_aulasegura', $datos);
        $mensaje->fullmessageformat = FORMAT_PLAIN;
        $mensaje->fullmessagehtml = text_to_html(s($mensaje->fullmessage), false, false, true);
        $mensaje->smallmessage = $mensaje->subject;
        $mensaje->notification = 1;
        $mensaje->contexturl = $url->out(false);
        $mensaje->contexturlname = get_string('miformacion', 'local_aulasegura');
        try {
            message_send($mensaje);
        } catch (\Throwable $e) {
            debugging($e->getMessage(), DEBUG_DEVELOPER);
        }
    }

    public static function url_verificacion(string $codigo): \moodle_url {
        return new \moodle_url('/local/aulasegura/verificar.php', ['codigo' => $codigo]);
    }

    public static function nombre_fichero(\stdClass $c): string {
        return clean_filename('certificado-' . $c->cursocodigo . '-' . $c->codigo . '.pdf');
    }

    public static function pdf(\stdClass $c): string {
        global $CFG;
        require_once($CFG->libdir . '/pdflib.php');
        [$r, $g, $b] = marca::color_rgb();
        $pdf = new \pdf('L', 'mm', 'A4', true, 'UTF-8');
        $pdf->SetCreator(marca::organizacion());
        $pdf->SetAuthor(marca::organizacion());
        $pdf->SetTitle(get_string('certificado', 'local_aulasegura') . ' ' . $c->codigo);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(0, 0, 0);
        $pdf->SetAutoPageBreak(false, 0);
        $pdf->AddPage();
        $fuente = 'freesans';

        $pdf->SetFillColor($r, $g, $b);
        $pdf->Rect(0, 0, 297, 14, 'F');
        $pdf->Rect(0, 196, 297, 14, 'F');
        $pdf->SetDrawColor($r, $g, $b);
        $pdf->SetLineWidth(0.6);
        $pdf->Rect(10, 22, 277, 166, 'D');

        $logo = marca::logo_fichero();
        if ($logo) {
            $pdf->Image($logo, 18, 28, 0, 20, '', '', '', true, 300, '', false, false, 0, 'LT');
        }

        $pdf->SetTextColor(90, 90, 90);
        $pdf->SetFont($fuente, '', 11);
        $pdf->SetXY(150, 30);
        $pdf->Cell(128, 6, marca::organizacion(), 0, 0, 'R');

        $pdf->SetTextColor($r, $g, $b);
        $pdf->SetFont($fuente, 'B', 26);
        $pdf->SetXY(10, 58);
        $pdf->Cell(277, 12, \core_text::strtoupper(get_string('certificadoformacion', 'local_aulasegura')), 0, 1, 'C');

        $pdf->SetTextColor(60, 60, 60);
        $pdf->SetFont($fuente, '', 13);
        $pdf->SetXY(10, 76);
        $pdf->Cell(277, 7, get_string('pdf_certifica', 'local_aulasegura', marca::organizacion()), 0, 1, 'C');

        $pdf->SetTextColor(20, 20, 20);
        $pdf->SetFont($fuente, 'B', 22);
        $pdf->SetXY(10, 86);
        $pdf->Cell(277, 11, $c->nombre, 0, 1, 'C');

        $pdf->SetTextColor(60, 60, 60);
        $pdf->SetFont($fuente, '', 11);
        $detalle = $c->email;
        if (!empty($c->departamento)) {
            $detalle .= '  ·  ' . $c->departamento;
        }
        if (!empty($c->puesto)) {
            $detalle .= '  ·  ' . $c->puesto;
        }
        $pdf->SetXY(10, 98);
        $pdf->Cell(277, 6, $detalle, 0, 1, 'C');

        $pdf->SetFont($fuente, '', 13);
        $pdf->SetXY(10, 108);
        $pdf->Cell(277, 7, get_string('pdf_completado', 'local_aulasegura'), 0, 1, 'C');

        $pdf->SetTextColor($r, $g, $b);
        $pdf->SetFont($fuente, 'B', 18);
        $pdf->SetXY(30, 117);
        $pdf->MultiCell(237, 9, $c->cursotitulo, 0, 'C');

        $pdf->SetTextColor(60, 60, 60);
        $pdf->SetFont($fuente, '', 11);
        $datos = (object) [
            'duracion' => $c->duracion,
            'nota' => $c->nota,
            'version' => $c->cursoversion,
            'codigo' => $c->cursocodigo,
        ];
        $pdf->SetXY(10, 137);
        $pdf->Cell(277, 6, get_string('pdf_datos', 'local_aulasegura', $datos), 0, 1, 'C');

        $pdf->SetFont($fuente, '', 10.5);
        $pdf->SetXY(24, 160);
        $pdf->Cell(110, 5, get_string('pdf_emitido', 'local_aulasegura', marca::fecha((int) $c->fechaemision)), 0, 1, 'L');
        $pdf->SetX(24);
        $caduca = (int) $c->fechacaducidad > 0
            ? get_string('pdf_caduca', 'local_aulasegura', marca::fecha((int) $c->fechacaducidad))
            : get_string('pdf_sincaducidad', 'local_aulasegura');
        $pdf->Cell(110, 5, $caduca, 0, 1, 'L');

        $firmante = trim((string) get_config('local_aulasegura', 'firmante_nombre'));
        $cargo = trim((string) get_config('local_aulasegura', 'firmante_cargo'));
        if ($firmante !== '' || $cargo !== '') {
            $pdf->SetDrawColor(150, 150, 150);
            $pdf->SetLineWidth(0.2);
            $pdf->Line(118, 166, 188, 166);
            $pdf->SetFont($fuente, 'B', 10.5);
            $pdf->SetXY(108, 167);
            $pdf->Cell(90, 5, $firmante, 0, 1, 'C');
            $pdf->SetFont($fuente, '', 9.5);
            $pdf->SetX(108);
            $pdf->Cell(90, 5, $cargo, 0, 1, 'C');
        }

        $url = self::url_verificacion($c->codigo)->out(false);
        $pdf->write2DBarcode($url, 'QRCODE,M', 243, 146, 34, 34, ['border' => false, 'padding' => 0,
            'fgcolor' => [30, 30, 30], 'bgcolor' => false], 'N');
        $pdf->SetFont($fuente, 'B', 10);
        $pdf->SetTextColor(30, 30, 30);
        $pdf->SetXY(200, 180);
        $pdf->Cell(78, 5, $c->codigo, 0, 1, 'R');

        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont($fuente, '', 8.5);
        $pdf->SetXY(10, 200);
        $pdf->Cell(277, 5, get_string('pdf_verificar', 'local_aulasegura', $url), 0, 1, 'C');

        if ($c->estado !== self::VALIDO) {
            $pdf->SetTextColor(200, 30, 30);
            $pdf->SetFont($fuente, 'B', 60);
            $pdf->StartTransform();
            $pdf->Rotate(20, 148, 105);
            $pdf->SetXY(10, 92);
            $pdf->Cell(277, 25, \core_text::strtoupper(get_string('estado_' . $c->estado, 'local_aulasegura')), 0, 0, 'C');
            $pdf->StopTransform();
        }
        return $pdf->Output('', 'S');
    }
}
