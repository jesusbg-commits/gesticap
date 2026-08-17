<?php
session_start();
// Si el usuario ya tiene sesión, lo mandamos al panel
if(isset($_SESSION['usuario_id'])){
    header("Location: pages/dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Gesticap - Gestión Integral de Carnicería</title>
    <style>
        body { 
            font-family: 'Segoe UI', Arial, sans-serif; 
            /* Mismo fondo que el resto de la aplicacion */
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
        .box { 
            /* Caja translucida, coherente con login y registro */
            background: rgba(255, 255, 255, 0.35); 
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.45);
            padding: 30px; 
            border-radius: 12px; 
            box-shadow: 0 12px 35px rgba(0,0,0,0.35); 
            width: 100%;
            max-width: 320px; 
            text-align: center; /* Centra el contenido */
        }
        
        /* ESTILO PARA EL LOGO */
        .logo-login {
            width: 180px; /* Tamaño ajustable */
            height: auto;
            margin-bottom: 20px;
        }

        /* Texto reforzado por la mayor transparencia de la caja */
        h2 { color: #1a1a1a; margin-bottom: 25px; font-size: 1.2em; }
        .subtitle { color: #333; font-weight: 500; font-size: 0.9em; margin-bottom: 15px; line-height: 1.4; }

        input { 
            display: block; 
            width: 100%; 
            margin-bottom: 15px; 
            padding: 12px; 
            box-sizing: border-box; 
            border: 1px solid #ccc; 
            border-radius: 4px; 
            font-size: 14px;
        }

        /* CAMBIO DE COLOR A VERDE */
        button { 
            width: 100%; 
            background: #27ae60; /* Verde corporativo */
            color: white; 
            border: none; 
            padding: 12px; 
            cursor: pointer; 
            border-radius: 4px; 
            font-weight: bold; 
            font-size: 16px;
            transition: background 0.3s;
        }
        button:hover { background: #219150; }

        .links { 
            text-align: center; 
            margin-top: 20px; 
            font-size: 0.9em; 
            color: #666;
        }
        .links a { 
            color: #27ae60; /* Enlace también en verde para combinar */
            text-decoration: none; 
            font-weight: bold; 
        }
    </style>
</head>
<body>

    <div class="box">
        <img src="img/logo_gestica.jpg" alt="Logo Getica" class="logo-login">
        
        <div class="subtitle">aplicación web para la gestión integral del almacén de una carnicería (Gestica)</div>
        <h2>🥩 Acceso al Sistema</h2>
        
        <form action="login.php" method="POST">
            <input type="email" name="email" placeholder="Correo electrónico" required>
            <input type="password" name="password" placeholder="Contraseña" required>
            <button type="submit">Entrar al Sistema</button>
        </form>

        <div class="links">
            ¿No tienes cuenta? <a href="registro.php">Regístrate aquí</a>
        </div>
    </div>

</body>
</html>