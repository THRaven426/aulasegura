<?php
define('CLI_SCRIPT', true);
$raiz = getenv('AS_MOODLE') ?: '/opt/aulasegura/moodle';
require($raiz . '/public/config.php');
require_once($CFG->libdir . '/clilib.php');
[$opciones] = cli_get_params(['confirmar' => false, 'curso' => 'CIB-VPN', 'curso2' => 'PUE-EQUIPOS']);
if (!$opciones['confirmar']) {
    cli_writeln('Prueba de aceptación de Aula Segura. Crea dos usuarios temporales, simula que completan los cursos');
    cli_writeln('y los borra al terminar. No envía correos. Úsala en preproducción o tras una actualización.');
    cli_writeln('  sudo -u www-data php ' . __FILE__ . ' --confirmar [--curso=CIB-VPN --curso2=PUE-EQUIPOS]');
    exit(1);
}
$CFG->noemailever = true;
require_once($CFG->dirroot . '/enrol/manual/locallib.php');
require_once($CFG->dirroot . '/mod/quiz/locallib.php');
require_once($CFG->libdir . '/completionlib.php');
require_once($CFG->dirroot . '/completion/completion_completion.php');
require_once($CFG->dirroot . '/user/lib.php');
require_once($CFG->dirroot . '/user/profile/lib.php');

use local_aulasegura\certificado;
use local_aulasegura\curso;
use local_aulasegura\notificador;
use local_aulasegura\progreso;

$ok = function($c, $t) { echo ($c ? "  OK    " : "  FALLA ") . $t . "\n"; if (!$c) { $GLOBALS['fallos'] = ($GLOBALS['fallos'] ?? 0) + 1; } };
\core\session\manager::set_user(get_admin());

$borrar = function(\stdClass $u) use ($DB) {
    $certs = $DB->get_fieldset_select('local_aulasegura_cert', 'id', 'userid = ?', [$u->id]);
    if ($certs) {
        [$in, $p] = $DB->get_in_or_equal($certs);
        $DB->delete_records_select('local_aulasegura_notif', "certid $in", $p);
    }
    $DB->delete_records('local_aulasegura_cert', ['userid' => $u->id]);
    delete_user($u);
};
$crear = function($user, $dep, $resp) use ($DB, $borrar) {
    if ($u = $DB->get_record('user', ['username' => $user, 'deleted' => 0])) {
        $borrar($u);
    }
    $id = user_create_user((object) ['username' => $user, 'password' => random_string(40) . '-1aA', 'firstname' => ucfirst($user),
        'lastname' => 'Pruebas', 'email' => "$user@ejemplo.local", 'department' => $dep, 'auth' => 'manual',
        'confirmed' => 1, 'mnethostid' => 1]);
    $u = $DB->get_record('user', ['id' => $id]);
    $u->profile_field_puesto = 'Técnica de sistemas';
    $u->profile_field_responsable_email = $resp;
    profile_save_data($u);
    return $u;
};
$ua = $crear('prueba.aceptacion.a', 'Sistemas', 'responsable@ejemplo.invalid');
$ub = $crear('prueba.aceptacion.b', 'Administración', '');
$restaurar = null;
register_shutdown_function(function() use ($borrar, $ua, $ub, &$restaurar) {
    if ($restaurar) {
        $restaurar();
    }
    foreach ([$ua, $ub] as $u) {
        $borrar($u);
    }
    echo "\nUsuarios de prueba eliminados.\n";
});

$vpn = curso::vigente($opciones['curso']);
$pue = curso::vigente($opciones['curso2']);
$ok($vpn && $pue, 'cursos activos encontrados');
if (!$vpn || !$pue) {
    exit(1);
}
$manual = enrol_get_plugin('manual');
$rolalumno = $DB->get_field('role', 'id', ['shortname' => 'student']);
foreach ([$vpn, $pue] as $cfgc) {
    $inst = $DB->get_record('enrol', ['courseid' => $cfgc->courseid, 'enrol' => 'manual']);
    if (!$inst) {
        $inst = $DB->get_record('enrol', ['id' => $manual->add_default_instance(get_course($cfgc->courseid))]);
    }
    foreach ([$ua, $ub] as $u) {
        $manual->enrol_user($inst, $u->id, $rolalumno);
    }
}
$repetibleoriginal = $pue->repetible;
$restaurar = fn() => $DB->set_field('local_aulasegura_curso', 'repetible', $repetibleoriginal, ['id' => $pue->id]);
$ok(is_enrolled(context_course::instance($vpn->courseid), $ua->id, '', true), 'usuario de prueba matriculado');
$ok(progreso::estado($ua->id, $vpn)['estado'] === progreso::PENDIENTE, 'estado inicial pendiente');

