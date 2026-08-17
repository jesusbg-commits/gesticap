<?php
include("../includes/header.php");
include("../includes/db.php");
include("../includes/permisos.php");

// Restablecer contraseñas ajenas es cosa de administradores
if (!es_admin()) {
    echo "<div class='container'><h2>Acceso restringido</h2>
          <p>Solo un administrador puede restablecer contraseñas.</p>
          <p><a href='dashboard.php'>← Volver al inicio</a></p></div>";
    include("../includes/footer.php");
    exit();
}

$id = $_GET['id'] ?? null;
if (!ctype_digit((string) $id)) {
    die("Usuario no válido.");
}

$stmt = $conn->prepare(
    "SELECT u.id, u.nombre, u.email, r.nombre AS rol
     FROM usuarios u JOIN roles r ON r.id = u.rol_id
     WHERE u.id = ?"
);
$stmt->bind_param("i", $id);
$stmt->execute();
$usuario = $stmt->get_result()->fetch_assoc();

if (!$usuario) {
    die("Usuario no encontrado.");
}

$nombreEsc = htmlspecialchars($usuario['nombre'], ENT_QUOTES, 'UTF-8');
$emailEsc  = htmlspecialchars($usuario['email'], ENT_QUOTES, 'UTF-8');
?>

<div class="container">
    <h2>🔑 Restablecer contraseña</h2>

    <?php if (!empty($_GET['error'])): ?>
        <div style="background:#f8d7da; color:#721c24; padding:10px 15px; border-radius:6px; margin-bottom:15px; max-width:520px;">
            <?php echo htmlspecialchars($_GET['error'], ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <div style="background:white; padding:20px; border-radius:8px; max-width:520px;">
        <p style="margin-top:0;">
            Vas a asignar una contraseña nueva a <strong><?php echo $nombreEsc; ?></strong>
            (<?php echo $emailEsc; ?>) &mdash; rol
            <?php echo htmlspecialchars($usuario['rol'], ENT_QUOTES, 'UTF-8'); ?>.
        </p>

        <p style="background:#fff3cd; color:#856404; padding:10px; border-radius:6px; font-size:0.9em;">
            Apúntala y dásela en mano: no se envía ningún correo. Conviene que la
            persona la cambie después por una suya.
        </p>

        <form action="../actions/reset_password.php" method="POST" style="display:flex; flex-direction:column; gap:10px;">
            <input type="hidden" name="id" value="<?php echo (int) $usuario['id']; ?>">

            <label style="font-weight:bold;">Contraseña nueva:</label>
            <input type="text" name="password" minlength="6" required
                   placeholder="Mínimo 6 caracteres"
                   style="padding:10px; border:1px solid #ccc; border-radius:5px;">

            <label style="font-weight:bold;">Repítela:</label>
            <input type="text" name="password2" minlength="6" required
                   style="padding:10px; border:1px solid #ccc; border-radius:5px;">

            <p style="font-size:0.85em; color:#666; margin:0;">
                Se muestra en texto visible a propósito, para que puedas copiarla
                sin equivocarte antes de dársela.
            </p>

            <button type="submit"
                    style="background:#3498db; color:white; border:none; padding:11px; border-radius:5px; cursor:pointer; font-weight:bold; margin-top:5px;">
                Guardar contraseña nueva
            </button>
            <a href="usuarios.php" style="text-align:center; color:#666; text-decoration:none; font-size:0.9em;">Cancelar</a>
        </form>
    </div>
</div>

<?php include("../includes/footer.php"); ?>
