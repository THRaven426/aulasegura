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
 * Aviso de privacidad obligatorio con tool_policy.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_aulasegura;

use tool_policy\api;
use tool_policy\policy_version;

/**
 * Aviso de privacidad obligatorio con tool_policy.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class politica {
    /** @var string Política creada. */
    const CREADA = 'creada';
    /** @var string Nueva versión de la política. */
    const ACTUALIZADA = 'actualizada';
    /** @var string Política ya existente sin cambios. */
    const SIN_CAMBIOS = 'sincambios';
    /** @var int Tamaño máximo del fichero de la política. */
    const MAX_BYTES = 1048576;
    /** @var string[] Extensiones admitidas del fichero de la política. */
    const EXTENSIONES = ['html', 'htm', 'md'];

    /**
     * Versión actual de la política de privacidad obligatoria, si existe.
     *
     * @return \stdClass|null
     */
    public static function actual(): ?\stdClass {
        global $DB;
        $versiones = $DB->get_records_sql(
            "SELECT v.*
               FROM {tool_policy} p
               JOIN {tool_policy_versions} v ON v.id = p.currentversionid
              WHERE v.type = :tipo AND v.archived = 0
           ORDER BY p.sortorder, v.id",
            ['tipo' => policy_version::TYPE_PRIVACY],
            0,
            1
        );
        return $versiones ? reset($versiones) : null;
    }

    /**
     * Indica si hay una política de privacidad activa y obligatoria gestionada por tool_policy.
     *
     * @return bool
     */
    public static function activa(): bool {
        $actual = self::actual();
        return get_config('core', 'sitepolicyhandler') === 'tool_policy' && $actual
            && (int) $actual->optional === policy_version::AGREEMENT_COMPULSORY
            && (int) $actual->audience !== policy_version::AUDIENCE_GUESTS;
    }

    /**
     * Lee el fichero de la política y lo convierte en HTML limpio.
     *
     * @param string $ruta
     * @return string
     * @throws \moodle_exception si el fichero no es válido
     */
    public static function leer_fichero(string $ruta): string {
        $extension = \core_text::strtolower(pathinfo($ruta, PATHINFO_EXTENSION));
        if (
            !in_array($extension, self::EXTENSIONES, true) || !is_file($ruta) || !is_readable($ruta)
                || filesize($ruta) > self::MAX_BYTES || filesize($ruta) === 0
        ) {
            throw new \moodle_exception('politica_fichero', 'local_aulasegura', '', s($ruta));
        }
        $texto = (string) file_get_contents($ruta);
        if (!mb_check_encoding($texto, 'UTF-8')) {
            throw new \moodle_exception('politica_fichero', 'local_aulasegura', '', s($ruta));
        }
        $html = trim(purify_html($extension === 'md' ? markdown_to_html($texto) : $texto));
        if (trim(html_to_text($html, 0, false)) === '') {
            throw new \moodle_exception('politica_fichero', 'local_aulasegura', '', s($ruta));
        }
        return $html;
    }

    /**
     * Texto de la plantilla en los idiomas indicados.
     *
     * @param string $clave
     * @param array $idiomas
     * @param \stdClass $a
     * @return array idioma => texto
     */
    protected static function plantilla(string $clave, array $idiomas, \stdClass $a): array {
        $sm = get_string_manager();
        $textos = [];
        foreach ($idiomas as $idioma) {
            $datos = clone $a;
            $datos->entra = $a->entra ? $sm->get_string('politica_entra', 'local_aulasegura', null, $idioma) : '';
            $textos[$idioma] = $sm->get_string($clave, 'local_aulasegura', $datos, $idioma);
        }
        return $textos;
    }

    /**
     * Crea la política si no existe o una versión nueva si cambió el fichero de la organización.
     *
     * @param array $datos organizacion, dpo, registros, entra, fichero, idiomas
     * @return string self::CREADA, self::ACTUALIZADA o self::SIN_CAMBIOS
     */
    public static function asegurar(array $datos): string {
        $idiomas = array_values(array_filter($datos['idiomas'] ?? ['es', 'en'], [i18n::class, 'valido']));
        $idiomas = $idiomas ?: ['es'];
        $fichero = (string) ($datos['fichero'] ?? '');
        $propio = $fichero !== '' ? self::leer_fichero($fichero) : '';
        $huella = $fichero !== '' ? 'fichero:' . hash_file('sha256', $fichero) : 'plantilla';
        $actual = self::actual();
        self::solo_identificados();
        if ($actual && ($fichero === '' || get_config('local_aulasegura', 'conf_politica') === $huella)) {
            return self::SIN_CAMBIOS;
        }

        $a = (object) [
            'organizacion' => s((string) ($datos['organizacion'] ?? '')),
            'dpo' => s((string) ($datos['dpo'] ?? '')),
            'registros' => (int) ($datos['registros'] ?? 730),
            'dispositivos' => dispositivo::RETENCION_DIAS,
            'entra' => !empty($datos['entra']),
        ];
        $resumen = i18n::bloque(self::plantilla('politica_resumen', $idiomas, $a));
        $contenido = $propio !== '' ? $propio : i18n::bloque(self::plantilla('politica_contenido', $idiomas, $a));
        $formulario = (object) [
            'name' => i18n::titulo(i18n::cadena('politica_nombre', $idiomas)),
            'type' => policy_version::TYPE_PRIVACY,
            'audience' => policy_version::AUDIENCE_LOGGEDIN,
            'optional' => policy_version::AGREEMENT_COMPULSORY,
            'agreementstyle' => policy_version::AGREEMENTSTYLE_OWNPAGE,
            'revision' => userdate(time(), '%Y-%m-%d', 99, false, false),
            'summary_editor' => ['text' => $resumen, 'format' => FORMAT_HTML],
            'content_editor' => ['text' => $contenido, 'format' => FORMAT_HTML],
        ];
        if ($actual) {
            $formulario->policyid = $actual->policyid;
            $version = api::form_policydoc_update_new($formulario);
        } else {
            $version = api::form_policydoc_add($formulario);
        }
        api::make_current($version->get('id'));
        set_config('conf_politica', $huella, 'local_aulasegura');
        return $actual ? self::ACTUALIZADA : self::CREADA;
    }

    /**
     * Deja la política vigente sólo para usuarios identificados.
     *
     * Con la audiencia «todos», tool_policy pone a los visitantes anónimos (pantalla de acceso y
     * verificación pública de certificados) un aviso fijo pidiendo aceptar las políticas.
     * Cambiar la audiencia no cambia el texto, así que no obliga a aceptarla de nuevo.
     *
     * @return bool si se ha cambiado
     */
    public static function solo_identificados(): bool {
        global $DB;
        $actual = self::actual();
        if (!$actual || (int) $actual->audience !== policy_version::AUDIENCE_ALL) {
            return false;
        }
        $DB->set_field('tool_policy_versions', 'audience', policy_version::AUDIENCE_LOGGEDIN, ['id' => $actual->id]);
        return true;
    }

    /** Marca de los ficheros de idioma locales que escribe Aula Segura. */
    const MARCA_IDIOMA = '// Aula Segura: texto de aceptación del aviso de privacidad.';

    /** Texto del botón de aceptación por idioma: el tratamiento no se basa en el consentimiento. */
    const TEXTO_ACEPTAR = [
        'es' => 'He leído el {$a}.',
        'en' => 'I have read the {$a}.',
    ];

    /**
     * Sustituye «Doy mi consentimiento a…» por «He leído el…» en tool_policy con un paquete de idioma local.
     *
     * No toca un fichero que haya personalizado el administrador (sin la marca de Aula Segura).
     *
     * @param string|null $raiz directorio de paquetes locales (por defecto $CFG->langlocalroot)
     * @return int ficheros escritos
     */
    public static function textos_aceptacion(?string $raiz = null): int {
        global $CFG;
        $raiz = $raiz ?? ($CFG->langlocalroot ?? $CFG->dataroot . '/lang');
        $escritos = 0;
        foreach (self::TEXTO_ACEPTAR as $idioma => $texto) {
            $dir = $raiz . '/' . $idioma . '_local';
            $fichero = $dir . '/tool_policy.php';
            if (file_exists($fichero) && strpos((string) file_get_contents($fichero), self::MARCA_IDIOMA) === false) {
                continue;
            }
            $contenido = "<?php\n" . self::MARCA_IDIOMA . "\ndefined('MOODLE_INTERNAL') || die();\n"
                . '$string[\'iagree\'] = ' . var_export($texto, true) . ";\n";
            if (file_exists($fichero) && file_get_contents($fichero) === $contenido) {
                continue;
            }
            if (!is_dir($dir) && !mkdir($dir, $CFG->directorypermissions ?? 02777, true)) {
                continue;
            }
            if (file_put_contents($fichero, $contenido, LOCK_EX) !== false) {
                $escritos++;
            }
        }
        if ($escritos) {
            get_string_manager()->reset_caches();
        }
        return $escritos;
    }
}
