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
  <meta name="csrf-token" content="<?php echo $escapar($csrfToken) ?>">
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
    .backup-notice {
      padding: 1rem;
      border-radius: .5rem;
      background-color: #1e1e1e;
      color: #f3f3f3;
    }
    .backup-notice-error {
      border-left: 4px solid #dc3545;
    }
    .backup-notice-info {
      border-left: 4px solid #0dcaf0;
    }
    .backup-notice-success {
      border-left: 4px solid #198754;
    }
    .backup-notice-warning {
      border-left: 4px solid #ffc107;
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
      <div class="backup-notice backup-notice-error mb-3" role="alert"><?php echo $escapar($errorBackups) ?></div>
    <?php endif; ?>

    <div class="row g-3 mb-4">
      <div class="col-12">
        <div class="card div-principal">
          <div class="card-body">
            <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-3">
              <div>
                <h4 class="text-white mb-1"><i class="fas fa-hard-drive texto-rosa me-2" aria-hidden="true"></i>Backups</h4>
                <p class="text-white-50 mb-0">Gestiona los respaldos programados y manuales del sistema</p>
              </div>
              <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="badge <?php echo $escapar($badgeEstado[0]) ?>" id="backup-status-badge">
                  <?php echo $escapar($badgeEstado[1]) ?>
                </span>
                <button type="button" class="btn btn-primary btn-sm mb-0" id="manual-backup">
                  <i class="fas fa-play me-1" aria-hidden="true"></i>Hacer respaldo ahora
                </button>
              </div>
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
            <div class="backup-notice d-none mt-3 mb-0" id="manual-backup-message" role="status" aria-live="polite"></div>
           
          </div>
        </div>
      </div>
    </div>

    <div class="row mb-4">
      <div class="col-12">
        <div class="card div-principal">
          <div class="card-body">
            <h4 class="text-white mb-2"><i class="fas fa-upload texto-rosa me-2" aria-hidden="true"></i>Importar respaldo en Hostinger</h4>
            <p class="text-white-50 mb-3">Sube un respaldo FULL de LoveMakeup (.sql.gz) y elige la base de datos configurada como destino.</p>
            <div class="backup-notice backup-notice-warning mb-3" role="note">
              La importación reemplaza las tablas incluidas en el respaldo mediante <code>DROP TABLE IF EXISTS</code>.
              No se puede deshacer. Usa un respaldo de confianza y verifica cuidadosamente el destino.
            </div>
            <form id="import-backup-form" enctype="multipart/form-data">
              <input type="hidden" name="csrf_token" value="<?php echo $escapar($csrfToken) ?>">
              <input type="hidden" name="accion" value="importar_backup">
              <div class="row g-3 align-items-end">
                <div class="col-12 col-lg-5">
                  <label for="backup-file" class="form-label text-white">Respaldo FULL (.sql.gz, máximo 50 MB)</label>
                  <input class="form-control" type="file" id="backup-file" name="archivo_respaldo" accept=".sql.gz,application/gzip" required>
                </div>
                <div class="col-12 col-lg-4">
                  <label for="backup-database" class="form-label text-white">Base de datos de destino</label>
                  <select class="form-select" id="backup-database" name="base_datos" required>
                    <?php foreach ($basesImportacion as $baseImportacion): ?>
                      <option value="<?php echo $escapar($baseImportacion) ?>"><?php echo $escapar($baseImportacion) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-12 col-lg-3">
                  <button type="submit" class="btn btn-warning mb-0 w-100" id="import-backup-button">
                    <i class="fas fa-upload me-1" aria-hidden="true"></i>Importar respaldo
                  </button>
                </div>
              </div>
            </form>
            <div class="backup-notice d-none mt-3 mb-0" id="import-backup-message" role="status" aria-live="polite"></div>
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

  </div>

  <?php include 'vista/complementos/footer_root.php' ?>
  <script src="assets/js/demo/datatables-demo.js"></script>
  <script src="assets/js/backups.js?v=<?php echo filemtime(__DIR__ . '/../../assets/js/backups.js') ?>"></script>
</body>
</html>
