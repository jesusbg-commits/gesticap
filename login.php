<?php
session_start();
include("includes/db.php");

// Si ya tiene sesión iniciada, lo mandamos directo al panel
if (isset($_SESSION['usuario_id'])) {
    header("Location: pages/dashboard.php");
    exit();
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];

    // CORRECCIÓN: Buscamos al usuario y su nombre de ROL uniendo las tablas
    $stmt = $conn->prepare("SELECT u.id, u.nombre, u.password, r.nombre AS rol_nombre 
                            FROM usuarios u 
                            JOIN roles r ON u.rol_id = r.id 
                            WHERE u.email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($user = $result->fetch_assoc()) {
        // Verificamos si la contraseña coincide
        if (password_verify($password, $user['password'])) {
            // ¡Éxito! Creamos las variables de sesión
            $_SESSION['usuario_id'] = $user['id'];
            $_SESSION['usuario_nombre'] = $user['nombre'];
            
            // IMPORTANTE: Guardamos el rol para que 'usuarios.php' sepa quién eres
            $_SESSION['rol'] = $user['rol_nombre']; 
            
            header("Location: pages/dashboard.php");
            exit();
        } else {
            $error = "Contraseña incorrecta.";
        }
    } else {
        $error = "El correo electrónico no está registrado.";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - Gesticap</title>
    <style>
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            /* CAMBIO: mismo fondo que el resto de la aplicacion.
               La ruta es 'img/' (sin subir un nivel) porque login.php
               esta en la raiz, no dentro de pages/. */
            background-image: url('img/fondo-cerdos.jpg');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            background-repeat: no-repeat;
            background-color: #333;
            display: flex; 
            justify-content: center; 
            align-items: center; 
            height: 100vh; 
            margin: 0; 
        }

        .login-box { 
            /* CAMBIO: caja translucida con desenfoque del fondo, para que
               se vea la imagen pero el formulario siga siendo legible. */
            background: rgba(255, 255, 255, 0.35); 
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.45);
            padding: 40px; 
            border-radius: 12px; 
            box-shadow: 0 12px 35px rgba(0,0,0,0.35); 
            width: 100%;
            max-width: 350px; 
            text-align: center; 
        }

        .logo-login {
            width: 180px;
            height: auto;
            margin-bottom: 20px;
        }

        /* Texto reforzado: al ser la caja mas transparente, el gris
           claro original perdia legibilidad sobre la foto. */
        h2 { color: #1a1a1a; margin-bottom: 20px; font-size: 1.4em; }
        .subtitle { color: #333; font-weight: 500; font-size: 0.9em; margin-bottom: 25px; line-height: 1.4; }
        
        .error-msg { background: #f8d7da; color: #721c24; padding: 10px; border-radius: 5px; margin-bottom: 20px; font-size: 0.9em; text-align: center; border: 1px solid #f5c6cb; }
        
        input { display: block; width: 100%; margin-bottom: 20px; padding: 12px; box-sizing: border-box; border: 1px solid #ddd; border-radius: 5px; font-size: 1em; }
        
        /* COLOR CAMBIADO A VERDE (#27ae60) */
        button { 
            width: 100%; 
            background: #27ae60; 
            color: white; 
            border: none; 
            padding: 12px; 
            cursor: pointer; 
            border-radius: 5px; 
            font-size: 1em; 
            font-weight: bold; 
            transition: background 0.3s; 
        }
        
        /* HOVER CAMBIADO A UN VERDE MÁS OSCURO (#219150) */
        button:hover { 
            background: #219150; 
        }
        
        .footer-links { text-align: center; margin-top: 20px; font-size: 0.9em; color: #666; }
        .footer-links a { color: #27ae60; text-decoration: none; font-weight: bold; }
    </style>
</head>
<body>

    <div class="login-box">
        <img src="img/logo_gestica.jpg" alt="Logo Getica" class="logo-login">

        <div class="subtitle">aplicación web para la gestión integral del almacén de una carnicería (Gestica)</div>
        <h2>🥩 Acceso al Sistema</h2>

        <?php if ($error != ""): ?>
            <div class="error-msg"><?php echo $error; ?></div>
        <?php endif; ?>

        <form action="login.php" method="POST">
            <input type="email" name="email" placeholder="Correo electrónico" required>
            <input type="password" name="password" placeholder="Contraseña" required>
            <button type="submit">Entrar al Sistema</button>
        </form>

        <div class="footer-links">
            ¿No tienes cuenta? <a href="registro.php">Regístrate aquí</a>
        </div>
    </div>

</body>
</html>