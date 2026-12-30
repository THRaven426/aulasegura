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
 * Observadores de eventos de local_aulasegura.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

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
        'eventname' => '\core\event\user_loggedin',
        'callback' => '\local_aulasegura\observador::acceso_iniciado',
    ],
    [
        'eventname' => '\core\event\user_deleted',
        'callback' => '\local_aulasegura\observador::usuario_eliminado',
    ],
    [
        'eventname' => '\core\event\user_created',
        'callback' => '\local_aulasegura\observador::usuario_cambiado',
    ],
    [
        'eventname' => '\core\event\user_updated',
        'callback' => '\local_aulasegura\observador::usuario_cambiado',
    ],
    [
        'eventname' => '\tool_mfa\event\user_deleted_factor',
        'callback' => '\local_aulasegura\mfa::factor_retirado',
    ],
    [
        'eventname' => '\tool_mfa\event\user_revoked_factor',
        'callback' => '\local_aulasegura\mfa::factor_retirado',
    ],
    [
        'eventname' => '*',
        'callback' => '\local_aulasegura\auditoria::registrar',
        'internal' => false,
    ],
];
