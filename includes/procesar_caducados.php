<?php
// includes/procesar_caducados.php
//
// Busca lotes cuya fecha_caducidad ya ha pasado y que todavia no se han
// "procesado" (columna lotes.procesado). Por cada uno:
//   1. Calcula cuanto de ese lote queda realmente en stock (por si ya se
//      habia vendido parte antes de caducar) para no restar de mas.
//   2. Registra una salida con motivo 'Merma' por esa cantidad.
//   3. Resta esa cantidad del stock del producto.
//   4. Marca el lote como procesado, para no volver a descontarlo.
//
// Se ejecuta automaticamente en cada carga de pagina (ver includes/header.php)
// y tambien se puede lanzar a mano desde actions/procesar_caducados.php.
//
// Requiere que $conn (mysqli) y la sesion ya esten disponibles.

// CAMBIO: este archivo se puede incluir dos veces en la misma peticion
// (una vez desde header.php, otra vez desde la propia pagina). Al definir
// funciones, la segunda inclusion daba "Cannot redeclare". Con esta
// comprobacion, si ya estan definidas, no se vuelven a declarar.
if (!function_exists('procesar_lotes_caducados')) {

function procesar_lotes_caducados(mysqli $conn, int $usuario_id): array {
    $procesados = [];

    // CAMBIO: ahora usamos lotes.cantidad_restante (el sistema FEFO ya lo
    // mantiene al dia con cada venta), en vez de aproximar con MIN(cantidad
    // del lote, stock total del producto). Es exacto incluso si el
    // producto tiene varios lotes activos a la vez.
    $select = $conn->prepare(
        "SELECT l.id, l.producto_id, l.cantidad_restante, l.fecha_caducidad, p.nombre
         FROM lotes l
         JOIN productos p ON p.id = l.producto_id
         WHERE l.procesado = 0 AND l.fecha_caducidad < CURDATE()"
    );
    $select->execute();
    $lotesCaducados = $select->get_result()->fetch_all(MYSQLI_ASSOC);

    foreach ($lotesCaducados as $lote) {
        $cantidadPerdida = (float) $lote['cantidad_restante'];

        $conn->begin_transaction();
        try {
            if ($cantidadPerdida > 0) {
                // CAMBIO: motivo 'Caducado' en vez de 'Merma', para
                // distinguir caducidad real de otras perdidas (roturas,
                // productos estropeados, etc.)
                $insertSalida = $conn->prepare(
                    "INSERT INTO salidas (producto_id, motivo, usuario_id, cantidad, fecha, lote_id, cantidad_equivalente) VALUES (?, 'Caducado', ?, ?, CURDATE(), ?, ?)"
                );
                $insertSalida->bind_param("iidid", $lote['producto_id'], $usuario_id, $cantidadPerdida, $lote['id'], $cantidadPerdida);
                $insertSalida->execute();

                $updateStock = $conn->prepare("UPDATE productos SET stock = stock - ? WHERE id = ?");
                $updateStock->bind_param("di", $cantidadPerdida, $lote['producto_id']);
                $updateStock->execute();
            }

            $marcarProcesado = $conn->prepare("UPDATE lotes SET procesado = 1, cantidad_restante = 0 WHERE id = ?");
            $marcarProcesado->bind_param("i", $lote['id']);
            $marcarProcesado->execute();

            $conn->commit();

            $procesados[] = [
                'producto' => $lote['nombre'],
                'cantidad' => $cantidadPerdida,
                'fecha_caducidad' => $lote['fecha_caducidad'],
            ];
        } catch (Throwable $e) {
            $conn->rollback();
            error_log('Error procesando lote caducado id ' . $lote['id'] . ': ' . $e->getMessage());
        }
    }

    return $procesados;
}

// Devuelve los lotes que caducan en los proximos $dias dias (por defecto 30),
// sin incluir los que ya han caducado (esos ya los habra tratado la funcion
// de arriba). Se usa para las alertas visuales del dashboard y productos.php.
function lotes_proximos_a_caducar(mysqli $conn, int $dias = 30): array {
    // CAMBIO: se usa l.cantidad_restante (lo que de verdad queda tras
    // ventas/despiece), no l.cantidad (la cantidad original del lote).
    // Tambien se excluyen lotes ya agotados (cantidad_restante = 0), para
    // que desaparezcan del aviso en cuanto se vendan/troceen del todo.
    $select = $conn->prepare(
        "SELECT l.id, l.producto_id, l.cantidad_restante AS cantidad, l.fecha_caducidad, p.nombre,
                DATEDIFF(l.fecha_caducidad, CURDATE()) AS dias_restantes
         FROM lotes l
         JOIN productos p ON p.id = l.producto_id
         WHERE l.procesado = 0 AND l.cantidad_restante > 0 AND l.fecha_caducidad >= CURDATE()
           AND l.fecha_caducidad <= DATE_ADD(CURDATE(), INTERVAL ? DAY)
         ORDER BY l.fecha_caducidad ASC"
    );
    $select->bind_param("i", $dias);
    $select->execute();
    return $select->get_result()->fetch_all(MYSQLI_ASSOC);
}


// Procesa la caducidad de las PIEZAS obtenidas en despieces (cada una
// tiene su propio lote y hereda la caducidad del lote de origen).
function procesar_piezas_caducadas(mysqli $conn, int $usuario_id): array {
    $procesados = [];

    $select = $conn->prepare(
        "SELECT lc.id, lc.corte_id, lc.cantidad_restante, lc.fecha_caducidad,
                c.nombre_corte, c.producto_id, p.nombre AS producto_nombre, p.precio
         FROM lotes_corte_v2 lc
         JOIN cortes_producto c ON c.id = lc.corte_id
         JOIN productos p ON p.id = c.producto_id
         WHERE lc.procesado = 0 AND lc.cantidad_restante > 0 AND lc.fecha_caducidad < CURDATE()"
    );
    $select->execute();
    $lotesCaducados = $select->get_result()->fetch_all(MYSQLI_ASSOC);

    foreach ($lotesCaducados as $lote) {
        $cantidadPerdida = (float) $lote['cantidad_restante'];

        $conn->begin_transaction();
        try {
            $insertSalida = $conn->prepare(
                "INSERT INTO salidas (producto_id, motivo, usuario_id, cantidad, fecha, lote_corte_v2_id, corte_nombre, precio_unitario_venta, cantidad_equivalente)
                 VALUES (?, 'Caducado', ?, ?, CURDATE(), ?, ?, ?, ?)"
            );
            $insertSalida->bind_param("iidisdd", $lote['producto_id'], $usuario_id, $cantidadPerdida, $lote['id'], $lote['nombre_corte'], $lote['precio'], $cantidadPerdida);
            $insertSalida->execute();

            $updateStock = $conn->prepare("UPDATE cortes_producto SET stock_actual = stock_actual - ? WHERE id = ?");
            $updateStock->bind_param("di", $cantidadPerdida, $lote['corte_id']);
            $updateStock->execute();

            $marcar = $conn->prepare("UPDATE lotes_corte_v2 SET procesado = 1, cantidad_restante = 0 WHERE id = ?");
            $marcar->bind_param("i", $lote['id']);
            $marcar->execute();

            $conn->commit();

            $procesados[] = [
                'producto' => $lote['producto_nombre'] . ' (' . $lote['nombre_corte'] . ')',
                'cantidad' => $cantidadPerdida,
                'fecha_caducidad' => $lote['fecha_caducidad'],
            ];
        } catch (Throwable $e) {
            $conn->rollback();
            error_log('Error procesando pieza caducada id ' . $lote['id'] . ': ' . $e->getMessage());
        }
    }

    return $procesados;
}

} // fin del if (!function_exists(...))
