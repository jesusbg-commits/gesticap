<?php
include("../includes/header.php");
include("../includes/db.php");
include("../includes/permisos.php");

// Los informes economicos son solo para administradores
if (!es_admin()) {
    echo "<div class='container'><h2>Acceso restringido</h2>
          <p>Los informes económicos solo están disponibles para administradores.</p>
          <p><a href='dashboard.php'>← Volver al inicio</a></p></div>";
    include("../includes/footer.php");
    exit();
}

$desde = $_GET['desde'] ?? date('Y-m-01');   // por defecto, primer día del mes actual
$hasta = $_GET['hasta'] ?? date('Y-m-d');    // hasta hoy
?>

<div class="container">
    <h2>📊 Informes</h2>
    <p style="background:#e7f3ff; padding:10px; border-radius:6px; color:#004085; max-width:820px;">
        Elige el rango de fechas que quieras (un mes completo, una semana, un solo día para un
        pedido concreto...) y descarga el informe en Excel. Incluye entradas, salidas, despieces
        y un resumen económico del periodo.
    </p>

    <form method="GET" action="informes.php" style="background:white; padding:18px; border-radius:8px; border:1px solid #ddd; max-width:620px;">
        <label style="font-weight:bold;">Desde:</label>
        <input type="date" name="desde" value="<?php echo htmlspecialchars($desde, ENT_QUOTES, 'UTF-8'); ?>" required
               style="padding:8px; margin-bottom:12px;">

        <label style="font-weight:bold;">Hasta:</label>
        <input type="date" name="hasta" value="<?php echo htmlspecialchars($hasta, ENT_QUOTES, 'UTF-8'); ?>" required
               style="padding:8px; margin-bottom:12px;">

        <button type="submit" style="background:#2980b9; color:white; border:none; padding:9px 16px; border-radius:5px; cursor:pointer;">
            Ver resumen
        </button>
    </form>

    <?php
    // Atajos rápidos de rango
    $mesActualDesde = date('Y-m-01');
    $mesActualHasta = date('Y-m-t');
    $mesAnteriorDesde = date('Y-m-01', strtotime('first day of last month'));
    $mesAnteriorHasta = date('Y-m-t', strtotime('last day of last month'));
    $hoy = date('Y-m-d');
    ?>
    <p style="margin-top:10px; font-size:0.9em;">
        Atajos:
        <a href="informes.php?desde=<?php echo $hoy; ?>&hasta=<?php echo $hoy; ?>">Hoy</a> ·
        <a href="informes.php?desde=<?php echo $mesActualDesde; ?>&hasta=<?php echo $mesActualHasta; ?>">Este mes</a> ·
        <a href="informes.php?desde=<?php echo $mesAnteriorDesde; ?>&hasta=<?php echo $mesAnteriorHasta; ?>">Mes pasado</a>
    </p>

    <?php
    // ---- Resumen del periodo ----
    $stmtE = $conn->prepare(
        "SELECT COUNT(*) AS n, COALESCE(SUM(e.cantidad),0) AS kg, COALESCE(SUM(e.cantidad * p.precio),0) AS total
         FROM entradas e JOIN productos p ON p.id = e.producto_id
         WHERE e.fecha BETWEEN ? AND ?"
    );
    $stmtE->bind_param("ss", $desde, $hasta);
    $stmtE->execute();
    $resE = $stmtE->get_result()->fetch_assoc();

    $stmtV = $conn->prepare(
        "SELECT COUNT(*) AS n, COALESCE(SUM(s.cantidad),0) AS kg,
                COALESCE(SUM(s.cantidad * COALESCE(s.precio_unitario_venta, p.precio_venta)),0) AS total
         FROM salidas s JOIN productos p ON p.id = s.producto_id
         WHERE s.fecha BETWEEN ? AND ? AND s.motivo = 'Venta'"
    );
    $stmtV->bind_param("ss", $desde, $hasta);
    $stmtV->execute();
    $resV = $stmtV->get_result()->fetch_assoc();

    $stmtP = $conn->prepare(
        "SELECT COUNT(*) AS n, COALESCE(SUM(s.cantidad),0) AS kg, COALESCE(SUM(s.cantidad * p.precio),0) AS total
         FROM salidas s JOIN productos p ON p.id = s.producto_id
         WHERE s.fecha BETWEEN ? AND ? AND s.motivo IN ('Merma','Caducado')"
    );
    $stmtP->bind_param("ss", $desde, $hasta);
    $stmtP->execute();
    $resP = $stmtP->get_result()->fetch_assoc();

    $stmtD = $conn->prepare(
        "SELECT COUNT(*) AS n, COALESCE(SUM(kg_origen),0) AS kg_origen, COALESCE(SUM(kg_merma),0) AS kg_merma
         FROM despieces WHERE fecha BETWEEN ? AND ?"
    );
    $stmtD->bind_param("ss", $desde, $hasta);
    $stmtD->execute();
    $resD = $stmtD->get_result()->fetch_assoc();

    $balance = $resV['total'] - $resE['total'];
    ?>

    <h3 style="margin-top:25px;">Resumen del <?php echo htmlspecialchars($desde, ENT_QUOTES, 'UTF-8'); ?> al <?php echo htmlspecialchars($hasta, ENT_QUOTES, 'UTF-8'); ?></h3>

    <div style="display:flex; gap:15px; flex-wrap:wrap; margin-bottom:20px;">
        <div style="background:white; padding:15px; border-radius:8px; border-left:6px solid #27ae60; min-width:200px;">
            <strong style="color:#27ae60;">Ventas</strong><br>
            <span style="font-size:1.6em; font-weight:bold;"><?php echo number_format($resV['total'], 2); ?> €</span><br>
            <small><?php echo (int) $resV['n']; ?> movimientos · <?php echo number_format($resV['kg'], 2); ?> kg</small>
        </div>
        <div style="background:white; padding:15px; border-radius:8px; border-left:6px solid #d9534f; min-width:200px;">
            <strong style="color:#d9534f;">Compras</strong><br>
            <span style="font-size:1.6em; font-weight:bold;"><?php echo number_format($resE['total'], 2); ?> €</span><br>
            <small><?php echo (int) $resE['n']; ?> entradas · <?php echo number_format($resE['kg'], 2); ?> kg</small>
        </div>
        <div style="background:white; padding:15px; border-radius:8px; border-left:6px solid #2980b9; min-width:200px;">
            <strong style="color:#2980b9;">Balance</strong><br>
            <span style="font-size:1.6em; font-weight:bold; color:<?php echo $balance >= 0 ? '#2980b9' : '#d9534f'; ?>;">
                <?php echo number_format($balance, 2); ?> €
            </span><br>
            <small>Ventas − Compras</small>
        </div>
        <div style="background:white; padding:15px; border-radius:8px; border-left:6px solid #856404; min-width:200px;">
            <strong style="color:#856404;">Pérdidas</strong><br>
            <span style="font-size:1.6em; font-weight:bold;"><?php echo number_format($resP['total'], 2); ?> €</span><br>
            <small><?php echo number_format($resP['kg'], 2); ?> kg (merma + caducado)</small>
        </div>
        <div style="background:white; padding:15px; border-radius:8px; border-left:6px solid #6f42c1; min-width:200px;">
            <strong style="color:#6f42c1;">Despieces</strong><br>
            <span style="font-size:1.6em; font-weight:bold;"><?php echo (int) $resD['n']; ?></span><br>
            <small><?php echo number_format($resD['kg_origen'], 2); ?> kg procesados</small>
        </div>
    </div>

    <a href="../actions/exportar_excel.php?desde=<?php echo urlencode($desde); ?>&hasta=<?php echo urlencode($hasta); ?>"
       style="background:#1d6f42; color:white; padding:12px 22px; border-radius:5px; text-decoration:none; font-weight:bold; display:inline-block;">
        ⬇️ Descargar informe en Excel
    </a>
</div>

<?php include("../includes/footer.php"); ?>
