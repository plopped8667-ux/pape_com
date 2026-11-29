<?php
require_once('incluidos/sesion.php');
require_once('conexion.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    mysqli_close($con);
    header('Location: carrito.php');
    exit();
}

if (!isset($_SESSION['carrito']) || !is_array($_SESSION['carrito'])) {
    $_SESSION['carrito'] = [];
}

$accion      = $_POST['accion'] ?? '';
$id_producto = filter_var($_POST['producto_id'] ?? '', FILTER_VALIDATE_INT);
$cantidad    = filter_var($_POST['cantidad'] ?? 1, FILTER_VALIDATE_INT);

if ($accion === 'agregar' && $id_producto !== false && $id_producto > 0) {
    $cantidad = ($cantidad !== false && $cantidad > 0) ? min($cantidad, 99) : 1;

    $sql      = "SELECT id FROM productos WHERE id = ? LIMIT 1";
    $consulta = mysqli_prepare($con, $sql);
    mysqli_stmt_bind_param($consulta, 'i', $id_producto);
    mysqli_stmt_execute($consulta);
    $resultado = mysqli_stmt_get_result($consulta);
    $existe    = mysqli_fetch_assoc($resultado);
    mysqli_stmt_close($consulta);

    if ($existe) {
        $actual = (int) ($_SESSION['carrito'][$id_producto] ?? 0);
        $_SESSION['carrito'][$id_producto] = min($actual + $cantidad, 99);
        mysqli_close($con);
        header('Location: carrito.php?aviso=agregado');
        exit();
    }
}

if ($accion === 'actualizar' && $id_producto !== false && $id_producto > 0) {
    if ($cantidad !== false && $cantidad > 0) {
        $_SESSION['carrito'][$id_producto] = min($cantidad, 99);
        mysqli_close($con);
        header('Location: carrito.php?aviso=actualizado');
        exit();
    } else {
        unset($_SESSION['carrito'][$id_producto]);
        mysqli_close($con);
        header('Location: carrito.php?aviso=eliminado');
        exit();
    }
}

if ($accion === 'eliminar' && $id_producto !== false && $id_producto > 0) {
    unset($_SESSION['carrito'][$id_producto]);
    mysqli_close($con);
    header('Location: carrito.php?aviso=eliminado');
    exit();
}

if ($accion === 'vaciar') {
    $_SESSION['carrito'] = [];
    mysqli_close($con);
    header('Location: carrito.php?aviso=vaciado');
    exit();
}

mysqli_close($con);
header('Location: carrito.php');
exit();