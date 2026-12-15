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
 * Lectura y validación de paquetes de curso.
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_aulasegura\importador;

/**
 * Paquete de curso (Markdown y medios).
 *
 * @package    local_aulasegura
 * @copyright  2026 Aula Segura
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class paquete {
    /** @var array Claves admitidas en la cabecera. */
    const CLAVES = ['codigo', 'titulo', 'categoria', 'version', 'duracion', 'repetible', 'validez_meses', 'audiencia',
        'notificar', 'destinatarios', 'notificar_responsable', 'nota_minima', 'intentos', 'preguntas', 'autor', 'idioma', 'portada'];
    /** @var array Extensiones de imagen admitidas. */
    const IMAGENES = ['png', 'jpg', 'jpeg', 'gif', 'webp'];
    /** @var array Extensiones de medios admitidas. */
    const MEDIA = ['mp4', 'webm', 'm4v', 'mp3', 'ogg', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'pdf'];
    /** @var int Número máximo de ficheros en el ZIP. */
    const MAX_ENTRADAS = 2000;
    /** @var int Tamaño máximo descomprimido. */
    const MAX_BYTES = 1073741824;
    /** @var array Tipos de bloques destacados. */
    const BLOQUES = ['aviso', 'importante', 'consejo', 'ejemplo', 'nota', 'warning', 'important', 'tip', 'example', 'note'];
    /** @var array Títulos que identifican la sección de la evaluación. */
    const TITULOS_CUESTIONARIO = ['cuestionario', 'evaluacion', 'evaluación', 'evaluación final', 'evaluacion final', 'test',
        'quiz', 'assessment', 'final assessment', 'evaluation', 'final quiz'];

    /** @var string Directorio del paquete. */
    public $directorio;
    /** @var array Cabecera. */
    public $meta = [];
    /** @var string Introducción. */
    public $introduccion = '';
    /** @var array Lecciones. */
    public $lecciones = [];
    /** @var array Preguntas. */
    public $preguntas = [];
    /** @var array Errores de validación. */
    public $errores = [];
    /** @var array Avisos de validación. */
    public $avisos = [];
    /** @var array Ficheros referenciados. */
    public $ficheros = [];
    /** @var array Traducciones por idioma. */
    public $traducciones = [];
    /** @var string|null Imagen de portada. */
    public $portada = null;
    /** @var int Borrador de la portada (asistente). */
    public $portadaborrador = 0;
    /** @var int Borrador de la introducción (asistente). */
    public $introduccionborrador = 0;

    /**
     * Carga un paquete desde un directorio.
     *
     * @param string $directorio
     * @return self
     */
    public static function desde_directorio(string $directorio): self {
        $p = new self();
        $p->directorio = rtrim($directorio, '/');
        $fichero = $p->directorio . '/curso.md';
        if (!is_readable($fichero)) {
            $p->errores[] = get_string('imp_sincursomd', 'local_aulasegura');
            return $p;
        }
        if (!$p->analizar(file_get_contents($fichero))) {
            return $p;
        }
        $p->validar();
        $p->cargar_traducciones();
        return $p;
    }

    /**
     * Carga los ficheros curso.<idioma>.md.
     */
    protected function cargar_traducciones(): void {
        $principal = $this->idioma();
        foreach (glob($this->directorio . '/curso.*.md') ?: [] as $fichero) {
            if (!preg_match('/^curso\.([a-z0-9_]+)\.md$/', basename($fichero), $m) || !\local_aulasegura\i18n::valido($m[1])) {
                $this->avisos[] = get_string('imp_tr_nombre', 'local_aulasegura', s(basename($fichero)));
                continue;
            }
            $idioma = $m[1];
            if ($idioma === $principal) {
                $this->errores[] = get_string('imp_tr_mismoidioma', 'local_aulasegura', $idioma);
                continue;
            }
            $t = new self();
            $t->directorio = $this->directorio;
            $t->meta['idioma'] = $idioma;
            if ($t->analizar(file_get_contents($fichero))) {
                $t->validar_traduccion($this);
            }
            foreach ($t->errores as $e) {
                $this->errores[] = get_string('imp_tr_error', 'local_aulasegura', (object) ['idioma' => $idioma, 'error' => $e]);
            }
            foreach ($t->avisos as $a) {
                $this->avisos[] = get_string('imp_tr_error', 'local_aulasegura', (object) ['idioma' => $idioma, 'error' => $a]);
            }
            $this->ficheros += $t->ficheros;
            $this->traducciones[$idioma] = $t;
        }
        ksort($this->traducciones);
    }

    /**
     * Idioma principal.
     *
     * @return string
     */
    public function idioma(): string {
        $idioma = \core_text::strtolower(trim((string) $this->meta('idioma', 'es')));
        return \local_aulasegura\i18n::valido($idioma) ? $idioma : 'es';
    }

    /**
     * Idiomas del paquete.
     *
     * @return array
     */
    public function idiomas(): array {
        return array_merge([$this->idioma()], array_keys($this->traducciones));
    }

    /**
     * Valor para cada idioma.
     *
     * @param callable $valor
     * @return array
     */
    public function variantes(callable $valor): array {
        $resultado = [$this->idioma() => $valor($this)];
        foreach ($this->traducciones as $idioma => $t) {
            $resultado[$idioma] = $valor($t);
        }
        return $resultado;
    }

    /**
     * Comprueba que la traducción coincide con el original.
     *
     * @param paquete $principal
     */
    protected function validar_traduccion(paquete $principal): void {
        foreach (array_keys($this->meta) as $clave) {
            if (!in_array($clave, ['titulo', 'idioma'], true)) {
                $this->avisos[] = get_string('imp_tr_clave', 'local_aulasegura', $clave);
            }
        }
        if (trim((string) $this->meta('titulo', '')) === '') {
            $this->avisos[] = get_string('imp_tr_sintitulo', 'local_aulasegura');
            $this->meta['titulo'] = $principal->meta('titulo');
        }
        $a = (object) ['esperado' => count($principal->lecciones), 'encontrado' => count($this->lecciones)];
        if ($a->esperado !== $a->encontrado) {
            $this->errores[] = get_string($a->encontrado === 1 ? 'imp_tr_leccion' : 'imp_tr_lecciones', 'local_aulasegura', $a);
        }
        $a = (object) ['esperado' => count($principal->preguntas), 'encontrado' => count($this->preguntas)];
        if ($a->esperado !== $a->encontrado) {
            $this->errores[] = get_string($a->encontrado === 1 ? 'imp_tr_pregunta' : 'imp_tr_preguntas', 'local_aulasegura', $a);
        } else {
            foreach ($principal->preguntas as $k => $p) {
                $q = $this->preguntas[$k];
                if (count($p['opciones']) !== count($q['opciones'])) {
                    $this->errores[] = get_string('imp_tr_opciones', 'local_aulasegura', $k + 1);
                } else if (array_column($p['opciones'], 'correcta') !== array_column($q['opciones'], 'correcta')) {
                    $this->errores[] = get_string('imp_tr_correctas', 'local_aulasegura', $k + 1);
                }
            }
        }
        foreach ($this->lecciones as $leccion) {
            $this->recoger_ficheros($leccion['markdown']);
        }
        $this->recoger_ficheros($this->introduccion);
    }

    /**
     * Tamaño máximo descomprimido según el espacio libre.
     *
     * @param string $directorio
     * @return int
     */
    public static function limite_bytes(string $directorio): int {
        $libre = @disk_free_space($directorio);
        return $libre === false ? self::MAX_BYTES : (int) min(self::MAX_BYTES, floor($libre / 2));
    }

    /**
     * Bytes ocupados por un directorio.
     *
     * @param string $directorio
     * @return int
     */
    protected static function ocupado(string $directorio): int {
        $total = 0;
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directorio, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            $total += $f->isFile() && !$f->isLink() ? $f->getSize() : 0;
        }
        return $total;
    }

    /**
     * Paquete con el error de tamaño.
     *
     * @param int $limite
     * @return self
     */
    protected static function demasiado_grande(int $limite): self {
        $p = new self();
        $p->errores[] = get_string(
            'imp_zipgrande',
            'local_aulasegura',
            (object) ['entradas' => self::MAX_ENTRADAS, 'mb' => (int) floor($limite / 1048576)]
        );
        return $p;
    }

    /**
     * Carga un paquete desde un ZIP.
     *
     * @param string $zip
     * @return self
     */
    public static function desde_zip(string $zip): self {
        $destino = make_request_directory();
        $limite = self::limite_bytes($destino);
        $packer = get_file_packer('application/zip');
        $contenido = $packer->list_files($zip);
        $total = 0;
        foreach ($contenido ?: [] as $entrada) {
            $total += $entrada->is_directory ? 0 : (int) $entrada->size;
        }
        if (is_array($contenido) && (count($contenido) > self::MAX_ENTRADAS || $total > $limite)) {
            return self::demasiado_grande($limite);
        }
        $resultado = $packer->extract_to_pathname($zip, $destino);
        if ($resultado && self::ocupado($destino) > $limite) {
            remove_dir($destino, true);
            return self::demasiado_grande($limite);
        }
        if (!$resultado) {
            $p = new self();
            $p->errores[] = get_string('imp_zipinvalido', 'local_aulasegura');
            return $p;
        }
        if (!is_readable($destino . '/curso.md')) {
            $subdirs = glob($destino . '/*', GLOB_ONLYDIR);
            if (count($subdirs) === 1 && is_readable($subdirs[0] . '/curso.md')) {
                $destino = $subdirs[0];
            }
        }
        return self::desde_directorio($destino);
    }

    /**
     * Indica si el paquete no tiene errores.
     *
     * @return bool
     */
    public function valido(): bool {
        return empty($this->errores);
    }

    /**
     * Valor de la cabecera.
     *
     * @param string $clave
     * @param mixed $defecto
     * @return mixed
     */
    public function meta(string $clave, $defecto = null) {
        return array_key_exists($clave, $this->meta) && $this->meta[$clave] !== '' ? $this->meta[$clave] : $defecto;
    }

    /**
     * Convierte si/no en 1/0.
     *
     * @param mixed $valor
     * @return int
     */
    public static function si_no($valor): int {
        $v = \core_text::strtolower(trim((string) $valor));
        return in_array($v, ['si', 'sí', 's', 'yes', 'y', 'true', '1'], true) ? 1 : 0;
    }

    /**
     * Analiza el Markdown del curso.
     *
     * @param string $texto
     * @return bool
     */
    protected function analizar(string $texto): bool {
        $texto = str_replace(["\r\n", "\r"], "\n", $texto);
        if (substr($texto, 0, 3) === "\xEF\xBB\xBF") {
            $texto = substr($texto, 3);
        }
        $lineas = explode("\n", $texto);
        $i = 0;
        if (trim($lineas[0] ?? '') !== '---') {
            $this->errores[] = get_string('imp_sincabecera', 'local_aulasegura');
            return false;
        }
        $i = 1;
        $n = count($lineas);
        while ($i < $n && trim($lineas[$i]) !== '---') {
            $linea = $lineas[$i];
            $i++;
            if (trim($linea) === '' || str_starts_with(ltrim($linea), '#')) {
                continue;
            }
            if (!preg_match('/^([a-z_]+)\s*:\s*(.*)$/u', trim($linea), $m)) {
                $this->errores[] = get_string('imp_lineacabecera', 'local_aulasegura', s(trim($linea)));
                continue;
            }
            $valor = trim($m[2]);
            if (strlen($valor) >= 2 && ($valor[0] === '"' || $valor[0] === "'") && substr($valor, -1) === $valor[0]) {
                $valor = substr($valor, 1, -1);
            }
            if (!in_array($m[1], self::CLAVES, true)) {
                $this->avisos[] = get_string('imp_clavedesconocida', 'local_aulasegura', $m[1]);
            }
            $this->meta[$m[1]] = $valor;
        }
        if ($i >= $n) {
            $this->errores[] = get_string('imp_cabeceraabierta', 'local_aulasegura');
            return false;
        }
        $i++;
        $actual = null;
        $bufer = [];
        $intro = [];
        $cuestionario = [];
        $encuestionario = false;
        for (; $i < $n; $i++) {
            $linea = $lineas[$i];
            if (preg_match('/^#\s+(.+?)\s*#*\s*$/u', $linea, $m)) {
                if ($actual !== null) {
                    $this->lecciones[] = ['titulo' => $actual, 'markdown' => implode("\n", $bufer)];
                }
                $titulo = trim($m[1]);
                if (in_array(\core_text::strtolower($titulo), self::TITULOS_CUESTIONARIO, true)) {
                    $encuestionario = true;
                    $actual = null;
                } else {
                    $encuestionario = false;
                    $actual = $titulo;
                }
                $bufer = [];
                continue;
            }
            if ($encuestionario) {
                $cuestionario[] = $linea;
            } else if ($actual === null) {
                $intro[] = $linea;
            } else {
                $bufer[] = $linea;
            }
        }
        if ($actual !== null) {
            $this->lecciones[] = ['titulo' => $actual, 'markdown' => implode("\n", $bufer)];
        }
        $this->introduccion = trim(implode("\n", $intro));
        $this->analizar_cuestionario($cuestionario);
        return true;
    }

    /**
     * Analiza la sección de la evaluación.
     *
     * @param array $lineas
     */
    protected function analizar_cuestionario(array $lineas): void {
        $actual = null;
        foreach ($lineas as $linea) {
            if (preg_match('/^##\s+(.+)$/u', $linea, $m)) {
                if ($actual) {
                    $this->preguntas[] = $actual;
                }
                $actual = ['texto' => trim($m[1]), 'opciones' => [], 'retro' => []];
                continue;
            }
            if ($actual === null) {
                continue;
            }
            if (preg_match('/^\s*[-*]\s*\[([ xX])\]\s*(.+)$/u', $linea, $m)) {
                $actual['opciones'][] = ['texto' => trim($m[2]), 'correcta' => strtolower($m[1]) === 'x'];
            } else if (preg_match('/^\s*>\s?(.*)$/u', $linea, $m)) {
                $actual['retro'][] = $m[1];
            } else if (trim($linea) !== '' && empty($actual['opciones'])) {
                $actual['texto'] .= "\n" . $linea;
            }
        }
        if ($actual) {
            $this->preguntas[] = $actual;
        }
    }

    /**
     * Valida el paquete.
     */
    public function validar(): void {
        $codigo = (string) $this->meta('codigo', '');
        if (!preg_match('/^[A-Z0-9][A-Z0-9-]{1,30}$/', $codigo)) {
            $this->errores[] = get_string('imp_codigo', 'local_aulasegura');
        }
        if (trim((string) $this->meta('titulo', '')) === '') {
            $this->errores[] = get_string('imp_titulo', 'local_aulasegura');
        }
        $duracion = (int) $this->meta('duracion', 0);
        if ($duracion < 30 || $duracion > 60) {
            $this->errores[] = get_string('imp_duracion', 'local_aulasegura');
        }
        if ((int) $this->meta('version', 1) < 1) {
            $this->errores[] = get_string('imp_version', 'local_aulasegura');
        }
        $nota = (int) $this->meta('nota_minima', 80);
        if ($nota < 50 || $nota > 100) {
            $this->errores[] = get_string('imp_nota', 'local_aulasegura');
        }
        $intentos = (int) $this->meta('intentos', 3);
        if ($intentos < 0 || $intentos > 10) {
            $this->errores[] = get_string('imp_intentos', 'local_aulasegura');
        }
        if ((int) $this->meta('validez_meses', 0) < 0 || (int) $this->meta('validez_meses', 0) > 120) {
            $this->errores[] = get_string('imp_validez', 'local_aulasegura');
        } else if ((int) $this->meta('validez_meses', 0) > 0 && !self::si_no($this->meta('repetible', 'no'))) {
            $this->errores[] = get_string('imp_validezrepetible', 'local_aulasegura');
        }
        $audiencia = trim((string) $this->meta('audiencia', 'todos'));
        if (
            !in_array(\core_text::strtolower($audiencia), ['todos', 'voluntario'], true)
                && \local_aulasegura\curso::departamentos($audiencia) === null
        ) {
            $this->errores[] = get_string('imp_audiencia', 'local_aulasegura');
        }
        if (self::si_no($this->meta('notificar', 'no'))) {
            $dest = \local_aulasegura\curso::destinatarios((string) $this->meta('destinatarios', ''));
            if (!$dest && !self::si_no($this->meta('notificar_responsable', 'no'))) {
                $this->errores[] = get_string('imp_destinatarios', 'local_aulasegura');
            }
        }
        if (!$this->lecciones) {
            $this->errores[] = get_string('imp_sinlecciones', 'local_aulasegura');
        }
        if (count($this->preguntas) < 5) {
            $this->errores[] = get_string('imp_pocaspreguntas', 'local_aulasegura');
        }
        foreach ($this->preguntas as $k => $p) {
            $num = $k + 1;
            $correctas = count(array_filter($p['opciones'], fn($o) => $o['correcta']));
            if (count($p['opciones']) < 2) {
                $this->errores[] = get_string('imp_pregopciones', 'local_aulasegura', $num);
            }
            if ($correctas < 1) {
                $this->errores[] = get_string('imp_pregsincorrecta', 'local_aulasegura', $num);
            }
            if ($correctas > 5) {
                $this->errores[] = get_string('imp_pregmuchas', 'local_aulasegura', $num);
            }
            if ($correctas === count($p['opciones']) && $correctas > 1) {
                $this->errores[] = get_string('imp_pregtodas', 'local_aulasegura', $num);
            }
        }
        $porintento = (int) $this->meta('preguntas', 0);
        if ($porintento < 0 || $porintento > count($this->preguntas)) {
            $this->errores[] = get_string('imp_preguntas', 'local_aulasegura');
        }
        $idioma = \core_text::strtolower(trim((string) $this->meta('idioma', 'es')));
        if (!\local_aulasegura\i18n::valido($idioma)) {
            $this->errores[] = get_string('imp_idioma', 'local_aulasegura', s($idioma));
        }
        foreach ($this->lecciones as $leccion) {
            if (isset($leccion['markdown'])) {
                $this->recoger_ficheros($leccion['markdown']);
            }
        }
        if ($this->directorio !== null) {
            $this->recoger_ficheros($this->introduccion);
        }
        $portada = trim((string) $this->meta('portada', ''));
        if ($portada !== '' && $this->directorio !== null) {
            $ruta = $this->resolver($portada);
            if ($ruta === null) {
                $this->errores[] = get_string('imp_ficherofalta', 'local_aulasegura', s($portada));
            } else if (!in_array(\core_text::strtolower(pathinfo($ruta, PATHINFO_EXTENSION)), self::IMAGENES, true)) {
                $this->errores[] = get_string('imp_ficherotipo', 'local_aulasegura', s($portada));
            } else {
                $this->portada = $ruta;
            }
        }
        $estimado = $this->minutos_estimados();
        if ($duracion >= 30 && ($estimado < $duracion * 0.5 || $estimado > $duracion * 1.5)) {
            $this->avisos[] = get_string('imp_estimacion', 'local_aulasegura', (object) ['estimado' => $estimado,
                'declarado' => $duracion]);
        }
    }

    /**
     * Recoge los ficheros referenciados.
     *
     * @param string $markdown
     */
    protected function recoger_ficheros(string $markdown): void {
        $refs = [];
        if (preg_match_all('/!\[[^\]]*\]\(([^)\s]+)/u', $markdown, $m)) {
            $refs = array_merge($refs, $m[1]);
        }
        if (preg_match_all('/(?<!!)\[[^\]]*\]\((media\/[^)\s]+)/u', $markdown, $m)) {
            $refs = array_merge($refs, $m[1]);
        }
        if (preg_match_all('/^:::(?:video|audio)\s+(\S+)/mu', $markdown, $m)) {
            $refs = array_merge($refs, $m[1]);
        }
        if (preg_match_all('/\b(?:src|href)="(media\/[^"]+)"/u', $markdown, $m)) {
            $refs = array_merge($refs, array_map('html_entity_decode', $m[1]));
        }
        foreach ($refs as $ref) {
            if (preg_match('#^https?://#i', $ref)) {
                continue;
            }
            $ruta = $this->resolver($ref);
            if ($ruta === null) {
                $this->errores[] = get_string('imp_ficherofalta', 'local_aulasegura', s($ref));
                continue;
            }
            $ext = \core_text::strtolower(pathinfo($ruta, PATHINFO_EXTENSION));
            if (!in_array($ext, self::MEDIA, true)) {
                $this->errores[] = get_string('imp_ficherotipo', 'local_aulasegura', s($ref));
                continue;
            }
            $this->ficheros[$ref] = $ruta;
        }
    }

    /**
     * Ruta real de un fichero del paquete, o null si no es válida.
     *
     * @param string $ref
     * @return string|null
     */
    public function resolver(string $ref): ?string {
        if ($this->directorio === null) {
            return null;
        }
        if (strpos($ref, '..') !== false || str_starts_with($ref, '/')) {
            return null;
        }
        $ruta = realpath($this->directorio . '/' . $ref);
        $base = realpath($this->directorio);
        if ($ruta === false || $base === false || !str_starts_with($ruta, $base . '/') || !is_file($ruta)) {
            return null;
        }
        return $ruta;
    }

    /**
     * Duración estimada según el texto.
     *
     * @return int
     */
    public function minutos_estimados(): int {
        $palabras = 0;
        $videos = 0;
        foreach ($this->lecciones as $l) {
            $medios = self::medios($l);
            $limpio = isset($l['markdown']) ? preg_replace('/^:::.*$/mu', '', $l['markdown']) : html_to_text($l['html'], 0, false);
            $palabras += count(preg_split('/\s+/u', trim(strip_tags($limpio)), -1, PREG_SPLIT_NO_EMPTY));
            $videos += $medios['videos'];
        }
        $porintento = (int) $this->meta('preguntas', 0) ?: count($this->preguntas);
        return (int) round($palabras / 130 + $videos * 4 + $porintento * 0.8);
    }

    /**
     * Número de imágenes, vídeos y audios de una lección.
     *
     * @param array $leccion
     * @return array
     */
    public static function medios(array $leccion): array {
        if (isset($leccion['markdown'])) {
            $md = $leccion['markdown'];
            return [
                'imagenes' => preg_match_all('/!\[[^\]]*\]\(/u', $md) + preg_match_all('/<img\b/i', $md),
                'videos' => preg_match_all('/^:::video\s+/mu', $md),
                'audios' => preg_match_all('/^:::audio\s+/mu', $md),
            ];
        }
        $html = (string) ($leccion['html'] ?? '');
        return [
            'imagenes' => preg_match_all('/<img\b/i', $html),
            'videos' => preg_match_all('/<video\b|<iframe\b/i', $html) + preg_match_all('/<a\b[^>]*href="[^"]+\.(mp4|webm|m4v)"/i', $html),
            'audios' => preg_match_all('/<audio\b/i', $html) + preg_match_all('/<a\b[^>]*href="[^"]+\.(mp3|ogg)"/i', $html),
        ];
    }

    /**
     * Resumen para la vista previa.
     *
     * @return array
     */
    public function resumen(): array {
        return [
            'codigo' => $this->meta('codigo', ''),
            'titulo' => $this->meta('titulo', ''),
            'idiomas' => implode(', ', $this->idiomas()),
            'version' => (int) $this->meta('version', 1),
            'duracion' => (int) $this->meta('duracion', 0),
            'estimado' => $this->minutos_estimados(),
            'lecciones' => count($this->lecciones),
            'preguntas' => count($this->preguntas),
            'ficheros' => count($this->ficheros),
        ];
    }
}
