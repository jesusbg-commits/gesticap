<?php
// actions/reg_salida.php
//
// Tras el cambio a "despiece explicito", vender es simple:
//   - El producto entero se vende de su stock/lotes, como siempre.
//   - Cada pieza (pechuga, muslos, alitas...) tiene su PROPIO stock, que
//     se genero al registrar un despiece con los kg reales obtenidos.
//     Venderla es una resta directa de ese stock: no hay porcentajes, ni
//     conversiones, ni topes que recalcular.
//
// En ambos casos se aplica FEFO (se descuenta del lote que antes caduca) y
// se bloquea la venta si ya ha caducado.

session_start();
include("../includes/db.php");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!isset($_SESSION['usuario_id'])) {
        die("Error: No has iniciado sesión.");
    }

    $usuario_id  = $_SESSION['usuario_id'];
    $producto_id = $_POST['producto_id'] ?? '';
    $motivo      = $_POST['motivo'] ?? 'Venta';
    $fecha       = $_POST['fecha'] ?? date('Y-m-d');
    $cantidadesPost = $_POST['cantidades'] ?? [];
    $cantidadSimple = $_POST['cantidad'] ?? '';

    $motivosValidos = ['Venta', 'Merma', 'Consumo', 'Caducado'];

    if (!ctype_digit((string) $producto_id) || !in_array($motivo, $motivosValidos, true)) {
        echo "<script>alert('Revisa los datos del formulario.'); window.location.href='../pages/salidas.php';</script>";
        exit();
    }

    $stmtProd = $conn->prepare("SELECT id, nombre, stock, precio_venta FROM productos WHERE id = ?");
    $stmtProd->bind_param("i", $producto_id);
    $stmtProd->execute();
    $producto = $stmtProd->get_result()->fetch_assoc();

    if (!$producto) {
        echo "<script>alert('Producto no encontrado.'); window.location.href='../pages/salidas.php';</script>";
        exit();
    }

    $conn->begin_transaction();
    try {
        $algoVendido = false;

        // --- VENTA DEL PRODUCTO ENTERO ---
        if (is_numeric($cantidadSimple) && $cantidadSimple > 0) {
            venderEntero($conn, $usuario_id, $producto, (float) $cantidadSimple, $motivo, $fecha);
            $algoVendido = true;
        }

        // --- VENTA DE PIEZAS (cortes) ---
        if (!empty($cantidadesPost) && is_array($cantidadesPost)) {
            foreach ($cantidadesPost as $corte_id => $kg) {
                if ($kg === '' || !is_numeric($kg) || $kg <= 0 || !ctype_digit((string) $corte_id)) {
                    continue;
                }

                $stmtCorte = $conn->prepare("SELECT * FROM cortes_producto WHERE id = ? AND producto_id = ?");
                $stmtCorte->bind_param("ii", $corte_id, $producto_id);
                $stmtCorte->execute();
                $corte = $stmtCorte->get_result()->fetch_assoc();

                if (!$corte) {
                    continue;
                }

                venderPieza($conn, $usuario_id, $producto_id, $corte, (float) $kg, $motivo, $fecha);
                $algoVendido = true;
            }
        }

        if (!$algoVendido) {
            $conn->rollback();
            echo "<script>alert('No has indicado ninguna cantidad a vender.'); window.location.href='../pages/salidas.php';</script>";
            exit();
        }

        $conn->commit();
        header("Location: ../pages/salidas.php?msg=Salida+registrada");
        exit();
    } catch (Throwable $e) {
        $conn->rollback();
        echo "<script>alert(" . json_encode($e->getMessage()) . "); window.location.href='../pages/salidas.php';</script>";
        exit();
    }
}

