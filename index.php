<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
    require __DIR__ . '/vendor/autoload.php';

    // ============================================
    // RATE LIMITER — solo rutas sensibles (POST)
    // Protege login/olvidoclave/registrocliente contra fuerza bruta.
    // El resto de los POST del sitio no pasa por aquí (evita bloquear carrito/panel admin).
    // ============================================
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $paginaParaLimite = $_GET['pagina'] ?? '';
        if (!is_string($paginaParaLimite) || $paginaParaLimite === '') {
            $paginaParaLimite = $_POST['pagina'] ?? '';
        }
        $paginaSolicitada = is_string($paginaParaLimite)
            ? preg_replace('/[^a-zA-Z0-9_-]/', '', $paginaParaLimite)
            : '';
        $paginasSensibles = ['login', 'olvidoclave', 'registrocliente'];

        if (in_array($paginaSolicitada, $paginasSensibles, true)) {
            $limiter = new \Seguridad\FileRateLimiter(5, 60);
            $resultadoLimiter = $limiter->check($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');

            if (!$resultadoLimiter['permitido']) {
                $reintentarEn = max(1, $resultadoLimiter['reintentar_en']);
                $mensaje429 = ($resultadoLimiter['motivo'] === 'baneado')
                    ? 'E429: Demasiados intentos fallidos. Acceso bloqueado temporalmente, intenta de nuevo en ' . gmdate('H:i:s', $reintentarEn) . '.'
                    : 'E429: Demasiadas solicitudes. Por favor, espera ' . gmdate('H:i:s', $reintentarEn) . ' antes de intentarlo de nuevo.';

                if (ob_get_level() > 0) {
                    ob_end_clean();
                }
                http_response_code(429);
                header('Retry-After: ' . $reintentarEn);

                // Las rutas sensibles se usan por AJAX (fetch) → JSON con el formato de MensajeJSON.
                // Navegación clásica (Accept: text/html) → página HTML mínima.
                $acceptHeader = $_SERVER['HTTP_ACCEPT'] ?? '';
                $aceptaHTML = stripos($acceptHeader, 'text/html') !== false
                    && stripos($acceptHeader, 'application/json') === false;

                if ($aceptaHTML) {
                    header('Content-Type: text/html; charset=utf-8');
                    echo '<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><title>Límite de solicitudes</title></head>'
                       . '<body style="font-family:sans-serif;text-align:center;padding-top:80px;">'
                       . '<h1>429 - Demasiadas solicitudes</h1>'
                       . '<p>' . htmlspecialchars($mensaje429, ENT_QUOTES, 'UTF-8') . '</p>'
                       . '</body></html>';
                } else {
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode(['respuesta' => 0, 'accion' => 'error', 'text' => $mensaje429]);
                }
                exit;
            }
        }
    }

    // Iniciar sesión para validar acceso (si no está ya iniciada)
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    \Seguridad\BackupWriteGate::guardRequest();
    
    // ============================================
    // CONFIGURACIÓN DE RUTAS Y PERMISOS
    // Previene acceso directo mediante edición de URLs
    // ============================================
    
    $configRutas = [
        // Rutas públicas - No requieren autenticación
        'publicas' => [
            'login',
            'registrocliente',
            'olvidoclave',
            'aviso_legal',
            'catalogo',
            'catalogo_producto',
            'catalogo_consejo',
            'catalogo_contacto',
            'error'
        ],
        
        // Rutas que requieren autenticación (cualquier usuario logueado - nivel 1, 2 o 3)
        'autenticadas' => [
            'catalogo_datos',
            'catalogo_pedido',
            'catalogo_favorito',
            'listadeseo',
            'carrito',
            'vercarrito',
            'pedidoweb',
            'Pedidoconfirmar',
            'Pedidoentrega',
            'Pedidopago',
            'pedidoweb_tracking',
            'reserva_cliente'
        ],
        
        // Rutas que requieren nivel 2 o 3 (Asesora de Venta o Administrador)
        // Nivel 1 (Cliente) será redirigido automáticamente
        'administrativas' => [
            'home',
            'entrada',
            'salida',
            'producto',
            'categoria',
            'marca',
            'proveedor',
            'cliente',
            'usuario',
            'tipousuario',
            'metodoentrega',
            'metodopago',
            'tasacambio',
            'delivery',
            'reserva',
            'reporte',
            'notificacion',
            'VentaWeb',
            'datos',
            'conexion'
        ],
        
        // Rutas especiales que requieren nivel 3 (Solo Administrador)
        'solo_admin' => [
            'usuario',
            'tipousuario'
        ],

        'solo_root' => [
            'root_home',
            'auditoria',
            'backups',
            'base_datos',
            'bitacora',
            'usuario',
            'tipousuario'
        ]
    ];
    
    // Obtener la página solicitada
    $pagina = "catalogo";
    $paginaSolicitada = $_GET['pagina'] ?? '';
    if ((!is_string($paginaSolicitada) || $paginaSolicitada === '') && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $paginaSolicitada = $_POST['pagina'] ?? '';
    }
    if (is_string($paginaSolicitada) && $paginaSolicitada !== '') {
        $pagina = trim($paginaSolicitada);
        // Sanitizar para prevenir path traversal
        $pagina = preg_replace('/[^a-zA-Z0-9_-]/', '', $pagina);
        }

    // Validar que el archivo del controlador exista
        if (!is_file(__DIR__ . "/controlador/" . $pagina . ".php")){
        require_once __DIR__ . "/controlador/error.php";
        exit;
    }
    
    // ============================================
    // VALIDACIÓN DE ACCESO POR SEGURIDAD
    // ============================================
    
    $rutaPublica = in_array($pagina, $configRutas['publicas']);
    $rutaAutenticada = in_array($pagina, $configRutas['autenticadas']);
    $rutaAdministrativa = in_array($pagina, $configRutas['administrativas']);
    $rutaSoloAdmin = in_array($pagina, $configRutas['solo_admin']);
    $rutaSoloRoot = in_array($pagina, $configRutas['solo_root']);
    
    $usuarioLogueado = !empty($_SESSION['id']);
    $nivelRol = isset($_SESSION['nivel_rol']) ? (int)$_SESSION['nivel_rol'] : 0;
    $nombreRol = $_SESSION['nombre_usuario'] ?? '';
    $solicitudApiBackups = $pagina === 'backups'
        && $_SERVER['REQUEST_METHOD'] === 'POST'
        && stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false;
    $responderErrorApiBackups = static function (int $status, string $mensaje): void {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        echo json_encode(['success' => false, 'message' => $mensaje], JSON_UNESCAPED_UNICODE);
        exit;
    };
    
    // 1. Si el usuario está logueado pero intenta acceder a login, redirigir según su rol
    // EXCEPCIÓN: Permitir acceso a login si viene un POST de cerrar sesión
    if ($pagina === 'login' && $usuarioLogueado && !isset($_POST['cerrar']) && !isset($_POST['cerrarolvido'])) {
        if ($nivelRol == 1) {
            header("Location: ?pagina=catalogo");
        } else {
            header("Location: ?pagina=home");
        }
        exit;
    }
    
    // 2. Si la ruta es pública, permitir acceso sin autenticación
    if ($rutaPublica) {
        // Permitir acceso, continuar
    }
    // 3. Si la ruta es administrativa, validar nivel de acceso
    elseif ($rutaAdministrativa) {
        // Requiere autenticación
        if (!$usuarioLogueado) {
            header("Location: ?pagina=login");
            exit;
        }
        
        // Clientes (nivel 1) no pueden acceder a rutas administrativas
        if ($nivelRol == 1) {
            header("Location: ?pagina=catalogo");
            exit;
        }
        
        // Validar rutas solo para administradores (nivel 3)
        if ($rutaSoloAdmin && $nivelRol != 3) {
            header("Location: ?pagina=home");
            exit;
        }
    }
     elseif ($rutaSoloRoot) {
        // Requiere autenticación
        if (!$usuarioLogueado) {
             if ($solicitudApiBackups) {
                 $responderErrorApiBackups(401, 'La sesión expiró. Inicia sesión de nuevo.');
             }
            header("Location: ?pagina=login");
            exit;
        }
        
        if ($nombreRol !== "Desarrollador") {
             if ($solicitudApiBackups) {
                 $responderErrorApiBackups(403, 'No tienes permisos para importar respaldos.');
             }
            $destino = $nivelRol <= 2 ? 'catalogo' : 'home';
            header("Location: ?pagina={$destino}");
            exit;
        }
    }
    // 4. Si la ruta requiere autenticación (cualquier usuario logueado)
    elseif ($rutaAutenticada) {
        if (!$usuarioLogueado) {
            header("Location: ?pagina=login");
            exit;
        }
    }
    // 5. Por defecto, si la ruta no está en ninguna categoría, requiere autenticación (más seguro)
    else {
        if (!$usuarioLogueado) {
            header("Location: ?pagina=login");
            exit;
        }
    }
    
    // Si todo está correcto, cargar el controlador
    require_once("controlador/".$pagina.".php");

?>
