<?php
// actions/reg_usuario_inicial.php
//
// CAMBIO: el PRIMER usuario que se registra en un sistema vacío se crea
// como ADMINISTRADOR. Antes todos se creaban como Empleado, lo que dejaba
// la aplicación bloqueada en una instalación nueva (o si se borraban todos
// los usuarios): nadie tenía permisos para gestionar usuarios ni asignar
// roles, y no había forma de arreglarlo sin entrar en la base de datos.
//
// A partir del segundo usuario, se crean como Empleado y es el
// administrador quien decide si los promociona.
include("../includes/db.php");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $email  = trim($_POST['email'] ?? '');
    $passwordPlano = $_POST['password'] ?? '';

    if ($nombre === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($passwordPlano) < 6) {
        header("Location: ../registro.php?error=" . urlencode("Revisa los datos: la contraseña debe tener al menos 6 caracteres."));
        exit();
    }

    $pass = password_hash($passwordPlano, PASSWORD_DEFAULT);

    // ¿Hay ya algún usuario en el sistema?
    $totalUsuarios = (int) $conn->query("SELECT COUNT(*) AS n FROM usuarios")->fetch_assoc()['n'];
    $esPrimerUsuario = ($totalUsuarios === 0);

    // 1 = Administrador, 2 = Empleado
    $rol_id = $esPrimerUsuario ? 1 : 2;

    // Evitar correos duplicados
    $check = $conn->prepare("SELECT id FROM usuarios WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();

    if ($check->get_result()->num_rows > 0) {
        header("Location: ../registro.php?error=El+correo+ya+existe");
        exit();
    }

    $stmt = $conn->prepare("INSERT INTO usuarios (nombre, email, password, rol_id) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("sssi", $nombre, $email, $pass, $rol_id);

    if ($stmt->execute()) {
        $msg = $esPrimerUsuario
            ? "Cuenta de ADMINISTRADOR creada (eres el primer usuario del sistema). Ya puedes entrar."
            : "Cuenta creada correctamente.";
        header("Location: ../login.php?msg=" . urlencode($msg));
        exit();
    } else {
        echo "Error al registrar: " . $conn->error;
    }
}
?>
