<?php

use LoveMakeup\Proyecto\Modelo\BaseDatos;

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['id'])) {
    header('Location: ?pagina=login');
    exit;
}

if (($_SESSION['nombre_usuario'] ?? '') !== 'Desarrollador') {
    header('Location: ?pagina=root_home');
    exit;
}

require_once 'verificarsession.php';
require_once __DIR__ . '/bitacora_helper.php';

$pagina_actual = 'base_datos';
$errorBaseDatos = null;
$tablas = [];
$columnas = [];
$tablaSeleccionada = null;
$baseDatosActiva = 'negocio';
$objBaseDatos = new BaseDatos();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('X-Content-Type-Options: nosniff');

    $accion = isset($_POST['accion']) && is_string($_POST['accion']) ? $_POST['accion'] : '';
    $baseSolicitada = isset($_POST['base_datos']) && is_string($_POST['base_datos'])
        ? $_POST['base_datos']
        : '';
    $nombreSolicitado = isset($_POST['tabla']) && is_string($_POST['tabla'])
        ? $_POST['tabla']
        : '';

    if ($accion !== 'cargar_diccionario') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'La acción solicitada no es válida.']);
        exit;
    }

    if (!in_array($baseSolicitada, ['negocio', 'seguridad'], true)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'La base de datos solicitada no es válida.']);
        exit;
    }

    try {
        $baseDatosActiva = $baseSolicitada;
        $tablas = $objBaseDatos->obtenerTablas($baseDatosActiva);

        if ($nombreSolicitado !== '') {
            foreach ($tablas as $tabla) {
                if ($tabla['nombre'] === $nombreSolicitado) {
                    $tablaSeleccionada = $tabla['nombre'];
                    break;
                }
            }

            if ($tablaSeleccionada === null) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'La tabla solicitada no está disponible.']);
                exit;
            }
        } elseif ($tablas !== []) {
            $tablaSeleccionada = $tablas[0]['nombre'];
        }

        $columnas = $tablaSeleccionada === null
            ? []
            : $objBaseDatos->obtenerColumnas($baseDatosActiva, $tablaSeleccionada);
        $totalColumnas = array_sum(array_map(static function (array $tabla): int {
            return (int) $tabla['total_columnas'];
        }, $tablas));

        echo json_encode([
            'success' => true,
            'baseDatos' => $baseDatosActiva,
            'nombreBaseDatos' => $baseDatosActiva === 'negocio' ? 'Negocio' : 'Seguridad',
            'tablas' => $tablas,
            'totalTablas' => count($tablas),
            'totalColumnas' => $totalColumnas,
            'tablaSeleccionada' => $tablaSeleccionada,
            'columnas' => $columnas,
        ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    } catch (\Throwable $e) {
        error_log('Error al cargar el diccionario de datos por POST: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'No se pudo consultar la estructura. Verifica la conexión y los permisos de lectura.',
        ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }
}

$diccionario = [
    'totalTablas' => 0,
    'totalColumnas' => 0,
    'nombreBaseDatos' => 'Negocio',
    'baseDatos' => 'negocio',
];

registrarBitacora('ACCESO A MÓDULO', 'El desarrollador accedió al diccionario de datos.', 'Base de Datos');
require_once 'vista/root/base_datos.php';
