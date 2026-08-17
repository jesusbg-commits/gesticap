<?php
// actions/exportar_excel.php
//
// Genera un informe descargable con todos los movimientos de un rango de
// fechas. Se usa el formato "SpreadsheetML 2003" (XML de Excel): permite
// varias hojas y formato sin necesidad de instalar ninguna libreria
// externa, y Excel y LibreOffice lo abren sin problema.
session_start();
include("../includes/db.php");
include("../includes/permisos.php");
exigir_admin("../pages/dashboard.php");

if (!isset($_SESSION['usuario_id'])) {
    die("Error: No has iniciado sesión.");
}

$desde = $_GET['desde'] ?? date('Y-m-01');
$hasta = $_GET['hasta'] ?? date('Y-m-d');

// Validar formato de fecha (AAAA-MM-DD)
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $desde) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $hasta)) {
    die("Fechas no válidas.");
}

$nombreArchivo = "informe_almacen_{$desde}_a_{$hasta}.xls";

header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
header('Cache-Control: max-age=0');

function celda($valor, $tipo = 'String') {
    if ($tipo === 'Number') {
        return '<Cell><Data ss:Type="Number">' . htmlspecialchars((string) $valor, ENT_XML1, 'UTF-8') . '</Data></Cell>';
    }
    return '<Cell><Data ss:Type="String">' . htmlspecialchars((string) $valor, ENT_XML1, 'UTF-8') . '</Data></Cell>';
}

