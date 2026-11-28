<?php
$servidor   = 'localhost';
$usuario    = 'desarrollo';
$contrasena = 'Desarrollo22!!';
$base_datos = 'pape_com';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $con = mysqli_connect($servidor, $usuario, $contrasena, $base_datos);
    mysqli_set_charset($con, 'utf8mb4');
} catch (mysqli_sql_exception $error) {
    exit('Error al conectar con la base de datos. Intenta más tarde.');
}