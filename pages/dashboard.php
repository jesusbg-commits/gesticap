<?php 
include("../includes/header.php"); 
include("../includes/db.php"); 
include("../includes/procesar_caducados.php");
?>

<div class="container">
    <h2>Bienvenido <?php echo htmlspecialchars($_SESSION['usuario_nombre'], ENT_QUOTES, 'UTF-8'); ?></h2>
    <p>Esta es tu aplicación para gestionar el almacén de la carnicería.</p>

    <?php if (!empty($_SESSION['ultima_merma_automatica'])): ?>
        <div style="background:#f8d7da; color:#721c24; padding:12px 15px; border-radius:6px; margin-bottom:15px; border:1px solid #f5c6cb;">
            ⚠️ <strong>Se han procesado automáticamente <?php echo count($_SESSION['ultima_merma_automatica']); ?> lote(s) caducado(s) como pérdida:</strong>
            <ul style="margin:8px 0 0 20px;">
                <?php foreach ($_SESSION['ultima_merma_automatica'] as $item): ?>
                    <li><?php echo htmlspecialchars($item['producto'], ENT_QUOTES, 'UTF-8'); ?> — <?php echo number_format((float) $item['cantidad'], 2); ?> kg (caducó el <?php echo $item['fecha_caducidad']; ?>)</li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php unset($_SESSION['ultima_merma_automatica']); // solo se muestra una vez ?>
    <?php endif; ?>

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

    <?php
    $alertas = lotes_proximos_a_caducar($conn, 30);
    if (!empty($alertas)):
    ?>
        <div style="background:#fff3cd; color:#856404; padding:15px; border-radius:6px; margin-bottom:20px; border:1px solid #ffeeba;">
            <strong>📅 Lotes próximos a caducar (30 días):</strong>
            <ul style="margin:8px 0 0 20px;">
                <?php foreach ($alertas as $lote): ?>
                    <li>
                        <?php echo htmlspecialchars($lote['nombre'], ENT_QUOTES, 'UTF-8'); ?>
                        — <?php echo number_format((float) $lote['cantidad'], 2); ?> kg
                        — caduca el <?php echo $lote['fecha_caducidad']; ?>
                        (<?php echo (int) $lote['dias_restantes']; ?> días)
                    </li>
                <?php endforeach; ?>
            </ul>
            <a href="../actions/procesar_caducados.php" style="display:inline-block; margin-top:10px; background:#856404; color:white; padding:6px 12px; border-radius:4px; text-decoration:none; font-size:0.9em;">
                🔄 Procesar caducados ahora
            </a>
        </div>
    <?php else: ?>
        <div style="background:#d4edda; color:#155724; padding:10px 15px; border-radius:6px; margin-bottom:20px;">
            ✅ No hay lotes próximos a caducar en los próximos 30 días.
            <a href="../actions/procesar_caducados.php" style="margin-left:10px; color:#155724; font-weight:bold;">🔄 Comprobar de todas formas</a>
        </div>
    <?php endif; ?>

    <?php
    // 1. CALCULO DE VENTAS REALES (Usando el nuevo campo precio_venta)
    // Cambiamos p.precio por p.precio_venta
    $v_sql = "SELECT SUM(s.cantidad * p.precio_venta) as total_v 
              FROM salidas s 
              JOIN productos p ON s.producto_id = p.id 
              WHERE s.motivo = 'Venta'";
    $v_res = $conn->query($v_sql)->fetch_assoc();
    $total_ventas = $v_res['total_v'] ?? 0;

    // 2. Calcular Total de Gastos (Entradas)
    // Aquí mantenemos p.precio porque es el precio de coste/compra
    $g_sql = "SELECT SUM(e.cantidad * p.precio) as total_g FROM entradas e JOIN productos p ON e.producto_id = p.id";
    $g_res = $conn->query($g_sql)->fetch_assoc();
    $total_gastos = $g_res['total_g'] ?? 0;

    // 3. Calcular Balance Neto
    $balance = $total_ventas - $total_gastos;

    // 4. CAMBIO: Total de perdidas economicas (Merma + Caducado, a precio
    // de COSTE, porque lo que se pierde es el dinero que costo comprarlo).
    $p_sql = "SELECT SUM(s.cantidad * p.precio) as total_p 
              FROM salidas s 
              JOIN productos p ON s.producto_id = p.id 
              WHERE s.motivo IN ('Merma', 'Caducado')";
    $p_res = $conn->query($p_sql)->fetch_assoc();
    $total_perdidas = $p_res['total_p'] ?? 0;
    ?>

    <div style="display: flex; gap: 20px; margin-top: 30px; flex-wrap: wrap;">
        
        <a href="salidas.php" style="text-decoration: none; color: inherit; flex: 1; min-width: 250px;">
            <div style="background: white; padding: 20px; border-radius: 10px; border-left: 8px solid #27ae60; box-shadow: 0 4px 6px rgba(0,0,0,0.1); transition: transform 0.2s ease;" onmouseover="this.style.transform='translateY(-5px)'" onmouseout="this.style.transform='translateY(0)'">
                <h3 style="margin-top: 0; color: #27ae60;">💰 Total Vendido</h3>
                <p style="font-size: 2em; font-weight: bold; margin: 10px 0;"><?php echo number_format($total_ventas, 2); ?> €</p>
                <span style="color: #666;">Ingresos reales (Precio Venta)</span>
            </div>
        </a>

        <a href="entradas.php" style="text-decoration: none; color: inherit; flex: 1; min-width: 250px;">
            <div style="background: white; padding: 20px; border-radius: 10px; border-left: 8px solid #d9534f; box-shadow: 0 4px 6px rgba(0,0,0,0.1); transition: transform 0.2s ease;" onmouseover="this.style.transform='translateY(-5px)'" onmouseout="this.style.transform='translateY(0)'">
                <h3 style="margin-top: 0; color: #d9534f;">💸 Total Gastado</h3>
                <p style="font-size: 2em; font-weight: bold; margin: 10px 0;"><?php echo number_format($total_gastos, 2); ?> €</p>
                <span style="color: #666;">Inversión en mercancía (Coste)</span>
            </div>
        </a>

        <a href="productos.php" style="text-decoration: none; color: inherit; flex: 1; min-width: 250px;">
            <div style="background: white; padding: 20px; border-radius: 10px; border-left: 8px solid #2980b9; box-shadow: 0 4px 6px rgba(0,0,0,0.1); transition: transform 0.2s ease;" onmouseover="this.style.transform='translateY(-5px)'" onmouseout="this.style.transform='translateY(0)'">
                <h3 style="margin-top: 0; color: #2980b9;">⚖️ Balance Neto</h3>
                <p style="font-size: 2em; font-weight: bold; margin: 10px 0; color: <?php echo ($balance >= 0) ? '#2980b9' : '#d9534f'; ?>;">
                    <?php echo number_format($balance, 2); ?> €
                </p>
                <span style="color: #666;">Beneficio real (P. Venta - P. Coste)</span>
            </div>
        </a>

        <a href="salidas.php" style="text-decoration: none; color: inherit; flex: 1; min-width: 250px;">
            <div style="background: white; padding: 20px; border-radius: 10px; border-left: 8px solid #856404; box-shadow: 0 4px 6px rgba(0,0,0,0.1); transition: transform 0.2s ease;" onmouseover="this.style.transform='translateY(-5px)'" onmouseout="this.style.transform='translateY(0)'">
                <h3 style="margin-top: 0; color: #856404;">🗑️ Pérdidas Económicas</h3>
                <p style="font-size: 2em; font-weight: bold; margin: 10px 0; color:#856404;">
                    <?php echo number_format($total_perdidas, 2); ?> €
                </p>
                <span style="color: #666;">Merma + Caducado (a precio de coste)</span>
            </div>
        </a>

    </div>

    <!-- ============ TABLÓN DE NOTAS ============ -->
    <div style="margin-top: 40px; background: rgba(255,255,255,0.9); padding: 20px; border-radius: 8px;">
        <h3 style="margin-top:0;">📌 Tablón de notas</h3>
        <p style="color:#666; font-size:0.9em; margin-top:-6px;">
            Avisos internos del almacén. Cualquiera puede publicar y borrar notas.
        </p>

        <form action="../actions/add_nota.php" method="POST" style="margin-bottom:20px;">
            <textarea name="contenido" rows="2" maxlength="500" required
                      placeholder="Escribe un aviso para el equipo..."
                      style="width:100%; padding:10px; border:1px solid #ccc; border-radius:6px; font-family:inherit; font-size:0.95em; resize:vertical; box-sizing:border-box;"></textarea>
            <button type="submit"
                    style="margin-top:8px; background:#856404; color:white; border:none; padding:8px 18px; border-radius:5px; cursor:pointer; font-weight:bold;">
                Publicar nota
            </button>
        </form>

        <?php
        $notas = $conn->query(
            "SELECT n.id, n.contenido, n.creado_en, u.nombre AS autor
             FROM notas n
             LEFT JOIN usuarios u ON u.id = n.usuario_id
             ORDER BY n.creado_en DESC, n.id DESC
             LIMIT 20"
        );

        if ($notas && $notas->num_rows > 0):
            while ($n = $notas->fetch_assoc()):
                $autorEsc = htmlspecialchars($n['autor'] ?? 'Usuario eliminado', ENT_QUOTES, 'UTF-8');
                $textoEsc = nl2br(htmlspecialchars($n['contenido'], ENT_QUOTES, 'UTF-8'));
                $fechaEsc = date('d/m/Y H:i', strtotime($n['creado_en']));
        ?>
            <div style="background:#fffdf5; border-left:4px solid #856404; padding:12px 15px; margin-bottom:10px; border-radius:4px;">
                <div style="font-size:0.8em; color:#856404; margin-bottom:5px; display:flex; justify-content:space-between; align-items:center;">
                    <span><strong><?php echo $autorEsc; ?></strong> · <?php echo $fechaEsc; ?></span>
                    <a href="../actions/delete_nota.php?id=<?php echo (int) $n['id']; ?>"
                       onclick="return confirm('¿Eliminar esta nota?')"
                       style="color:#d9534f; text-decoration:none; font-weight:bold;">✕</a>
                </div>
                <div style="color:#333;"><?php echo $textoEsc; ?></div>
            </div>
        <?php
            endwhile;
        else:
        ?>
            <p style="color:#999; font-style:italic;">No hay notas todavía. Publica la primera.</p>
        <?php endif; ?>
    </div>
</div>

<?php include("../includes/footer.php"); ?>