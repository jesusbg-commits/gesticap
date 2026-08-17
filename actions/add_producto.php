<?php
// actions/add_producto.php
// CAMBIO: se simplifica al máximo. "Agregar Producto" ya SOLO define la
// ficha (nombre, categoría, precios, proveedor habitual). El lote, la
// fecha de caducidad y los kg comprados se gestionan exclusivamente desde
// Entradas, que además toma el proveedor y el precio de coste
// automáticamente de esta ficha (no hay que repetirlos).
include("../includes/db.php");

$error = null;
$valores = [
    'nombre' => '', 'categoria' => '',
    'precio' => '', 'precio_venta' => '', 'proveedor_id' => '',
];

if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $valores = array_merge($valores, $_POST);

    $nombre = trim($_POST['nombre'] ?? '');
    $categoria = trim($_POST['categoria'] ?? '');
    $precio = $_POST['precio'] ?? '';
    $precio_venta = $_POST['precio_venta'] ?? '';
    $proveedor_id = $_POST['proveedor_id'] ?? '';

    // CAMBIO: se permite repetir el nombre del producto. Cada producto
    // tiene su propio ID, y puede haber varios con el mismo nombre pero
    // distinto proveedor, precio o calidad (ej: dos "pollo entero" de
    // proveedores diferentes).
    if ($nombre === '' || !is_numeric($precio) || !is_numeric($precio_venta) || !ctype_digit((string) $proveedor_id)) {
        $error = "Revisa los datos: nombre, precios y proveedor son obligatorios y deben ser válidos.";
    } else {
        $stmt = $conn->prepare(
            "INSERT INTO productos (nombre, categoria, precio, precio_venta, stock, lote, proveedor_id)
             VALUES (?, ?, ?, ?, 0, '', ?)"
        );
        $stmt->bind_param("ssddi", $nombre, $categoria, $precio, $precio_venta, $proveedor_id);

        if ($stmt->execute()) {
            header("Location: ../pages/productos.php?msg=Producto+añadido.+Ve+a+Entradas+para+registrar+su+primera+compra.");
            exit();
        } else {
            $error = "Error al guardar: " . $conn->error;
        }
    }
}

function v($valores, $campo) {
    return htmlspecialchars($valores[$campo] ?? '', ENT_QUOTES, 'UTF-8');
}
?>

<form method="POST" style="max-width: 420px; display: flex; flex-direction: column; gap: 10px; border: 1px solid #ccc; padding: 20px; border-radius: 8px; font-family: sans-serif;">
    <h3>Agregar Nuevo Producto</h3>

    <?php if ($error): ?>
        <p style="color:#d9534f; font-weight:bold;"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
    <?php endif; ?>

    <p style="background:#e7f3ff; padding:8px; border-radius:4px; font-size:0.85em; color:#004085; margin:0;">
        Esto define solo la ficha del producto. El lote, la fecha de caducidad y los kg
        se registran después en <strong>Entradas</strong>, cada vez que compres stock.
    </p>

    <label>Nombre del Producto:</label>
    <input type="text" name="nombre" placeholder="ej: Chuletón de Ternera" value="<?php echo v($valores, 'nombre'); ?>" required>

    <label>Categoría:</label>
    <input type="text" name="categoria" placeholder="ej: Ternera" value="<?php echo v($valores, 'categoria'); ?>">

    <label>Precio de Compra (€/kg):</label>
    <input type="number" step="0.01" name="precio" placeholder="A cuánto lo compras tú" style="border: 2px solid #d9534f;" value="<?php echo v($valores, 'precio'); ?>" required>

    <label>Precio de Venta (€/kg) — si se vende entero, sin trocear:</label>
    <input type="number" step="0.01" name="precio_venta" placeholder="A cuánto lo vendes" style="border: 2px solid #28a745;" value="<?php echo v($valores, 'precio_venta'); ?>" required>

    <label>Proveedor habitual:</label>
    <select name="proveedor_id" required>
        <option value="">Seleccione un proveedor...</option>
        <?php
        $res = $conn->query("SELECT id, nombre FROM proveedores");
        while ($p = $res->fetch_assoc()) {
            $nombreEscaped = htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8');
            $selected = ((string) $valores['proveedor_id'] === (string) $p['id']) ? 'selected' : '';
            echo "<option value='{$p['id']}' {$selected}>{$nombreEscaped}</option>";
        }
        ?>
    </select>

    <button type="submit" style="background: #28a745; color: white; border: none; padding: 10px; cursor: pointer; font-weight: bold; margin-top: 5px;">
        Guardar Producto
    </button>
    <a href="../pages/productos.php" style="text-align: center; color: #666; text-decoration: none; font-size: 0.9em;">Cancelar</a>
</form>
