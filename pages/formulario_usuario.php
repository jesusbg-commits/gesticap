<?php 
include("../includes/header.php"); 
include("../includes/db.php"); 
?>

<div class="container">
    <h2>Registrar Nuevo Usuario</h2>
    <form action="../actions/add_usuario.php" method="POST">
        <div class="form-group">
            <label>Nombre Completo:</label>
            <input type="text" name="nombre" required placeholder="Ej: Carlos Gómez">
        </div>
        
        <div class="form-group">
            <label>Correo Electrónico (Login):</label>
            <input type="email" name="email" required placeholder="carlos@carniceria.com">
        </div>
        
        <div class="form-group">
            <label>Contraseña:</label>
            <input type="password" name="password" required placeholder="****">
        </div>
        
        <div class="form-group">
            <label>Rol del Usuario:</label>
            <select name="rol_id" required>
                <option value="">Seleccione un rol...</option>
                <?php
                $roles = $conn->query("SELECT * FROM roles");
                while($r = $roles->fetch_assoc()) {
                    echo "<option value='{$r['id']}'>{$r['nombre']}</option>";
                }
                ?>
            </select>
        </div>
        
        <button type="submit" class="btn-add">Crear Usuario</button>
        <a href="usuarios.php">Volver a la lista</a>
    </form>
</div>

<?php include("../includes/footer.php"); ?>