<?php

namespace LoveMakeup\Proyecto\Modelo;

class Auditoria
{
    public function listarLogs(): array
    {
        $directorios = $this->obtenerDirectoriosLogs();
        if ($directorios === []) {
            throw new \RuntimeException('No se encontró una carpeta logs accesible en la raíz del sitio.');
        }

        $logsPorNombre = [];
        foreach ($directorios as $directorio) {
            $archivos = scandir($directorio);
            if ($archivos === false) {
                throw new \RuntimeException('No se pudo consultar el directorio de logs.');
            }

            foreach ($archivos as $nombre) {
                if (!preg_match('/^API_consumo_[0-9]{4}-[0-9]{2}-[0-9]{2}\.log$/D', $nombre)) {
                    continue;
                }
                if (isset($logsPorNombre[$nombre])) {
                    continue;
                }

                $ruta = $this->obtenerRutaLog($nombre);
                if ($ruta === null) {
                    continue;
                }

                $tamano = filesize($ruta);
                $modificado = filemtime($ruta);
                if ($tamano === false || $modificado === false) {
                    throw new \RuntimeException('No se pudo obtener la información de un log.');
                }

                $logsPorNombre[$nombre] = [
                    'nombre' => $nombre,
                    'tamano_bytes' => $tamano,
                    'modificado' => date('Y-m-d H:i:s', $modificado),
                    'orden' => $modificado,
                ];
            }
        }

        $logs = array_values($logsPorNombre);
        usort($logs, static function (array $a, array $b): int {
            return $b['orden'] <=> $a['orden'];
        });

        foreach ($logs as &$log) {
            unset($log['orden']);
        }
        unset($log);

        return $logs;
    }

    public function leerLog(string $nombre): ?array
    {
        $ruta = $this->obtenerRutaLog($nombre);
        if ($ruta === null) {
            return null;
        }

        $tamano = filesize($ruta);
        if ($tamano === false) {
            throw new \RuntimeException('No se pudo obtener el tamaño del log.');
        }

        $maxBytes = 512 * 1024;
        $offset = max(0, $tamano - $maxBytes);
        $archivo = fopen($ruta, 'rb');
        if ($archivo === false) {
            throw new \RuntimeException('No se pudo abrir el log.');
        }

        try {
            if ($offset > 0 && fseek($archivo, $offset) !== 0) {
                throw new \RuntimeException('No se pudo leer el log.');
            }

            $contenido = fread($archivo, max(1, min($maxBytes, $tamano - $offset)));
            if ($contenido === false) {
                throw new \RuntimeException('No se pudo leer el log.');
            }
        } finally {
            fclose($archivo);
        }

        if ($offset > 0) {
            $inicioLinea = strpos($contenido, "\n");
            $contenido = $inicioLinea === false ? '' : substr($contenido, $inicioLinea + 1);
        }

        return [
            'nombre' => $nombre,
            'contenido' => $contenido,
            'truncado' => $offset > 0,
        ];
    }

    public function obtenerRutaLog(string $nombre): ?string
    {
        if (
            basename($nombre) !== $nombre
            || !preg_match('/^API_consumo_[0-9]{4}-[0-9]{2}-[0-9]{2}\.log$/D', $nombre)
        ) {
            return null;
        }

        foreach ($this->obtenerDirectoriosLogs() as $directorio) {
            $rutaCandidata = $directorio . DIRECTORY_SEPARATOR . $nombre;
            if (is_link($rutaCandidata)) {
                continue;
            }

            $ruta = realpath($rutaCandidata);
            if ($ruta !== false && is_file($ruta) && dirname($ruta) === $directorio) {
                return $ruta;
            }
        }

        return null;
    }

    private function obtenerDirectoriosLogs(): array
    {
        $candidatos = [];
        $scriptFilename = $_SERVER['SCRIPT_FILENAME'] ?? '';
        if (is_string($scriptFilename) && $scriptFilename !== '') {
            $candidatos[] = dirname($scriptFilename) . DIRECTORY_SEPARATOR . 'logs';
        }
        $documentRoot = $_SERVER['DOCUMENT_ROOT'] ?? '';
        if (is_string($documentRoot) && $documentRoot !== '') {
            $candidatos[] = rtrim($documentRoot, '/\\') . DIRECTORY_SEPARATOR . 'logs';
        }
        $candidatos[] = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'logs';

        $directorios = [];
        foreach (array_unique($candidatos) as $candidato) {
            $directorio = realpath($candidato);
            if ($directorio !== false && is_dir($directorio)) {
                if (!is_readable($directorio)) {
                    throw new \RuntimeException('La carpeta logs no tiene permisos de lectura para el servidor.');
                }
                if (!in_array($directorio, $directorios, true)) {
                    $directorios[] = $directorio;
                }
            }
        }

        return $directorios;
    }
}
