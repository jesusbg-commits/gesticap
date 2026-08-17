<?php
// includes/db.php
//
// Si esta petición ya conectó antes (header.php conecta para comprobar
// caducidades, y la propia página vuelve a incluir este archivo), no
// abrimos una segunda conexión.
if (isset($conn) && $conn instanceof mysqli) {
    return;
}

// ---------------------------------------------------------------------
//  CREDENCIALES
//
//  Si existe includes/db.config.php, se usan sus datos. Es donde van las
//  credenciales del hosting, y está en .gitignore para no publicarlas.
//  Si no existe, se usan los valores de XAMPP por defecto, así el
//  proyecto funciona recién descargado sin tocar nada.
// ---------------------------------------------------------------------

$configLocal = __DIR__ . '/db.config.php';

if (file_exists($configLocal)) {
    $cfg = require $configLocal;
    $servername = $cfg['host'];
    $username   = $cfg['user'];
    $password   = $cfg['pass'];
    $dbname     = $cfg['name'];
} else {
    // Valores por defecto de XAMPP
    $servername = "localhost";
    $username   = "root";
    $password   = "";
    $dbname     = "carniceria_almacen";
}

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    // En un servidor público no conviene enseñar el error real: puede
    // revelar el nombre del host o de la base de datos.
    error_log('Error de conexión: ' . $conn->connect_error);
    die("No se ha podido conectar con la base de datos. Inténtalo más tarde.");
}

$conn->set_charset("utf8mb4");

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
