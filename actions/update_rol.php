<?php
include("../includes/db.php");
session_start();

// Seguridad: Solo el administrador puede ejecutar este cambio
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'Administrador') {
    header("Location: ../pages/usuarios.php?error=Prohibido");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = $_POST['id'];
    $nuevo_rol = $_POST['rol_id'];

    $stmt = $conn->prepare("UPDATE usuarios SET rol_id = ? WHERE id = ?");
    $stmt->bind_param("ii", $nuevo_rol, $id);

    if ($stmt->execute()) {
        header("Location: ../pages/usuarios.php?msg=Rol+actualizado+con+exito");
    } else {
        echo "Error al actualizar: " . $conn->error;
    }
}
?>