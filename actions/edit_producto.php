<?php
// actions/edit_producto.php
// CAMBIOS: includes/db.php en vez del config.php viejo, prepared statements
// en el SELECT y el UPDATE, y htmlspecialchars() al volcar los valores en
// el formulario (antes vulnerable a XSS almacenado).
include("../includes/db.php");

$id = $_GET['id'] ?? null;
if (!ctype_digit((string) $id)) {
    die("ID de producto no válido.");
}

$stmt = $conn->prepare("SELECT * FROM productos WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();

if (!$row) {
    die("Producto no encontrado.");
}

if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $nombre = trim($_POST['nombre'] ?? '');
    $categoria = trim($_POST['categoria'] ?? '');
    $precio = $_POST['precio'] ?? '';
    $precio_venta = $_POST['precio_venta'] ?? '';
    $stock = $_POST['stock'] ?? '';

    if ($nombre === '' || !is_numeric($precio) || !is_numeric($precio_venta) || !is_numeric($stock)) {
        echo "Error: revisa los datos, hay campos obligatorios o numéricos no válidos.";
    } else {
        $update = $conn->prepare(
            "UPDATE productos SET nombre = ?, categoria = ?, precio = ?, precio_venta = ?, stock = ? WHERE id = ?"
        );
        $update->bind_param("ssdddi", $nombre, $categoria, $precio, $precio_venta, $stock, $id);

        if ($update->execute()) {
            header("Location: ../pages/productos.php?msg=Producto+actualizado");
            exit();
        } else {
            echo "Error: " . $conn->error;
        }
    }
}
?>

<form method="POST" style="max-width: 400px; display: flex; flex-direction: column; gap: 10px; border: 1px solid #ccc; padding: 20px; border-radius: 8px; font-family: sans-serif;">
    <h3>📝 Editar Producto</h3>

    <label>Nombre del Producto:</label>
    <input type="text" name="nombre" value="<?php echo htmlspecialchars($row['nombre'], ENT_QUOTES, 'UTF-8'); ?>" required>

    <label>Categoría:</label>
    <input type="text" name="categoria" value="<?php echo htmlspecialchars($row['categoria'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">

    <label>Precio de Compra (€):</label>
    <input type="number" step="0.01" name="precio" value="<?php echo htmlspecialchars($row['precio'], ENT_QUOTES, 'UTF-8'); ?>" style="border: 2px solid #d9534f;" required>

    <label>Precio de Venta (€):</label>
    <input type="number" step="0.01" name="precio_venta" value="<?php echo htmlspecialchars($row['precio_venta'], ENT_QUOTES, 'UTF-8'); ?>" style="border: 2px solid #28a745;" required>

    <label>Stock Actual (Kg):</label>
    <input type="number" step="0.01" name="stock" value="<?php echo htmlspecialchars($row['stock'], ENT_QUOTES, 'UTF-8'); ?>" required>

    <button type="submit" style="background: #28a745; color: white; border: none; padding: 10px; cursor: pointer; font-weight: bold; margin-top: 10px;">
        Actualizar Producto
    </button>
    <a href="../pages/productos.php" style="text-align: center; color: #666; text-decoration: none; font-size: 0.9em;">Cancelar</a>
</form>