$completar = function($user, $cfg, bool $aprobar) use ($DB, $ok) {
    \core\session\manager::set_user($user);
    $course = get_course($cfg->courseid);
    $completion = new completion_info($course);
    $modinfo = get_fast_modinfo($course, $user->id);
    foreach ($modinfo->get_instances_of('page') as $cm) {
        $completion->set_module_viewed($cm, $user->id);
    }
    $quiz = $DB->get_record('quiz', ['course' => $course->id]);
    $quizobj = \mod_quiz\quiz_settings::create($quiz->id, $user->id);
    $access = $quizobj->get_access_manager(time());
    $previos = quiz_get_user_attempts($quiz->id, $user->id, 'all', true);
    $razon = $access->prevent_new_attempt(count($previos), $previos ? end($previos) : false);
    if ($razon) {
        return is_array($razon) ? implode(' ', $razon) : $razon;
    }
    $quba = question_engine::make_questions_usage_by_activity('mod_quiz', $quizobj->get_context());
    $quba->set_preferred_behaviour($quizobj->get_quiz()->preferredbehaviour);
    $attempt = quiz_create_attempt($quizobj, count($previos) + 1, $previos ? end($previos) : false, time(), false, $user->id);
    quiz_start_new_attempt($quizobj, $quba, $attempt, count($previos) + 1, time());
    quiz_attempt_save_started($quizobj, $quba, $attempt);
    $attemptobj = \mod_quiz\quiz_attempt::create($attempt->id);
    $datos = [];
    foreach ($attemptobj->get_slots() as $slot) {
        $qa = $attemptobj->get_question_attempt($slot);
        $q = $qa->get_question();
        $resp = $aprobar ? $q->get_correct_response() : [];
        if (!$aprobar) {
            $resp = $q instanceof qtype_multichoice_single_question ? ['answer' => 0] : ['choice0' => 1, 'choice1' => 1, 'choice2' => 1, 'choice3' => 1];
        }
        foreach ($resp as $k => $v) {
            $datos[$qa->get_field_prefix() . $k] = $v;
        }
        $datos[$qa->get_control_field_name('sequencecheck')] = $qa->get_sequence_check_count();
        $datos['slots'][] = $slot;
    }
    $datos['slots'] = implode(',', $datos['slots']);
    $attemptobj->process_submitted_actions(time(), false, $datos);
    $attemptobj->process_submit(time(), false);
    $attemptobj->process_grade_submission(time());
    \core\session\manager::set_user(get_admin());
    return $attemptobj->get_sum_marks() . '/' . $quizobj->get_quiz()->sumgrades;
};

echo "Usuario B suspende la evaluación de VPN: " . $completar($ub, $vpn, false) . "\n";
$ok(progreso::estado($ub->id, $vpn)['estado'] === progreso::ENCURSO, 'usuario B queda en curso tras suspender');
$ok(!certificado::vigente($ub->id, $vpn->codigo), 'usuario B sin certificado');
$ccb = new completion_completion(['userid' => $ub->id, 'course' => $vpn->courseid]);
$ccb->mark_complete();
$ok(!certificado::vigente($ub->id, $vpn->codigo), 'marcar el curso como completado sin aprobar no emite certificado');
$DB->delete_records('course_completions', ['userid' => $ub->id, 'course' => $vpn->courseid]);
\cache::make('core', 'coursecompletion')->purge();

echo "Usuario A aprueba VPN: " . $completar($ua, $vpn, true) . "\n";
$e = progreso::estado($ua->id, $vpn);
$ok($e['estado'] === progreso::COMPLETADO, 'usuario A completado (estado ' . $e['estado'] . ')');
$cert = certificado::vigente($ua->id, $vpn->codigo);
$ok($cert && $cert->nota == 100, 'certificado emitido con nota 100: ' . ($cert->codigo ?? '-'));
$ok($cert && certificado::integro($cert), 'firma del certificado íntegra');
$ok($cert && $cert->fechacaducidad > time() + 360 * DAYSECS, 'caducidad a 12 meses');
$ok($cert && $cert->puesto === 'Técnica de sistemas' && $cert->departamento === 'Sistemas', 'datos de perfil en el certificado');
$ok($DB->record_exists_select('course_completions', 'userid = ? AND course = ? AND timecompleted IS NOT NULL', [$ua->id, $vpn->courseid]), 'finalización de curso marcada en Moodle');

$razon = $completar($ua, $vpn, true);
$ok(is_string($razon) && $razon === get_string('superadorepetible', 'quizaccess_aulasegura'), 'regla de cuestionario bloquea repetir intento: ' . $razon);

$pdf = certificado::pdf($cert);
$ok(strlen($pdf) > 5000 && str_starts_with($pdf, '%PDF'), 'PDF generado (' . strlen($pdf) . ' bytes)');