// Vende una cantidad del producto entero, descontando del lote FEFO.
function venderEntero($conn, $usuario_id, $producto, $cantidad, $motivo, $fecha) {
    $stmtLote = $conn->prepare(
        "SELECT id, cantidad_restante, fecha_caducidad FROM lotes
         WHERE producto_id = ? AND procesado = 0 AND cantidad_restante > 0
         ORDER BY fecha_caducidad ASC LIMIT 1"
    );
    $stmtLote->bind_param("i", $producto['id']);
    $stmtLote->execute();
    $lote = $stmtLote->get_result()->fetch_assoc();

    if (!$lote) {
        throw new RuntimeException("No hay stock disponible de '{$producto['nombre']}'.");
    }
    if ($motivo == 'Venta' && strtotime($lote['fecha_caducidad']) <= strtotime(date('Y-m-d'))) {
        throw new RuntimeException("El lote de '{$producto['nombre']}' ya ha caducado (o caduca hoy). Tramítalo como MERMA o CADUCADO.");
    }
    if ($lote['cantidad_restante'] < $cantidad) {
        throw new RuntimeException("Solo quedan {$lote['cantidad_restante']} kg de '{$producto['nombre']}' en el lote más próximo a caducar.");
    }

    $stmt = $conn->prepare(
        "INSERT INTO salidas (producto_id, usuario_id, cantidad, motivo, fecha, lote_id, precio_unitario_venta, cantidad_equivalente)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->bind_param("iidssidd", $producto['id'], $usuario_id, $cantidad, $motivo, $fecha, $lote['id'], $producto['precio_venta'], $cantidad);
    $stmt->execute();

    $updateLote = $conn->prepare("UPDATE lotes SET cantidad_restante = cantidad_restante - ? WHERE id = ?");
    $updateLote->bind_param("di", $cantidad, $lote['id']);
    $updateLote->execute();

    $updateStock = $conn->prepare("UPDATE productos SET stock = stock - ? WHERE id = ?");
    $updateStock->bind_param("di", $cantidad, $producto['id']);
    $updateStock->execute();
}

// Vende una cantidad de una pieza concreta, descontando de su lote FEFO.
function venderPieza($conn, $usuario_id, $producto_id, $corte, $cantidad, $motivo, $fecha) {
    $stmtLote = $conn->prepare(
        "SELECT id, cantidad_restante, fecha_caducidad FROM lotes_corte_v2
         WHERE corte_id = ? AND procesado = 0 AND cantidad_restante > 0
         ORDER BY fecha_caducidad ASC LIMIT 1"
    );
    $stmtLote->bind_param("i", $corte['id']);
    $stmtLote->execute();
    $lote = $stmtLote->get_result()->fetch_assoc();

    if (!$lote) {
        throw new RuntimeException("No hay stock de '{$corte['nombre_corte']}'. Regístralo primero en Despiece.");
    }
    if ($motivo == 'Venta' && strtotime($lote['fecha_caducidad']) <= strtotime(date('Y-m-d'))) {
        throw new RuntimeException("'{$corte['nombre_corte']}' ya ha caducado (o caduca hoy). Tramítalo como MERMA o CADUCADO.");
    }
    if ($lote['cantidad_restante'] < $cantidad) {
        throw new RuntimeException("Solo quedan {$lote['cantidad_restante']} kg de '{$corte['nombre_corte']}'.");
    }

    $stmt = $conn->prepare(
        "INSERT INTO salidas (producto_id, usuario_id, cantidad, motivo, fecha, lote_corte_v2_id, corte_nombre, precio_unitario_venta, cantidad_equivalente)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->bind_param("iidssisdd", $producto_id, $usuario_id, $cantidad, $motivo, $fecha, $lote['id'], $corte['nombre_corte'], $corte['precio_venta'], $cantidad);
    $stmt->execute();

    $updateLote = $conn->prepare("UPDATE lotes_corte_v2 SET cantidad_restante = cantidad_restante - ? WHERE id = ?");
    $updateLote->bind_param("di", $cantidad, $lote['id']);
    $updateLote->execute();

    $updateStock = $conn->prepare("UPDATE cortes_producto SET stock_actual = stock_actual - ? WHERE id = ?");
    $updateStock->bind_param("di", $cantidad, $corte['id']);
    $updateStock->execute();
}
?>
