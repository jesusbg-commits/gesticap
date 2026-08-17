<?php 
include("../includes/header.php"); 
include("../includes/db.php");
include("../includes/permisos.php"); 
?>

<div class="container">
    <h2>🚚 Proveedores de Carne</h2>
    <a href="formulario_proveedor.php" style="background: #333; color: white; padding: 8px 15px; text-decoration: none; border-radius: 5px; display: inline-block; margin-bottom: 10px;">+ Registrar Proveedor</a>

    <table border="1" style="width:100%; border-collapse: collapse; margin-top:20px; background: white;">
        <tr style="background-color: #f4f4f4;">
            <th style="padding: 10px;">Nombre</th>
            <th style="padding: 10px;">Teléfono</th>
            <th style="padding: 10px;">Email</th>
            <th style="padding: 10px;">Acciones</th>
        </tr>
        <?php
        $res = $conn->query("SELECT * FROM proveedores");

        if ($res && $res->num_rows > 0) {
            while($row = $res->fetch_assoc()): ?>
                <tr>
                    <td style="padding: 10px;"><?php echo htmlspecialchars($row['nombre'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td style="padding: 10px;"><?php echo htmlspecialchars($row['telefono'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                    <td style="padding: 10px;"><?php echo htmlspecialchars($row['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                    <td style="padding: 10px; text-align: center;">
                        <?php if (!es_admin()): ?>
                            <span style="color:#999; font-size:0.85em;">—</span>
                        <?php else: ?>
                        <a href="../actions/delete_proveedor.php?id=<?php echo (int) $row['id']; ?>" 
                           onclick="return confirm('¿Seguro que quieres eliminar este proveedor?')" 
                           style="color: #d9534f; text-decoration: none; font-weight: bold;">
                           🗑️ Eliminar
                        </a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; 
        } else {
            echo "<tr><td colspan='4' style='text-align:center; padding: 10px;'>No hay proveedores registrados.</td></tr>";
        }
        ?>
    </table>
</div>

<?php include("../includes/footer.php"); ?>
