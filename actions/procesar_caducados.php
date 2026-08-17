<?php
// actions/procesar_caducados.php
// Boton manual: hace lo mismo que la comprobacion automatica de header.php,
// pero se puede lanzar a mano cuando se quiera, y muestra un mensaje con
// el resultado.
session_start();
if (!isset($_SESSION['usuario_id'])) {
    header("Location: ../index.php");
    exit();
}

include("../includes/db.php");
include("../includes/procesar_caducados.php");

$procesados = array_merge(
    procesar_lotes_caducados($conn, $_SESSION['usuario_id']),
    procesar_piezas_caducadas($conn, $_SESSION['usuario_id'])
);

$cantidad = count($procesados);
$msg = $cantidad > 0
    ? "Se han procesado {$cantidad} lote(s) caducado(s) como pérdida."
    : "No había lotes caducados pendientes de procesar.";

header("Location: ../pages/dashboard.php?msg=" . urlencode($msg));
exit();
