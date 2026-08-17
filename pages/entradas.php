<?php 
include("../includes/header.php"); 
include("../includes/db.php");
include("../includes/permisos.php"); 
?>

<div class="container">
    <h2>📥 Entradas de Almacén</h2>
    <form action="../actions/reg_entrada.php" method="POST">
        <select name="producto_id" id="select-producto-entrada" required>
            <option value="">Seleccionar Producto...</option>
            <?php
            // CAMBIO: ya no se pide proveedor aqui (se toma del producto),
            // asi que mostramos el proveedor habitual junto al nombre para
            // que quede claro a quien se le esta comprando.
            $prods = $conn->query(
                "SELECT p.id, p.nombre, p.stock, pr.nombre AS proveedor_nombre
                 FROM productos p
                 LEFT JOIN proveedores pr ON p.proveedor_id = pr.id
                 WHERE p.archivado = 0"
            );
            while($p = $prods->fetch_assoc()) {
                $nombreEsc = htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8');
                $provEsc = htmlspecialchars($p['proveedor_nombre'] ?? 'sin proveedor', ENT_QUOTES, 'UTF-8');
                echo "<option value='{$p['id']}'>#{$p['id']} {$nombreEsc} — proveedor: {$provEsc} (Stock actual: {$p['stock']} kg)</option>";
            }
            ?>
        </select>

        <label style="display:block; margin-top:8px;">Número de lote:</label>
        <input type="text" name="codigo_lote" placeholder="ej: L-2026-045" required>

        <label style="display:block; margin-top:8px;">Cantidad comprada (kg):</label>
        <input type="number" step="0.01" name="cantidad" placeholder="Cantidad (kg)" required>

        <label style="display:block; margin-top:8px;">Fecha de caducidad de este lote:</label>
        <input type="date" name="fecha_caducidad" required>



        <br><br>
        <button type="submit" style="background: #5cb85c; color: white; border: none; padding: 8px 15px; cursor: pointer;">Registrar Entrada</button>
    </form>

    <h3>Últimos Movimientos y Gastos</h3>
    <table border="1" style="width:100%; border-collapse: collapse; margin-top: 10px;">
        <tr style="background-color: #f2f2f2;">
            <th style="padding:8px;">Fecha</th>
            <th style="padding:8px;">Producto</th>
            <th style="padding:8px;">Lote</th>
            <th style="padding:8px;">Proveedor</th>
            <th style="padding:8px;">Cantidad</th>
            <th style="padding:8px;">Precio Coste/kg</th>
            <th style="padding:8px;">Caduca</th>
            <th style="padding:8px;">Total Gasto</th>
            <th style="padding:8px;">Acción</th>
        </tr>
        <?php
        // CAMBIO: el lote mostrado ahora es e.codigo_lote (el que se
        // escribe en cada entrada), no el de la ficha del producto.
        $total_gastado = 0;
        $sql = "SELECT e.*, p.nombre, p.precio, pr.nombre AS proveedor_nombre, l.fecha_caducidad
                FROM entradas e
                JOIN productos p ON e.producto_id = p.id
                LEFT JOIN proveedores pr ON e.proveedor_id = pr.id
                LEFT JOIN lotes l ON e.lote_id = l.id
                ORDER BY e.id DESC LIMIT 10";
        $res = $conn->query($sql);

        if ($res && $res->num_rows > 0) {
            while($row = $res->fetch_assoc()): 
                $gasto_fila = $row['cantidad'] * $row['precio'];
                $total_gastado += $gasto_fila;
                $nombreEsc = htmlspecialchars($row['nombre'], ENT_QUOTES, 'UTF-8');
                $loteEsc = htmlspecialchars($row['codigo_lote'] ?? '-', ENT_QUOTES, 'UTF-8');
                $proveedorEsc = htmlspecialchars($row['proveedor_nombre'] ?? '-', ENT_QUOTES, 'UTF-8');
                $caducaEsc = $row['fecha_caducidad'] ? htmlspecialchars($row['fecha_caducidad'], ENT_QUOTES, 'UTF-8') : ($row['se_trocea'] ? 'ver cortes' : '-');
            ?>
                <tr>
                    <td style="padding:8px;"><?php echo htmlspecialchars($row['fecha'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td style="padding:8px;"><?php echo $nombreEsc; ?><?php echo $row['se_trocea'] ? " <small style='color:#6f42c1;'>(troceado)</small>" : ''; ?></td>
                    <td style="padding:8px; font-family:monospace; color:#555;"><?php echo $loteEsc; ?></td>
                    <td style="padding:8px;"><?php echo $proveedorEsc; ?></td>
                    <td style="padding:8px; color: green; font-weight: bold;">
                        + <?php echo number_format($row['cantidad'], 2); ?> kg
                    </td>
                    <td style="padding:8px;"><?php echo number_format($row['precio'], 2); ?> €</td>
                    <td style="padding:8px;"><?php echo $caducaEsc; ?></td>
                    <td style="padding:8px; font-weight: bold;">
                        <?php echo number_format($gasto_fila, 2); ?> €
                    </td>
                    <td style="padding:8px; text-align: center;">
                        <?php if (!es_admin()): ?>
                            <span style="color:#999; font-size:0.85em;">—</span>
                        <?php else: ?>
                        <a href="../actions/delete_movimiento.php?id=<?php echo (int) $row['id']; ?>&tipo=entrada" 
                           onclick="return confirm('¿Borrar esta entrada? El stock se restará del producto automáticamente.')"
                           style="color: #d9534f; text-decoration: none; font-weight: bold;">
                           🗑️ Borrar
                        </a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>

            <tr style="background: #eee; font-size: 1.1em;">
                <td colspan="7" style="text-align: right; font-weight: bold; padding: 10px;">TOTAL INVERTIDO (Últimos 10):</td>
                <td style="font-weight: bold; color: #d9534f; background: #fff; padding:8px;">
                    <?php echo number_format($total_gastado, 2); ?> €
                </td>
                <td></td>
            </tr>

        <?php 
        } else {
            echo "<tr><td colspan='9' style='text-align:center; padding:10px;'>No hay movimientos registrados.</td></tr>";
        }
        ?>
    </table>
</div>

<?php include("../includes/footer.php"); ?>
