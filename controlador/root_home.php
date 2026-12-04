<?php  
// Iniciar sesión solo si no está ya iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


if (!empty($_SESSION['id'])) {
    require_once 'verificarsession.php';
} 
    
 use LoveMakeup\Proyecto\Modelo\Homeroot;
 use LoveMakeup\Proyecto\Modelo\Reporte;
 use LoveMakeup\Proyecto\Modelo\Backups;
 
 require_once 'permiso.php';



$objhome = new Homeroot();

$accion = $_POST['accion'] ?? $_GET['accion'] ?? null;
if ($accion === 'obtener_metricas') {
    if (ob_get_length()) {
        ob_clean();
    }

    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-cache, must-revalidate');

    try {
        $backup = (new Backups())->obtenerUltimoBackup();
        $ultimoBackup = $backup === null
            ? [
                'disponible' => false,
                'nombre' => null,
                'tamano_bytes' => null,
                'fecha' => null,
                'mensaje' => 'No hay respaldos disponibles en la carpeta.',
            ]
            : [
                'disponible' => true,
                'nombre' => $backup['nombre'],
                'tamano_bytes' => $backup['tamano_bytes'],
                'fecha' => $backup['fecha'],
                'mensaje' => '',
            ];
    } catch (\Throwable $e) {
        error_log('No se pudo cargar el último backup en el dashboard: ' . $e->getMessage());
        $ultimoBackup = [
            'disponible' => false,
            'nombre' => null,
            'tamano_bytes' => null,
            'fecha' => null,
            'mensaje' => 'No se pudo consultar la carpeta de respaldos.',
        ];
    }

    echo json_encode([
        'metricas' => $objhome->obtenerMetricasSistema(),
        'procesos' => $objhome->obtenerProcesosActivos(),
        'bd_negocio'   => $objhome->obtenerInfoBDNegocio(),
        'bd_seguridad' => $objhome->obtenerInfoBDSeguridad(),
        'ultimo_backup' => $ultimoBackup,
    ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);

    exit(); // Detiene la ejecución para NO cargar el HTML de abajo
}


if (isset($_SESSION["nombre_usuario"]) && $_SESSION["nombre_usuario"] === "Desarrollador") {
    $pagina_actual = isset($_GET['pagina']) ? $_GET['pagina'] : 'home';
    require_once __DIR__ . '/bitacora_helper.php';
    registrarBitacora('ACCESO A MÓDULO', 'El desarrollador accedió al panel Root.', 'Root Home');
    require_once 'vista/root/home.php';
} else {
    header("Location: ?pagina=home");
    exit();
}



?>