$destinos = notificador::opciones($cert, $vpn, core_user::get_user($ua->id));
$ok(isset($destinos['responsable@ejemplo.invalid']), 'responsable disponible como destinatario');
$intruso = false;
try {
    notificador::enviar($cert, ['atacante@externo.com'], '');
} catch (moodle_exception $ex) {
    $intruso = true;
}
$ok($intruso, 'no permite enviar a direcciones no configuradas');
\core\session\manager::set_user(core_user::get_user($ua->id));
$n = notificador::enviar($cert, ['responsable@ejemplo.invalid'], 'Prueba de aceptación.');
\core\session\manager::set_user(get_admin());
$ok($n === 1, 'notificación enviada a responsable');
$ok($DB->count_records('local_aulasegura_notif', ['certid' => $cert->id]) === 1, 'notificación registrada');
$repetida = false;
try {
    \core\session\manager::set_user(core_user::get_user($ua->id));
    notificador::enviar($cert, ['responsable@ejemplo.invalid'], 'Otra vez.');
} catch (moodle_exception $ex) {
    $repetida = $ex->errorcode === 'notificacionreciente';
}
\core\session\manager::set_user(get_admin());
$ok($repetida, 'no permite reenviar la notificación de inmediato');

$ok(count(curso::destinatarios('Sistemas <sistemas@ejemplo.invalid>; malo; Seguridad <seguridad@ejemplo.invalid>')) === 2, 'destinatarios válidos filtrados');

$DB->set_field('local_aulasegura_cert', 'fechacaducidad', time() - 10, ['id' => $cert->id]);
$c2 = certificado::por_id($cert->id);
$ok(!certificado::integro($c2), 'alterar la caducidad en BD rompe la firma');
$DB->set_field('local_aulasegura_cert', 'fechacaducidad', $cert->fechacaducidad, ['id' => $cert->id]);
$DB->set_field('local_aulasegura_cert', 'estado', certificado::REVOCADO, ['id' => $cert->id]);
$ok(!certificado::integro(certificado::por_id($cert->id)), 'alterar el estado en BD rompe la firma');
$DB->set_field('local_aulasegura_cert', 'estado', certificado::VALIDO, ['id' => $cert->id]);
$ok(certificado::integro(certificado::por_id($cert->id)), 'restaurar el estado recupera la firma');
$ok(\local_aulasegura\vista::iniciales('María José García López') === 'M. J. G. L.', 'verificación pública muestra sólo iniciales');

$luego = $DB->get_record('local_aulasegura_cert', ['id' => $cert->id]);
$luego->fechacaducidad = time() - 10;
$luego->firma = certificado::firma($luego);
$DB->update_record('local_aulasegura_cert', $luego);
certificado::caducar_vencidos();
$ok(certificado::por_id($cert->id)->estado === certificado::CADUCADO, 'tarea de caducidad marca caducado');
progreso::comprobar_finalizacion($ua->id, $vpn->courseid);
$ok(certificado::vigente($ua->id, $vpn->codigo) === null, 'un certificado caducado no se reemite sin repetir el curso');
$ok(progreso::estado($ua->id, $vpn)['estado'] === progreso::CADUCADO, 'estado del usuario A: caducado');
$ok(progreso::puede_repetir($ua->id, $vpn), 'curso repetible: puede repetir');
progreso::reiniciar($ua->id, $vpn->courseid);
$ok(progreso::estado($ua->id, $vpn)['estado'] === progreso::PENDIENTE, 'tras reiniciar: pendiente');
echo "Usuario A repite y aprueba: " . $completar($ua, $vpn, true) . "\n";
$nuevo = certificado::vigente($ua->id, $vpn->codigo);
$ok($nuevo && $nuevo->id != $cert->id, 'nuevo certificado tras repetir');
$ok(count(certificado::del_usuario($ua->id)) === 2, 'historial conserva el certificado anterior');

certificado::revocar($nuevo->id, 'Prueba de revocación del certificado');
$ok(certificado::por_id($nuevo->id)->estado === certificado::REVOCADO, 'revocación');
$ok(certificado::integro(certificado::por_id($nuevo->id)), 'el certificado revocado conserva un sello válido');
$ok(certificado::integro(certificado::por_id($cert->id)), 'el certificado caducado y sustituido conserva un sello válido');
$ok(progreso::estado($ua->id, $vpn)['estado'] === progreso::REVOCADO, 'estado revocado');
progreso::comprobar_finalizacion($ua->id, $vpn->courseid);
$ok(certificado::vigente($ua->id, $vpn->codigo) === null, 'un certificado revocado no se reemite sin repetir el curso');

$DB->set_field('local_aulasegura_curso', 'repetible', 0, ['id' => $pue->id]);
$pue = curso::por_curso($pue->courseid);
echo "Usuario A aprueba Puesto seguro (no repetible): " . $completar($ua, $pue, true) . "\n";
$ok(!progreso::puede_repetir($ua->id, $pue), 'no repetible: no puede repetir');
$razon = $completar($ua, $pue, true);
$ok(is_string($razon) && $razon === get_string('superado', 'quizaccess_aulasegura'), 'bloqueo de nuevo intento: ' . $razon);
$DB->set_field('local_aulasegura_curso', 'repetible', $repetibleoriginal, ['id' => $pue->id]);
$ok(count(\local_aulasegura\informe::resumen_cursos()) >= 2, 'resumen de cursos');

echo "\nFallos: " . ($GLOBALS['fallos'] ?? 0) . "\n";
exit(empty($GLOBALS['fallos']) ? 0 : 1);
