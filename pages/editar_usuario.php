<?php
include("../includes/header.php");
include("../includes/db.php");

// Seguridad: Solo admin entra aquí
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'Administrador') {
    header("Location: usuarios.php");
    exit();
}

$id = $_GET['id'] ?? null;
if (!ctype_digit((string) $id)) {
    die("ID de usuario no válido.");
}

$stmt = $conn->prepare("SELECT * FROM usuarios WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$user_data = $stmt->get_result()->fetch_assoc();

if (!$user_data) {
    die("Usuario no encontrado.");
}
?>

<div class="container">
    <h2>Actualizar Permisos de: <?php echo htmlspecialchars($user_data['nombre'], ENT_QUOTES, 'UTF-8'); ?></h2>
    <form action="../actions/update_rol.php" method="POST" style="background: white; padding: 20px; border-radius: 8px;">
        <input type="hidden" name="id" value="<?php echo (int) $user_data['id']; ?>">

        <label>Seleccionar nuevo Rol:</label>
        <select name="rol_id" style="display: block; width: 100%; padding: 10px; margin: 15px 0;">
            <option value="1" <?php if($user_data['rol_id'] == 1) echo 'selected'; ?>>Administrador</option>
            <option value="2" <?php if($user_data['rol_id'] == 2) echo 'selected'; ?>>Empleado</option>
        </select>

        <button type="submit" style="background: #27ae60; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer;">
            Guardar Cambios
        </button>
        <a href="usuarios.php" style="margin-left: 10px; color: #666;">Cancelar</a>
    </form>
</div>

<?php include("../includes/footer.php"); ?>
