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
 * Caducidad de las sesiones y sesiones simultáneas.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_aulasegura;

/**
 * Caducidad de las sesiones y sesiones simultáneas.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class sesion {
    /** @var int Caducidad mínima en minutos. */
    const MIN = 30;
    /** @var int Caducidad máxima en minutos. */
    const MAX = 240;
    /** @var int Caducidad por defecto en minutos. */
    const DEFECTO = 60;
    /** @var int[] Caducidades permitidas en minutos. */
    const OPCIONES = [30, 60, 120, 180, 240];
    /** @var int Sesiones simultáneas mínimas. */
    const SIMULTANEAS_MIN = 1;
    /** @var int Sesiones simultáneas máximas. */
    const SIMULTANEAS_MAX = 3;
    /** @var int Sesiones simultáneas por defecto. */
    const SIMULTANEAS_DEFECTO = 2;

    /**
     * Opciones de caducidad para el ajuste.
     *
     * @return array minutos => texto
     */
    public static function opciones(): array {
        $opciones = [];
        foreach (self::OPCIONES as $minutos) {
            $opciones[$minutos] = $minutos < 60
                ? get_string('sesion_minutos_n', 'local_aulasegura', $minutos)
                : get_string($minutos === 60 ? 'sesion_hora' : 'sesion_horas', 'local_aulasegura', intdiv($minutos, 60));
        }
        return $opciones;
    }

    /**
     * Opciones de sesiones simultáneas para el ajuste.
     *
     * @return array número => texto
     */
    public static function opciones_simultaneas(): array {
        $opciones = [];
        for ($n = self::SIMULTANEAS_MIN; $n <= self::SIMULTANEAS_MAX; $n++) {
            $opciones[$n] = (string) $n;
        }
        return $opciones;
    }

    /**
     * Ajusta unos minutos a la opción permitida más cercana (en empate, la más corta).
     *
     * @param int $minutos
     * @return int
     */
    public static function ajustar(int $minutos): int {
        if ($minutos <= 0) {
            return self::DEFECTO;
        }
        $elegida = self::MIN;
        foreach (self::OPCIONES as $opcion) {
            if (abs($opcion - $minutos) < abs($elegida - $minutos)) {
                $elegida = $opcion;
            }
        }
        return $elegida;
    }

    /**
     * Minutos equivalentes al antiguo ajuste en horas.
     *
     * @param int $horas
     * @return int
     */
    public static function desde_horas(int $horas): int {
        return $horas <= 0 ? self::DEFECTO : self::ajustar(min(4, $horas) * 60);
    }

    /**
     * Ajusta el número de sesiones simultáneas al rango permitido.
     *
     * @param int $n
     * @return int
     */
    public static function ajustar_simultaneas(int $n): int {
        return $n <= 0 ? self::SIMULTANEAS_DEFECTO : max(self::SIMULTANEAS_MIN, min(self::SIMULTANEAS_MAX, $n));
    }

    /**
     * Caducidad configurada en minutos.
     *
     * @return int
     */
    public static function minutos(): int {
        $valor = get_config('local_aulasegura', 'sesion_minutos');
        return $valor === false || $valor === '' ? self::DEFECTO : self::ajustar((int) $valor);
    }

    /**
     * Sesiones simultáneas configuradas.
     *
     * @return int
     */
    public static function simultaneas(): int {
        $valor = get_config('local_aulasegura', 'sesiones_simultaneas');
        return $valor === false || $valor === '' ? self::SIMULTANEAS_DEFECTO : self::ajustar_simultaneas((int) $valor);
    }

    /**
     * Indica si los valores del núcleo están dentro del rango permitido.
     *
     * @return bool
     */
    public static function en_rango(): bool {
        global $CFG;
        $tiempo = (int) ($CFG->sessiontimeout ?? 0);
        $limite = (int) ($CFG->limitconcurrentlogins ?? 0);
        return $tiempo >= self::MIN * MINSECS && $tiempo <= self::MAX * MINSECS
            && $limite >= self::SIMULTANEAS_MIN && $limite <= self::SIMULTANEAS_MAX;
    }

    /**
     * Escribe en el núcleo la caducidad y el límite de sesiones de los ajustes del plugin.
     *
     * También sirve como función de actualización de los ajustes, que recibe su nombre.
     *
     * @param string $ajuste
     * @return bool si ha cambiado algo
     */
    public static function aplicar(string $ajuste = ''): bool {
        global $CFG;
        $cambios = false;
        $deseados = ['sessiontimeout' => self::minutos() * MINSECS, 'limitconcurrentlogins' => self::simultaneas()];
        foreach ($deseados as $nombre => $valor) {
            if ((int) ($CFG->$nombre ?? -1) !== $valor || (string) get_config('core', $nombre) !== (string) $valor) {
                set_config($nombre, $valor);
                $cambios = true;
            }
        }
        return $cambios;
    }
}