function filaCabecera(array $titulos) {
    $out = '<Row ss:StyleID="sCab">';
    foreach ($titulos as $t) {
        $out .= '<Cell ss:StyleID="sCab"><Data ss:Type="String">' . htmlspecialchars($t, ENT_XML1, 'UTF-8') . '</Data></Cell>';
    }
    return $out . '</Row>';
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"
          xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">
<Styles>
    <Style ss:ID="sCab">
        <Font ss:Bold="1" ss:Color="#FFFFFF"/>
        <Interior ss:Color="#333333" ss:Pattern="Solid"/>
    </Style>
    <Style ss:ID="sTitulo">
        <Font ss:Bold="1" ss:Size="14"/>
    </Style>
    <Style ss:ID="sTotal">
        <Font ss:Bold="1"/>
        <Interior ss:Color="#EEEEEE" ss:Pattern="Solid"/>
    </Style>
</Styles>

<?php
// ================= HOJA 1: RESUMEN =================
$stmtE = $conn->prepare(
    "SELECT COUNT(*) AS n, COALESCE(SUM(e.cantidad),0) AS kg, COALESCE(SUM(e.cantidad * p.precio),0) AS total
     FROM entradas e JOIN productos p ON p.id = e.producto_id WHERE e.fecha BETWEEN ? AND ?"
);
$stmtE->bind_param("ss", $desde, $hasta);
$stmtE->execute();
$rE = $stmtE->get_result()->fetch_assoc();

$stmtV = $conn->prepare(
    "SELECT COUNT(*) AS n, COALESCE(SUM(s.cantidad),0) AS kg,
            COALESCE(SUM(s.cantidad * COALESCE(s.precio_unitario_venta, p.precio_venta)),0) AS total
     FROM salidas s JOIN productos p ON p.id = s.producto_id
     WHERE s.fecha BETWEEN ? AND ? AND s.motivo = 'Venta'"
);
$stmtV->bind_param("ss", $desde, $hasta);
$stmtV->execute();
$rV = $stmtV->get_result()->fetch_assoc();

$stmtP = $conn->prepare(
    "SELECT COALESCE(SUM(s.cantidad),0) AS kg, COALESCE(SUM(s.cantidad * p.precio),0) AS total
     FROM salidas s JOIN productos p ON p.id = s.producto_id
     WHERE s.fecha BETWEEN ? AND ? AND s.motivo IN ('Merma','Caducado')"
);
$stmtP->bind_param("ss", $desde, $hasta);
$stmtP->execute();
$rP = $stmtP->get_result()->fetch_assoc();
?>
<Worksheet ss:Name="Resumen">
<Table>
    <Row><Cell ss:StyleID="sTitulo"><Data ss:Type="String">Informe de almacén</Data></Cell></Row>
    <Row><?php echo celda('Periodo:') . celda($desde . ' a ' . $hasta); ?></Row>
    <Row><?php echo celda('Generado:') . celda(date('Y-m-d H:i')); ?></Row>
    <Row></Row>
    <?php echo filaCabecera(['Concepto', 'Movimientos', 'Kg', 'Importe (€)']); ?>
    <Row><?php echo celda('Ventas') . celda((int) $rV['n'], 'Number') . celda(round($rV['kg'], 2), 'Number') . celda(round($rV['total'], 2), 'Number'); ?></Row>
    <Row><?php echo celda('Compras') . celda((int) $rE['n'], 'Number') . celda(round($rE['kg'], 2), 'Number') . celda(round($rE['total'], 2), 'Number'); ?></Row>
    <Row><?php echo celda('Pérdidas (merma + caducado)') . celda('') . celda(round($rP['kg'], 2), 'Number') . celda(round($rP['total'], 2), 'Number'); ?></Row>
    <Row ss:StyleID="sTotal"><?php echo celda('BALANCE (ventas - compras)') . celda('') . celda('') . celda(round($rV['total'] - $rE['total'], 2), 'Number'); ?></Row>
</Table>
</Worksheet>

<?php
// ================= HOJA 2: ENTRADAS =================
$stmt = $conn->prepare(
    "SELECT e.fecha, p.nombre, e.codigo_lote, pr.nombre AS proveedor, e.cantidad, p.precio, l.fecha_caducidad
     FROM entradas e
     JOIN productos p ON p.id = e.producto_id
     LEFT JOIN proveedores pr ON pr.id = e.proveedor_id
     LEFT JOIN lotes l ON l.id = e.lote_id
     WHERE e.fecha BETWEEN ? AND ? ORDER BY e.fecha, e.id"
);
$stmt->bind_param("ss", $desde, $hasta);
$stmt->execute();
$entradas = $stmt->get_result();
$totalEntradas = 0;
?>
<Worksheet ss:Name="Entradas">
<Table>
    <?php echo filaCabecera(['Fecha', 'Producto', 'Lote', 'Proveedor', 'Kg', 'Precio coste (€/kg)', 'Total (€)', 'Caduca']); ?>
    <?php while ($row = $entradas->fetch_assoc()):
        $tot = round($row['cantidad'] * $row['precio'], 2);
        $totalEntradas += $tot; ?>
        <Row><?php
            echo celda($row['fecha'])
               . celda($row['nombre'])
               . celda($row['codigo_lote'] ?? '')
               . celda($row['proveedor'] ?? '')
               . celda(round($row['cantidad'], 2), 'Number')
               . celda(round($row['precio'], 2), 'Number')
               . celda($tot, 'Number')
               . celda($row['fecha_caducidad'] ?? '');
        ?></Row>
    <?php endwhile; ?>
    <Row ss:StyleID="sTotal"><?php echo celda('TOTAL') . celda('') . celda('') . celda('') . celda('') . celda('') . celda(round($totalEntradas, 2), 'Number'); ?></Row>
</Table>
</Worksheet>

<?php
// ================= HOJA 3: SALIDAS =================
$stmt = $conn->prepare(
    "SELECT s.fecha, p.nombre, s.corte_nombre, s.motivo, s.cantidad,
            COALESCE(s.precio_unitario_venta, p.precio_venta) AS precio, u.nombre AS usuario
     FROM salidas s
     JOIN productos p ON p.id = s.producto_id
     LEFT JOIN usuarios u ON u.id = s.usuario_id
     WHERE s.fecha BETWEEN ? AND ? ORDER BY s.fecha, s.id"
);
$stmt->bind_param("ss", $desde, $hasta);
$stmt->execute();
$salidas = $stmt->get_result();
$totalVentas = 0;
?>
<Worksheet ss:Name="Salidas">
<Table>
    <?php echo filaCabecera(['Fecha', 'Producto', 'Pieza', 'Motivo', 'Kg', 'Precio (€/kg)', 'Importe (€)', 'Usuario']); ?>
    <?php while ($row = $salidas->fetch_assoc()):
        $imp = round($row['cantidad'] * $row['precio'], 2);
        if ($row['motivo'] === 'Venta') { $totalVentas += $imp; } ?>
        <Row><?php
            echo celda($row['fecha'])
               . celda($row['nombre'])
               . celda($row['corte_nombre'] ?? 'Entero')
               . celda($row['motivo'])
               . celda(round($row['cantidad'], 2), 'Number')
               . celda(round($row['precio'], 2), 'Number')
               . celda($imp, 'Number')
               . celda($row['usuario'] ?? '');
        ?></Row>
    <?php endwhile; ?>
    <Row ss:StyleID="sTotal"><?php echo celda('TOTAL VENTAS') . celda('') . celda('') . celda('') . celda('') . celda('') . celda(round($totalVentas, 2), 'Number'); ?></Row>
</Table>
</Worksheet>

<?php
// ================= HOJA 4: DESPIECES =================
$stmt = $conn->prepare(
    "SELECT d.fecha, p.nombre, d.kg_origen, d.kg_obtenidos, d.kg_merma
     FROM despieces d JOIN productos p ON p.id = d.producto_id
     WHERE d.fecha BETWEEN ? AND ? ORDER BY d.fecha, d.id"
);
$stmt->bind_param("ss", $desde, $hasta);
$stmt->execute();
$despieces = $stmt->get_result();
?>
<Worksheet ss:Name="Despieces">
<Table>
    <?php echo filaCabecera(['Fecha', 'Producto', 'Kg despiezados', 'Kg obtenidos', 'Kg merma', 'Rendimiento (%)']); ?>
    <?php while ($row = $despieces->fetch_assoc()):
        $rend = $row['kg_origen'] > 0 ? round($row['kg_obtenidos'] / $row['kg_origen'] * 100, 1) : 0; ?>
        <Row><?php
            echo celda($row['fecha'])
               . celda($row['nombre'])
               . celda(round($row['kg_origen'], 2), 'Number')
               . celda(round($row['kg_obtenidos'], 2), 'Number')
               . celda(round($row['kg_merma'], 2), 'Number')
               . celda($rend, 'Number');
        ?></Row>
    <?php endwhile; ?>
</Table>
</Worksheet>

</Workbook>
