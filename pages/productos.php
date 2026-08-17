<?php include("../includes/header.php"); ?>
<?php include("../includes/permisos.php"); ?>
<?php include("../includes/db.php"); ?>

<div class="container">
    <h2>🥩 Gestión de Productos</h2>
    <?php if (!empty($_GET['msg'])): ?>
        <div style="background:#d4edda; color:#155724; padding:10px 15px; border-radius:6px; margin-bottom:15px;">
            <?php echo htmlspecialchars($_GET['msg'], ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>
    <?php if (!empty($_GET['error'])): ?>
        <div style="background:#f8d7da; color:#721c24; padding:10px 15px; border-radius:6px; margin-bottom:15px;">
            <?php echo htmlspecialchars($_GET['error'], ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <a href="../actions/add_producto.php" style="background: #333; color: white; padding: 8px 15px; text-decoration: none; border-radius: 5px; display: inline-block; margin-bottom: 10px;">+ Agregar Nuevo Producto</a>
    <?php if (es_admin()): ?>
    <?php if (!empty($_GET['archivados'])): ?>
        <a href="productos.php" style="background:#2980b9; color:white; padding:8px 15px; text-decoration:none; border-radius:5px; display:inline-block; margin-bottom:10px;">↩️ Ver productos activos</a>
        <p style="color:#856404;">Estas viendo los productos <strong>archivados</strong>.</p>
    <?php else: ?>
        <a href="productos.php?archivados=1" style="background:#856404; color:white; padding:8px 15px; text-decoration:none; border-radius:5px; display:inline-block; margin-bottom:10px;">📦 Ver archivados</a>
    <?php endif; ?>
    <?php endif; ?>

    <table border="1" style="width:100%; border-collapse: collapse; margin-top: 20px; background: white;">
        <tr style="background-color: #f4f4f4;">
            <th style="padding: 10px;">ID</th>
            <th style="padding: 10px;">Nombre</th>
            <th style="padding: 10px;">Lote</th>
            <th style="padding: 10px;">Categoría</th>
            <th style="padding: 10px;">P. Compra</th>
            <th style="padding: 10px;">P. Venta</th>
            <th style="padding: 10px;">Stock Actual</th>
            <th style="padding: 10px;">Proveedor</th>
            <th style="padding: 10px;">Caducidad</th>
            <th style="padding: 10px;">Acciones</th>
        </tr>
        <?php
        $verArchivados = !empty($_GET['archivados']);
        // CAMBIO: el lote que se muestra ya no es productos.lote (columna
        // heredada del diseño antiguo, que no se rellena), sino el codigo
        // de lote de la ENTRADA correspondiente al lote activo, es decir,
        // el que antes caduca y del que se esta vendiendo ahora mismo.
        $sql = "SELECT productos.*, proveedores.nombre AS proveedor_nombre,
                       (SELECT e.codigo_lote
                        FROM lotes l
                        JOIN entradas e ON e.lote_id = l.id
                        WHERE l.producto_id = productos.id AND l.procesado = 0 AND l.cantidad_restante > 0
                        ORDER BY l.fecha_caducidad ASC LIMIT 1) AS lote_activo
                FROM productos 
                LEFT JOIN proveedores ON productos.proveedor_id = proveedores.id
                WHERE productos.archivado = " . ($verArchivados ? "1" : "0");

        $result = $conn->query($sql);

        // CAMBIO: traemos, por producto, el lote sin procesar que caduque
        // antes (el mas urgente), para mostrar un aviso junto a cada fila.
        $lotesPorProducto = [];
        $sqlLotes = $conn->query(
            "SELECT l1.producto_id, l1.fecha_caducidad, DATEDIFF(l1.fecha_caducidad, CURDATE()) AS dias_restantes
             FROM lotes l1
             WHERE l1.procesado = 0
               AND l1.fecha_caducidad = (
                   SELECT MIN(l2.fecha_caducidad) FROM lotes l2
                   WHERE l2.producto_id = l1.producto_id AND l2.procesado = 0
               )"
        );
        while ($l = $sqlLotes->fetch_assoc()) {
            $lotesPorProducto[$l['producto_id']] = $l;
        }

        // Productos que tienen al menos un corte configurado (para ofrecer
        // el boton de "Trocear stock existente")
        $productosConCortes = [];
        $sqlCortesProd = $conn->query("SELECT DISTINCT producto_id FROM cortes_producto");
        while ($cp = $sqlCortesProd->fetch_assoc()) {
            $productosConCortes[] = (int) $cp['producto_id'];
        }

        while($row = $result->fetch_assoc()){
            $precio_compra = number_format($row['precio'], 2) . " €";
            $precio_venta = number_format($row['precio_venta'], 2) . " €";
            $stock_kg = number_format($row['stock'], 2) . " kg";

            $nombreEsc = htmlspecialchars($row['nombre'], ENT_QUOTES, 'UTF-8');
            $loteEsc = !empty($row['lote_activo'])
                ? htmlspecialchars($row['lote_activo'], ENT_QUOTES, 'UTF-8')
                : "<span style='color:#bbb;'>sin lote activo</span>";
            $categoriaEsc = htmlspecialchars($row['categoria'] ?? '', ENT_QUOTES, 'UTF-8');
            $proveedorEsc = htmlspecialchars($row['proveedor_nombre'] ?? '', ENT_QUOTES, 'UTF-8');
            $idInt = (int) $row['id'];

            // Aviso de caducidad para esta fila
            $avisoCaducidad = "<span style='color:#999;'>Sin lotes activos</span>";
            if (isset($lotesPorProducto[$idInt])) {
                $dias = (int) $lotesPorProducto[$idInt]['dias_restantes'];
                $fechaCad = $lotesPorProducto[$idInt]['fecha_caducidad'];
                if ($dias <= 7) {
                    $avisoCaducidad = "<span style='color:#d9534f; font-weight:bold;'>⚠️ Caduca en {$dias} día(s) ({$fechaCad})</span>";
                } elseif ($dias <= 30) {
                    $avisoCaducidad = "<span style='color:#856404; font-weight:bold;'>📅 Caduca en {$dias} días ({$fechaCad})</span>";
                } else {
                    $avisoCaducidad = "<span style='color:#28a745;'>✅ OK ({$fechaCad})</span>";
                }
            }

            echo "<tr>
                <td style='padding: 10px; text-align: center;'>{$idInt}</td>
                <td style='padding: 10px;'>{$nombreEsc}</td>
                <td style='padding: 10px; font-family: monospace; color: #555;'>{$loteEsc}</td>
                <td style='padding: 10px;'>{$categoriaEsc}</td>
                <td style='padding: 10px; color: #d9534f; font-weight: bold;'>{$precio_compra}</td>
                <td style='padding: 10px; font-weight: bold; color: #28a745;'>{$precio_venta}</td>
                <td style='padding: 10px; font-weight: bold; color: #007bff;'>{$stock_kg}</td>
                <td style='padding: 10px;'>{$proveedorEsc}</td>
                <td style='padding: 10px;'>{$avisoCaducidad}</td>
                <td style='padding: 10px; text-align: center;'>
                    <a href='../actions/edit_producto.php?id={$idInt}' style='color: #2980b9; text-decoration: none; font-weight: bold;'>📝 Editar</a> | 
                    " . (!es_admin() ? "<span style='color:#999; font-size:0.9em;'>Solo lectura</span>" : ($verArchivados
                        ? "<a href='../actions/gestionar_producto.php?id={$idInt}&accion=desactivar' style='display:none;'></a>
                           <a href='../actions/gestionar_producto.php?id={$idInt}&accion=desarchivar' style='color:#28a745; text-decoration:none; font-weight:bold;'>↩️ Reactivar</a> |
                           <a href='../actions/gestionar_producto.php?id={$idInt}&accion=borrar' onclick='return confirm(\"¡ATENCION! Esto borrara el producto Y TODOS sus movimientos (entradas, salidas, despieces) de forma permanente. Los importes desapareceran del balance. ¿Seguro?\")' style='color:#d9534f; text-decoration:none; font-weight:bold;'>🗑️ Borrar definitivamente</a>"
                        : "<a href='../actions/gestionar_producto.php?id={$idInt}&accion=archivar' onclick='return confirm(\"¿Archivar este producto? Dejara de aparecer en Entradas, Salidas y Despiece, pero su historico se conserva.\")' style='color:#856404; text-decoration:none; font-weight:bold;'>📦 Archivar</a>"
                    )) . "
                </td>
            </tr>";

        }
        ?>
    </table>
</div>

<?php include("../includes/footer.php"); ?>
