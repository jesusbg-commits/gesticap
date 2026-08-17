<?php
// actions/reset_password.php
//
// Guarda la contraseña nueva que un administrador asigna a otro usuario.
//
// No hay recuperación por correo (haría falta un servidor SMTP configurado,
// que en una instalación local no existe). En su lugar, el administrador
// asigna una contraseña provisional y se la da a la persona.
include("../includes/db.php");
include("../includes/permisos.php");
exigir_admin("../pages/usuarios.php");

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../pages/usuarios.php");
    exit();
}

$id = $_POST['id'] ?? '';
$password = $_POST['password'] ?? '';
$password2 = $_POST['password2'] ?? '';

if (!ctype_digit((string) $id)) {
    header("Location: ../pages/usuarios.php?error=" . urlencode("Usuario no válido."));
    exit();
}

$volver = "../pages/reset_password.php?id=" . (int) $id;

if (strlen($password) < 6) {
    header("Location: {$volver}&error=" . urlencode("La contraseña debe tener al menos 6 caracteres."));
    exit();
}

if ($password !== $password2) {
    header("Location: {$volver}&error=" . urlencode("Las dos contraseñas no coinciden."));
    exit();
}

// Comprobar que el usuario existe antes de tocar nada
$check = $conn->prepare("SELECT nombre FROM usuarios WHERE id = ?");
$check->bind_param("i", $id);
$check->execute();
$usuario = $check->get_result()->fetch_assoc();

if (!$usuario) {
    header("Location: ../pages/usuarios.php?error=" . urlencode("Ese usuario ya no existe."));
    exit();
}

$hash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $conn->prepare("UPDATE usuarios SET password = ? WHERE id = ?");
$stmt->bind_param("si", $hash, $id);
$stmt->execute();

$msg = "Contraseña de " . $usuario['nombre'] . " restablecida. Recuerda dársela.";
header("Location: ../pages/usuarios.php?msg=" . urlencode($msg));
exit();
