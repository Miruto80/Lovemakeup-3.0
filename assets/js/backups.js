document.addEventListener('DOMContentLoaded', function () {
  const button = document.getElementById('manual-backup');
  const message = document.getElementById('manual-backup-message');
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
      const result = await response.json();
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
});