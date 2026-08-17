<?php
// includes/permisos.php
//
// Control de permisos por rol, centralizado en un solo sitio para no
// repetir la misma comprobación en cada archivo (y para que sea fácil
// cambiar la política más adelante).
//
// Política actual:
//   - Administrador: acceso total (registrar, borrar, informes).
//   - Empleado: puede REGISTRAR todo (entradas, salidas, despieces,
//     productos, proveedores) pero NO puede borrar/deshacer nada ni
//     descargar informes económicos.

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function es_admin(): bool {
    return ($_SESSION['rol'] ?? '') === 'Administrador';
}

/**
 * Corta la ejecución si el usuario no es administrador.
 * $volver: página a la que redirigir con el aviso.
 */
function exigir_admin(string $volver = '../pages/dashboard.php'): void {
    if (!es_admin()) {
        $msg = 'No tienes permisos para esta acción. Solo un administrador puede hacerlo.';
        header("Location: {$volver}?error=" . urlencode($msg));
        exit();
    }
}
