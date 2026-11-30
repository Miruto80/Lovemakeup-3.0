<?php
$escapar = static function ($valor): string {
  return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
};
$estadoBackup = $ultimaEjecucion['status'] ?? 'never';
$badgeEstado = [
  'success' => ['bg-success', 'Completado'],
  'failed' => ['bg-danger', 'Fallido'],
  'running' => ['bg-warning text-dark', 'En ejecución'],
  'never' => ['bg-secondary', 'Sin ejecuciones'],
  'unavailable' => ['bg-danger', 'No disponible'],
][$estadoBackup] ?? ['bg-secondary', 'Desconocido'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <?php include 'vista/complementos/head_root.php' ?>
  <title>Backups del Sistema | LoveMakeup</title>
  <style>
    #myTable_wrapper,
    #myTable_wrapper .dataTables_info,
    #myTable_wrapper label {
      color: #f3f3f3;
    }
    #myTable {
      color: #f3f3f3;
    }
    #myTable td,
    #myTable th {
      vertical-align: middle;
    }
    .backup-command {
      display: block;
      overflow-wrap: anywhere;
      white-space: normal;
      color: #ffd2e8;
    }
  </style>
</head>
<body class="g-sidenav-show bg-gray-100 dic">
<?php include 'vista/complementos/sidebar_root.php' ?>

