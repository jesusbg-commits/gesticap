<?php
// actions/add_nota.php
// Publica una nota en el tablón. Cualquier usuario con sesión iniciada
// puede publicar (tanto administradores como empleados).
include("../includes/db.php");
include("../includes/permisos.php");

if (!isset($_SESSION['usuario_id'])) {
    die("Error: No has iniciado sesión.");
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../pages/dashboard.php");
    exit();
}

$contenido = trim($_POST['contenido'] ?? '');

if ($contenido === '') {
    header("Location: ../pages/dashboard.php?error=" . urlencode("La nota no puede estar vacía."));
    exit();
}

// Límite razonable para que una nota no reviente el tablón.
// Se usa mb_* solo si la extensión mbstring está disponible (no siempre
// lo está); si no, se recorta con las funciones estándar.
if (function_exists('mb_strlen')) {
    if (mb_strlen($contenido, 'UTF-8') > 500) {
        $contenido = mb_substr($contenido, 0, 500, 'UTF-8');
    }
} elseif (strlen($contenido) > 500) {
    $contenido = substr($contenido, 0, 500);
}

$stmt = $conn->prepare("INSERT INTO notas (usuario_id, contenido) VALUES (?, ?)");
$stmt->bind_param("is", $_SESSION['usuario_id'], $contenido);
$stmt->execute();

header("Location: ../pages/dashboard.php?msg=" . urlencode("Nota publicada."));
exit();
