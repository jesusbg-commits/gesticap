<?php
include("../includes/header.php");
include("../includes/db.php");

$producto_id = $_GET['producto_id'] ?? null;
if (!ctype_digit((string) $producto_id)) {
    die("Producto no válido.");
}

$stmtProd = $conn->prepare("SELECT id, nombre FROM productos WHERE id = ?");
$stmtProd->bind_param("i", $producto_id);
$stmtProd->execute();
$producto = $stmtProd->get_result()->fetch_assoc();

if (!$producto) {
    die("Producto no encontrado.");
}

$nombreProdEsc = htmlspecialchars($producto['nombre'], ENT_QUOTES, 'UTF-8');
?>

<div class="container">
    <h2>✂️ Piezas de: <?php echo $nombreProdEsc; ?></h2>

    <?php if (!empty($_GET['msg'])): ?>
        <div style="background:#d4edda; color:#155724; padding:10px 15px; border-radius:6px; margin-bottom:15px; max-width:700px;">
            <?php echo htmlspecialchars($_GET['msg'], ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>
    <p style="background:#e7f3ff; padding:10px; border-radius:6px; color:#004085; max-width:700px;">
        Define aquí qué piezas se obtienen al despiezar este producto (ej: de un pollo salen
        Pechuga, Muslos y Alitas), con su <strong>% de rendimiento</strong> (qué parte del peso
        representa esa pieza) y su precio de venta. Al registrar un <strong>Despiece</strong>
        solo tendrás que indicar los kg a despiezar: el sistema repartirá las piezas según
        estos porcentajes, y lo que sobre (hueso, piel, recortes) se registra como merma.
    </p>

    <table border="1" style="width:100%; max-width:700px; border-collapse: collapse; background:white; margin-bottom:20px;">
        <tr style="background:#f4f4f4;">
            <th style="padding:8px;">Pieza</th>
            <th style="padding:8px;">% Rendimiento</th>
            <th style="padding:8px;">Precio Venta (€/kg)</th>
            <th style="padding:8px;">Stock actual</th>
            <th style="padding:8px;">Estado</th>
            <th style="padding:8px;">Acción</th>
        </tr>
        <?php
        $stmtCortes = $conn->prepare("SELECT * FROM cortes_producto WHERE producto_id = ? ORDER BY id");
        $stmtCortes->bind_param("i", $producto_id);
        $stmtCortes->execute();
        $cortes = $stmtCortes->get_result()->fetch_all(MYSQLI_ASSOC);

        if (empty($cortes)) {
            echo "<tr><td colspan='6' style='text-align:center; padding:10px;'>Todavía no hay piezas definidas. Este producto se vende tal cual, entero.</td></tr>";
        }

        foreach ($cortes as $c) {
            $nombreCorteEsc = htmlspecialchars($c['nombre_corte'], ENT_QUOTES, 'UTF-8');
            $activo = (int) ($c['activo'] ?? 1);
            $estadoHtml = $activo
                ? "<span style='color:#28a745; font-weight:bold;'>Activa</span>"
                : "<span style='color:#999;'>Desactivada</span>";
            $accionHtml = $activo
                ? "<a href='../actions/toggle_corte.php?id={$c['id']}&producto_id={$producto_id}&accion=desactivar'
                       onclick='return confirm(\"¿Dejar de usar esta pieza? Si ya tiene histórico, se desactivará en vez de borrarse.\")'
                       style='color:#d9534f; text-decoration:none; font-weight:bold;'>🚫 Dar de baja</a>"
                : "<a href='../actions/toggle_corte.php?id={$c['id']}&producto_id={$producto_id}&accion=activar'
                       style='color:#28a745; text-decoration:none; font-weight:bold;'>✅ Reactivar</a>";
            $filaEstilo = $activo ? '' : " style='opacity:0.55;'";

            echo "<tr{$filaEstilo}>
                <td style='padding:8px;'>{$nombreCorteEsc}</td>
                <td style='padding:8px;'>" . ($c['rendimiento_pct'] !== null ? number_format($c['rendimiento_pct'], 2) . '%' : '<span style=\'color:#d9534f;\'>sin definir</span>') . "</td>
                <td style='padding:8px;'>" . number_format($c['precio_venta'], 2) . " €</td>
                <td style='padding:8px; font-weight:bold; color:#007bff;'>" . number_format($c['stock_actual'], 2) . " kg</td>
                <td style='padding:8px;'>{$estadoHtml}</td>
                <td style='padding:8px; text-align:center;'>{$accionHtml}</td>
            </tr>";
        }
        ?>
    </table>

    <?php
    $sumaPct = 0;
    foreach ($cortes as $c) {
        if ((int) ($c['activo'] ?? 1) === 1) { $sumaPct += (float) $c['rendimiento_pct']; }
    }
    if ($sumaPct > 0):
    ?>
        <p style="max-width:700px; color:<?php echo $sumaPct > 100 ? '#d9534f' : '#856404'; ?>;">
            Las piezas suman <strong><?php echo number_format($sumaPct, 2); ?>%</strong>.
            <?php if ($sumaPct > 100): ?>
                ⚠️ No pueden sumar más de 100%: revisa los porcentajes.
            <?php else: ?>
                El <?php echo number_format(100 - $sumaPct, 2); ?>% restante se registrará como merma (hueso, piel, recortes).
            <?php endif; ?>
        </p>
    <?php endif; ?>

    <h3>Añadir pieza nueva</h3>
    <form action="../actions/add_corte.php" method="POST" style="max-width:400px; display:flex; flex-direction:column; gap:10px;">
        <input type="hidden" name="producto_id" value="<?php echo (int) $producto_id; ?>">

        <label>Nombre de la pieza:</label>
        <input type="text" name="nombre_corte" placeholder="ej: Pechuga" required>

        <label>% de rendimiento (qué parte del peso total es esta pieza):</label>
        <input type="number" step="0.01" min="0.01" max="100" name="rendimiento_pct" placeholder="ej: 28" required>

        <label>Precio de venta (€/kg):</label>
        <input type="number" step="0.01" min="0" name="precio_venta" placeholder="ej: 8.00" required>

        <button type="submit" style="background:#28a745; color:white; border:none; padding:10px; cursor:pointer;">Añadir pieza</button>
    </form>

    <p style="margin-top:20px;">
        <a href="despiece.php">→ Ir a Despiece para obtener kg de estas piezas</a><br>
        <a href="salidas.php">← Volver a Salidas</a>
    </p>
</div>

<?php include("../includes/footer.php"); ?>
