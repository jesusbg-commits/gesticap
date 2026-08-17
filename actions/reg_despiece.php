<?php
// actions/reg_despiece.php
//
// Registra una operacion de despiece:
//   1. Descuenta del lote origen los kg de producto entero que se trocean.
//   2. Crea el stock de cada pieza con los KG REALES que ha indicado el
//      usuario (no calculados con porcentajes: los kg de verdad).
//   3. La diferencia (kg_origen - suma de piezas) se registra como merma,
//      que es lo que en la realidad son hueso, piel y recortes.
//
// Las piezas heredan la fecha de caducidad del lote de origen, para que el
// control de caducidad siga funcionando sobre ellas.
session_start();
include("../includes/db.php");

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../pages/despiece.php");
    exit();
}

if (!isset($_SESSION['usuario_id'])) {
    die("Error: No has iniciado sesión.");
}

$usuario_id = $_SESSION['usuario_id'];
$lote_id = $_POST['lote_id'] ?? '';
$kg_origen = $_POST['kg_origen'] ?? '';
$piezas = $_POST['piezas'] ?? [];

if (!ctype_digit((string) $lote_id) || !is_numeric($kg_origen) || $kg_origen <= 0) {
    echo "<script>alert('Revisa los datos del despiece.'); window.location.href='../pages/despiece.php';</script>";
    exit();
}

// Traer el lote y su producto
$stmtLote = $conn->prepare(
    "SELECT l.id, l.producto_id, l.cantidad_restante, l.fecha_caducidad, p.nombre, p.precio
     FROM lotes l JOIN productos p ON p.id = l.producto_id
     WHERE l.id = ? AND l.procesado = 0"
);
$stmtLote->bind_param("i", $lote_id);
$stmtLote->execute();
$lote = $stmtLote->get_result()->fetch_assoc();

if (!$lote) {
    echo "<script>alert('Lote no encontrado.'); window.location.href='../pages/despiece.php';</script>";
    exit();
}

if ((float) $lote['cantidad_restante'] < (float) $kg_origen) {
    $disp = $lote['cantidad_restante'];
    echo "<script>alert('Solo quedan {$disp} kg en ese lote.'); window.location.href='../pages/despiece.php';</script>";
    exit();
}

// Calcular los kg de cada pieza a partir de su % de rendimiento.
// CAMBIO: ya no se piden los kg pieza a pieza; el sistema los reparte
// automaticamente segun el % definido en cada pieza (ver pages/cortes.php).
$stmtCortes = $conn->prepare("SELECT * FROM cortes_producto WHERE producto_id = ? AND rendimiento_pct IS NOT NULL AND activo = 1");
$stmtCortes->bind_param("i", $lote['producto_id']);
$stmtCortes->execute();
$listaCortes = $stmtCortes->get_result()->fetch_all(MYSQLI_ASSOC);

if (empty($listaCortes)) {
    echo "<script>alert('Este producto no tiene piezas con % definido. Configúralas primero.'); window.location.href='../pages/despiece.php';</script>";
    exit();
}

$lineasPiezas = [];
$totalObtenido = 0;

foreach ($listaCortes as $corte) {
    $kgPieza = round((float) $kg_origen * ((float) $corte['rendimiento_pct'] / 100), 2);
    if ($kgPieza <= 0) {
        continue;
    }
    $lineasPiezas[] = ['corte_id' => (int) $corte['id'], 'kg' => $kgPieza];
    $totalObtenido += $kgPieza;
}

if (empty($lineasPiezas)) {
    echo "<script>alert('Con esa cantidad no se genera ninguna pieza.'); window.location.href='../pages/despiece.php';</script>";
    exit();
}

$kgMerma = round((float) $kg_origen - $totalObtenido, 2);
$fechaHoy = date('Y-m-d');

$conn->begin_transaction();
try {
    // 1. Registrar la cabecera del despiece
    $insertDespiece = $conn->prepare(
        "INSERT INTO despieces (producto_id, lote_id, usuario_id, kg_origen, kg_obtenidos, kg_merma, fecha)
         VALUES (?, ?, ?, ?, ?, ?, ?)"
    );
    $insertDespiece->bind_param("iiiddds", $lote['producto_id'], $lote_id, $usuario_id, $kg_origen, $totalObtenido, $kgMerma, $fechaHoy);
    $insertDespiece->execute();
    $despiece_id = $conn->insert_id;

    // 2. Descontar los kg del lote origen y del stock del producto entero
    $updateLote = $conn->prepare("UPDATE lotes SET cantidad_restante = cantidad_restante - ? WHERE id = ?");
    $updateLote->bind_param("di", $kg_origen, $lote_id);
    $updateLote->execute();

    $updateStock = $conn->prepare("UPDATE productos SET stock = stock - ? WHERE id = ?");
    $updateStock->bind_param("di", $kg_origen, $lote['producto_id']);
    $updateStock->execute();

    // 3. Crear el stock de cada pieza (hereda la caducidad del lote origen)
    $insertLoteCorte = $conn->prepare(
        "INSERT INTO lotes_corte_v2 (despiece_id, corte_id, cantidad, cantidad_restante, fecha_caducidad)
         VALUES (?, ?, ?, ?, ?)"
    );
    $updateCorteStock = $conn->prepare("UPDATE cortes_producto SET stock_actual = stock_actual + ? WHERE id = ?");

    foreach ($lineasPiezas as $linea) {
        $insertLoteCorte->bind_param("iidds", $despiece_id, $linea['corte_id'], $linea['kg'], $linea['kg'], $lote['fecha_caducidad']);
        $insertLoteCorte->execute();

        $updateCorteStock->bind_param("di", $linea['kg'], $linea['corte_id']);
        $updateCorteStock->execute();
    }

    // 4. Registrar la merma del despiece (hueso, piel, recortes) a precio de coste
    if ($kgMerma > 0.001) {
        $insertMerma = $conn->prepare(
            "INSERT INTO salidas (producto_id, usuario_id, cantidad, motivo, fecha, lote_id, corte_nombre, precio_unitario_venta, cantidad_equivalente)
             VALUES (?, ?, ?, 'Merma', ?, ?, 'Despiece (hueso/piel/recortes)', ?, ?)"
        );
        $insertMerma->bind_param("iidsidd", $lote['producto_id'], $usuario_id, $kgMerma, $fechaHoy, $lote_id, $lote['precio'], $kgMerma);
        $insertMerma->execute();
    }

    $conn->commit();

    $rend = round($totalObtenido / (float) $kg_origen * 100, 1);
    $msg = "Despiece registrado: {$kg_origen} kg → " . round($totalObtenido, 2) . " kg de piezas ({$rend}% de rendimiento), {$kgMerma} kg de merma.";
    header("Location: ../pages/despiece.php?msg=" . urlencode($msg));
    exit();
} catch (Throwable $e) {
    $conn->rollback();
    echo "<script>alert(" . json_encode("Error: " . $e->getMessage()) . "); window.location.href='../pages/despiece.php';</script>";
    exit();
}
