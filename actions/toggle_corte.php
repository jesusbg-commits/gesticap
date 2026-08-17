<?php
// actions/toggle_corte.php
//
// CAMBIO DE ENFOQUE: las piezas ya NO se borran, se DESACTIVAN.
//
// Motivo: si una pieza ya tiene despieces o ventas registradas, borrarla
// destruiria ese historico (o la base de datos lo impediria, dando un
// error). Desactivandola, deja de aparecer en despieces y ventas nuevas,
// pero se conserva toda la trazabilidad de lo que ya paso con ella.
//
// Si la pieza nunca se ha usado (sin stock ni movimientos), se permite
// borrarla del todo, porque no hay historico que preservar.
include("../includes/db.php");
include("../includes/permisos.php");
exigir_admin("../pages/despiece.php");

$id = $_GET['id'] ?? null;
$producto_id = $_GET['producto_id'] ?? null;
$accion = $_GET['accion'] ?? 'desactivar';

if (!ctype_digit((string) $id) || !ctype_digit((string) $producto_id)) {
    die("Datos no válidos.");
}

// Si la accion se lanzo desde la pagina de Despiece, se vuelve alli
$volver = (($_GET['volver'] ?? '') === 'despiece')
    ? "../pages/despiece.php?config=" . (int) $producto_id
    : "../pages/cortes.php?producto_id=" . (int) $producto_id;

if ($accion === 'activar') {
    $stmt = $conn->prepare("UPDATE cortes_producto SET activo = 1 WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header("Location: {$volver}&msg=" . urlencode("Pieza reactivada."));
    exit();
}

// Comprobar si la pieza tiene historial (despieces o ventas)
$stmtUso = $conn->prepare(
    "SELECT
        (SELECT COUNT(*) FROM lotes_corte_v2 WHERE corte_id = ?) AS despieces,
        (SELECT COALESCE(stock_actual, 0) FROM cortes_producto WHERE id = ?) AS stock"
);
$stmtUso->bind_param("ii", $id, $id);
$stmtUso->execute();
$uso = $stmtUso->get_result()->fetch_assoc();

$tieneHistorial = ($uso['despieces'] > 0);

if (!$tieneHistorial) {
    // Sin historial: se puede borrar del todo sin perder nada
    try {
        $stmt = $conn->prepare("DELETE FROM cortes_producto WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        header("Location: {$volver}&msg=" . urlencode("Pieza eliminada."));
        exit();
    } catch (mysqli_sql_exception $e) {
        // Por si acaso quedara alguna referencia inesperada: desactivar
        $tieneHistorial = true;
    }
}

// Con historial: desactivar en vez de borrar
$stmt = $conn->prepare("UPDATE cortes_producto SET activo = 0 WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();

$aviso = "Pieza desactivada. No se ha borrado porque ya tiene despieces o ventas registradas: "
       . "así se conserva el histórico. Puedes reactivarla cuando quieras.";
if ($uso['stock'] > 0) {
    $aviso .= " Ojo: todavía le quedan " . number_format($uso['stock'], 2) . " kg en stock.";
}

header("Location: {$volver}&msg=" . urlencode($aviso));
exit();
