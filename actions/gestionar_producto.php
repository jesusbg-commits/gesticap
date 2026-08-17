<?php
// actions/gestionar_producto.php
//
// Tres acciones sobre un producto:
//
//   archivar   -> lo oculta de los listados de trabajo (Entradas, Salidas,
//                 Despiece) pero CONSERVA todo su histórico, para que el
//                 balance y las estadísticas sigan cuadrando. Es lo normal
//                 cuando dejas de trabajar con un producto.
//
//   desarchivar-> vuelve a ponerlo activo.
//
//   borrar     -> elimina el producto Y TODOS sus movimientos (entradas,
//                 salidas, lotes, despieces y piezas) de forma permanente.
//                 Solo debería usarse para limpiar datos de prueba: los
//                 importes de esos movimientos desaparecerán del Dashboard.
include("../includes/db.php");
include("../includes/permisos.php");

if (!isset($_SESSION['usuario_id'])) {
    die("Error: No has iniciado sesión.");
}

// Archivar, desarchivar y borrar son acciones de administrador
exigir_admin("../pages/productos.php");

$id = $_GET['id'] ?? null;
$accion = $_GET['accion'] ?? 'archivar';

if (!ctype_digit((string) $id)) {
    die("Producto no válido.");
}

$volver = "../pages/productos.php";

if ($accion === 'archivar' || $accion === 'desarchivar') {
    $valor = ($accion === 'archivar') ? 1 : 0;
    $stmt = $conn->prepare("UPDATE productos SET archivado = ? WHERE id = ?");
    $stmt->bind_param("ii", $valor, $id);
    $stmt->execute();

    $msg = ($accion === 'archivar')
        ? "Producto archivado. Ya no aparece en Entradas, Salidas ni Despiece, pero su histórico se conserva."
        : "Producto reactivado.";
    header("Location: {$volver}?msg=" . urlencode($msg));
    exit();
}

if ($accion === 'borrar') {
    // Solo un administrador puede borrar datos de forma permanente
    if (!es_admin()) {
        header("Location: {$volver}?error=" . urlencode("Solo un administrador puede borrar productos de forma permanente."));
        exit();
    }

    $conn->begin_transaction();
    try {
        // El orden importa: primero lo que depende de otras tablas.
        // 1. Salidas del producto (ventas, mermas, caducados)
        $del = $conn->prepare("DELETE FROM salidas WHERE producto_id = ?");
        $del->bind_param("i", $id);
        $del->execute();

        // 2. Piezas generadas en despieces de este producto
        $delPiezas = $conn->prepare(
            "DELETE lc FROM lotes_corte_v2 lc
             JOIN despieces d ON d.id = lc.despiece_id
             WHERE d.producto_id = ?"
        );
        $delPiezas->bind_param("i", $id);
        $delPiezas->execute();

        // 3. Despieces
        $delDespieces = $conn->prepare("DELETE FROM despieces WHERE producto_id = ?");
        $delDespieces->bind_param("i", $id);
        $delDespieces->execute();

        // 4. Entradas
        $delEntradas = $conn->prepare("DELETE FROM entradas WHERE producto_id = ?");
        $delEntradas->bind_param("i", $id);
        $delEntradas->execute();

        // 5. Lotes
        $delLotes = $conn->prepare("DELETE FROM lotes WHERE producto_id = ?");
        $delLotes->bind_param("i", $id);
        $delLotes->execute();

        // 6. Definición de piezas
        $delCortes = $conn->prepare("DELETE FROM cortes_producto WHERE producto_id = ?");
        $delCortes->bind_param("i", $id);
        $delCortes->execute();

        // 7. El producto
        $delProd = $conn->prepare("DELETE FROM productos WHERE id = ?");
        $delProd->bind_param("i", $id);
        $delProd->execute();

        $conn->commit();
        header("Location: {$volver}?msg=" . urlencode("Producto y todo su histórico eliminados permanentemente."));
        exit();
    } catch (Throwable $e) {
        $conn->rollback();
        header("Location: {$volver}?error=" . urlencode("No se pudo borrar: " . $e->getMessage()));
        exit();
    }
}

header("Location: {$volver}");
exit();
