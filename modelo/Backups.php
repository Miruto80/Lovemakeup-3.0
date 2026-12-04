<?php

namespace LoveMakeup\Proyecto\Modelo;

use LoveMakeup\Proyecto\Config\Conexion;
use PDO;
use RuntimeException;
use Throwable;

class Backups extends Conexion
{
    private const TAMANO_MAXIMO_IMPORTACION = 52428800;
    private const TAMANO_MAXIMO_SQL = 536870912;
    private const TAMANO_MAXIMO_SENTENCIA = 16777216;

    private $directorio;

    public function __construct()
    {
        parent::__construct();
        $this->directorio = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'backups';
    }

    public static function obtenerTipoProgramado(\DateTimeInterface $fecha, ?array $cronograma = null): string
    {
        $cronograma = self::obtenerMapaCronograma($cronograma);
        $dia = (int) $fecha->format('w');
        return self::validarTipoCronograma($cronograma[$dia] ?? null, $dia);
    }

    public static function requiereOmitirGtids(string $versionServidor): bool
    {
        return stripos($versionServidor, 'mariadb') === false;
    }

    public static function obtenerCronograma(): array
    {
        $dias = [
            0 => 'Domingo',
            1 => 'Lunes',
            2 => 'Martes',
            3 => 'Miércoles',
            4 => 'Jueves',
            5 => 'Viernes',
            6 => 'Sábado',
        ];
        $cronograma = self::obtenerMapaCronograma();
        $resultado = [];
        foreach ($dias as $numero => $nombre) {
            $resultado[$nombre] = self::validarTipoCronograma($cronograma[$numero] ?? null, $numero);
        }

        return $resultado;
    }

    public static function obtenerFechaFullBase(\DateTimeInterface $fecha, ?array $cronograma = null): ?string
    {
        $cronograma = self::obtenerMapaCronograma($cronograma);
        $fechaActual = \DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $fecha->format('Y-m-d'),
            $fecha->getTimezone()
        );
        if ($fechaActual === false) {
            throw new RuntimeException('No se pudo determinar la fecha base del respaldo full.');
        }

        for ($diasAtras = 1; $diasAtras <= 7; $diasAtras++) {
            $fechaAnterior = $fechaActual->modify('-' . $diasAtras . ' days');
            if (self::validarTipoCronograma($cronograma[(int) $fechaAnterior->format('w')] ?? null, (int) $fechaAnterior->format('w')) === 'FULL') {
                return $fechaAnterior->format('Y-m-d');
            }
        }

