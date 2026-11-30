<?php

use LoveMakeup\Proyecto\Modelo\Backups;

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

$objBackups = new Backups();
if (isset($_GET['descargar'])) {
    $nombre = is_string($_GET['descargar']) ? $_GET['descargar'] : '';
    $ruta = $objBackups->obtenerRutaBackup($nombre);
    if ($ruta === null) {
        http_response_code(404);
        exit('El respaldo solicitado no existe.');
    }

    $tamano = filesize($ruta);
    if ($tamano === false) {
        http_response_code(500);
        exit('No se pudo leer el respaldo solicitado.');
    }

    header('Content-Type: application/gzip');
    header('Content-Disposition: attachment; filename="' . $nombre . '"');
    header('Content-Length: ' . $tamano);
    header('X-Content-Type-Options: nosniff');
    readfile($ruta);
    exit;
}

$pagina_actual = 'backups';
$errorBackups = null;
try {
    $respaldos = $objBackups->listarBackups();
    $ultimaEjecucion = $objBackups->obtenerUltimaEjecucion();
    $cronogramaBackups = Backups::obtenerCronograma();
} catch (\Throwable $e) {
    error_log('Error al cargar el módulo de respaldos: ' . $e->getMessage());
    $respaldos = [];
    $ultimaEjecucion = ['status' => 'unavailable', 'message' => 'No se pudo consultar el almacenamiento de respaldos.'];
    $cronogramaBackups = [];
    $errorBackups = $e->getMessage();
}

$scriptBackup = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'scripts' . DIRECTORY_SEPARATOR . 'run_database_backups.php';
$phpCli = PHP_BINARY;
if (PHP_OS_FAMILY === 'Windows') {
    $phpCliXampp = dirname(PHP_BINARY) . DIRECTORY_SEPARATOR . 'php.exe';
    if (is_file($phpCliXampp)) {
        $phpCli = $phpCliXampp;
    }
}
$comandoWindows = '"' . $phpCli . '" "' . $scriptBackup . '"';
$comandoHostinger = 'php /home/USUARIO/domains/DOMINIO/public_html/scripts/run_database_backups.php';

require_once 'vista/root/backups.php';
