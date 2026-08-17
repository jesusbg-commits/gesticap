<?php
// includes/db.config.example.php
//
// Plantilla de credenciales. Para usarla:
//   1. Copia este archivo y renombra la copia a "db.config.php"
//   2. Rellena los datos que te dé tu hosting
//
// db.config.php está en .gitignore, así que las credenciales no se suben
// al repositorio. Si el archivo no existe, la aplicación usa los valores
// por defecto de XAMPP (localhost / root / sin contraseña).

return [
    'host' => 'sqlXXX.infinityfree.com',   // Servidor MySQL del hosting
    'user' => 'if0_XXXXXXX',               // Usuario de la base de datos
    'pass' => 'TU_CONTRASEÑA',             // Contraseña
    'name' => 'if0_XXXXXXX_carniceria',    // Nombre de la base de datos
];
