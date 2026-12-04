<?php

use LoveMakeup\Proyecto\Modelo\Bitacora;

if (!function_exists('registrarBitacora')) {
    function registrarBitacora($accion, $descripcion, $modulo = 'Cliente')
    {
        if (empty($_SESSION['id'])) {
            error_log('No se pudo registrar en bitácora: no hay una sesión activa.');
            return false;
        }

        $datos = [
            'id_persona' => $_SESSION['id'],
            'accion' => $accion,
            'descripcion' => $descripcion,
        ];

        $bitacoraObj = new Bitacora();
        $resultado = $bitacoraObj->registrarOperacion($accion, $modulo, $datos);

        if (!is_array($resultado) || ($resultado['respuesta'] ?? 0) != 1) {
            error_log('No se pudo registrar en bitácora la acción "' . $accion . '" del módulo "' . $modulo . '".');
        }

        return $resultado;
    }
}
