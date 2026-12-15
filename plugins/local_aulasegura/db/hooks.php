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
    [
        'hook' => \core\hook\output\before_footer_html_generation::class,
        'callback' => [\local_aulasegura\incrustado::class, 'pie'],
    ],
];
