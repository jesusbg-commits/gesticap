<?php
// actions/delete_proveedor.php
// CAMBIOS: prepared statement en vez de interpolar el id, y validacion
// de que sea numerico antes de usarlo.
include("../includes/db.php");
include("../includes/permisos.php");
exigir_admin("../pages/proveedores.php");

if (isset($_GET['id']) && ctype_digit((string) $_GET['id'])) {
    $id = $_GET['id'];

    /*
       IMPORTANTE: Si el proveedor tiene productos asociados,
       MySQL dará un error de "Foreign Key" para proteger la integridad.
    */
    $stmt = $conn->prepare("DELETE FROM proveedores WHERE id = ?");
    $stmt->bind_param("i", $id);

    try {
        if ($stmt->execute()) {
            header("Location: ../pages/proveedores.php?msg=Proveedor+eliminado");
            exit();
        }
    } catch (mysqli_sql_exception $e) {
        // Error común: el proveedor tiene productos o facturas vinculadas
        echo "<script>
                alert('No se puede eliminar: Este proveedor tiene productos o registros vinculados en el inventario.');
                window.location.href='../pages/proveedores.php';
              </script>";
        exit();
    }
} else {
    header("Location: ../pages/proveedores.php");
    exit();
}
