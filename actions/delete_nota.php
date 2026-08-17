<?php
// actions/delete_nota.php
// Borra una nota del tablón. Según lo acordado, cualquier usuario con
// sesión iniciada puede borrar cualquier nota (el tablón es compartido
// y se gestiona entre todos).
include("../includes/db.php");
include("../includes/permisos.php");

if (!isset($_SESSION['usuario_id'])) {
    die("Error: No has iniciado sesión.");
}

$id = $_GET['id'] ?? null;

if (!ctype_digit((string) $id)) {
    header("Location: ../pages/dashboard.php");
    exit();
}

$stmt = $conn->prepare("DELETE FROM notas WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();

header("Location: ../pages/dashboard.php?msg=" . urlencode("Nota eliminada."));
exit();
