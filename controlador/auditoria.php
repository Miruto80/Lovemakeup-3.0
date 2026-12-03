<?php

use LoveMakeup\Proyecto\Modelo\Auditoria;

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

$objAuditoria = new Auditoria();
$solicitudLogs = isset($_POST['listar_logs'])
    || isset($_POST['leer_log'])
    || isset($_POST['descargar_log']);

if ($solicitudLogs) {
    error_reporting(0);
    ini_set('display_errors', '0');
    header('Content-Type: application/json; charset=utf-8');

    if (isset($_POST['listar_logs'])) {
        try {
            echo json_encode([
                'success' => true,
                'logs' => $objAuditoria->listarLogs(),
            ], JSON_INVALID_UTF8_SUBSTITUTE);
        } catch (\Throwable $e) {
            error_log('Error al listar logs de auditoría: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'No se pudieron cargar los logs.']);
        }
        exit;
    }

    if (isset($_POST['leer_log'])) {
        try {
            $nombre = is_string($_POST['leer_log']) ? $_POST['leer_log'] : '';
            $log = $objAuditoria->leerLog($nombre);
            if ($log === null) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'El log solicitado no existe']);
                exit;
            }

            registrarBitacora('VISUALIZAR LOG', 'El desarrollador visualizó el log: ' . $nombre, 'Auditoría');
            echo json_encode(['success' => true, 'log' => $log], JSON_INVALID_UTF8_SUBSTITUTE);
        } catch (\Throwable $e) {
            error_log('Error al leer log de auditoría: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'No se pudo leer el log.']);
        }
        exit;
    }

    try {
        $nombre = is_string($_POST['descargar_log']) ? $_POST['descargar_log'] : '';
        $rutaLog = $objAuditoria->obtenerRutaLog($nombre);
        if ($rutaLog === null) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'El log solicitado no existe']);
            exit;
        }

        $tamano = filesize($rutaLog);
    } catch (\Throwable $e) {
        error_log('Error al preparar descarga del log de auditoría: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'No se pudo preparar la descarga del log']);
        exit;
    }

    if ($tamano === false) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'No se pudo descargar el log']);
        exit;
    }

    header('Content-Type: text/plain; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $nombre . '"');
    header('Content-Length: ' . $tamano);
    header('X-Content-Type-Options: nosniff');
    readfile($rutaLog);
    exit;
}

$pagina_actual = 'auditoria';
registrarBitacora('ACCESO A MÓDULO', 'El desarrollador accedió a la vista de auditoría.', 'Auditoría');
require_once 'vista/root/auditoria.php';
