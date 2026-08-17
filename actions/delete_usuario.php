<?php
// actions/delete_usuario.php
// CAMBIOS: prepared statement en vez de interpolar el id, validacion numerica.
// Se mantiene tal cual la proteccion de rol y la de "no puedes borrarte a ti mismo",
// que ya estaban bien hechas.
include("../includes/db.php");
session_start();

if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'Administrador') {
    header("Location: ../pages/usuarios.php?error=Acceso+denegado");
    exit();
}

if (isset($_GET['id']) && ctype_digit((string) $_GET['id'])) {
    $id = $_GET['id'];

    if ($id == $_SESSION['usuario_id']) {
        header("Location: ../pages/usuarios.php?error=No+puedes+borrarte+a+ti+mismo");
        exit();
    }

    $stmt = $conn->prepare("DELETE FROM usuarios WHERE id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        header("Location: ../pages/usuarios.php?msg=Usuario+eliminado+correctamente");
        exit();
    } else {
        echo "Error al eliminar usuario: " . $conn->error;
    }
} else {
    header("Location: ../pages/usuarios.php");
    exit();
}
