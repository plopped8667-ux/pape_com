<?php
require_once('incluidos/sesion.php');
require_once('conexion.php');

$categorias_validas = [
    'utiles'    => 'ÚTILES ESCOLARES',
    'arte'      => 'ARTE Y MANUALIDADES',
    'oficina'   => 'OFICINA',
    'cuadernos' => 'CUADERNOS Y LIBRETAS',
];

$categoria_solicitada = trim($_GET['categoria'] ?? '');
$productos = [];

if (isset($categorias_validas[$categoria_solicitada])) {
    $subtitulo     = $categorias_validas[$categoria_solicitada];
    $titulo_pagina = 'PAPE.COM - ' . $subtitulo;

    $sql      = "SELECT id, nombre, precio, imagen FROM productos WHERE categoria = ? ORDER BY id ASC";
    $consulta = mysqli_prepare($con, $sql);
    mysqli_stmt_bind_param($consulta, 's', $categoria_solicitada);
    mysqli_stmt_execute($consulta);
    $resultado = mysqli_stmt_get_result($consulta);

    while ($fila = mysqli_fetch_assoc($resultado)) {
        $productos[] = $fila;
    }

    mysqli_stmt_close($consulta);
} else {
    $subtitulo     = 'CATÁLOGO COMPLETO';
    $titulo_pagina = 'PAPE.COM - Catálogo';

    $sql       = "SELECT id, nombre, precio, imagen FROM productos ORDER BY id ASC";
    $resultado = mysqli_query($con, $sql);

    if ($resultado) {
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $productos[] = $fila;
        }
        mysqli_free_result($resultado);
    }
}

mysqli_close($con);

require_once('incluidos/encabezado.php');
?>

<main class="contenido-principal">
    <section class="encabezado-seccion">
        <h2><?= escapar($subtitulo); ?></h2>
        <?php if ($categoria_solicitada !== ''): ?>
            <p><a href="catalogo.php">Ver todos los productos</a></p>
        <?php endif; ?>
    </section>

    <?php if (empty($productos)): ?>
        <section class="mensaje-vacio">
            <p>Todavía no hay productos registrados en esta categoría.</p>
            <a href="catalogo.php" class="boton-principal">Ver catálogo completo</a>
        </section>
    <?php else: ?>
        <section class="catalogo-grid">
            <?php foreach ($productos as $producto): ?>
                <article class="tarjeta-producto">
                    <img src="<?= escapar($producto['imagen']); ?>" alt="<?= escapar($producto['nombre']); ?>">
                    <h3><?= escapar($producto['nombre']); ?></h3>
                    <p class="precio">$<?= number_format((float) $producto['precio'], 2); ?> MXN</p>
                    <a href="producto.php?id=<?= (int) $producto['id']; ?>" class="btn-ver">Ver producto</a>
                </article>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
</main>

<?php require_once('incluidos/pie.php'); ?>