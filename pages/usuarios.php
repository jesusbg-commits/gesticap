<?php
include("../includes/header.php");
include("../includes/db.php");
?>

<div class="container">
    <h2>👥 Usuarios del Sistema</h2>

    <?php if (!empty($_GET['msg'])): ?>
        <div style="background:#d4edda; color:#155724; padding:10px 15px; border-radius:6px; margin-bottom:15px;">
            <?php echo htmlspecialchars($_GET['msg'], ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>
    <?php if (!empty($_GET['error'])): ?>
        <div style="background:#f8d7da; color:#721c24; padding:10px 15px; border-radius:6px; margin-bottom:15px;">
            <?php echo htmlspecialchars($_GET['error'], ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <?php 
    if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'Administrador'): 
    ?>
        <a href="formulario_usuario.php" style="background: #333; color: white; padding: 8px 15px; text-decoration: none; border-radius: 5px; display: inline-block; margin-bottom: 10px;">+ Nuevo Usuario</a>
    <?php endif; ?>

    <table border="1" style="width:100%; border-collapse: collapse; margin-top:20px; background: white;">
        <tr style="background-color: #f4f4f4;">
            <th style="padding: 10px;">Nombre</th>
            <th style="padding: 10px;">Email</th>
            <th style="padding: 10px;">Rol</th>
            <th style="padding: 10px;">Acciones</th>
        </tr>
        <?php
        $sql = "SELECT u.*, r.nombre AS rol_nombre FROM usuarios u JOIN roles r ON u.rol_id = r.id";
        $res = $conn->query($sql);

        if ($res && $res->num_rows > 0) {
            while($row = $res->fetch_assoc()): ?>
                <tr>
                    <td style="padding: 10px;"><?php echo htmlspecialchars($row['nombre'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td style="padding: 10px;"><?php echo htmlspecialchars($row['email'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td style="padding: 10px;">
                        <span style="background: #eee; padding: 3px 8px; border-radius: 4px; font-weight: bold;">
                            <?php echo htmlspecialchars($row['rol_nombre'], ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                    </td>
                    <td style="padding: 10px; text-align: center;">
                        <?php 
                        if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'Administrador'): 
                        ?>
                            <a href="editar_usuario.php?id=<?php echo (int) $row['id']; ?>" 
                               style="color: #3498db; text-decoration: none; font-weight: bold; margin-right: 15px;">
                               ✏️ Editar
                            </a>

                            <a href="reset_password.php?id=<?php echo (int) $row['id']; ?>"
                               style="color: #6f42c1; text-decoration: none; font-weight: bold; margin-right: 15px;">
                               🔑 Contraseña
                            </a>

                            <a href="../actions/delete_usuario.php?id=<?php echo (int) $row['id']; ?>"
                               onclick="return confirm('¿Seguro que quieres eliminar este usuario?')"
                               style="color: #d9534f; text-decoration: none; font-weight: bold;">
                               🗑️ Eliminar
                            </a>
                        <?php else: ?>
                            <span style="color: #999; font-size: 0.85em;">Lectura exclusiva</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile;
        } else {
            echo "<tr><td colspan='4' style='text-align:center; padding: 10px;'>No hay usuarios registrados.</td></tr>";
        }
        ?>
    </table>
</div>

<?php include("../includes/footer.php"); ?>
