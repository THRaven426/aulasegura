<?php

defined('MOODLE_INTERNAL') || die();

$callbacks = [
    [
        'hook' => \core\hook\navigation\primary_extend::class,
        'callback' => [\local_aulasegura\navegacion::class, 'principal'],
    ],
    [
        'hook' => \core\hook\output\before_http_headers::class,
        'callback' => [\local_aulasegura\mfa::class, 'obligar_registro'],
    ],
];
