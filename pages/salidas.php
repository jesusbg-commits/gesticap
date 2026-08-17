<?php 
include("../includes/header.php"); 
include("../includes/db.php");
include("../includes/permisos.php"); 
?>

<div class="container">
    <h2>📤 Salidas de Almacén</h2>

    <form action="../actions/reg_salida.php" method="POST" id="form-salida">
        <select name="producto_id" id="select-producto" required>
            <option value="">Seleccionar Producto...</option>
            <?php
            // CAMBIO: se muestra tambien el lote y el proveedor del lote
            // activo (el que antes caduca), para saber que partida se esta
            // vendiendo sin salir de esta pantalla.
            $prods = $conn->query(
                "SELECT DISTINCT p.id, p.nombre, p.stock
                 FROM productos p
                 LEFT JOIN cortes_producto c ON c.producto_id = p.id AND c.stock_actual > 0 AND c.activo = 1
                 WHERE (p.stock > 0 OR c.id IS NOT NULL) AND p.archivado = 0"
            );
            while($p = $prods->fetch_assoc()) {
                $nombreEsc = htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8');

                $stmtInfo = $conn->prepare(
                    "SELECT e.codigo_lote, pr.nombre AS proveedor_nombre
                     FROM lotes l
                     LEFT JOIN entradas e ON e.lote_id = l.id
                     LEFT JOIN proveedores pr ON pr.id = e.proveedor_id
                     WHERE l.producto_id = ? AND l.procesado = 0 AND l.cantidad_restante > 0
                     ORDER BY l.fecha_caducidad ASC LIMIT 1"
                );
                $stmtInfo->bind_param("i", $p['id']);
                $stmtInfo->execute();
                $info = $stmtInfo->get_result()->fetch_assoc();

                $extra = '';
                if ($info) {
                    $loteEsc = htmlspecialchars($info['codigo_lote'] ?? 'sin lote', ENT_QUOTES, 'UTF-8');
                    $provEsc = htmlspecialchars($info['proveedor_nombre'] ?? 'sin proveedor', ENT_QUOTES, 'UTF-8');
                    $extra = " — lote {$loteEsc} — {$provEsc}";
                }

                echo "<option value='{$p['id']}'>#{$p['id']} {$nombreEsc}{$extra}</option>";
            }
            ?>
        </select>
        <br><br>

        <select name="motivo" required>
            <option value="Venta">Venta</option>
            <option value="Merma">Merma</option>
            <option value="Consumo">Consumo</option>
            <option value="Caducado">Caducado</option>
        </select>
        <input type="date" name="fecha" value="<?php echo date('Y-m-d'); ?>">
        <br><br>

        <div id="bloque-venta" style="display:none; max-width:560px;">
            <table style="width:100%; border-collapse: collapse;" id="tabla-venta">
                <tr style="background:#f4f4f4;">
                    <th style="padding:6px; text-align:left;">Qué vendes</th>
                    <th style="padding:6px; text-align:left;">Precio</th>
                    <th style="padding:6px; text-align:left;">Disponible</th>
                    <th style="padding:6px; text-align:left;">Kg a vender</th>
                </tr>
            </table>
            <p style="font-size:0.85em; color:#666; margin-top:6px;">
                Las piezas tienen su propio stock, generado al registrar un despiece.
                Para obtener más piezas o cambiar su configuración, ve a <strong>Despiece</strong>.
            </p>
        </div>

        <br>
        <button type="submit" style="background: #d9534f; color: white; border: none; padding: 8px 10px; cursor: pointer;">Registrar Salida</button>
    </form>

    <script>
    // Para cada producto: su stock entero, su precio, y sus cortes con el
    // tope que queda disponible en el lote actual (FEFO).
    const datosPorProducto = <?php
        $datos = [];

        $resProd = $conn->query("SELECT id, nombre, stock, precio_venta FROM productos");
        while ($p = $resProd->fetch_assoc()) {
            // Stock disponible del producto entero (lote FEFO)
            $stmtLote = $conn->prepare(
                "SELECT cantidad_restante FROM lotes
                 WHERE producto_id = ? AND procesado = 0 AND cantidad_restante > 0
                 ORDER BY fecha_caducidad ASC LIMIT 1"
            );
            $stmtLote->bind_param("i", $p['id']);
            $stmtLote->execute();
            $loteRow = $stmtLote->get_result()->fetch_assoc();
            $restanteEntero = $loteRow ? (float) $loteRow['cantidad_restante'] : 0;

            // Piezas de este producto con stock real disponible
            $cortes = [];
            $stmtCortes = $conn->prepare("SELECT id, nombre_corte, precio_venta, stock_actual FROM cortes_producto WHERE producto_id = ? AND activo = 1");
            $stmtCortes->bind_param("i", $p['id']);
            $stmtCortes->execute();
            $resCortes = $stmtCortes->get_result();
            while ($c = $resCortes->fetch_assoc()) {
                $cortes[] = [
                    'id' => $c['id'],
                    'nombre' => $c['nombre_corte'],
                    'precio' => $c['precio_venta'],
                    'disponible' => round((float) $c['stock_actual'], 2),
                ];
            }

            if ($restanteEntero > 0 || !empty($cortes)) {
                $datos[$p['id']] = [
                    'stock' => (float) $p['stock'],
                    'precio' => $p['precio_venta'],
                    'restante_lote' => $restanteEntero,
                    'cortes' => $cortes,
                ];
            }
        }
        echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    ?>;

    const selectProducto = document.getElementById('select-producto');
    const bloqueVenta = document.getElementById('bloque-venta');
    const tablaVenta = document.getElementById('tabla-venta');

    function actualizarFormulario() {
        const productoId = selectProducto.value;
        const info = datosPorProducto[productoId];

        while (tablaVenta.rows.length > 1) {
            tablaVenta.deleteRow(1);
        }

        if (!info) {
            bloqueVenta.style.display = 'none';
            return;
        }

        // Fila del producto entero (solo si queda stock sin despiezar)
        if (info.restante_lote > 0) {
            const filaEntero = tablaVenta.insertRow();
            filaEntero.innerHTML = `
                <td style="padding:6px;"><strong>Entero (sin trocear)</strong></td>
                <td style="padding:6px;">${info.precio} €/kg</td>
                <td style="padding:6px;">${info.restante_lote} kg</td>
                <td style="padding:6px;">
                    <input type="number" step="0.01" min="0" max="${info.restante_lote}"
                           placeholder="kg" name="cantidad" style="width:100px;">
                </td>
            `;
        }

        // Una fila por cada corte configurado
        info.cortes.forEach(function(c) {
            const fila = tablaVenta.insertRow();
            fila.innerHTML = `
                <td style="padding:6px;">${c.nombre}</td>
                <td style="padding:6px;">${c.precio} €/kg</td>
                <td style="padding:6px;">${c.disponible} kg</td>
                <td style="padding:6px;">
                    <input type="number" step="0.01" min="0" max="${c.disponible}"
                           placeholder="kg" name="cantidades[${c.id}]" style="width:100px;">
                </td>
            `;
        });

        bloqueVenta.style.display = 'block';
    }

    selectProducto.addEventListener('change', actualizarFormulario);

    // CAMBIO: ejecutar tambien al cargar la pagina. Si el navegador
    // recuerda el producto seleccionado (al recargar o al volver atras),
    // la tabla de venta aparece igualmente sin tener que cambiar la
    // seleccion a mano.
    actualizarFormulario();
    </script>

    <h3>Últimos Movimientos y Ventas</h3>
    <table border="1" style="width:100%; border-collapse: collapse;">
        <tr style="background: #f4f4f4;">
            <th>Fecha</th>
            <th>Producto</th>
            <th>Motivo</th>
            <th>Cantidad</th>
            <th>Precio/kg</th>
            <th>Subtotal</th>
            <th>Acción</th>
        </tr>
        <?php
        $total_dinero = 0;
        $sql = "SELECT s.*, p.nombre, p.precio_venta FROM salidas s JOIN productos p ON s.producto_id = p.id ORDER BY s.id DESC LIMIT 15";
        $res = $conn->query($sql);

        while($row = $res->fetch_assoc()): 
            $precioUsado = $row['precio_unitario_venta'] !== null ? $row['precio_unitario_venta'] : $row['precio_venta'];
            $subtotal = $row['cantidad'] * $precioUsado;

            if ($row['motivo'] == 'Venta') {
                $total_dinero += $subtotal;
            }
            $nombreEsc = htmlspecialchars($row['nombre'], ENT_QUOTES, 'UTF-8');
            if (!empty($row['corte_nombre'])) {
                $nombreEsc .= " <small style='color:#6f42c1;'>(" . htmlspecialchars($row['corte_nombre'], ENT_QUOTES, 'UTF-8') . ")</small>";
            }
            $motivoEsc = htmlspecialchars($row['motivo'] ?? 'No especificado', ENT_QUOTES, 'UTF-8');
        ?>
            <tr>
                <td><?php echo htmlspecialchars($row['fecha'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo $nombreEsc; ?></td>
                <td><?php echo $motivoEsc; ?></td>
                <td style="color: red; font-weight: bold;">
                    - <?php echo $row['cantidad']; ?> kg
                </td>
                <td><?php echo number_format($precioUsado, 2); ?> €</td>
                <td style="font-weight: bold;">
                    <?php 
                    if($row['motivo'] == 'Merma' || $row['motivo'] == 'Consumo' || $row['motivo'] == 'Caducado'){
                        echo "<span style='color: gray; font-style: italic;'>(" . number_format($subtotal, 2) . " €)</span>";
                    } else {
                        echo number_format($subtotal, 2) . " €";
                    }
                    ?>
                </td>
                <td style="text-align: center;">
                    <?php if (!es_admin()): ?>
                        <span style="color:#999; font-size:0.85em;">—</span>
                    <?php else: ?>
                    <a href="../actions/delete_movimiento.php?id=<?php echo (int) $row['id']; ?>&tipo=salida" 
                       onclick="return confirm('¿Seguro que quieres eliminar esta salida? El stock se devolverá al almacén.')"
                       style="color: #d9534f; text-decoration: none; font-weight: bold;">
                       🗑️ Borrar
                    </a>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endwhile; ?>

        <tr style="background: #eee; font-size: 1.1em;">
            <td colspan="5" style="text-align: right; font-weight: bold; padding: 10px;">TOTAL VENTAS REALES (Sin Mermas, Consumo ni Caducados):</td>
            <td style="font-weight: bold; color: #27ae60; background: #fff;">
                <?php echo number_format($total_dinero, 2); ?> €
            </td>
            <td></td>
        </tr>
    </table>
</div>

<?php include("../includes/footer.php"); ?>
