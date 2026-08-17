<?php
// actions/add_corte.php
// Define una pieza nueva para un producto (solo nombre y precio: los kg
// se indican en cada despiece, no aqui).
include("../includes/db.php");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Si la peticion viene de la pagina de Despiece, se vuelve alli
    $volverDespiece = (($_POST['volver'] ?? '') === 'despiece');
    $producto_id = $_POST['producto_id'] ?? '';
    $nombre_corte = trim($_POST['nombre_corte'] ?? '');
    $precio_venta = $_POST['precio_venta'] ?? '';
    $rendimiento_pct = $_POST['rendimiento_pct'] ?? '';

    if (!ctype_digit((string) $producto_id) || $nombre_corte === '' || !is_numeric($precio_venta) || $precio_venta < 0
        || !is_numeric($rendimiento_pct) || $rendimiento_pct <= 0 || $rendimiento_pct > 100) {
        echo "<script>alert('Revisa los datos: el % debe estar entre 0 y 100.'); window.location.href='" . ($volverDespiece ? '../pages/despiece.php?config=' : '../pages/cortes.php?producto_id=') . (int) $producto_id . "';</script>";
        exit();
    }

    // No permitir que la suma de porcentajes pase de 100
    $stmtSuma = $conn->prepare("SELECT COALESCE(SUM(rendimiento_pct), 0) AS suma FROM cortes_producto WHERE producto_id = ? AND activo = 1");
    $stmtSuma->bind_param("i", $producto_id);
    $stmtSuma->execute();
    $sumaActual = (float) $stmtSuma->get_result()->fetch_assoc()['suma'];

    if ($sumaActual + (float) $rendimiento_pct > 100.001) {
        $libre = round(100 - $sumaActual, 2);
        echo "<script>alert('Las piezas ya suman {$sumaActual}%. Solo queda un {$libre}% disponible.'); window.location.href='" . ($volverDespiece ? '../pages/despiece.php?config=' : '../pages/cortes.php?producto_id=') . (int) $producto_id . "';</script>";
        exit();
    }

    $stmt = $conn->prepare(
        "INSERT INTO cortes_producto (producto_id, nombre_corte, rendimiento_pct, precio_venta) VALUES (?, ?, ?, ?)"
    );
    $stmt->bind_param("isdd", $producto_id, $nombre_corte, $rendimiento_pct, $precio_venta);
    $stmt->execute();

    header("Location: " . ($volverDespiece ? "../pages/despiece.php?config=" : "../pages/cortes.php?producto_id=") . (int) $producto_id);
    exit();
}
?>
