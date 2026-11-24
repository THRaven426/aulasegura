<?php

namespace local_aulasegura\importador;

defined('MOODLE_INTERNAL') || die();

class paquete {

    const CLAVES = ['codigo', 'titulo', 'categoria', 'version', 'duracion', 'repetible', 'validez_meses', 'audiencia',
        'notificar', 'destinatarios', 'notificar_responsable', 'nota_minima', 'intentos', 'preguntas', 'autor'];
    const MEDIA = ['mp4', 'webm', 'm4v', 'mp3', 'ogg', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'pdf'];
    const MAX_ENTRADAS = 2000;
    const MAX_BYTES = 4294967296;
    const BLOQUES = ['aviso', 'importante', 'consejo', 'ejemplo', 'nota'];
    const TITULOS_CUESTIONARIO = ['cuestionario', 'evaluacion', 'evaluación', 'evaluación final', 'evaluacion final', 'test'];

    public $directorio;
    public $meta = [];
    public $introduccion = '';
    public $lecciones = [];
    public $preguntas = [];
    public $errores = [];
    public $avisos = [];
    public $ficheros = [];

    public static function desde_directorio(string $directorio): self {
        $p = new self();
        $p->directorio = rtrim($directorio, '/');
        $fichero = $p->directorio . '/curso.md';
        if (!is_readable($fichero)) {
            $p->errores[] = get_string('imp_sincursomd', 'local_aulasegura');
            return $p;
        }
        $p->analizar(file_get_contents($fichero));
        return $p;
    }

    public static function desde_zip(string $zip): self {
        $destino = make_request_directory();
        $packer = get_file_packer('application/zip');
        $contenido = $packer->list_files($zip);
        $total = 0;
        foreach ($contenido ?: [] as $entrada) {
            $total += $entrada->is_directory ? 0 : (int) $entrada->size;
        }
        if (is_array($contenido) && (count($contenido) > self::MAX_ENTRADAS || $total > self::MAX_BYTES)) {
            $p = new self();
            $p->errores[] = get_string('imp_zipgrande', 'local_aulasegura',
                (object) ['entradas' => self::MAX_ENTRADAS, 'mb' => self::MAX_BYTES / 1048576]);
            return $p;
        }
        $resultado = $packer->extract_to_pathname($zip, $destino);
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

    public function valido(): bool {
        return empty($this->errores);
    }

    public function meta(string $clave, $defecto = null) {
        return array_key_exists($clave, $this->meta) && $this->meta[$clave] !== '' ? $this->meta[$clave] : $defecto;
    }

    public static function si_no($valor): int {
        $v = \core_text::strtolower(trim((string) $valor));
        return in_array($v, ['si', 'sí', 's', 'yes', 'y', 'true', '1'], true) ? 1 : 0;
    }

    protected function analizar(string $texto): void {
        $texto = str_replace(["\r\n", "\r"], "\n", $texto);
        if (substr($texto, 0, 3) === "\xEF\xBB\xBF") {
            $texto = substr($texto, 3);
        }
        $lineas = explode("\n", $texto);
        $i = 0;
        if (trim($lineas[0] ?? '') !== '---') {
            $this->errores[] = get_string('imp_sincabecera', 'local_aulasegura');
            return;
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
            return;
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
        $this->validar();
    }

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

    protected function validar(): void {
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
        if (!in_array(\core_text::strtolower($audiencia), ['todos', 'voluntario'], true)
                && \local_aulasegura\curso::departamentos($audiencia) === null) {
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
        foreach ($this->lecciones as $leccion) {
            $this->recoger_ficheros($leccion['markdown']);
        }
        $this->recoger_ficheros($this->introduccion);
        $estimado = $this->minutos_estimados();
        if ($duracion >= 30 && ($estimado < $duracion * 0.5 || $estimado > $duracion * 1.5)) {
            $this->avisos[] = get_string('imp_estimacion', 'local_aulasegura', (object) ['estimado' => $estimado,
                'declarado' => $duracion]);
        }
    }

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

    public function resolver(string $ref): ?string {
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

    public function minutos_estimados(): int {
        $palabras = 0;
        $videos = 0;
        foreach ($this->lecciones as $l) {
            $limpio = preg_replace('/^:::.*$/mu', '', $l['markdown']);
            $palabras += count(preg_split('/\s+/u', trim(strip_tags($limpio)), -1, PREG_SPLIT_NO_EMPTY));
            $videos += preg_match_all('/^:::video\s+/mu', $l['markdown']);
        }
        $porintento = (int) $this->meta('preguntas', 0) ?: count($this->preguntas);
        return (int) round($palabras / 130 + $videos * 4 + $porintento * 0.8);
    }

    public function resumen(): array {
        return [
            'codigo' => $this->meta('codigo', ''),
            'titulo' => $this->meta('titulo', ''),
            'version' => (int) $this->meta('version', 1),
            'duracion' => (int) $this->meta('duracion', 0),
            'estimado' => $this->minutos_estimados(),
            'lecciones' => count($this->lecciones),
            'preguntas' => count($this->preguntas),
            'ficheros' => count($this->ficheros),
        ];
    }
}
