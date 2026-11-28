<?php
require_once('incluidos/sesion.php');
exigir_sesion();

$titulo_pagina = 'Perfil de ' . $_SESSION['usuario'];
$subtitulo     = 'MI CUENTA';
require_once('incluidos/encabezado.php');
?>

<main class="contenido-principal">
    <section class="caja-formulario">
        <h2>Bienvenido, <?= escapar($_SESSION['usuario']); ?></h2>
        <p>Tipo de cuenta: <strong><?= escapar($_SESSION['rol']); ?></strong></p>

        <nav class="acciones-perfil">
            <a href="index.php" class="boton-principal">Ir al Inicio</a>
            <a href="carrito.php" class="boton-secundario">Ver mi Carrito</a>
            <?php if (es_administrador()): ?>
                <a href="panel-productos.php" class="boton-principal">Administrar Productos</a>
            <?php endif; ?>
            <a href="cerrar-sesion.php" class="boton-peligro">Cerrar Sesión</a>
        </nav>
    </section>
</main>

<?php require_once('incluidos/pie.php'); ?>