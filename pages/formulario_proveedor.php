<?php 
include("../includes/header.php"); 
include("../includes/db.php"); 
?>

<div class="container">
    <h2>Registrar Nuevo Proveedor</h2>
    <!-- El action debe coincidir con el nombre de tu archivo de lógica -->
    <form action="../actions/add_proveedor.php" method="POST">
        <div class="form-group">
            <label>Nombre de la Empresa:</label>
            <input type="text" name="nombre" required placeholder="Ej: Carnes García">
        </div>
        
        <div class="form-group">
            <label>Teléfono:</label>
            <input type="text" name="telefono" placeholder="600000000">
        </div>
        
        <div class="form-group">
            <label>Email:</label>
            <input type="email" name="email" placeholder="contacto@proveedor.com">
        </div>
        
        <div class="form-group">
            <label>Dirección:</label>
            <input type="text" name="direccion" placeholder="Calle Falsa 123">
        </div>
        
        <button type="submit" class="btn-add">Guardar Proveedor</button>
        <a href="proveedores.php">Cancelar</a>
    </form>
</div>

<?php include("../includes/footer.php"); ?>