<main class="main-content position-relative border-radius-lg">
  <nav class="navbar navbar-main navbar-expand-lg px-0 mx-4 shadow-none border-radius-xl" id="navbarBlur" data-scroll="false">
    <div class="container-fluid py-1 px-3">
      <nav aria-label="breadcrumb">
        <ol class="breadcrumb bg-transparent mb-0 pb-0 pt-1 px-0 me-sm-6 me-5">
          <li class="breadcrumb-item text-sm"><a class="opacity-5 text-white" href="?pagina=root_home">Root</a></li>
          <li class="breadcrumb-item text-sm text-white active" aria-current="page">Backups</li>
        </ol>
        <h6 class="font-weight-bolder text-white mb-0">Respaldos de bases de datos</h6>
      </nav>
      <?php include 'vista/complementos/nav_root.php' ?>
      <div class="preloader-wrapper">
        <div class="preloader"></div>
      </div>
    </div>
  </nav>

  <div class="container-fluid py-4">
    <?php if ($errorBackups !== null): ?>
      <div class="alert alert-danger" role="alert"><?php echo $escapar($errorBackups) ?></div>
    <?php endif; ?>

    <div class="row g-3 mb-4">
      <div class="col-12 col-xl-8">
        <div class="card div-principal h-100">
          <div class="card-body">
            <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2 mb-3">
              <div>
                <h4 class="text-white mb-1"><i class="fas fa-hard-drive texto-rosa me-2" aria-hidden="true"></i>Política semanal</h4>
                <p class="text-white-50 mb-0">Cada día usa la acción definida en passconfig.env. Los incrementales continúan la cadena secuencial por binlog.</p>
              </div>
              <span class="badge <?php echo $escapar($badgeEstado[0]) ?> align-self-start align-self-sm-center">
                <?php echo $escapar($badgeEstado[1]) ?>
              </span>
            </div>
            <p class="mb-1 text-white">
              Última ejecución:
              <strong><?php echo $escapar($ultimaEjecucion['finished_at'] ?? $ultimaEjecucion['started_at'] ?? 'Sin registro') ?></strong>
            </p>
            <p class="mb-0 text-white"><?php echo $escapar($ultimaEjecucion['message'] ?? 'Configura el scheduler para activar los respaldos automáticos.') ?></p>
            <div class="row g-2 mt-3">
              <?php foreach ($cronogramaBackups as $dia => $tipo): ?>
                <div class="col-6 col-md-4 col-xl">
                  <div class="rounded p-2 text-center" style="background: rgba(255,255,255,.08)">
                    <small class="d-block text-white-50"><?php echo $escapar($dia) ?></small>
                    <span class="badge <?php echo $tipo === 'FULL' ? 'bg-primary' : 'bg-info text-dark' ?>">
                      <?php echo $escapar($tipo) ?>
                    </span>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </div>
      <div class="col-12 col-xl-4">
        <div class="card div-principal h-100">
          <div class="card-body">
            <h5 class="text-white"><i class="fas fa-shield-halved texto-rosa me-2" aria-hidden="true"></i>Bloqueo de escrituras</h5>
            <p class="text-white-50 mb-0">
              Durante el respaldo se rechazan temporalmente las solicitudes de escritura de esta aplicación.
              No se bloquean clientes externos conectados directamente a MySQL.
            </p>
          </div>
        </div>
      </div>
    </div>

    <div class="row">
      <div class="col-12">
        <div class="card div-principal mb-4">
          <div class="card-header pb-0 div-principal">
            <h4 class="text-white mb-3"><i class="fas fa-box-archive texto-rosa me-2" aria-hidden="true"></i>Archivos de respaldo</h4>
          </div>
          <div class="card-body">
            <div class="table-responsive">
              <table class="table table-hover align-items-center mb-0" id="myTable" width="100%">
                <thead>
                  <tr>
                    <th class="text-uppercase text-white text-xxs font-weight-bolder">Base de datos</th>
                    <th class="text-uppercase text-white text-xxs font-weight-bolder">Tipo</th>
                    <th class="text-uppercase text-white text-xxs font-weight-bolder">Fecha</th>
                    <th class="text-uppercase text-white text-xxs font-weight-bolder">Tamaño</th>
                    <th class="text-uppercase text-white text-xxs font-weight-bolder text-center">Descarga</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($respaldos as $respaldo): ?>
                    <tr>
                      <td class="text-white text-sm"><?php echo $escapar($respaldo['base_datos']) ?></td>
                      <td>
                        <span class="badge <?php echo $respaldo['tipo'] === 'FULL' ? 'bg-primary' : 'bg-info text-dark' ?>">
                          <?php echo $escapar($respaldo['tipo']) ?>
                        </span>
                      </td>
                      <td class="text-white text-sm"><?php echo $escapar($respaldo['fecha']) ?></td>
                      <td class="text-white text-sm"><?php echo $escapar(number_format((int) $respaldo['tamano_bytes'], 0, ',', '.')) ?> bytes</td>
                      <td class="text-center">
                        <a class="btn btn-success btn-sm mb-0" href="?pagina=backups&amp;descargar=<?php echo rawurlencode($respaldo['nombre']) ?>">
                          <i class="fas fa-download me-1" aria-hidden="true"></i> Descargar
                        </a>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
            <?php if ($respaldos === []): ?>
              <p class="text-center text-white-50 mb-0">Todavía no hay respaldos disponibles.</p>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>

    <div class="row">
      <div class="col-12">
        <div class="card div-principal mb-4">
          <div class="card-body">
            <h5 class="text-white"><i class="fas fa-clock texto-rosa me-2" aria-hidden="true"></i>Activar ejecución automática</h5>
            <p class="text-white-50">El mismo ejecutor se usa en los dos entornos. Programa su ejecución diaria a las 23:00 y configura la zona horaria del scheduler igual a APP_TIMEZONE. El tipo de cada día se puede cambiar en passconfig.env.</p>
            <p class="text-white-50">Para restaurar, importa el respaldo FULL más reciente y aplica los incrementales posteriores en orden cronológico para cada base. Un día configurado como FULL inicia una nueva cadena.</p>
            <div class="mb-3">
              <strong class="text-white">Windows / XAMPP — acción del Programador de tareas:</strong>
              <code class="backup-command"><?php echo $escapar($comandoWindows) ?></code>
              <small class="d-block text-white-50 mt-1">También puedes configurar como acción el archivo scripts/run_database_backups_xampp.cmd.</small>
            </div>
            <div>
              <strong class="text-white">Hostinger — comando de cron:</strong>
              <code class="backup-command"><?php echo $escapar($comandoHostinger) ?></code>
              <small class="d-block text-white-50 mt-1">Sustituye USUARIO/DOMINIO por la ruta real de tu cuenta y programa el cron para las 23:00.</small>
            </div>
            <div class="alert alert-warning mt-3 mb-0" role="alert">
              Se requiere proc_open, mysqldump/mysqlbinlog accesibles, binlogs habilitados en formato ROW y permisos SHOW MASTER STATUS/SHOW BINARY LOGS. Si Hostinger compartido no ofrece estas capacidades, la ejecución fallará explícitamente y no guardará un incremental falso.
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <?php include 'vista/complementos/footer_root.php' ?>
  <script src="assets/js/demo/datatables-demo.js"></script>
</body>
</html>
