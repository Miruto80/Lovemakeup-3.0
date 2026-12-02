$(function () {
  const endpoint = '?pagina=auditoria';
  let logSeleccionado = '';

  function mostrarError(mensaje) {
    $('#logsError').text(mensaje).removeClass('d-none');
  }

  function filtrarLogs() {
    const termino = String($('#buscarLogs').val() || '').trim().toLocaleLowerCase('es');
    let visibles = 0;
    const $items = $('#logsList').children();

    $items.each(function () {
      const nombre = String($(this).data('nombre') || '').toLocaleLowerCase('es');
      const coincide = nombre.includes(termino);
      $(this).toggle(coincide);
      if (coincide) {
        visibles += 1;
      }
    });

    $('#logsNoResults').toggleClass('d-none', $items.length === 0 || visibles > 0);
  }

  function descargarArchivo(nombre) {
    const datos = new FormData();
    datos.append('descargar_log', nombre);
    $('#logsError').addClass('d-none').text('');

    fetch(endpoint, {
      method: 'POST',
      body: datos,
      credentials: 'same-origin'
    }).then(function (respuesta) {
      if (!respuesta.ok) {
        return respuesta.json().then(function (error) {
          throw new Error(error.message || 'No se pudo descargar el log.');
        }, function () {
          throw new Error('No se pudo descargar el log.');
        });
      }
      return respuesta.blob();
    }).then(function (archivo) {
      const url = URL.createObjectURL(archivo);
      const enlace = document.createElement('a');
      enlace.href = url;
      enlace.download = nombre;
      document.body.appendChild(enlace);
      enlace.click();
      enlace.remove();
      window.setTimeout(function () {
        URL.revokeObjectURL(url);
      }, 1000);
    }).catch(function (error) {
      mostrarError(error.message || 'No se pudo descargar el log.');
    });
  }

  function cargarLog(nombre) {
    logSeleccionado = nombre;
    $('#logPreviewName').text(nombre);
    $('#logPreview').text('Cargando...');
    $('#logPreviewNotice').addClass('d-none');
    $('#descargarLog').prop('disabled', true);
    $('#logsError').addClass('d-none').text('');

    $.ajax({
      url: endpoint,
      type: 'POST',
      dataType: 'json',
      data: { leer_log: nombre },
      success: function (respuesta) {
        if (!respuesta.success || !respuesta.log) {
          $('#logPreview').text('');
          mostrarError(respuesta.message || 'No se pudo leer el log.');
          return;
        }

        $('#logPreview').text(respuesta.log.contenido);
        $('#logPreviewNotice').toggleClass('d-none', !respuesta.log.truncado);
        $('#descargarLog').prop('disabled', false);
      },
      error: function (xhr) {
        $('#logPreview').text('');
        mostrarError(
          xhr.responseJSON && xhr.responseJSON.message
            ? xhr.responseJSON.message
            : 'No se pudo leer el log.'
        );
      }
    });
  }

  function cargarListaLogs() {
    logSeleccionado = '';
    $('#logsError').addClass('d-none').text('');
    $('#logsLoading').removeClass('d-none');
    $('#logsEmpty').addClass('d-none');
    $('#logsList').empty();
    $('#logPreviewName').text('Selecciona un archivo para visualizarlo.');
    $('#logPreview').text('Selecciona un archivo de la lista.');
    $('#logPreviewNotice').addClass('d-none');
    $('#descargarLog').prop('disabled', true);

    $.ajax({
      url: endpoint,
      type: 'POST',
      dataType: 'json',
      data: { listar_logs: 1 },
      success: function (respuesta) {
        if (!respuesta.success || !Array.isArray(respuesta.logs)) {
          mostrarError(respuesta.message || 'No se pudieron cargar los logs.');
          return;
        }

        respuesta.logs.forEach(function (log) {
          const nombre = String(log.nombre || '');
          const $item = $('<div>').addClass('list-group-item div-principal');
          $item.data('nombre', nombre);
          const $contenido = $('<div>').addClass('d-flex flex-column flex-sm-row justify-content-between gap-2 div-principal');
          const $datos = $('<div>').addClass('min-w-0');
          $('<strong>').addClass('d-block text-break').text(nombre).appendTo($datos);
          $('<small>').addClass('d-block text-muted').text('Modificado: ' + (log.modificado || 'N/D')).appendTo($datos);
          $('<small>').addClass('d-block text-muted').text('Tamaño: ' + Number(log.tamano_bytes || 0).toLocaleString('es-VE') + ' bytes').appendTo($datos);

          const $acciones = $('<div>').addClass('d-flex flex-shrink-0 gap-1 align-items-start div-principal');
          $('<button>')
            .attr({ type: 'button', 'aria-label': 'Visualizar ' + nombre })
            .addClass('btn btn-outline-primary btn-sm mb-0 js-ver-log')
            .data('nombre', nombre)
            .text('Ver')
            .appendTo($acciones);
          $('<button>')
            .attr({ type: 'button', 'aria-label': 'Descargar ' + nombre })
            .addClass('btn btn-outline-success btn-sm mb-0 js-descargar-log')
            .data('nombre', nombre)
            .html('<i class="fas fa-download" aria-hidden="true"></i>')
            .appendTo($acciones);

          $contenido.append($datos, $acciones);
          $item.append($contenido).appendTo('#logsList');
        });

        if (respuesta.logs.length === 0) {
          $('#logsEmpty').removeClass('d-none');
        }
        filtrarLogs();
      },
      error: function (xhr) {
        mostrarError(
          xhr.responseJSON && xhr.responseJSON.message
            ? xhr.responseJSON.message
            : 'No se pudieron cargar los logs.'
        );
      },
      complete: function () {
        $('#logsLoading').addClass('d-none');
      }
    });
  }

  $('#actualizarLogs').on('click', cargarListaLogs);
  $('#buscarLogs').on('input', filtrarLogs);
  $('#logsList').on('click', '.js-ver-log', function () {
    cargarLog($(this).data('nombre'));
  });
  $('#logsList').on('click', '.js-descargar-log', function () {
    descargarArchivo($(this).data('nombre'));
  });
  $('#descargarLog').on('click', function () {
    if (logSeleccionado) {
      descargarArchivo(logSeleccionado);
    }
  });

  cargarListaLogs();
});
