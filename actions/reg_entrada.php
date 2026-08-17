<?php
// actions/reg_entrada.php
//
// Registra una compra: suma los kg al stock del producto y crea su lote
// (con numero de lote y fecha de caducidad) para el control FEFO.
//
// El proveedor NO se pide aqui: se toma automaticamente del "proveedor
// habitual" definido en la ficha del producto.
//
// Ya no hay opcion de "trocear" en la entrada: en el modelo actual, los
// cortes (Alitas, Pechuga...) no tienen stock propio, sino que salen del
// mismo stock del producto en el momento de venderlos (ver reg_salida.php).
session_start();
include("../includes/db.php");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!isset($_SESSION['usuario_id'])) {
        die("Error: No has iniciado sesión.");
    }

    $producto_id = $_POST['producto_id'] ?? '';
    $cantidad = $_POST['cantidad'] ?? '';
    $fecha = $_POST['fecha'] ?? date('Y-m-d');
    $fecha_caducidad = $_POST['fecha_caducidad'] ?? '';
    $codigo_lote = trim($_POST['codigo_lote'] ?? '');

    if (!ctype_digit((string) $producto_id) || !is_numeric($cantidad) || $cantidad <= 0 || empty($fecha_caducidad) || $codigo_lote === '') {
        echo "Error: revisa los datos, incluyendo el número de lote y la fecha de caducidad.";
        exit();
    }

    // No se puede registrar un lote ya caducado o que caduca hoy mismo.
    if (strtotime($fecha_caducidad) <= strtotime(date('Y-m-d'))) {
        echo "<script>alert('La fecha de caducidad no puede ser hoy ni una fecha pasada. Como mínimo debe caducar mañana.'); window.location.href='../pages/entradas.php';</script>";
        exit();
    }

    // El proveedor se toma del producto, no se vuelve a preguntar.
    $stmtProdInfo = $conn->prepare("SELECT proveedor_id FROM productos WHERE id = ?");
    $stmtProdInfo->bind_param("i", $producto_id);
    $stmtProdInfo->execute();
    $prodInfo = $stmtProdInfo->get_result()->fetch_assoc();

    if (!$prodInfo) {
        echo "Error: producto no encontrado.";
        exit();
    }
    $proveedor_id = $prodInfo['proveedor_id'];

    $conn->begin_transaction();
    try {
        $insertLote = $conn->prepare("INSERT INTO lotes (producto_id, cantidad, cantidad_restante, fecha_caducidad) VALUES (?, ?, ?, ?)");
        $insertLote->bind_param("idds", $producto_id, $cantidad, $cantidad, $fecha_caducidad);
        $insertLote->execute();
        $lote_id = $conn->insert_id;

        $stmt = $conn->prepare("INSERT INTO entradas (producto_id, proveedor_id, cantidad, fecha, lote_id, codigo_lote) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("iidsis", $producto_id, $proveedor_id, $cantidad, $fecha, $lote_id, $codigo_lote);
        $stmt->execute();

        $update = $conn->prepare("UPDATE productos SET stock = stock + ? WHERE id = ?");
        $update->bind_param("di", $cantidad, $producto_id);
        $update->execute();

        $conn->commit();
        header("Location: ../pages/entradas.php?msg=Stock+y+lote+registrados");
        exit();
    } catch (Throwable $e) {
        $conn->rollback();
        echo "Error al registrar la entrada: " . $e->getMessage();
    }
}
?>
