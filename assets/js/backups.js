async function leerRespuestaJson(response) {
  const contenido = await response.text();
  try {
    return JSON.parse(contenido);
  } catch (error) {
    if (response.redirected) {
      const urlFinal = new URL(response.url, window.location.href);
      if (urlFinal.searchParams.get('pagina') === 'login') {
        throw new Error('La sesión expiró o ya no tiene permisos. Inicia sesión de nuevo y vuelve a intentar.');
      }
    }

    const titulo = contenido.match(/<title[^>]*>([\s\S]*?)<\/title>/i);
    const detalle = (titulo ? titulo[1] : contenido)
      .replace(/<[^>]*>/g, ' ')
      .replace(/\s+/g, ' ')
      .trim()
      .slice(0, 180);
    throw new Error(
      'El servidor devolvió una respuesta no JSON (HTTP ' + response.status + ').'
        + (detalle ? ' Detalle: ' + detalle : '')
    );
  }
}

document.addEventListener('DOMContentLoaded', function () {
  const button = document.getElementById('manual-backup');
  const message = document.getElementById('manual-backup-message');
  const importForm = document.getElementById('import-backup-form');
  const importButton = document.getElementById('import-backup-button');
  const importMessage = document.getElementById('import-backup-message');
  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

  if (!button || !message) {
    return;
  }

  button.addEventListener('click', async function () {
    const confirmResult = await Swal.fire({
      title: '¿Ejecutar respaldo manual?',
      text: '¿Deseas ejecutar ahora el respaldo configurado para el día de hoy?',
      icon: 'question',
      showCancelButton: true,
      confirmButtonText: 'Sí, respaldar',
      cancelButtonText: 'Cancelar',
      reverseButtons: true
    });

    if (!confirmResult.isConfirmed) {
      return;
    }

    button.disabled = true;
    button.innerHTML = '<i class="fas fa-spinner fa-spin me-1" aria-hidden="true"></i>Respaldando...';
    message.className = 'backup-notice backup-notice-info mt-3 mb-0';
    message.textContent = 'El respaldo está en proceso. Las escrituras de la aplicación se rechazarán temporalmente; habrá que reintentarlas al finalizar.';

    const body = new FormData();
    body.append('accion', 'ejecutar_manual');
    body.append('csrf_token', csrfToken);

    try {
      const response = await fetch('?pagina=backups', {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: body
      });
      const result = await leerRespuestaJson(response);
      if (!response.ok || !result.success) {
        throw new Error(result.message || 'No se pudo completar el respaldo.');
      }

      message.className = 'backup-notice backup-notice-success mt-3 mb-0';
      message.textContent = result.message + ' Tipo: ' + result.type + '. Actualizando la lista...';
      window.setTimeout(function () {
        window.location.reload();
      }, 1200);
    } catch (error) {
      message.className = 'backup-notice backup-notice-error mt-3 mb-0';
      message.textContent = error.message || 'No se pudo completar el respaldo.';
      button.disabled = false;
      button.innerHTML = '<i class="fas fa-play me-1" aria-hidden="true"></i>Hacer respaldo ahora';
    }
  });

  if (importForm && importButton && importMessage) {
    importForm.addEventListener('submit', async function (event) {
      event.preventDefault();
      const fileInput = document.getElementById('backup-file');
      const databaseInput = document.getElementById('backup-database');
      const file = fileInput?.files?.[0];
      const database = databaseInput?.value || '';

      if (!file) {
        importMessage.className = 'backup-notice backup-notice-error mt-3 mb-0';
        importMessage.textContent = 'Selecciona un archivo de respaldo FULL (.sql.gz).';
        return;
      }

      const confirmResult = await Swal.fire({
        title: '¿Importar el respaldo?',
        text: 'Se reemplazarán las tablas incluidas en ' + database + ' con los datos de "' + file.name + '". Esta acción no se puede deshacer.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Sí, importar',
        cancelButtonText: 'Cancelar',
        confirmButtonColor: '#d39e00',
        reverseButtons: true
      });

      if (!confirmResult.isConfirmed) {
        return;
      }

      importButton.disabled = true;
      importButton.innerHTML = '<i class="fas fa-spinner fa-spin me-1" aria-hidden="true"></i>Importando...';
      importMessage.className = 'backup-notice backup-notice-info mt-3 mb-0';
      importMessage.textContent = 'Importando el respaldo. Las escrituras de la aplicación se rechazarán temporalmente.';

      try {
        const response = await fetch('?pagina=backups', {
          method: 'POST',
          credentials: 'same-origin',
          headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
          },
          body: new FormData(importForm)
        });
        const result = await leerRespuestaJson(response);
        if (!response.ok || !result.success) {
          throw new Error(result.message || 'No se pudo importar el respaldo.');
        }

        importMessage.className = 'backup-notice backup-notice-success mt-3 mb-0';
        importMessage.textContent = result.message + ' Tablas restauradas: ' + result.tables + '.';
        importButton.disabled = false;
        importButton.innerHTML = '<i class="fas fa-upload me-1" aria-hidden="true"></i>Importar respaldo';
      } catch (error) {
        importMessage.className = 'backup-notice backup-notice-error mt-3 mb-0';
        importMessage.textContent = error.message || 'No se pudo importar el respaldo.';
        importButton.disabled = false;
        importButton.innerHTML = '<i class="fas fa-upload me-1" aria-hidden="true"></i>Importar respaldo';
      }
    });
  }
});