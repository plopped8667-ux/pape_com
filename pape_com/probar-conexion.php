<?php
require_once('conexion.php');

$res = mysqli_query($con, "SELECT COUNT(*) AS total FROM productos");
$fila = mysqli_fetch_assoc($res);

echo "Conexión exitosa. Productos en la base de datos: " . $fila['total'];
mysqli_close($con);