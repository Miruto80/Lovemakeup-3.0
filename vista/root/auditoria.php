<!DOCTYPE html>
<html lang="es">
<head>
  <?php include 'vista/complementos/head_root.php' ?>
  <title>Auditoría del Sistema | LoveMakeup</title>
</head>
<body class="g-sidenav-show bg-gray-100 dic">
<?php include 'vista/complementos/sidebar_root.php' ?>

<main class="main-content position-relative border-radius-lg">
  <nav class="navbar navbar-main navbar-expand-lg px-0 mx-4 shadow-none border-radius-xl" id="navbarBlur" data-scroll="false">
    <div class="container-fluid py-1 px-3">
      <nav aria-label="breadcrumb">
        <ol class="breadcrumb bg-transparent mb-0 pb-0 pt-1 px-0 me-sm-6 me-5">
          <li class="breadcrumb-item text-sm"><a class="opacity-5 text-white" href="?pagina=root_home">Root</a></li>
          <li class="breadcrumb-item text-sm text-white active" aria-current="page">Auditoría</li>
        </ol>
        <h6 class="font-weight-bolder text-white mb-0">Auditoría del Sistema</h6>
      </nav>
      <?php include 'vista/complementos/nav_root.php' ?>
      <div class="preloader-wrapper">
        <div class="preloader"></div>
      </div>
    </div>
  </nav>

  <div class="container-fluid py-4">
    <div class="row">
      <div class="col-12">
        <div class="card mb-4">
          <div class="card-header pb-0 div-principal">
            <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2 mb-3">
              <h4 class="mb-0 texto-negro">
                <i class="fas fa-file-contract texto-rosa me-2" aria-hidden="true"></i>Logs de consumo de la API
              </h4>
              <button type="button" class="btn btn-info btn-sm mb-0" id="actualizarLogs">
                <i class="fas fa-rotate me-1" aria-hidden="true"></i> Actualizar
              </button>
            </div>
          </div>

          <div class="card-body dic">
            <div id="logsError" class="root-notice root-notice-error d-none mb-3" role="alert"></div>
            <div id="logsLoading" class="text-center text-muted py-3 d-none" role="status">
              <span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>
              Cargando logs...
            </div>
            <div class="row g-3">
              <div class="col-12 col-lg-5">
                <label for="buscarLogs" class="form-label">Buscar logs</label>
                <input type="search" class="form-control mb-3" id="buscarLogs" placeholder="Buscar por nombre de archivo..." autocomplete="off">
                <div class="border rounded" style="max-height: 60vh; overflow-y: auto;">
                  <div id="logsList" class="list-group"></div>
                </div>
                <p id="logsEmpty" class="text-muted text-center py-3 d-none">No hay archivos de log disponibles.</p>
                <p id="logsNoResults" class="text-muted text-center py-3 d-none">No se encontraron logs con ese nombre.</p>
              </div>
              <div class="col-12 col-lg-7 ">
                <div class="card h-100 border ">
                  <div class="card-header d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2 div-principal">
                    <strong id="logPreviewName" class="text-break">Selecciona un archivo para visualizarlo.</strong>
                    <button type="button" class="btn btn-success btn-sm mb-0 flex-shrink-0" id="descargarLog" disabled>
                      <i class="fas fa-download me-1" aria-hidden="true"></i> Descargar
                    </button>
                  </div>
                  <div class="card-body div-principal">
                    <div id="logPreviewNotice" class="root-notice root-notice-warning py-2 d-none" role="status">
                      Vista previa limitada a las últimas 512 KB. Descarga el archivo para ver el contenido completo.
                    </div>
                    <pre id="logPreview" class="bg-light border rounded p-3 mb-0 dic" style="min-height: 18rem; max-height: 60vh; overflow: auto; white-space: pre-wrap; overflow-wrap: anywhere;">Selecciona un archivo de la lista.</pre>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <?php include 'vista/complementos/footer_root.php' ?>
<script src="assets/js/auditoria.js?v=2"></script>
</body>
</html>
