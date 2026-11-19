<?php

defined('MOODLE_INTERNAL') || die();

$observers = [
    [
        'eventname' => '\core\event\course_module_completion_updated',
        'callback' => '\local_aulasegura\observador::modulo_completado',
    ],
    [
        'eventname' => '\core\event\course_completed',
        'callback' => '\local_aulasegura\observador::curso_completado',
    ],
    [
        'eventname' => '\core\event\course_deleted',
        'callback' => '\local_aulasegura\observador::curso_eliminado',
    ],
    [
        'eventname' => '*',
        'callback' => '\local_aulasegura\auditoria::registrar',
        'internal' => false,
    ],
];
