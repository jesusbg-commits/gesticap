<?php
include("../includes/db.php");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nombre = $_POST['nombre'];
    $telefono = $_POST['telefono'];
    $email = $_POST['email'];
    $direccion = $_POST['direccion'];

    // Usamos sentencias preparadas para evitar inyecciones SQL
    $stmt = $conn->prepare("INSERT INTO proveedores (nombre, telefono, email, direccion) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $nombre, $telefono, $email, $direccion);

    if ($stmt->execute()) {
        header("Location: ../pages/proveedores.php?msg=Proveedor+añadido");
    } else {
        echo "Error al guardar: " . $conn->error;
    }
}
?>