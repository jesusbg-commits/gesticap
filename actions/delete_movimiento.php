<?php
// actions/delete_movimiento.php
//
// Deshace una entrada o una salida, devolviendo el stock a su sitio.
// Solo administradores (ver includes/permisos.php).
include("../includes/db.php");
include("../includes/permisos.php");
exigir_admin("../pages/dashboard.php");

$tiposValidos = ['entrada' => 'entradas', 'salida' => 'salidas'];

if (isset($_GET['id']) && isset($_GET['tipo']) && ctype_digit((string) $_GET['id']) && isset($tiposValidos[$_GET['tipo']])) {
    $id = (int) $_GET['id'];
    $tipo = $_GET['tipo'];
    $tabla = $tiposValidos[$tipo];

    $conn->begin_transaction();
    try {
        if ($tipo === 'entrada') {
            // --- DESHACER UNA ENTRADA ---
            // Solo se permite si nadie ha consumido nada del lote todavía
            // (ni ventas, ni despieces). Si se ha despiezado, primero hay
            // que deshacer el despiece desde la página de Despiece.
            $select = $conn->prepare("SELECT producto_id, cantidad, lote_id FROM entradas WHERE id = ?");
            $select->bind_param("i", $id);
            $select->execute();
            $row = $select->get_result()->fetch_assoc();

            if (!$row) {
                $conn->rollback();
                header("Location: ../pages/entradas.php");
                exit();
            }

            $lote_id = $row['lote_id'];

            if ($lote_id) {
                $checkLote = $conn->prepare("SELECT cantidad, cantidad_restante FROM lotes WHERE id = ?");
                $checkLote->bind_param("i", $lote_id);
                $checkLote->execute();
                $loteInfo = $checkLote->get_result()->fetch_assoc();

                if ($loteInfo && $loteInfo['cantidad_restante'] < $loteInfo['cantidad']) {
                    $conn->rollback();
                    echo "<script>alert('No se puede deshacer: ya se ha vendido o despiezado parte de este lote. Deshaz primero esas salidas o despieces.'); window.location.href='../pages/entradas.php';</script>";
                    exit();
                }
            }

            $update = $conn->prepare("UPDATE productos SET stock = stock - ? WHERE id = ?");
            $update->bind_param("di", $row['cantidad'], $row['producto_id']);
            $update->execute();

            // Primero la entrada (que apunta al lote), después el lote
            $deleteEntrada = $conn->prepare("DELETE FROM entradas WHERE id = ?");
            $deleteEntrada->bind_param("i", $id);
            $deleteEntrada->execute();

            if ($lote_id) {
                $deleteLote = $conn->prepare("DELETE FROM lotes WHERE id = ?");
                $deleteLote->bind_param("i", $lote_id);
                $deleteLote->execute();
            }
        } else {
            // --- DESHACER UNA SALIDA (del producto entero o de una pieza) ---
            $select = $conn->prepare("SELECT producto_id, cantidad, cantidad_equivalente, lote_id, lote_corte_v2_id, corte_nombre FROM salidas WHERE id = ?");
            $select->bind_param("i", $id);
            $select->execute();
            $row = $select->get_result()->fetch_assoc();

            if (!$row) {
                $conn->rollback();
                header("Location: ../pages/salidas.php");
                exit();
            }

            $cant = $row['cantidad_equivalente'] !== null ? $row['cantidad_equivalente'] : $row['cantidad'];

            if ($row['lote_corte_v2_id']) {
                // Era la venta de una PIEZA: devolver a su propio stock
                $stmtLC = $conn->prepare("SELECT corte_id FROM lotes_corte_v2 WHERE id = ?");
                $stmtLC->bind_param("i", $row['lote_corte_v2_id']);
                $stmtLC->execute();
                $lcRow = $stmtLC->get_result()->fetch_assoc();

                if ($lcRow) {
                    $updateCorteStock = $conn->prepare("UPDATE cortes_producto SET stock_actual = stock_actual + ? WHERE id = ?");
                    $updateCorteStock->bind_param("di", $cant, $lcRow['corte_id']);
                    $updateCorteStock->execute();
                }

                $restoreLote = $conn->prepare("UPDATE lotes_corte_v2 SET cantidad_restante = cantidad_restante + ?, procesado = 0 WHERE id = ?");
                $restoreLote->bind_param("di", $cant, $row['lote_corte_v2_id']);
                $restoreLote->execute();
            } else {
                // Era la venta del producto entero
                $update = $conn->prepare("UPDATE productos SET stock = stock + ? WHERE id = ?");
                $update->bind_param("di", $cant, $row['producto_id']);
                $update->execute();

                if ($row['lote_id']) {
                    $restoreLote = $conn->prepare("UPDATE lotes SET cantidad_restante = cantidad_restante + ?, procesado = 0 WHERE id = ?");
                    $restoreLote->bind_param("di", $cant, $row['lote_id']);
                    $restoreLote->execute();
                }
            }

            $delete = $conn->prepare("DELETE FROM salidas WHERE id = ?");
            $delete->bind_param("i", $id);
            $delete->execute();
        }

        $conn->commit();
    } catch (Throwable $e) {
        $conn->rollback();
        error_log('Error al deshacer movimiento: ' . $e->getMessage());
    }

    header("Location: ../pages/$tabla.php");
    exit();
}

header("Location: ../pages/dashboard.php");
exit();
