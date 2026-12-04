<?php
$escapar = static function ($valor): string {
  return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
};
$totalTablas = $diccionario['totalTablas'];
$totalColumnas = $diccionario['totalColumnas'];
$nombreBaseDatos = $diccionario['nombreBaseDatos'];
$claveBaseDatos = $diccionario['baseDatos'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <?php include 'vista/complementos/head_root.php' ?>
  <title>Diccionario de datos | LoveMakeup</title>
</head>
<body class="g-sidenav-show bg-gray-100 dic">
<?php include 'vista/complementos/sidebar_root.php' ?>

<main class="main-content position-relative border-radius-lg">
  <nav class="navbar navbar-main navbar-expand-lg px-0 mx-4 shadow-none border-radius-xl" id="navbarBlur" data-scroll="false">
    <div class="container-fluid py-1 px-3">
      <nav aria-label="breadcrumb">
        <ol class="breadcrumb bg-transparent mb-0 pb-0 pt-1 px-0 me-sm-6 me-5">
          <li class="breadcrumb-item text-sm"><a class="opacity-5 text-white" href="?pagina=root_home">Root</a></li>
          <li class="breadcrumb-item text-sm text-white active" aria-current="page">Diccionario de datos</li>
        </ol>
        <h6 class="font-weight-bolder text-white mb-0">Diccionario de datos</h6>
      </nav>
      <?php include 'vista/complementos/nav_root.php' ?>
      <div class="preloader-wrapper">
        <div class="preloader"></div>
      </div>
    </div>
  </nav>

  <div class="container-fluid py-4">
    <?php if ($errorBaseDatos !== null): ?>
      <div class="root-notice root-notice-error mb-3" role="alert"><?php echo $escapar($errorBaseDatos) ?></div>
    <?php endif; ?>
    <div class="root-notice root-notice-error d-none mb-3" id="diccionarioError" role="alert"></div>

    <div class="card div-principal shadow-sm mb-4">
      <div class="card-body">
        <div class="row align-items-center g-4">
          <div class="col-12 col-lg-6">
            <h4 class="text-white mb-1">
              <i class="fas fa-database texto-rosa me-2" aria-hidden="true"></i>Diccionario de datos
            </h4>
            <p class="text-white-50 mb-3">Consulta las tablas y la estructura de cada base de datos.</p>
            <div class="btn-group" role="group" aria-label="Seleccionar base de datos">
              <button type="button" class="btn btn-sm mb-0 btn-primary"
                 data-db-select data-base-datos="negocio" aria-pressed="true">
                Negocio
              </button>
              <button type="button" class="btn btn-sm mb-0 btn-outline-light"
                 data-db-select data-base-datos="seguridad" aria-pressed="false">
                Seguridad
              </button>
            </div>
            <span class="text-white-50 ms-2" id="nombreBaseDatos"><?php echo $escapar($nombreBaseDatos) ?></span>
          </div>
          <div class="col-6 col-lg-3">
            <div class="rounded p-3 bg-s h-100">
              <small class="d-block text-white-50">Tablas</small>
              <strong class="h4 text-white mb-0" id="totalTablas"><?php echo $escapar($totalTablas) ?></strong>
            </div>
          </div>
          <div class="col-6 col-lg-3">
            <div class="rounded p-3 bg-s h-100">
              <small class="d-block text-white-50">Columnas</small>
              <strong class="h4 text-white mb-0" id="totalColumnas"><?php echo $escapar($totalColumnas) ?></strong>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="card div-principal shadow-sm mb-4">
      <div class="card-body">
        <div class="row g-4">
          <div class="col-12 col-xl-4">
            <label for="buscarTabla" class="form-label text-white">Buscar tabla</label>
            <input type="search" class="form-control mb-3" id="buscarTabla" placeholder="Escribe el nombre de una tabla..." autocomplete="off">
            <div class="list-group diccionario-lista" id="listaTablas" aria-label="Tablas de <?php echo $escapar($nombreBaseDatos) ?>">
            </div>
            <p id="tablasSinResultados" class="text-white-50 text-center py-3 mb-0 d-none">No se encontraron tablas.</p>
            <p class="text-center text-white-50 py-3 mb-0" id="tablasLoading" role="status">
              <span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Cargando tablas...
            </p>
          </div>

          <div class="col-12 col-xl-8">
            <div class="card h-100 border">
              <div class="card-header div-principal">
                <h5 class="text-white mb-0" id="tablaNombre">
                  <?php if ($tablaSeleccionada !== null): ?>
                    <i class="fas fa-table texto-rosa me-2" aria-hidden="true"></i><?php echo $escapar($tablaSeleccionada) ?>
                  <?php else: ?>
                    Estructura de tabla
                  <?php endif; ?>
                </h5>
                <small class="text-white-50" id="cantidadColumnas"><?php echo count($columnas) ?> columnas</small>
              </div>
              <div class="card-body div-principal position-relative">
                <div class="text-center text-white-50 py-3" id="diccionarioLoading" role="status">
                  <span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Cargando estructura...
                </div>
                <div id="columnasContenido"></div>
                <p class="small text-white-50 mt-3 mb-0 d-none" id="llavesInferidasAviso">
                  Las llaves marcadas con * se infieren por convención de nombres; no están declaradas como restricciones en la base de datos.
                </p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <?php include 'vista/complementos/footer_root.php' ?>
  <script src="assets/js/base_datos.js?v=<?php echo filemtime(__DIR__ . '/../../assets/js/base_datos.js') ?>"></script>
</body>
</html>
