<?php

namespace theme_aulasegura\output;

defined('MOODLE_INTERNAL') || die();

class core_renderer extends \theme_boost\output\core_renderer {

    public function aulasegura_pie(): string {
        return theme_aulasegura_pie();
    }
}
