<?php
session_start();
if(!isset($_SESSION['usuario_id'])){
    header("Location: ../index.php");
    exit();
}

// CAMBIO: en cada carga de una pagina protegida, comprobamos si hay lotes
// que hayan caducado desde la ultima vez y los convertimos en merma
// automaticamente (resta del stock + registro en salidas). Es una consulta
// barata cuando no hay nada caducado, asi que no penaliza el rendimiento.
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/procesar_caducados.php';
$_SESSION['ultima_merma_automatica'] = array_merge(
    procesar_lotes_caducados($conn, $_SESSION['usuario_id']),
    procesar_piezas_caducadas($conn, $_SESSION['usuario_id'])
);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <!-- Sin esta etiqueta, el móvil finge ser un escritorio de 980px y
         todo se ve diminuto. Es la base de que el diseño sea responsive. -->
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>aplicación web para la gestión integral del almacén de una carnicería(Gesticap)</title>
    <!-- Hemos quitado la barra inicial y añadido un controlador de versión (?v=...) -->
    <link rel="stylesheet" href="../css/style.css?v=<?php echo time(); ?>">
</head>
<body>
<header>
    <div class="header-top">
        <h1>Almacén Carnicería</h1>
        <!-- Botón hamburguesa: solo se ve en pantallas pequeñas (ver CSS) -->
        <button class="menu-toggle" id="menu-toggle" aria-label="Abrir menú" aria-expanded="false">
            <span></span><span></span><span></span>
        </button>
    </div>
    <nav id="nav-principal">
        <a href="dashboard.php">Inicio</a>
        <a href="usuarios.php">Usuarios</a>
        <a href="proveedores.php">Proveedores</a>
        <a href="productos.php">Productos</a>
        <a href="entradas.php">Entradas</a>
        <a href="salidas.php">Salidas</a>
        <a href="despiece.php">Despiece</a>
        <?php if (($_SESSION['rol'] ?? '') === 'Administrador'): ?>
        <a href="informes.php">Informes</a>
        <?php endif; ?>
        <a href="../logout.php">Salir</a>
    </nav>
</header>

<script>
// Abre y cierra el menú en móvil. En escritorio el botón está oculto por
// CSS, así que este código no molesta.
document.getElementById('menu-toggle').addEventListener('click', function () {
    const nav = document.getElementById('nav-principal');
    const abierto = nav.classList.toggle('abierto');
    this.classList.toggle('activo', abierto);
    this.setAttribute('aria-expanded', abierto ? 'true' : 'false');
});
</script>
<main>
   