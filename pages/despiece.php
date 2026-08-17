<?php
include("../includes/header.php");
include("../includes/db.php");
include("../includes/permisos.php");

// Producto cuyas piezas se están configurando (sección de abajo).
// Si no se indica ninguno, se toma el primero disponible.
$config_producto_id = $_GET['config'] ?? null;
if (!ctype_digit((string) $config_producto_id)) {
    $config_producto_id = null;
}
?>

<div class="container">
    <h2>🔪 Despiece</h2>

    <?php if (!empty($_GET['msg'])): ?>
        <div style="background:#d4edda; color:#155724; padding:10px 15px; border-radius:6px; margin-bottom:15px;">
            <?php echo htmlspecialchars($_GET['msg'], ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <p style="color:#555; max-width:820px;">
        Primero define en qué piezas se trocea cada producto, y luego registra el despiece
        del lote correspondiente.
    </p>

    <!-- ============ SECCIÓN 1: CONFIGURAR LAS PIEZAS ============ -->
    <h2 style="margin-top:5px;">✂️ Configurar piezas</h2>
    <p style="background:#f3eefc; padding:10px; border-radius:6px; color:#4a2c7a; max-width:820px;">
        Define aquí en qué piezas se trocea cada producto (ej: de un pollo salen Pechuga, Muslos y
        Alitas), con su <strong>% de rendimiento</strong> y su precio de venta. Esta configuración
        es la que usa el despiece de arriba.
    </p>

    <?php
    // Selector de producto a configurar
    // CAMBIO: junto al nombre se muestra el lote activo (el que antes caduca)
    // y su proveedor, para saber de que partida se estan configurando las
    // piezas cuando hay varios productos con el mismo nombre.
    $productos = $conn->query(
        "SELECT p.id, p.nombre,
                (SELECT e.codigo_lote
                 FROM lotes l JOIN entradas e ON e.lote_id = l.id
                 WHERE l.producto_id = p.id AND l.procesado = 0 AND l.cantidad_restante > 0
                 ORDER BY l.fecha_caducidad ASC LIMIT 1) AS lote_activo,
                (SELECT pr.nombre FROM proveedores pr WHERE pr.id = p.proveedor_id) AS proveedor_nombre
         FROM productos p
         WHERE p.archivado = 0
         ORDER BY p.nombre"
    );
    $listaProductos = $productos->fetch_all(MYSQLI_ASSOC);

    if (empty($listaProductos)) {
        echo "<p>No hay productos todavía. Créalos primero en <strong>Productos</strong>.</p>";
    } else {
        if ($config_producto_id === null) {
            $config_producto_id = $listaProductos[0]['id'];
        }
    ?>
        <form method="GET" action="despiece.php" style="margin-bottom:15px;">
            <label style="font-weight:bold;">Producto a configurar:</label>
            <select name="config" onchange="this.form.submit()" style="padding:8px; min-width:280px;">
                <?php
                foreach ($listaProductos as $p) {
                    $nombreEsc = htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8');
                    $sel = ((string) $p['id'] === (string) $config_producto_id) ? 'selected' : '';

                    $detalle = '';
                    if (!empty($p['lote_activo'])) {
                        $detalle .= ' — lote ' . htmlspecialchars($p['lote_activo'], ENT_QUOTES, 'UTF-8');
                    }
                    if (!empty($p['proveedor_nombre'])) {
                        $detalle .= ' — ' . htmlspecialchars($p['proveedor_nombre'], ENT_QUOTES, 'UTF-8');
                    }

                    echo "<option value='{$p['id']}' {$sel}>#{$p['id']} {$nombreEsc}{$detalle}</option>";
                }
                ?>
            </select>
        </form>

        <table border="1" style="width:100%; max-width:820px; border-collapse: collapse; background:white; margin-bottom:15px;">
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
            $stmtCortes->bind_param("i", $config_producto_id);
            $stmtCortes->execute();
            $cortes = $stmtCortes->get_result()->fetch_all(MYSQLI_ASSOC);

            if (empty($cortes)) {
                echo "<tr><td colspan='6' style='text-align:center; padding:10px;'>Este producto no tiene piezas definidas: se vende tal cual, entero.</td></tr>";
            }

            $sumaPct = 0;
            foreach ($cortes as $c) {
                if ((int) ($c['activo'] ?? 1) === 1) { $sumaPct += (float) $c['rendimiento_pct']; }

                $nombreCorteEsc = htmlspecialchars($c['nombre_corte'], ENT_QUOTES, 'UTF-8');
                $activo = (int) ($c['activo'] ?? 1);
                $estadoHtml = $activo
                    ? "<span style='color:#28a745; font-weight:bold;'>Activa</span>"
                    : "<span style='color:#999;'>Desactivada</span>";
                $accionHtml = $activo
                    ? "<a href='../actions/toggle_corte.php?id={$c['id']}&producto_id={$config_producto_id}&accion=desactivar&volver=despiece'
                           onclick='return confirm(\"¿Dejar de usar esta pieza? Si ya tiene histórico, se desactivará en vez de borrarse.\")'
                           style='color:#d9534f; text-decoration:none; font-weight:bold;'>🚫 Dar de baja</a>"
                    : "<a href='../actions/toggle_corte.php?id={$c['id']}&producto_id={$config_producto_id}&accion=activar&volver=despiece'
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

        <?php if ($sumaPct > 0): ?>
            <p style="max-width:820px; color:<?php echo $sumaPct > 100 ? '#d9534f' : '#856404'; ?>;">
                Las piezas activas suman <strong><?php echo number_format($sumaPct, 2); ?>%</strong>.
                <?php if ($sumaPct > 100): ?>
                    ⚠️ No pueden sumar más de 100%: revisa los porcentajes.
                <?php else: ?>
                    El <?php echo number_format(100 - $sumaPct, 2); ?>% restante se registrará como merma.
                <?php endif; ?>
            </p>
        <?php endif; ?>

        <h3>Añadir pieza nueva</h3>
        <form action="../actions/add_corte.php" method="POST" style="max-width:400px; display:flex; flex-direction:column; gap:10px;">
            <input type="hidden" name="producto_id" value="<?php echo (int) $config_producto_id; ?>">
            <input type="hidden" name="volver" value="despiece">

            <label>Nombre de la pieza:</label>
            <input type="text" name="nombre_corte" placeholder="ej: Pechuga" required>

            <label>% de rendimiento (qué parte del peso total es esta pieza):</label>
            <input type="number" step="0.01" min="0.01" max="100" name="rendimiento_pct" placeholder="ej: 28" required>

            <label>Precio de venta (€/kg):</label>
            <input type="number" step="0.01" min="0" name="precio_venta" placeholder="ej: 8.00" required>

            <button type="submit" style="background:#28a745; color:white; border:none; padding:10px; cursor:pointer;">Añadir pieza</button>
        </form>
    <?php } ?>
    <!-- ============ SECCIÓN 2: REGISTRAR UN DESPIECE ============ -->
    <hr style="margin:35px 0 25px;">
    <h2>🔪 Registrar un despiece</h2>
    <p style="background:#e7f3ff; padding:10px; border-radius:6px; color:#004085; max-width:820px;">
        Elige el lote e indica cuántos kg vas a despiezar. El sistema reparte las piezas
        automáticamente según el <strong>% de rendimiento</strong> de cada una, y lo que sobra
        (hueso, piel, recortes) se registra como merma. Las piezas heredan la fecha de caducidad
        del lote de origen y quedan listas para venderse en <strong>Salidas</strong>.
    </p>
    <form action="../actions/reg_despiece.php" method="POST" style="max-width:660px; background:white; padding:18px; border-radius:8px; border:1px solid #ddd;">
        <label style="font-weight:bold;">Lote a despiezar:</label>
        <select name="lote_id" id="select-lote" required style="width:100%; padding:8px; margin-bottom:12px;">
            <option value="">Seleccionar lote...</option>
            <?php
            $lotes = $conn->query(
                "SELECT l.id, l.cantidad_restante, l.fecha_caducidad, p.id AS producto_id, p.nombre,
                        e.codigo_lote, pr.nombre AS proveedor_nombre
                 FROM lotes l
                 JOIN productos p ON p.id = l.producto_id
                 LEFT JOIN entradas e ON e.lote_id = l.id
                 LEFT JOIN proveedores pr ON pr.id = e.proveedor_id
                 WHERE l.procesado = 0 AND l.cantidad_restante > 0 AND p.archivado = 0
                   AND EXISTS (SELECT 1 FROM cortes_producto c WHERE c.producto_id = p.id AND c.rendimiento_pct IS NOT NULL AND c.activo = 1)
                 ORDER BY l.fecha_caducidad ASC"
            );
            $hayLotes = false;
            while ($l = $lotes->fetch_assoc()) {
                $hayLotes = true;
                $nombreEsc = htmlspecialchars($l['nombre'], ENT_QUOTES, 'UTF-8');
                $codigoEsc = htmlspecialchars($l['codigo_lote'] ?? 'sin código', ENT_QUOTES, 'UTF-8');
                $provEsc = htmlspecialchars($l['proveedor_nombre'] ?? 'sin proveedor', ENT_QUOTES, 'UTF-8');
                echo "<option value='{$l['id']}' data-producto='{$l['producto_id']}' data-restante='{$l['cantidad_restante']}'>"
                   . "{$nombreEsc} — lote {$codigoEsc} — {$provEsc} — {$l['cantidad_restante']} kg — caduca {$l['fecha_caducidad']}"
                   . "</option>";
            }
            ?>
        </select>

        <?php if (!$hayLotes): ?>
            <p style="color:#856404; background:#fff3cd; padding:8px; border-radius:4px;">
                No hay lotes listos para despiezar. Necesitas un producto con stock (en <strong>Entradas</strong>)
                y con piezas configuradas abajo.
            </p>
        <?php endif; ?>

        <label style="font-weight:bold;">Kg a despiezar:</label>
        <input type="number" step="0.01" min="0.01" name="kg_origen" id="input-kg-origen" required
               style="width:100%; padding:8px; margin-bottom:6px;">
        <p id="aviso-max" style="font-size:0.85em; color:#666; margin-top:0;"></p>

        <div id="bloque-previsualizacion" style="display:none; margin-top:10px;">
            <h3 style="margin-bottom:6px;">Lo que vas a obtener</h3>
            <table style="width:100%; border-collapse:collapse; background:white;" id="tabla-preview">
                <tr style="background:#f4f4f4;">
                    <th style="padding:8px; text-align:left;">Pieza</th>
                    <th style="padding:8px; text-align:left;">%</th>
                    <th style="padding:8px; text-align:left;">Kg que se generarán</th>
                </tr>
            </table>
            <p id="resumen-merma" style="margin-top:10px; font-size:0.9em; color:#856404;"></p>
        </div>

        <button type="submit" style="background:#6f42c1; color:white; border:none; padding:10px 18px; border-radius:5px; cursor:pointer; margin-top:12px; font-weight:bold;">
            Registrar despiece
        </button>
    </form>

    <script>
    const cortesPorProducto = <?php
        $cortesData = [];
        $resCortes = $conn->query("SELECT id, producto_id, nombre_corte, rendimiento_pct, precio_venta FROM cortes_producto WHERE rendimiento_pct IS NOT NULL AND activo = 1 ORDER BY id");
        while ($c = $resCortes->fetch_assoc()) {
            $cortesData[$c['producto_id']][] = [
                'id' => $c['id'],
                'nombre' => $c['nombre_corte'],
                'pct' => (float) $c['rendimiento_pct'],
                'precio' => $c['precio_venta'],
            ];
        }
        echo json_encode($cortesData, JSON_UNESCAPED_UNICODE);
    ?>;

    const selectLote = document.getElementById('select-lote');
    const inputKgOrigen = document.getElementById('input-kg-origen');
    const bloquePreview = document.getElementById('bloque-previsualizacion');
    const tablaPreview = document.getElementById('tabla-preview');
    const resumenMerma = document.getElementById('resumen-merma');
    const avisoMax = document.getElementById('aviso-max');

    function actualizarPreview() {
        const opt = selectLote.options[selectLote.selectedIndex];
        const productoId = opt ? opt.dataset.producto : null;
        const restante = opt ? parseFloat(opt.dataset.restante) : 0;
        const kg = parseFloat(inputKgOrigen.value) || 0;

        if (restante) {
            inputKgOrigen.max = restante;
            avisoMax.textContent = 'Máximo disponible en este lote: ' + restante + ' kg.';
        } else {
            avisoMax.textContent = '';
        }

        while (tablaPreview.rows.length > 1) tablaPreview.deleteRow(1);

        const cortes = cortesPorProducto[productoId];
        if (!cortes || kg <= 0) {
            bloquePreview.style.display = 'none';
            return;
        }

        let sumaPct = 0;
        let sumaKg = 0;
        cortes.forEach(function(c) {
            const kgPieza = kg * c.pct / 100;
            sumaPct += c.pct;
            sumaKg += kgPieza;

            const fila = tablaPreview.insertRow();
            fila.innerHTML = `
                <td style="padding:8px;">${c.nombre}</td>
                <td style="padding:8px;">${c.pct}%</td>
                <td style="padding:8px; font-weight:bold; color:#28a745;">${kgPieza.toFixed(2)} kg</td>
            `;
        });

        const merma = kg - sumaKg;
        resumenMerma.textContent = `De ${kg.toFixed(2)} kg se obtienen ${sumaKg.toFixed(2)} kg de piezas (${sumaPct.toFixed(2)}%) → ${merma.toFixed(2)} kg se registrarán como merma (hueso, piel, recortes).`;
        bloquePreview.style.display = 'block';
    }

    selectLote.addEventListener('change', actualizarPreview);
    inputKgOrigen.addEventListener('input', actualizarPreview);
    actualizarPreview();
    </script>

    <!-- ============ SECCIÓN 3: ÚLTIMOS DESPIECES ============ -->
    <h3 style="margin-top:30px;">Últimos despieces</h3>
    <table border="1" style="width:100%; border-collapse:collapse; background:white;">
        <tr style="background:#f4f4f4;">
            <th style="padding:8px;">Fecha</th>
            <th style="padding:8px;">Producto</th>
            <th style="padding:8px;">Kg despiezados</th>
            <th style="padding:8px;">Kg obtenidos</th>
            <th style="padding:8px;">Merma</th>
            <th style="padding:8px;">Rendimiento</th>
            <th style="padding:8px;">Acción</th>
        </tr>
        <?php
        $despieces = $conn->query(
            "SELECT d.*, p.nombre FROM despieces d JOIN productos p ON p.id = d.producto_id ORDER BY d.id DESC LIMIT 10"
        );
        if ($despieces && $despieces->num_rows > 0) {
            while ($d = $despieces->fetch_assoc()) {
                $rend = $d['kg_origen'] > 0 ? ($d['kg_obtenidos'] / $d['kg_origen'] * 100) : 0;
                $nombreEsc = htmlspecialchars($d['nombre'], ENT_QUOTES, 'UTF-8');
                echo "<tr>
                    <td style='padding:8px;'>{$d['fecha']}</td>
                    <td style='padding:8px;'>{$nombreEsc}</td>
                    <td style='padding:8px;'>" . number_format($d['kg_origen'], 2) . " kg</td>
                    <td style='padding:8px; color:#28a745; font-weight:bold;'>" . number_format($d['kg_obtenidos'], 2) . " kg</td>
                    <td style='padding:8px; color:#d9534f;'>" . number_format($d['kg_merma'], 2) . " kg</td>
                    <td style='padding:8px;'>" . number_format($rend, 1) . "%</td>
                    <td style='padding:8px; text-align:center;'>
                        " . (!es_admin() ? "<span style='color:#999; font-size:0.85em;'>—</span>" : "
                        <a href='../actions/delete_despiece.php?id={$d['id']}'
                           onclick='return confirm(\"¿Deshacer este despiece? Los kg volveran al lote de origen y las piezas generadas se eliminaran.\")'
                           style='color:#d9534f; text-decoration:none; font-weight:bold;'>↩️ Deshacer</a>
                        ") . "
                    </td>
                </tr>";
            }
        } else {
            echo "<tr><td colspan='7' style='text-align:center; padding:10px;'>Todavía no se ha registrado ningún despiece.</td></tr>";
        }
        ?>
    </table>

</div>

<?php include("../includes/footer.php"); ?>
