<?php

defined('MOODLE_INTERNAL') || die();

$contexto = context_system::instance();
$bienvenida = theme_aulasegura_texto_idioma('bienvenida');
$bienvenida = $bienvenida !== ''
    ? format_text($bienvenida, FORMAT_MOODLE, ['context' => $contexto])
    : html_writer::tag('p', get_string('bienvenida_defecto', 'theme_aulasegura'));
$instrucciones = !empty($CFG->auth_instructions)
    ? format_text($CFG->auth_instructions, FORMAT_MOODLE, ['context' => $contexto])
    : null;
$logo = $OUTPUT->get_logo_url(null, 160);

$templatecontext = [
    'sitename' => format_string($SITE->shortname, true, ['context' => context_course::instance(SITEID), 'escape' => false]),
    'output' => $OUTPUT,
    'bodyattributes' => $OUTPUT->body_attributes(),
    'leftinstructions' => $instrucciones,
    'aulasegura' => [
        'organizacion' => theme_aulasegura_organizacion(),
        'bienvenida' => $bienvenida,
        'logo' => $logo ? $logo->out(false) : '',
        'pie' => theme_aulasegura_pie(),
    ],
];

echo $OUTPUT->render_from_template('theme_boost/login', $templatecontext);
