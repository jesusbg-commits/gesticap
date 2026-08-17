<?php
session_start();
session_unset();    // Limpia todas las variables de sesión
session_destroy();  // Destruye la sesión por completo

// Cámbialo a login.php para que el usuario sepa que salió correctamente
header("Location: login.php"); 
exit();
?>