<?php
require_once('incluidos/sesion.php');
require_once('conexion.php');

$productos_destacados = [];
$sql       = "SELECT id, nombre, precio, imagen FROM productos WHERE destacado = 1 ORDER BY id ASC LIMIT 5";
$resultado = mysqli_query($con, $sql);

if ($resultado) {
    while ($fila = mysqli_fetch_assoc($resultado)) {
        $productos_destacados[] = $fila;
    }
    mysqli_free_result($resultado);
}

mysqli_close($con);

$titulo_pagina = 'PAPE.COM - Inicio';
$subtitulo     = 'PARA TODO LO QUE VAYAS A CREAR';
require_once('incluidos/encabezado.php');
?>

<main class="contenido-principal">
    <p class="descripcion-inicio" style="text-align: center; max-width: 800px; margin: 20px auto; color: #555;">
        En pape.com estamos disponibles 24/7 para cumplir todas tus necesidades en cualquier momento, somos una página la cual sabemos las necesidades de último minuto y por lo mismo decidimos tener una papelería online, para que no tengas la excusa de hacer tus tareas más importantes o proyectos.
    </p>

    <section class="encabezado-seccion">
        <h2>Productos más vendidos</h2>
    </section>

    <?php if (empty($productos_destacados)): ?>
        <section class="mensaje-vacio">
            <p>Por el momento no hay productos destacados registrados.</p>
            <a href="catalogo.php" class="boton-principal">Ver todo el catálogo</a>
        </section>
    <?php else: ?>
        <section class="zona-destacados">
            <?php foreach ($productos_destacados as $producto): ?>
                <article class="tarjeta-destacado">
                    <a href="producto.php?id=<?= (int) $producto['id']; ?>">
                        <img src="<?= escapar($producto['imagen']); ?>" alt="<?= escapar($producto['nombre']); ?>">
                        <span class="nombre-destacado"><?= escapar($producto['nombre']); ?></span>
                        <span class="precio-destacado">$<?= number_format((float) $producto['precio'], 2); ?> MXN</span>
                    </a>
                </article>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
</main>

<?php require_once('incluidos/pie.php'); ?>