        return null;
    }

    public static function esFechaFullCadenaCompatible(
        string $fechaCadena,
        string $fechaFullProgramada,
        \DateTimeInterface $fechaActual
    ): bool {
        foreach ([$fechaCadena, $fechaFullProgramada] as $fecha) {
            $fechaParseada = \DateTimeImmutable::createFromFormat('!Y-m-d', $fecha, $fechaActual->getTimezone());
            if ($fechaParseada === false || $fechaParseada->format('Y-m-d') !== $fecha) {
                return false;
            }
        }

        return $fechaCadena >= $fechaFullProgramada
            && $fechaCadena <= $fechaActual->format('Y-m-d');
    }

    private static function obtenerMapaCronograma(?array $cronograma = null): array
    {
        if ($cronograma === null) {
            if (!defined('BACKUP_SCHEDULE')) {
                throw new RuntimeException('No se cargó la configuración semanal de respaldos.');
            }
            $cronograma = BACKUP_SCHEDULE;
        }
        if (count($cronograma) !== 7) {
            throw new RuntimeException('El cronograma de respaldos debe configurar los siete días de la semana.');
        }
        for ($dia = 0; $dia <= 6; $dia++) {
            self::validarTipoCronograma($cronograma[$dia] ?? null, $dia);
        }

        return $cronograma;
    }

    private static function validarTipoCronograma($tipo, int $dia): string
    {
        $nombresDias = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
        $tipo = is_string($tipo) ? strtoupper(trim($tipo)) : '';
        if (!in_array($tipo, ['FULL', 'INCREMENTAL'], true)) {
            throw new RuntimeException(
                'Tipo de respaldo inválido para ' . $nombresDias[$dia] . '. Use FULL o INCREMENTAL.'
            );
        }

        return $tipo;
    }

    public function listarBackups(): array
    {
        if (!is_dir($this->directorio)) {
            return [];
        }
        if (!is_readable($this->directorio)) {
            throw new RuntimeException('La carpeta de respaldos no tiene permisos de lectura.');
        }

        $archivos = @scandir($this->directorio);
        if ($archivos === false) {
            throw new RuntimeException('No se pudo consultar la carpeta de respaldos.');
        }

        $respaldos = [];
        foreach ($archivos as $nombre) {
            $datos = $this->interpretarNombreBackup($nombre);
            if ($datos === null) {
                continue;
            }

            $ruta = $this->obtenerRutaBackup($nombre);
            if ($ruta === null) {
                continue;
            }

            $tamano = filesize($ruta);
            $modificado = filemtime($ruta);
            if ($tamano === false || $modificado === false) {
                throw new RuntimeException('No se pudo obtener la información de un respaldo.');
            }

            $respaldos[] = [
                'nombre' => $nombre,
                'base_datos' => $datos['base_datos'],
                'tipo' => $datos['tipo'],
                'fecha' => $datos['fecha'],
                'tamano_bytes' => $tamano,
                '_modificado' => $modificado,
            ];
        }

        usort($respaldos, static function (array $a, array $b): int {
            $ordenFecha = strcmp($b['fecha'], $a['fecha']);
            return $ordenFecha !== 0 ? $ordenFecha : $b['_modificado'] <=> $a['_modificado'];
        });

        foreach ($respaldos as &$respaldo) {
            unset($respaldo['_modificado']);
        }
        unset($respaldo);

        return $respaldos;
    }

    public function obtenerUltimoBackup(): ?array
    {
        if (!is_dir($this->directorio)) {
            return null;
        }
        if (!is_readable($this->directorio)) {
            throw new RuntimeException('La carpeta de respaldos no tiene permisos de lectura.');
        }

        $archivos = @scandir($this->directorio);
        if ($archivos === false) {
            throw new RuntimeException('No se pudo consultar la carpeta de respaldos.');
        }

        $ultimo = null;
        $ultimaModificacion = 0;
        foreach ($archivos as $nombre) {
            $datos = $this->interpretarNombreBackup($nombre);
            if ($datos === null) {
                continue;
            }

            $ruta = $this->obtenerRutaBackup($nombre);
            if ($ruta === null) {
                continue;
            }

            $modificado = filemtime($ruta);
            if ($modificado === false) {
                throw new RuntimeException('No se pudo determinar la fecha de un archivo de respaldo.');
            }

            if (
                $ultimo === null
                || strcmp($datos['fecha'], $ultimo['fecha']) > 0
                || ($datos['fecha'] === $ultimo['fecha'] && $modificado > $ultimaModificacion)
            ) {
                $ultimo = [
                    'nombre' => $nombre,
                    'base_datos' => $datos['base_datos'],
                    'tipo' => $datos['tipo'],
                    'fecha' => $datos['fecha'],
                    'ruta' => $ruta,
                ];
                $ultimaModificacion = $modificado;
            }
        }

        if ($ultimo === null) {
            return null;
        }

        $tamano = filesize($ultimo['ruta']);
        if ($tamano === false) {
            throw new RuntimeException('No se pudo obtener el tamaño del último respaldo.');
        }

        unset($ultimo['ruta']);
        $ultimo['tamano_bytes'] = $tamano;
        return $ultimo;
    }

    public function obtenerRutaBackup(string $nombre): ?string
    {
        if (basename($nombre) !== $nombre || $this->interpretarNombreBackup($nombre) === null) {
            return null;
        }

        $candidato = $this->directorio . DIRECTORY_SEPARATOR . $nombre;
        if (is_link($candidato)) {
            return null;
        }

        $ruta = realpath($candidato);
        $directorioReal = realpath($this->directorio);
        if ($ruta === false || $directorioReal === false || !is_file($ruta) || dirname($ruta) !== $directorioReal) {
            return null;
        }

        return $ruta;
    }

    public function importarBackup(string $ruta, string $baseDatos): array
    {
        if (!in_array($baseDatos, $this->obtenerBasesDatos(), true)) {
            throw new RuntimeException('La base de datos de destino no está configurada.');
        }
        if (!is_file($ruta) || !is_readable($ruta)) {
            throw new RuntimeException('No se puede leer el archivo de respaldo.');
        }
        $tamano = filesize($ruta);
        if ($tamano === false || $tamano > self::TAMANO_MAXIMO_IMPORTACION) {
            throw new RuntimeException('El respaldo supera el tamaño máximo permitido de 50 MB.');
        }

        $this->asegurarDirectorio();
        $lockPath = $this->directorio . DIRECTORY_SEPARATOR . '.application-write.lock';
        $markerPath = $this->directorio . DIRECTORY_SEPARATOR . '.backup-running';
        $lock = @fopen($lockPath, 'c');
        if ($lock === false) {
            throw new RuntimeException('No se pudo abrir el bloqueo de escrituras de la aplicación.');
        }

        $marker = @fopen($markerPath, 'x');
        if ($marker === false) {
            fclose($lock);
            throw new RuntimeException('Ya hay otra operación de base de datos en ejecución.');
        }
        fwrite($marker, (string) getmypid());
        fclose($marker);

        $bloqueoAdquirido = false;
        $conexion = null;
        $importacionCompletada = false;
        try {
            if (!flock($lock, LOCK_EX)) {
                throw new RuntimeException('No se pudo bloquear temporalmente las escrituras de la aplicación.');
            }
            $bloqueoAdquirido = true;

            $conteos = ['drop_table' => 0, 'create_table' => 0];
            $this->recorrerSentenciasBackup($ruta, static function (string $sentencia) use (&$conteos): void {
                $tipo = self::clasificarSentenciaImportacion($sentencia);
                if ($tipo === 'drop_table' || $tipo === 'create_table') {
                    $conteos[$tipo]++;
                }
            });
            if ($conteos['drop_table'] === 0 || $conteos['create_table'] === 0) {
                throw new RuntimeException('El archivo no contiene un respaldo FULL válido con tablas para restaurar.');
            }

            $conexion = $baseDatos === DB_NAME_1 ? $this->getConex1() : $this->getConex2();
            $ejecutadas = 0;
            $numeroSentencia = 0;
            $this->recorrerSentenciasBackup($ruta, static function (string $sentencia) use (
                $conexion,
                &$ejecutadas,
                &$numeroSentencia
            ): void {
                $tipo = self::clasificarSentenciaImportacion($sentencia);
                if ($tipo === 'skip') {
                    return;
                }
                $numeroSentencia++;
                try {
                    $conexion->exec(self::quitarDefinerDeSentencia($sentencia));
                } catch (\PDOException $e) {
                    throw new RuntimeException(
                        'Falló la sentencia SQL número ' . $numeroSentencia
                            . '; la base de datos podría haber quedado parcialmente restaurada.',
                        0,
                        $e
                    );
                }
                $ejecutadas++;
            });

            $importacionCompletada = true;
            return [
                'statements' => $ejecutadas,
                'tables' => $conteos['create_table'],
                'database' => $baseDatos,
            ];
        } finally {
            if (!$importacionCompletada && $conexion instanceof PDO) {
                try {
                    $conexion->exec('UNLOCK TABLES');
                } catch (\PDOException $e) {
                    error_log('No se pudieron liberar las tablas tras fallar la importación: ' . $e->getMessage());
                }
            }
            if (is_file($markerPath) && !@unlink($markerPath)) {
                error_log('No se pudo eliminar el indicador de mantenimiento de la importación.');
            }
            if ($bloqueoAdquirido) {
                flock($lock, LOCK_UN);
            }
            fclose($lock);
        }
    }

    public static function clasificarSentenciaImportacion(string $sentencia): string
    {
        $sql = preg_replace_callback(
            '/\/\*!(?:\d{5,6})?\s*(.*?)\*\//s',
            static function (array $coincidencia): string {
                return $coincidencia[1];
            },
            trim($sentencia)
        );
        if (!is_string($sql)) {
            throw new RuntimeException('No se pudo interpretar una sentencia del respaldo.');
        }

        while (true) {
            $sql = ltrim($sql);
            if (preg_match('/^(?:--[^\r\n]*(?:\r?\n|$)|\#[^\r\n]*(?:\r?\n|$)|\/\*.*?\*\/)/s', $sql, $coincidencia)) {
                $sql = substr($sql, strlen($coincidencia[0]));
                continue;
            }
            break;
        }
        $sql = trim($sql);
        if ($sql === '') {
            return 'skip';
        }

        if (preg_match('/^(?:CREATE\s+DATABASE\b|USE\b)/i', $sql)) {
            return 'skip';
        }
        if (
            preg_match(
                '/^(?:DROP\s+TABLE\s+IF\s+EXISTS|CREATE\s+TABLE|INSERT\s+INTO|REPLACE\s+INTO|ALTER\s+TABLE|LOCK\s+TABLES)\s+(?:`[^`]+`|[A-Za-z0-9_$]+)\s*\./i',
                $sql
            )
            || preg_match(
                '/^(?:DROP\s+(?:VIEW|TRIGGER|PROCEDURE|FUNCTION|EVENT)\s+IF\s+EXISTS|CREATE\s+(?:(?:ALGORITHM\s*=\s*[A-Z_]+\s+)?(?:DEFINER\s*=\s*(?:`[^`]*`@`[^`]*`|[^\s]+)\s+)?(?:SQL\s+SECURITY\s+(?:DEFINER|INVOKER)\s+)?)(?:VIEW|TRIGGER|PROCEDURE|FUNCTION|EVENT))\s+(?:`[^`]+`|[A-Za-z0-9_$]+)\s*\./i',
                $sql
            )
        ) {
            throw new RuntimeException('El respaldo contiene una referencia a otra base de datos.');
        }
        if (preg_match('/^DROP\s+TABLE\s+IF\s+EXISTS\b/i', $sql)) {
            return 'drop_table';
        }
        if (preg_match('/^CREATE\s+TABLE\b/i', $sql)) {
            return 'create_table';
        }

        $permitidas = [
            '/^SET\s+(?!(?:GLOBAL|PERSIST)\b)/i',
            '/^LOCK\s+TABLES\b/i',
            '/^UNLOCK\s+TABLES\b/i',
            '/^INSERT\s+INTO\b/i',
            '/^REPLACE\s+INTO\b/i',
            '/^ALTER\s+TABLE\b/i',
            '/^DROP\s+(?:VIEW|TRIGGER|PROCEDURE|FUNCTION|EVENT)\s+IF\s+EXISTS\b/i',
            '/^CREATE\s+(?:(?:ALGORITHM\s*=\s*[A-Z_]+\s+)?(?:DEFINER\s*=\s*(?:`[^`]*`@`[^`]*`|[^\s]+)\s+)?(?:SQL\s+SECURITY\s+(?:DEFINER|INVOKER)\s+)?)(?:VIEW|TRIGGER|PROCEDURE|FUNCTION|EVENT)\b/i',
            '/^(?:START\s+TRANSACTION|COMMIT|ROLLBACK)\b/i',
        ];
        foreach ($permitidas as $patron) {
            if (preg_match($patron, $sql)) {
                return 'execute';
            }
        }

        throw new RuntimeException('El respaldo contiene una sentencia SQL no permitida.');
    }

    private static function quitarDefinerDeSentencia(string $sentencia): string
    {
        return preg_replace_callback(
            '/^(\s*CREATE\b.*?\b(?:VIEW|TRIGGER|PROCEDURE|FUNCTION|EVENT)\b)/is',
            static function (array $coincidencia): string {
                return (string) preg_replace(
                    '/\s+DEFINER\s*=\s*(?:`[^`]*`@`[^`]*`|[^\s]+)\s*/i',
                    ' ',
                    $coincidencia[1]
                );
            },
            $sentencia
        ) ?? $sentencia;
    }

    private function recorrerSentenciasBackup(string $ruta, callable $procesar): int
    {
        $gzip = @gzopen($ruta, 'rb');
        if ($gzip === false) {
            throw new RuntimeException('El archivo no es un respaldo gzip válido.');
        }

        try {
            $cabecera = [];
            for ($linea = 0; $linea < 4; $linea++) {
                $contenido = @gzgets($gzip);
                if (!is_string($contenido)) {
                    throw new RuntimeException('El archivo no contiene los metadatos de un respaldo FULL.');
                }
                $cabecera[] = trim($contenido);
            }
            if (
                $cabecera[0] !== '-- LoveMakeup database backup'
                || !preg_match('/^-- database: [A-Za-z0-9_]+$/D', $cabecera[1])
                || $cabecera[2] !== '-- type: FULL'
                || strpos($cabecera[3], '-- created: ') !== 0
            ) {
                throw new RuntimeException('Solo se pueden importar respaldos FULL creados por LoveMakeup.');
            }

            $delimitador = ';';
            $sentencia = '';
            $comillas = null;
            $comentarioLinea = false;
            $comentarioBloque = false;
            $totalBytes = array_sum(array_map('strlen', $cabecera));
            $cantidad = 0;

            while (($linea = @gzgets($gzip, self::TAMANO_MAXIMO_SENTENCIA + 2)) !== false) {
                $totalBytes += strlen($linea);
                if ($totalBytes > self::TAMANO_MAXIMO_SQL) {
                    throw new RuntimeException('El respaldo descomprimido supera el tamaño máximo de 512 MB.');
                }

                $directiva = rtrim($linea, "\r\n");
                if (
                    $comillas === null
                    && !$comentarioLinea
                    && !$comentarioBloque
                    && trim($sentencia) === ''
                    && preg_match('/^\s*DELIMITER\s+(\S+)\s*$/i', $directiva, $coincidencia)
                ) {
                    $delimitador = $coincidencia[1];
                    if (strlen($delimitador) > 16) {
                        throw new RuntimeException('El respaldo contiene un delimitador SQL inválido.');
                    }
                    continue;
                }

                $longitud = strlen($linea);
                for ($indice = 0; $indice < $longitud;) {
                    if (
                        $comillas === null
                        && !$comentarioLinea
                        && !$comentarioBloque
                        && substr($linea, $indice, strlen($delimitador)) === $delimitador
                    ) {
                        $sql = trim($sentencia);
                        if ($sql !== '') {
                            $procesar($sql);
                            $cantidad++;
                        }
                        $sentencia = '';
                        $indice += strlen($delimitador);
                        continue;
                    }

                    $caracter = $linea[$indice];
                    $siguiente = $indice + 1 < $longitud ? $linea[$indice + 1] : '';
                    $sentencia .= $caracter;

                    if ($comentarioLinea) {
                        if ($caracter === "\n") {
                            $comentarioLinea = false;
                        }
                        $indice++;
                    } elseif ($comentarioBloque) {
                        if ($caracter === '*' && $siguiente === '/') {
                            $sentencia .= '/';
                            $comentarioBloque = false;
                            $indice += 2;
                        } else {
                            $indice++;
                        }
                    } elseif ($comillas !== null) {
                        if ($caracter === '\\' && $siguiente !== '') {
                            $sentencia .= $siguiente;
                            $indice += 2;
                        } elseif ($caracter === $comillas && $siguiente === $comillas) {
                            $sentencia .= $siguiente;
                            $indice += 2;
                        } else {
                            if ($caracter === $comillas) {
                                $comillas = null;
                            }
                            $indice++;
                        }
                    } elseif (($caracter === '-' && $siguiente === '-' && (
                        $indice + 2 >= $longitud || ord($linea[$indice + 2]) <= 32
                    )) || $caracter === '#') {
                        $comentarioLinea = true;
                        if ($caracter === '-') {
                            $sentencia .= '-';
                            $indice += 2;
                        } else {
                            $indice++;
                        }
                    } elseif ($caracter === '/' && $siguiente === '*') {
                        $sentencia .= '*';
                        $comentarioBloque = true;
                        $indice += 2;
                    } elseif ($caracter === "'" || $caracter === '"' || $caracter === '`') {
                        $comillas = $caracter;
                        $indice++;
                    } else {
                        $indice++;
                    }

                    if (strlen($sentencia) > self::TAMANO_MAXIMO_SENTENCIA) {
                        throw new RuntimeException('Una sentencia SQL del respaldo supera el tamaño máximo de 16 MB.');
                    }
                }
            }

            if (!gzeof($gzip)) {
                throw new RuntimeException('No se pudo leer completamente el archivo de respaldo.');
            }
            if ($comillas !== null || $comentarioBloque) {
                throw new RuntimeException('El respaldo termina con una sentencia SQL incompleta.');
            }
            if (trim($sentencia) !== '') {
                if (self::clasificarSentenciaImportacion($sentencia) !== 'skip') {
                    throw new RuntimeException('El respaldo termina con una sentencia SQL sin delimitador.');
                }
            }

            return $cantidad;
        } finally {
            gzclose($gzip);
        }
    }

    public function obtenerUltimaEjecucion(): array
    {
        $this->asegurarDirectorio();
        $estado = $this->leerJson($this->directorio . DIRECTORY_SEPARATOR . '.last-run.json');

        return $estado ?? [
            'status' => 'never',
            'message' => 'Aún no se ha ejecutado un respaldo.',
        ];
    }

    public function ejecutarProgramado(): array
    {
        $this->asegurarDirectorio();
        $lockPath = $this->directorio . DIRECTORY_SEPARATOR . '.application-write.lock';
        $markerPath = $this->directorio . DIRECTORY_SEPARATOR . '.backup-running';
        $chainStatePath = $this->directorio . DIRECTORY_SEPARATOR . '.chain-state.json';
        $lock = @fopen($lockPath, 'c');
        if ($lock === false) {
            throw new RuntimeException('No se pudo abrir el bloqueo de escrituras de la aplicación.');
        }

        $bloqueoAdquirido = false;
        $markerCreado = false;
        $optionFile = null;
        $temporales = [];
        $finales = [];
        $cadenaCapturada = false;
        $snapshotCadenaTomado = false;
        $estadoCadenaAnterior = null;
        $reportarError = true;

        try {
            $marker = @fopen($markerPath, 'x');
            if ($marker === false) {
                if (!flock($lock, LOCK_EX | LOCK_NB)) {
                    $reportarError = false;
                    throw new RuntimeException('Ya hay otro respaldo en ejecución.');
                }
                $bloqueoAdquirido = true;
                if (!@unlink($markerPath)) {
                    throw new RuntimeException('No se pudo limpiar el indicador de un respaldo anterior.');
                }
                $marker = @fopen($markerPath, 'x');
                if ($marker === false) {
                    throw new RuntimeException('No se pudo crear el indicador de respaldo.');
                }
            }

            fwrite($marker, (string) getmypid());
            fclose($marker);
            $markerCreado = true;

            if (!$bloqueoAdquirido) {
                if (!flock($lock, LOCK_EX)) {
                    throw new RuntimeException('No se pudo bloquear temporalmente las escrituras de la aplicación.');
                }
                $bloqueoAdquirido = true;
            }

            $this->escribirJsonAtomico(
                $this->directorio . DIRECTORY_SEPARATOR . '.last-run.json',
                ['status' => 'running', 'started_at' => date(DATE_ATOM)]
            );
            $cadenaCapturada = is_file($chainStatePath);
            if ($cadenaCapturada) {
                $estadoCadenaAnterior = file_get_contents($chainStatePath);
                if ($estadoCadenaAnterior === false) {
                    throw new RuntimeException('No se pudo leer el punto de control incremental anterior.');
                }
            }
            $snapshotCadenaTomado = true;

            $bases = $this->obtenerBasesDatos();
            $dumpTool = $this->buscarEjecutable('MYSQLDUMP_PATH', ['mysqldump', 'mariadb-dump']);
            $tipo = self::obtenerTipoProgramado(new \DateTimeImmutable('now'));
            if ($tipo === 'FULL') {
                $archivos = $this->crearFull($bases, $dumpTool, $temporales, $finales);
            } else {
                $optionFile = $this->crearArchivoCredenciales(DB_USER);
                $this->validarFormatoBinlog();
                $binlogTool = $this->buscarEjecutable('MYSQLBINLOG_PATH', ['mysqlbinlog', 'mariadb-binlog']);
                $archivos = $this->crearIncrementales($bases, $binlogTool, $optionFile, $temporales, $finales);
            }

            if (!@unlink($markerPath)) {
                throw new RuntimeException('No se pudo liberar el indicador de mantenimiento de respaldos.');
            }
            $markerCreado = false;

            $resultado = [
                'status' => 'success',
                'type' => $tipo,
                'finished_at' => date(DATE_ATOM),
                'files' => $archivos,
                'message' => 'Respaldo completado correctamente.',
            ];
            $this->escribirJsonAtomico($this->directorio . DIRECTORY_SEPARATOR . '.last-run.json', $resultado);

            return $resultado;
        } catch (Throwable $e) {
            foreach (array_merge($temporales, $finales) as $ruta) {
                if (is_file($ruta)) {
                    @unlink($ruta);
                }
            }

            if ($snapshotCadenaTomado) {
                if ($cadenaCapturada) {
                    try {
                        $this->escribirTextoAtomico($chainStatePath, $estadoCadenaAnterior);
                    } catch (Throwable $estadoException) {
                        error_log('No se pudo restaurar el punto de control incremental: ' . $estadoException->getMessage());
                    }
                } elseif (is_file($chainStatePath)) {
                    @unlink($chainStatePath);
                }
            }

            if ($reportarError) {
                $estadoError = [
                    'status' => 'failed',
                    'finished_at' => date(DATE_ATOM),
                    'message' => $e->getMessage(),
                ];
                try {
                    $this->escribirJsonAtomico($this->directorio . DIRECTORY_SEPARATOR . '.last-run.json', $estadoError);
                } catch (Throwable $estadoException) {
                    error_log('No se pudo guardar el estado del respaldo: ' . $estadoException->getMessage());
                }
            }

            throw $e;
        } finally {
            if ($optionFile !== null && is_file($optionFile)) {
                @unlink($optionFile);
            }
            if ($markerCreado && is_file($markerPath)) {
                if (!@unlink($markerPath)) {
                    error_log('No se pudo eliminar el indicador de mantenimiento de respaldos.');
                }
            }
            if ($bloqueoAdquirido) {
                flock($lock, LOCK_UN);
            }
            fclose($lock);
        }
    }

    private function crearFull(array $bases, string $dumpTool, array &$temporales, array &$finales): array
    {
        $marcaTiempo = date('Y-m-d_H-i-s');
        $generados = [];

        foreach ($bases as $base) {
            $nombre = $this->nombreBackup($base, 'FULL', $marcaTiempo);
            $destino = $this->directorio . DIRECTORY_SEPARATOR . $nombre;
            $temporal = $destino . '.part';
            $temporales[] = $temporal;

            $optionFile = $this->crearArchivoCredenciales($this->obtenerUsuarioBase($base));
            try {
                $comando = [
                    $dumpTool,
                    '--defaults-extra-file=' . $optionFile,
                    '--single-transaction',
                    '--routines',
                    '--triggers',
                    '--events',
                    '--hex-blob',
                    '--default-character-set=utf8mb4',
                    '--databases',
                    $base,
                ];
                $cabecera = sprintf(
                    "-- LoveMakeup database backup\n-- database: %s\n-- type: FULL\n-- created: %s\n\n",
                    $base,
                    date(DATE_ATOM)
                );
                $this->ejecutarComandoComprimido($comando, $temporal, $cabecera);
            } finally {
                if (is_file($optionFile) && !@unlink($optionFile)) {
                    error_log('No se pudo eliminar el archivo temporal de credenciales del respaldo.');
                }
            }
            $generados[] = ['temporal' => $temporal, 'destino' => $destino, 'nombre' => $nombre];
        }

        $posicion = $this->obtenerPosicionBinlogOpcional();
        foreach ($generados as $archivo) {
            if (!@rename($archivo['temporal'], $archivo['destino'])) {
                throw new RuntimeException('No se pudo publicar un respaldo completo.');
            }
            $finales[] = $archivo['destino'];
        }

        $this->escribirJsonAtomico($this->directorio . DIRECTORY_SEPARATOR . '.chain-state.json', [
            'full_date' => date('Y-m-d'),
            'file' => $posicion['file'] ?? null,
            'position' => $posicion['position'] ?? null,
            'full_files' => array_column($generados, 'nombre'),
            'incremental_files' => [],
        ]);

        return array_column($generados, 'nombre');
    }

    private function obtenerPosicionBinlogOpcional(): ?array
    {
        try {
            $consulta = $this->getConex1()->query("SHOW VARIABLES LIKE 'log_bin'");
            $logBin = $consulta->fetch();
            if (!is_array($logBin) || strtoupper((string) ($logBin['Value'] ?? '')) !== 'ON') {
                error_log('Respaldo FULL creado sin punto de control: los binlogs no están habilitados.');
                return null;
            }

            return $this->obtenerPosicionBinlog();
        } catch (\PDOException | RuntimeException $e) {
            error_log('Respaldo FULL creado sin punto de control de binlog: ' . $e->getMessage());
            return null;
        }
    }

    private function crearIncrementales(array $bases, string $binlogTool, string $optionFile, array &$temporales, array &$finales): array
    {
        $estado = $this->leerJson($this->directorio . DIRECTORY_SEPARATOR . '.chain-state.json');
        $hoy = new \DateTimeImmutable('today');
        $fechaFullEsperada = self::obtenerFechaFullBase($hoy);
        if ($fechaFullEsperada === null) {
            throw new RuntimeException('No hay un día FULL configurado en los últimos siete días; no se puede continuar la cadena incremental.');
        }
        $fechaFullCadena = is_array($estado) && is_string($estado['full_date'] ?? null)
            ? $estado['full_date']
            : '';
        if (
            !is_array($estado)
            || !self::esFechaFullCadenaCompatible($fechaFullCadena, $fechaFullEsperada, $hoy)
        ) {
            throw new RuntimeException(
                'No existe un respaldo FULL válido del ' . $fechaFullEsperada . ' o posterior para la cadena incremental.'
            );
        }
        if (!is_array($estado['full_files'] ?? null) || !is_array($estado['incremental_files'] ?? null)) {
            throw new RuntimeException('El manifiesto de la cadena incremental está dañado.');
        }
        $archivosDeCadena = array_merge($estado['full_files'], $estado['incremental_files']);
        if ($archivosDeCadena === []) {
            throw new RuntimeException('El manifiesto de la cadena está vacío; no se puede garantizar la restauración.');
        }
        foreach ($archivosDeCadena as $nombreBackup) {
            if (!is_string($nombreBackup) || $this->obtenerRutaBackup($nombreBackup) === null) {
                throw new RuntimeException('Falta un archivo de la cadena de respaldos; el incremental se canceló.');
            }
        }
        $fullPorBase = array_fill_keys($bases, false);
        foreach ($estado['full_files'] as $nombreBackup) {
            $datosFull = is_string($nombreBackup) ? $this->interpretarNombreBackup($nombreBackup) : null;
            if (
                $datosFull !== null
                && $datosFull['tipo'] === 'FULL'
                && substr($datosFull['fecha'], 0, 10) === $fechaFullCadena
                && array_key_exists($datosFull['base_datos'], $fullPorBase)
            ) {
                $fullPorBase[$datosFull['base_datos']] = true;
            }
        }
        if (in_array(false, $fullPorBase, true)) {
            throw new RuntimeException('La cadena no contiene el respaldo FULL válido para ambas bases de datos.');
        }

        $inicioFile = $estado['file'] ?? '';
        $inicioPosicion = filter_var($estado['position'] ?? null, FILTER_VALIDATE_INT);
        if (!is_string($inicioFile)) {
            throw new RuntimeException('El punto de control incremental está dañado.');
        }
        if ($inicioFile === '' || $inicioPosicion === false || $inicioPosicion < 4) {
            throw new RuntimeException('El respaldo FULL no tiene un punto de control de binlog; no se puede continuar la cadena incremental.');
        }

        $fin = $this->obtenerPosicionBinlog();
        $logs = $this->listarBinlogs();
        $indiceInicio = array_search($inicioFile, $logs, true);
        $indiceFin = array_search($fin['file'], $logs, true);
        if ($indiceInicio === false || $indiceFin === false || $indiceFin < $indiceInicio) {
            throw new RuntimeException('El servidor eliminó los binlogs requeridos; la cadena incremental no se puede restaurar.');
        }

        $logsRango = array_slice($logs, $indiceInicio, $indiceFin - $indiceInicio + 1);
        $versionServidor = (string) $this->getConex1()->getAttribute(PDO::ATTR_SERVER_VERSION);
        $opcionesGtid = self::requiereOmitirGtids($versionServidor) ? ['--skip-gtids'] : [];
        $marcaTiempo = date('Y-m-d_H-i-s');
        $generados = [];

        foreach ($bases as $base) {
            $nombre = $this->nombreBackup($base, 'INCREMENTAL', $marcaTiempo);
            $destino = $this->directorio . DIRECTORY_SEPARATOR . $nombre;
            $temporal = $destino . '.part';
            $temporales[] = $temporal;
            $cabecera = sprintf(
                "-- LoveMakeup sequential incremental backup\n-- database: %s\n-- from: %s:%d\n-- to: %s:%d\n-- created: %s\n\n",
                $base,
                $inicioFile,
                $inicioPosicion,
                $fin['file'],
                $fin['position'],
                date(DATE_ATOM)
            );

            if ($inicioFile === $fin['file'] && $inicioPosicion === $fin['position']) {
                $this->crearGzipVacio($temporal, $cabecera);
            } else {
                $comando = array_merge([
                    $binlogTool,
                    '--defaults-extra-file=' . $optionFile,
                    '--read-from-remote-server',
                    '--host=' . DB_HOST,
                ], $opcionesGtid, [
                    '--database=' . $base,
                    '--start-position=' . $inicioPosicion,
                    '--stop-position=' . $fin['position'],
                ], $logsRango);
                $this->ejecutarComandoComprimido($comando, $temporal, $cabecera);
            }

            $generados[] = ['temporal' => $temporal, 'destino' => $destino, 'nombre' => $nombre];
        }

        foreach ($generados as $archivo) {
            if (!@rename($archivo['temporal'], $archivo['destino'])) {
                throw new RuntimeException('No se pudo publicar un respaldo incremental.');
            }
            $finales[] = $archivo['destino'];
        }

        $this->escribirJsonAtomico($this->directorio . DIRECTORY_SEPARATOR . '.chain-state.json', [
            'full_date' => $estado['full_date'],
            'file' => $fin['file'],
            'position' => $fin['position'],
            'full_files' => $estado['full_files'],
            'incremental_files' => array_merge($estado['incremental_files'], array_column($generados, 'nombre')),
        ]);

        return array_column($generados, 'nombre');
    }

    private function validarFormatoBinlog(): void
    {
        $consulta = $this->getConex1()->query("SHOW VARIABLES LIKE 'log_bin'");
        $logBin = $consulta->fetch();
        if (!is_array($logBin) || strtoupper((string) ($logBin['Value'] ?? '')) !== 'ON') {
            throw new RuntimeException('El servidor no tiene binlogs habilitados; no se puede generar un incremental real.');
        }

        $consulta = $this->getConex1()->query("SHOW VARIABLES LIKE 'binlog_format'");
        $formato = $consulta->fetch();
        if (!is_array($formato) || strtoupper((string) ($formato['Value'] ?? '')) !== 'ROW') {
            throw new RuntimeException('Se requiere binlog_format=ROW para filtrar los incrementales por base de datos de forma segura.');
        }

        $this->obtenerPosicionBinlog();
        $this->listarBinlogs();
    }

    private function obtenerPosicionBinlog(): array
    {
        try {
            $consulta = $this->getConex1()->query('SHOW MASTER STATUS');
        } catch (\PDOException $e) {
            try {
                $consulta = $this->getConex1()->query('SHOW BINARY LOG STATUS');
            } catch (\PDOException $fallback) {
                throw new RuntimeException('El usuario MySQL no puede consultar la posición de los binlogs.', 0, $fallback);
            }
        }

        $fila = $consulta->fetch();
        $archivo = $fila['File'] ?? $fila['Log_name'] ?? null;
        $posicion = filter_var($fila['Position'] ?? null, FILTER_VALIDATE_INT);
        if (!is_string($archivo) || $archivo === '' || $posicion === false || $posicion < 4) {
            throw new RuntimeException('El servidor no proporcionó un punto de control de binlog válido.');
        }

        return ['file' => $archivo, 'position' => $posicion];
    }

    private function listarBinlogs(): array
    {
        $consulta = $this->getConex1()->query('SHOW BINARY LOGS');
        $filas = $consulta->fetchAll();
        $logs = [];
        foreach ($filas as $fila) {
            $nombre = $fila['Log_name'] ?? null;
            if (is_string($nombre) && preg_match('/^[A-Za-z0-9._-]+$/D', $nombre)) {
                $logs[] = $nombre;
            }
        }
        if ($logs === []) {
            throw new RuntimeException('No hay binlogs disponibles para construir la cadena incremental.');
        }

        return $logs;
    }

    private function ejecutarComandoComprimido(array $comando, string $destino, string $cabecera): void
    {
        if (!function_exists('proc_open')) {
            throw new RuntimeException('proc_open está deshabilitado; el hosting no permite ejecutar herramientas de respaldo.');
        }

        $gzip = @gzopen($destino, 'wb9');
        if ($gzip === false) {
            throw new RuntimeException('No se pudo crear el archivo comprimido de respaldo.');
        }
        gzwrite($gzip, $cabecera);

        $archivoError = $destino . '.stderr';
        $descriptores = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['file', $archivoError, 'w'],
        ];
        $proceso = @proc_open($comando, $descriptores, $pipes, null, null, ['bypass_shell' => true]);
        if (!is_resource($proceso)) {
            gzclose($gzip);
            @unlink($destino);
            throw new RuntimeException('No se pudo iniciar la herramienta de respaldo del servidor.');
        }

        fclose($pipes[0]);
        $errorLectura = false;
        while (!feof($pipes[1])) {
            $fragmento = fread($pipes[1], 65536);
            if ($fragmento === false) {
                $errorLectura = true;
                break;
            }
            if ($fragmento !== '' && gzwrite($gzip, $fragmento) === false) {
                $errorLectura = true;
                break;
            }
        }
        fclose($pipes[1]);
        $codigoSalida = proc_close($proceso);
        gzclose($gzip);

        $detalleError = is_file($archivoError) ? trim((string) file_get_contents($archivoError)) : '';
        @unlink($archivoError);
        if ($errorLectura || $codigoSalida !== 0) {
            @unlink($destino);
            $mensaje = $detalleError !== '' ? $detalleError : 'La herramienta de respaldo terminó con error.';
            throw new RuntimeException('Falló la creación del respaldo: ' . $mensaje);
        }
    }

    private function crearGzipVacio(string $destino, string $contenido): void
    {
        $gzip = @gzopen($destino, 'wb9');
        if ($gzip === false || gzwrite($gzip, $contenido) === false) {
            if (is_resource($gzip)) {
                gzclose($gzip);
            }
            throw new RuntimeException('No se pudo crear el incremental sin cambios.');
        }
        gzclose($gzip);
    }

    private function crearArchivoCredenciales(string $usuario): string
    {
        $ruta = tempnam(sys_get_temp_dir(), 'lmk_backup_');
        if ($ruta === false) {
            throw new RuntimeException('No se pudo crear el archivo temporal de credenciales.');
        }

        $contenido = "[client]\n"
            . 'host=' . $this->valorOptionFile(DB_HOST) . "\n"
            . 'user=' . $this->valorOptionFile($usuario) . "\n"
            . 'password=' . $this->valorOptionFile(DB_PASS) . "\n";
        if (file_put_contents($ruta, $contenido, LOCK_EX) === false) {
            @unlink($ruta);
            throw new RuntimeException('No se pudo preparar el acceso seguro a MySQL.');
        }
        if (PHP_OS_FAMILY !== 'Windows') {
            chmod($ruta, 0600);
        }

        return $ruta;
    }

    private function valorOptionFile(string $valor): string
    {
        return '"' . str_replace(["\\", '"', "\r", "\n"], ["\\\\", '\\"', '', ''], $valor) . '"';
    }

    private function buscarEjecutable(string $variable, array $nombres): string
    {
        $configurado = $_ENV[$variable] ?? getenv($variable);
        if (is_string($configurado) && $configurado !== '' && $this->esEjecutable($configurado)) {
            return $configurado;
        }

        $extensiones = PHP_OS_FAMILY === 'Windows' ? ['.exe', '.bat', ''] : [''];
        $candidatos = [];
        if (PHP_OS_FAMILY === 'Windows') {
            $candidatos[] = dirname(dirname(PHP_BINARY)) . DIRECTORY_SEPARATOR . 'mysql' . DIRECTORY_SEPARATOR . 'bin';
        }

        foreach (explode(PATH_SEPARATOR, getenv('PATH') ?: '') as $directorio) {
            if ($directorio !== '') {
                $candidatos[] = $directorio;
            }
        }

        foreach (array_unique($candidatos) as $directorio) {
            foreach ($nombres as $nombre) {
                foreach ($extensiones as $extension) {
                    $ruta = $directorio . DIRECTORY_SEPARATOR . $nombre . $extension;
                    if ($this->esEjecutable($ruta)) {
                        return $ruta;
                    }
                }
            }
        }

        throw new RuntimeException('No se encontró ' . implode(' o ', $nombres) . '. Configure la variable ' . $variable . '.');
    }

    private function esEjecutable(string $ruta): bool
    {
        return is_file($ruta) && (PHP_OS_FAMILY === 'Windows' || is_executable($ruta));
    }

    private function obtenerBasesDatos(): array
    {
        $bases = [DB_NAME_1, DB_NAME_2];
        foreach ($bases as $base) {
            if (!is_string($base) || !preg_match('/^[A-Za-z0-9_]+$/D', $base)) {
                throw new RuntimeException('El nombre configurado de una base de datos no es válido para respaldar.');
            }
        }

        if ($bases[0] === $bases[1]) {
            throw new RuntimeException('Las dos bases configuradas deben tener nombres distintos.');
        }

        return $bases;
    }

    private function obtenerUsuarioBase(string $base): string
    {
        if ($base === DB_NAME_1) {
            return DB_USER;
        }
        if ($base === DB_NAME_2) {
            return DB_USER_2;
        }

        throw new RuntimeException('No se encontró el usuario configurado para la base de datos.');
    }

    private function nombreBackup(string $base, string $tipo, string $marcaTiempo): string
    {
        $prefijo = $base . '_' . $tipo . '_' . $marcaTiempo;
        $nombre = $prefijo . '.sql.gz';
        $sufijo = 1;
        while (
            is_file($this->directorio . DIRECTORY_SEPARATOR . $nombre)
            || is_file($this->directorio . DIRECTORY_SEPARATOR . $nombre . '.part')
        ) {
            $nombre = $prefijo . '_' . $sufijo++ . '.sql.gz';
        }

        return $nombre;
    }

    private function interpretarNombreBackup(string $nombre): ?array
    {
        $bases = array_map('preg_quote', $this->obtenerBasesDatos());
        $patron = '/^(' . implode('|', $bases) . ')_(FULL|INCREMENTAL)_(\d{4}-\d{2}-\d{2}_\d{2}-\d{2}-\d{2})(?:_\d+)?\.sql\.gz$/D';
        if (!preg_match($patron, $nombre, $coincidencias)) {
            return null;
        }

        $fecha = \DateTimeImmutable::createFromFormat('!Y-m-d_H-i-s', $coincidencias[3]);
        if ($fecha === false || $fecha->format('Y-m-d_H-i-s') !== $coincidencias[3]) {
            return null;
        }

        return [
            'base_datos' => $coincidencias[1],
            'tipo' => $coincidencias[2],
            'fecha' => $fecha->format('Y-m-d H:i:s'),
        ];
    }

    private function asegurarDirectorio(): void
    {
        if (!is_dir($this->directorio) && !@mkdir($this->directorio, 0750, true) && !is_dir($this->directorio)) {
            throw new RuntimeException('No se pudo crear la carpeta de respaldos en la raíz del proyecto.');
        }
        if (!is_writable($this->directorio)) {
            throw new RuntimeException('La carpeta de respaldos no tiene permisos de escritura.');
        }

        $proteccion = $this->directorio . DIRECTORY_SEPARATOR . '.htaccess';
        if (!is_file($proteccion) && file_put_contents(
            $proteccion,
            "Options -Indexes\n<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n",
            LOCK_EX
        ) === false) {
            throw new RuntimeException('No se pudo proteger la carpeta de respaldos contra descargas directas.');
        }
    }

    private function leerJson(string $ruta): ?array
    {
        if (!is_file($ruta)) {
            return null;
        }

        $contenido = file_get_contents($ruta);
        if ($contenido === false) {
            throw new RuntimeException('No se pudo leer el estado del respaldo.');
        }
        $datos = json_decode($contenido, true);
        if (!is_array($datos)) {
            $detalle = $contenido === ''
                ? 'El archivo está vacío.'
                : 'JSON inválido: ' . json_last_error_msg();
            throw new RuntimeException(
                'El archivo de estado del respaldo ' . basename($ruta) . ' tiene un formato inválido. ' . $detalle
            );
        }

        return $datos;
    }

    private function escribirJsonAtomico(string $ruta, array $datos): void
    {
        $contenido = json_encode(
            $datos,
            JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_INVALID_UTF8_SUBSTITUTE
        );
        if ($contenido === false) {
            throw new RuntimeException('No se pudo guardar el estado del respaldo.');
        }
        $this->escribirTextoAtomico($ruta, $contenido);
    }

    private function escribirTextoAtomico(string $ruta, string $contenido): void
    {
        $temporal = $ruta . '.' . uniqid('', true) . '.tmp';
        $bytesEscritos = file_put_contents($temporal, $contenido, LOCK_EX);
        if ($bytesEscritos === false || $bytesEscritos !== strlen($contenido)) {
            if (is_file($temporal)) {
                @unlink($temporal);
            }
            throw new RuntimeException('No se pudo guardar el estado del respaldo.');
        }
        if (!@rename($temporal, $ruta)) {
            @unlink($temporal);
            throw new RuntimeException('No se pudo actualizar de forma segura el estado del respaldo.');
        }
    }
}
