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

class incrustado {
    public static function pie(\core\hook\output\before_footer_html_generation $hook): void {
        global $PAGE;
        if (
            during_initial_install() || !$PAGE->context
                || !in_array($PAGE->context->contextlevel, [CONTEXT_COURSE, CONTEXT_MODULE], true)
        ) {
            return;
        }
        $PAGE->requires->js_amd_inline("
document.querySelectorAll('.aulasegura-video a.aulasegura-incrustado').forEach(function(enlace) {
    var url;
    try {
        url = new URL(enlace.getAttribute('href'));
    } catch (e) {
        return;
    }
    if (url.protocol !== 'https:' || !/(^|\\.)(sharepoint\\.com|microsoftstream\\.com)$/i.test(url.hostname)) {
        return;
    }
    var caja = document.createElement('div');
    caja.className = 'ratio ratio-16x9';
    var marco = document.createElement('iframe');
    marco.src = url.href;
    marco.allowFullscreen = true;
    marco.loading = 'lazy';
    marco.setAttribute('sandbox', 'allow-scripts allow-same-origin allow-presentation allow-popups');
    marco.referrerPolicy = 'strict-origin-when-cross-origin';
    marco.title = enlace.textContent.trim() || 'video';
    caja.appendChild(marco);
    enlace.replaceWith(caja);
});");
    }
}
