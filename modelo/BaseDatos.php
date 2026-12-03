<?php

namespace LoveMakeup\Proyecto\Modelo;

use LoveMakeup\Proyecto\Config\Conexion;
use PDO;

class BaseDatos extends Conexion
{
    public function obtenerTablas(string $baseDatos): array
    {
        [$conexion, $nombreBaseDatos] = $this->obtenerConexion($baseDatos);
        $consulta = $conexion->prepare(
            'SELECT t.TABLE_NAME AS nombre, COUNT(c.COLUMN_NAME) AS total_columnas
             FROM information_schema.TABLES t
             LEFT JOIN information_schema.COLUMNS c
               ON c.TABLE_SCHEMA = t.TABLE_SCHEMA
              AND c.TABLE_NAME = t.TABLE_NAME
             WHERE t.TABLE_SCHEMA = :base_datos
               AND t.TABLE_TYPE = \'BASE TABLE\'
             GROUP BY t.TABLE_NAME
             ORDER BY t.TABLE_NAME'
        );
        $consulta->execute(['base_datos' => $nombreBaseDatos]);

        return $consulta->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerColumnas(string $baseDatos, string $tabla): array
    {
        [$conexion, $nombreBaseDatos] = $this->obtenerConexion($baseDatos);
        $consulta = $conexion->prepare(
            'SELECT c.COLUMN_NAME AS nombre,
                    c.COLUMN_TYPE AS tipo,
                    c.IS_NULLABLE AS nullable,
                    c.COLUMN_DEFAULT AS valor_default,
                    c.EXTRA AS extra,
                    CASE WHEN c.COLUMN_KEY = \'PRI\' OR EXISTS (
                        SELECT 1
                        FROM information_schema.STATISTICS s
                        WHERE s.TABLE_SCHEMA = c.TABLE_SCHEMA
                          AND s.TABLE_NAME = c.TABLE_NAME
                          AND s.COLUMN_NAME = c.COLUMN_NAME
                          AND s.INDEX_NAME = \'PRIMARY\'
                    ) THEN 1 ELSE 0 END AS es_pk,
                    CASE WHEN EXISTS (
                        SELECT 1
                        FROM information_schema.KEY_COLUMN_USAGE k
                        WHERE k.TABLE_SCHEMA = c.TABLE_SCHEMA
                          AND k.TABLE_NAME = c.TABLE_NAME
                          AND k.COLUMN_NAME = c.COLUMN_NAME
                          AND k.REFERENCED_TABLE_NAME IS NOT NULL
                    ) THEN 1 ELSE 0 END AS es_fk
             FROM information_schema.COLUMNS c
             WHERE c.TABLE_SCHEMA = :base_datos
               AND c.TABLE_NAME = :tabla
             ORDER BY c.ORDINAL_POSITION'
        );
        $consulta->execute([
            'base_datos' => $nombreBaseDatos,
            'tabla' => $tabla,
        ]);

        $columnas = $consulta->fetchAll(PDO::FETCH_ASSOC);
        $llavesPorTabla = $this->obtenerLlavesPorTabla($conexion, $nombreBaseDatos);
        $llavePrimariaInferida = $llavesPorTabla[$tabla]['columna_inferida'] ?? null;

        foreach ($columnas as &$columna) {
            $columna['es_pk_inferida'] = 0;
            $columna['es_fk_inferida'] = 0;

            if ((int) $columna['es_pk'] === 0 && $columna['nombre'] === $llavePrimariaInferida) {
                $columna['es_pk'] = 1;
                $columna['es_pk_inferida'] = 1;
            }

            if ((int) $columna['es_fk'] === 0 && (int) $columna['es_pk'] === 0) {
                $tablaReferenciada = $this->obtenerTablaReferenciada($columna['nombre'], $tabla, $llavesPorTabla);
                if ($tablaReferenciada !== null) {
                    $columna['es_fk'] = 1;
                    $columna['es_fk_inferida'] = 1;
                }
            }
        }
        unset($columna);

        return $columnas;
    }

    private function obtenerLlavesPorTabla(PDO $conexion, string $nombreBaseDatos): array
    {
        $consultaPrimarias = $conexion->prepare(
            'SELECT TABLE_NAME AS tabla, COLUMN_NAME AS columna
             FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = :base_datos
               AND INDEX_NAME = \'PRIMARY\'
             ORDER BY TABLE_NAME, SEQ_IN_INDEX'
        );
        $consultaPrimarias->execute(['base_datos' => $nombreBaseDatos]);
        $llaves = [];

        foreach ($consultaPrimarias->fetchAll(PDO::FETCH_ASSOC) as $primaria) {
            $llaves[$primaria['tabla']]['columnas'][] = $primaria['columna'];
        }

        $consultaCandidatas = $conexion->prepare(
            'SELECT TABLE_NAME AS tabla, COLUMN_NAME AS columna
             FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = :base_datos
               AND LEFT(COLUMN_NAME, 3) = \'id_\'
               AND IS_NULLABLE = \'NO\'
             ORDER BY TABLE_NAME, ORDINAL_POSITION'
        );
        $consultaCandidatas->execute(['base_datos' => $nombreBaseDatos]);

        foreach ($consultaCandidatas->fetchAll(PDO::FETCH_ASSOC) as $candidata) {
            $tabla = $candidata['tabla'];
            if (!isset($llaves[$tabla]['columnas'])) {
                $llaves[$tabla]['columna_inferida'] = $candidata['columna'];
                $llaves[$tabla]['columnas'][] = $candidata['columna'];
            }
        }

        return $llaves;
    }

    private function obtenerTablaReferenciada(string $columna, string $tablaActual, array $llavesPorTabla): ?string
    {
        if (substr($columna, 0, 3) !== 'id_') {
            return null;
        }

        $nombreReferencia = substr($columna, 3);
        $coincidencias = [];
        foreach ($llavesPorTabla as $tabla => $llaves) {
            if ($tabla === $tablaActual) {
                continue;
            }

            foreach ($llaves['columnas'] as $columnaPrimaria) {
                $nombrePrimario = substr($columnaPrimaria, 0, 3) === 'id_'
                    ? substr($columnaPrimaria, 3)
                    : $columnaPrimaria;
                $esMismoNombre = $columnaPrimaria === $columna;
                $esAliasTabla = $tabla === $nombreReferencia
                    || substr($tabla, -strlen('_' . $nombreReferencia)) === '_' . $nombreReferencia;

                if ($esMismoNombre || $esAliasTabla || $nombrePrimario === $nombreReferencia) {
                    $coincidencias[$tabla] = true;
                }
            }
        }

        return count($coincidencias) === 1 ? array_key_first($coincidencias) : null;
    }

    private function obtenerConexion(string $baseDatos): array
    {
        if ($baseDatos === 'seguridad') {
            return [$this->getConex2(), DB_NAME_2L];
        }

        if ($baseDatos === 'negocio') {
            return [$this->getConex1(), DB_NAME_1L];
        }

        throw new \InvalidArgumentException('La base de datos solicitada no es válida.');
    }
}
