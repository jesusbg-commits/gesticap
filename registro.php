<?php
// Comprobamos si el sistema esta vacio para avisar de que este primer
// usuario se creara como Administrador.
include("includes/db.php");
$totalUsuarios = (int) $conn->query("SELECT COUNT(*) AS n FROM usuarios")->fetch_assoc()['n'];
$esPrimerUsuario = ($totalUsuarios === 0);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Registro - Carnicería</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            /* Mismo fondo que el resto de la aplicacion */
            background-image: url('img/fondo-cerdos.jpg');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            background-repeat: no-repeat;
            background-color: #333;
            display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0;
        }
        .box {
            /* Caja translucida, coherente con el login */
            background: rgba(255, 255, 255, 0.35);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.45);
            padding: 30px; border-radius: 12px;
            box-shadow: 0 12px 35px rgba(0,0,0,0.35);
            width: 100%;
            max-width: 300px;
        }
        h2 { text-align: center; color: #333; }
        input { display: block; width: 100%; margin-bottom: 15px; padding: 10px; box-sizing: border-box; border: 1px solid #ccc; border-radius: 4px; }
        button { width: 100%; background: #27ae60; color: white; border: none; padding: 12px; cursor: pointer; border-radius: 4px; font-weight: bold; }
        button:hover { background: #219150; }
    </style>
</head>
<body>

    <div class="box">
        <h2>Crear Usuario</h2>

        <?php if (!empty($_GET['error'])): ?>
            <p style="background:#f8d7da; color:#721c24; padding:10px; border-radius:4px; font-size:0.9em;">
                <?php echo htmlspecialchars($_GET['error'], ENT_QUOTES, 'UTF-8'); ?>
            </p>
        <?php endif; ?>

        <?php if ($esPrimerUsuario): ?>
            <p style="background:#d4edda; color:#155724; padding:10px; border-radius:4px; font-size:0.9em;">
                👑 Eres el <strong>primer usuario</strong> del sistema: tu cuenta se creará como
                <strong>Administrador</strong>, y desde ella podrás dar de alta al resto y asignarles su rol.
            </p>
        <?php endif; ?>
        <form id="form-registro" action="actions/reg_usuario_inicial.php" method="POST">
            <input type="text" name="nombre" placeholder="Nombre completo" required>
            <input type="email" name="email" placeholder="Correo electrónico" required>
            <input type="password" name="password" placeholder="Contraseña (min. 6 carac.)" required>
            <button type="submit">Registrar y Entrar</button>
        </form>
    </div>

    <script src="js/validaciones.js"></script>
</body>
</html>