<?php
require_once(__DIR__ . '/sesion.php');
$titulo_pagina     = $titulo_pagina ?? 'PAPE.COM';
$subtitulo         = $subtitulo ?? 'PARA TODO LO QUE VAYAS A CREAR';
$articulos_carrito = total_articulos_carrito();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= escapar($titulo_pagina); ?></title>
    <link rel="stylesheet" href="pape.css">
    <link rel="stylesheet" href="sistema.css">
</head>
<body>

    <nav class="barra-usuario">
        <?php if (tiene_sesion()): ?>
            <span>Hola, <strong><?= escapar($_SESSION['usuario']); ?></strong></span>
            <a href="perfil.php">Mi perfil</a>
            <?php if (es_administrador()): ?>
                <a href="panel-productos.php">Panel de Administración</a>
            <?php endif; ?>
            <a href="cerrar-sesion.php">Cerrar sesión</a>
        <?php else: ?>
            <a href="iniciar-sesion.php">Iniciar sesión</a>
            <a href="registro.php">Crear cuenta</a>
        <?php endif; ?>
    </nav>

    <header class="header">
        <figure class="logo-badge">
            <a href="index.php" class="logo-link">
                <img src="imagenes/logo.png" alt="Logo PAPE.COM">
                <span></span>
            </a>
        </figure>
        <section class="titulo-principal">
            <h1>PAPE.COM</h1>
            <p><?= escapar($subtitulo); ?></p>
        </section>
        <aside class="header-derecha">
            <a href="carrito.php" class="cart-link" title="Ver carrito">
                <img src="imagenes/icono_carrito.png" alt="Carrito">
                <?php if ($articulos_carrito > 0): ?>
                    <span class="contador-carrito"><?= $articulos_carrito; ?></span>
                <?php endif; ?>
            </a>
        </aside>
    </header>

    <nav class="barra-navegacion">
        <ul class="lista-categorias">
            <li class="item-categoria">
                <a href="catalogo.php?categoria=utiles" class="tarjeta-pizarra">
                    <img src="imagenes/cat_utiles.png" alt="">
                    <span class="cat-title">ÚTILES ESCOLARES</span>
                </a>
            </li>
            <li class="item-categoria">
                <a href="catalogo.php?categoria=arte" class="tarjeta-pizarra">
                    <img src="imagenes/cat_arte.png" alt="">
                    <span class="cat-title">ARTE Y MANUALIDADES</span>
                </a>
            </li>
            <li class="item-categoria">
                <a href="catalogo.php?categoria=oficina" class="tarjeta-pizarra">
                    <img src="imagenes/cat_oficina.png" alt="">
                    <span class="cat-title">OFICINA</span>
                </a>
            </li>
            <li class="item-categoria">
                <a href="catalogo.php?categoria=cuadernos" class="tarjeta-pizarra">
                    <img src="imagenes/cat_recreativo.png" alt="">
                    <span class="cat-title">CUADERNOS Y LIBRETAS</span>
                </a>
            </li>
        </ul>
    </nav>