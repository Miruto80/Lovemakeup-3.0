(function () {
  'use strict';

  var buscarTabla = document.getElementById('buscarTabla');
  var listaTablas = document.getElementById('listaTablas');
  var mensajeSinResultados = document.getElementById('tablasSinResultados');
  var tablasLoading = document.getElementById('tablasLoading');
  var columnasContenido = document.getElementById('columnasContenido');
  var nombreTabla = document.getElementById('tablaNombre');
  var cantidadColumnas = document.getElementById('cantidadColumnas');
  var loading = document.getElementById('diccionarioLoading');
  var error = document.getElementById('diccionarioError');
  var notaLlavesInferidas = document.getElementById('llavesInferidasAviso');
  var baseDatosActual = 'negocio';
  var cargaActual = 0;

  function escapar(valor) {
    return String(valor == null ? '' : valor).replace(/[&<>"']/g, function (caracter) {
      return {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
      }[caracter];
    });
  }

  function filtrarTablas() {
    var termino = buscarTabla.value.trim().toLocaleLowerCase();
    var tablas = Array.prototype.slice.call(listaTablas.querySelectorAll('[data-nombre-tabla]'));
    var visibles = 0;

    tablas.forEach(function (tabla) {
      var coincide = tabla.getAttribute('data-nombre-tabla').toLocaleLowerCase().indexOf(termino) !== -1;
      tabla.classList.toggle('d-none', !coincide);
      if (coincide) {
        visibles++;
      }
    });

    mensajeSinResultados.classList.toggle('d-none', visibles !== 0 || tablas.length === 0);
  }

  function renderizarTablas(datos) {
    listaTablas.innerHTML = datos.tablas.map(function (tabla) {
      var seleccionada = tabla.nombre === datos.tablaSeleccionada;
      return '<button type="button" class="list-group-item list-group-item-action d-flex align-items-center justify-content-between '
        + (seleccionada ? 'bg-activo text-white' : 'div-principal text-white')
        + '" data-nombre-tabla="' + escapar(tabla.nombre) + '" data-tabla="' + escapar(tabla.nombre) + '" data-table-select'
        + (seleccionada ? ' aria-current="true"' : '') + '>'
        + '<span class="text-break me-2"><i class="fas fa-table texto-rosa me-2" aria-hidden="true"></i>'
        + escapar(tabla.nombre) + '</span><span class="badge bg-secondary">'
        + escapar(tabla.total_columnas) + '</span></button>';
    }).join('');

    var tablasVacias = document.getElementById('tablasVacias');
    if (datos.tablas.length === 0) {
      if (!tablasVacias) {
        tablasVacias = document.createElement('p');
        tablasVacias.id = 'tablasVacias';
        tablasVacias.className = 'text-white-50 text-center py-3 mb-0';
        tablasVacias.textContent = 'Esta base de datos no contiene tablas.';
        listaTablas.parentNode.appendChild(tablasVacias);
      }
    } else if (tablasVacias) {
      tablasVacias.remove();
    }

    filtrarTablas();
  }

  function renderizarColumnas(datos) {
    nombreTabla.innerHTML = datos.tablaSeleccionada
      ? '<i class="fas fa-table texto-rosa me-2" aria-hidden="true"></i>' + escapar(datos.tablaSeleccionada)
      : 'Estructura de tabla';
    cantidadColumnas.textContent = datos.columnas.length + ' columnas';

    var tieneLlavesInferidas = datos.columnas.some(function (columna) {
      return Number(columna.es_pk_inferida) === 1 || Number(columna.es_fk_inferida) === 1;
    });
    notaLlavesInferidas.classList.toggle('d-none', !tieneLlavesInferidas);

    if (datos.tablaSeleccionada && datos.columnas.length > 0) {
      var filas = datos.columnas.map(function (columna) {
        var llaves = '';
        if (Number(columna.es_pk) === 1) {
          var pkInferida = Number(columna.es_pk_inferida) === 1;
          llaves += '<span class="badge bg-primary"'
            + (pkInferida ? ' title="PK inferida por convencion; no declarada en la base de datos"' : '')
            + '>PK' + (pkInferida ? '*' : '') + '</span> ';
        }
        if (Number(columna.es_fk) === 1) {
          var fkInferida = Number(columna.es_fk_inferida) === 1;
          llaves += '<span class="badge bg-info text-dark"'
            + (fkInferida ? ' title="FK inferida por convencion; no declarada en la base de datos"' : '')
            + '>FK' + (fkInferida ? '*' : '') + '</span>';
        }
        if (llaves === '') {
          llaves = '<span class="text-white-50">—</span>';
        }

        return '<tr><td class="text-white font-weight-bold">' + escapar(columna.nombre) + '</td>'
          + '<td><code>' + escapar(columna.tipo) + '</code></td>'
          + '<td>' + (columna.nullable === 'YES' ? 'Sí' : 'No') + '</td>'
          + '<td class="text-break">' + (columna.valor_default === null ? 'NULL' : escapar(columna.valor_default)) + '</td>'
          + '<td>' + llaves + '</td>'
          + '<td class="text-white-50">' + (columna.extra === '' ? '—' : escapar(columna.extra)) + '</td></tr>';
      }).join('');

      columnasContenido.innerHTML = '<div class="table-responsive diccionario-tabla-wrapper">'
        + '<table class="table table-hover align-middle mb-0 diccionario-tabla"><thead><tr>'
        + '<th class="text-uppercase text-white-50 text-xxs">Columna</th>'
        + '<th class="text-uppercase text-white-50 text-xxs">Tipo de dato</th>'
        + '<th class="text-uppercase text-white-50 text-xxs">Nulable</th>'
        + '<th class="text-uppercase text-white-50 text-xxs">Default</th>'
        + '<th class="text-uppercase text-white-50 text-xxs">Llave</th>'
        + '<th class="text-uppercase text-white-50 text-xxs">Extra</th>'
        + '</tr></thead><tbody>' + filas + '</tbody></table></div>';
      return;
    }

    columnasContenido.innerHTML = '<p class="text-white-50 mb-0">'
      + (datos.tablaSeleccionada ? 'No se encontraron columnas para esta tabla.' : 'Esta base de datos no contiene tablas.')
      + '</p>';
  }

  function actualizarVista(datos) {
    baseDatosActual = datos.baseDatos;
    document.getElementById('nombreBaseDatos').textContent = datos.nombreBaseDatos;
    document.getElementById('totalTablas').textContent = datos.totalTablas;
    document.getElementById('totalColumnas').textContent = datos.totalColumnas;
    listaTablas.setAttribute('aria-label', 'Tablas de ' + datos.nombreBaseDatos);

    Array.prototype.forEach.call(document.querySelectorAll('[data-db-select]'), function (boton) {
      var activo = boton.getAttribute('data-base-datos') === datos.baseDatos;
      boton.classList.toggle('btn-primary', activo);
      boton.classList.toggle('btn-outline-light', !activo);
      boton.setAttribute('aria-pressed', activo ? 'true' : 'false');
    });

    renderizarTablas(datos);
    renderizarColumnas(datos);
  }

  function cargar(baseDatos, tabla) {
    var identificadorCarga = ++cargaActual;
    var formulario = new FormData();
    formulario.append('pagina', 'base_datos');
    formulario.append('accion', 'cargar_diccionario');
    formulario.append('base_datos', baseDatos);
    formulario.append('tabla', tabla || '');

    loading.classList.remove('d-none');
    tablasLoading.classList.remove('d-none');
    error.classList.add('d-none');

    fetch(window.location.pathname, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Accept': 'application/json' },
      body: formulario
    })
      .then(function (respuesta) {
        var tipoContenido = respuesta.headers.get('content-type') || '';
        if (tipoContenido.indexOf('application/json') === -1) {
          throw new Error(respuesta.redirected
            ? 'La sesión expiró o no tienes permiso para consultar el diccionario.'
            : 'El servidor devolvió una respuesta inesperada en lugar de JSON.');
        }
        return respuesta.json().then(function (datos) {
          if (!respuesta.ok || !datos.success) {
            throw new Error(datos.message || 'No se pudo cargar la estructura.');
          }
          return datos;
        });
      })
      .then(function (datos) {
        if (identificadorCarga === cargaActual) {
          actualizarVista(datos);
        }
      })
      .catch(function (fallo) {
        if (identificadorCarga !== cargaActual) {
          return;
        }
        error.textContent = fallo.message || 'Error de conexión al consultar la base de datos.';
        error.classList.remove('d-none');
      })
      .finally(function () {
        if (identificadorCarga === cargaActual) {
          loading.classList.add('d-none');
          tablasLoading.classList.add('d-none');
        }
      });
  }

  buscarTabla.addEventListener('input', filtrarTablas);

  document.addEventListener('click', function (evento) {
    var boton = evento.target.closest('[data-db-select], [data-table-select]');
    if (!boton || boton.disabled) {
      return;
    }

    if (boton.hasAttribute('data-db-select')) {
      buscarTabla.value = '';
      cargar(boton.getAttribute('data-base-datos'), '');
      return;
    }

    cargar(baseDatosActual, boton.getAttribute('data-tabla'));
  });

  window.history.replaceState({}, '', window.location.pathname + '?pagina=base_datos');
  cargar(baseDatosActual, '');
}());
