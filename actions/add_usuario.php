<?php
// actions/add_usuario.php
// CAMBIO MAS IMPORTANTE DE TODOS: faltaba password_hash() antes de guardar
// la contraseña. Como login.php usa password_verify() para comprobarla,
// CUALQUIER usuario creado por un admin desde este formulario no podia
// iniciar sesion nunca (password_verify siempre devuelve false contra una
// contraseña en texto plano). Con este cambio, ya funciona igual que el
// autoregistro en registro.php.
include("../includes/db.php");
session_start();

if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'Administrador') {
    header("Location: ../pages/usuarios.php?error=No+tienes+permisos");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nombre   = trim($_POST['nombre'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $rol_id   = $_POST['rol_id'] ?? '';

    if ($nombre === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6 || !ctype_digit((string) $rol_id)) {
        echo "Error: revisa los datos. La contraseña debe tener al menos 6 caracteres.";
    } else {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("INSERT INTO usuarios (nombre, email, password, rol_id) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("sssi", $nombre, $email, $passwordHash, $rol_id);

        if ($stmt->execute()) {
            header("Location: ../pages/usuarios.php?msg=Usuario+creado");
            exit();
        } else {
            echo "Error al crear usuario: " . $conn->error;
        }
    }
}
?>
