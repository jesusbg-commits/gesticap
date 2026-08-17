<?php
// actions/delete_despiece.php
//
// Deshace un despiece completo:
//   1. Comprueba que NO se haya vendido nada de las piezas generadas.
//      Si ya se vendió algo, no se puede deshacer (habría que borrar
//      antes esas ventas), y se avisa.
//   2. Devuelve los kg al lote de origen y al stock del producto entero.
//   3. Elimina las piezas generadas y descuenta su stock.
//   4. Borra la merma automática que generó ese despiece.
session_start();
include("../includes/db.php");
include("../includes/permisos.php");
exigir_admin("../pages/despiece.php");

if (!isset($_SESSION['usuario_id'])) {
    die("Error: No has iniciado sesión.");
}

$id = $_GET['id'] ?? null;
if (!ctype_digit((string) $id)) {
    die("Despiece no válido.");
}

$volver = "../pages/despiece.php";

// Traer el despiece
$stmtD = $conn->prepare("SELECT * FROM despieces WHERE id = ?");
$stmtD->bind_param("i", $id);
$stmtD->execute();
$despiece = $stmtD->get_result()->fetch_assoc();

if (!$despiece) {
    header("Location: {$volver}?msg=" . urlencode("Ese despiece ya no existe."));
    exit();
}

// Comprobar que ninguna pieza generada se haya vendido ya
$stmtPiezas = $conn->prepare("SELECT id, corte_id, cantidad, cantidad_restante FROM lotes_corte_v2 WHERE despiece_id = ?");
$stmtPiezas->bind_param("i", $id);
$stmtPiezas->execute();
$piezas = $stmtPiezas->get_result()->fetch_all(MYSQLI_ASSOC);

foreach ($piezas as $p) {
    if ((float) $p['cantidad_restante'] < (float) $p['cantidad']) {
        echo "<script>
                alert('No se puede deshacer este despiece: ya se ha vendido (o dado de baja) parte de las piezas que generó. Borra primero esas salidas en la página de Salidas.');
                window.location.href='{$volver}';
              </script>";
        exit();
    }
}

$conn->begin_transaction();
try {
    // 1. Quitar el stock de cada pieza y borrar sus lotes
    $updateCorte = $conn->prepare("UPDATE cortes_producto SET stock_actual = stock_actual - ? WHERE id = ?");
    foreach ($piezas as $p) {
        $updateCorte->bind_param("di", $p['cantidad'], $p['corte_id']);
        $updateCorte->execute();
    }

    $delPiezas = $conn->prepare("DELETE FROM lotes_corte_v2 WHERE despiece_id = ?");
    $delPiezas->bind_param("i", $id);
    $delPiezas->execute();

    // 2. Borrar la merma automatica de este despiece (misma fecha, lote y motivo)
    $delMerma = $conn->prepare(
        "DELETE FROM salidas
         WHERE producto_id = ? AND lote_id = ? AND motivo = 'Merma'
           AND corte_nombre = 'Despiece (hueso/piel/recortes)' AND fecha = ?
         LIMIT 1"
    );
    $delMerma->bind_param("iis", $despiece['producto_id'], $despiece['lote_id'], $despiece['fecha']);
    $delMerma->execute();

    // 3. Devolver los kg al lote de origen y al stock del producto
    $updateLote = $conn->prepare("UPDATE lotes SET cantidad_restante = cantidad_restante + ?, procesado = 0 WHERE id = ?");
    $updateLote->bind_param("di", $despiece['kg_origen'], $despiece['lote_id']);
    $updateLote->execute();

    $updateStock = $conn->prepare("UPDATE productos SET stock = stock + ? WHERE id = ?");
    $updateStock->bind_param("di", $despiece['kg_origen'], $despiece['producto_id']);
    $updateStock->execute();

    // 4. Borrar el despiece
    $delDespiece = $conn->prepare("DELETE FROM despieces WHERE id = ?");
    $delDespiece->bind_param("i", $id);
    $delDespiece->execute();

    $conn->commit();

    $msg = "Despiece deshecho: se han devuelto " . number_format($despiece['kg_origen'], 2) . " kg al lote de origen.";
    header("Location: {$volver}?msg=" . urlencode($msg));
    exit();
} catch (Throwable $e) {
    $conn->rollback();
    echo "<script>alert(" . json_encode("Error al deshacer: " . $e->getMessage()) . "); window.location.href='{$volver}';</script>";
    exit();
}
