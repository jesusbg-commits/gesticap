<?php 
include("../includes/header.php"); 
include("../includes/db.php"); 
?>

<div class="container">
    <h2>Añadir Nuevo Producto</h2>
    <p style="background:#e7f3ff; padding:8px; border-radius:4px; font-size:0.9em; color:#004085;">
        Esto define solo la ficha del producto. El lote, la fecha de caducidad y los kg
        se registran después en <strong>Entradas</strong>, cada vez que compres stock.
    </p>
    <form action="../actions/add_producto.php" method="POST">
        <label>Nombre del Producto:</label>
        <input type="text" name="nombre" required>

        <label>Categoría:</label>
        <input type="text" name="categoria">

        <label>Precio de Compra (€/kg):</label>
        <input type="number" step="0.01" name="precio" required>

        <label>Precio de Venta (€/kg) — si se vende entero:</label>
        <input type="number" step="0.01" name="precio_venta" required>

        <label>Seleccionar Proveedor:</label>
        <select name="proveedor_id" required>
            <option value="">-- Seleccione un proveedor --</option>
            <?php
            $res = $conn->query("SELECT id, nombre FROM proveedores");
            while($p = $res->fetch_assoc()) {
                $nombreEscaped = htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8');
                echo "<option value='{$p['id']}'>{$nombreEscaped}</option>";
            }
            ?>
        </select>

        <button type="submit" style="margin-top:10px;">Guardar Producto</button>
    </form>
</div>

<?php include("../includes/footer.php"); ?>
