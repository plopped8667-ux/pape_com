<?php
require_once('incluidos/sesion.php');
require_once('conexion.php');

$nombres_categorias = [
    'utiles'    => 'Útiles Escolares',
    'arte'      => 'Arte y Manualidades',
    'oficina'   => 'Oficina',
    'cuadernos' => 'Cuadernos y Libretas',
];

$id_recibido = $_POST['id'] ?? $_GET['id'] ?? '';
$id_producto = filter_var($id_recibido, FILTER_VALIDATE_INT);
$producto    = null;

if ($id_producto !== false && $id_producto > 0) {
    $sql      = "SELECT id, nombre, descript, precio, imagen, categoria FROM productos WHERE id = ? LIMIT 1";
    $consulta = mysqli_prepare($con, $sql);
    mysqli_stmt_bind_param($consulta, 'i', $id_producto);
    mysqli_stmt_execute($consulta);
    $resultado = mysqli_stmt_get_result($consulta);
    $producto  = mysqli_fetch_assoc($resultado);
    mysqli_stmt_close($consulta);
}

mysqli_close($con);

if ($producto) {
    $titulo_pagina = 'PAPE.COM - ' . $producto['nombre'];
    $subtitulo     = 'DETALLE DEL PRODUCTO';
} else {
    $titulo_pagina = 'PAPE.COM - Producto no encontrado';
    $subtitulo     = 'PRODUCTO NO ENCONTRADO';
}

require_once('incluidos/encabezado.php');
?>

<main class="contenido-principal">
    <?php if (!$producto): ?>
        <section class="mensaje-vacio">
            <h2>Producto no encontrado</h2>
            <p>El producto que buscas no existe o fue retirado del catálogo.</p>
            <a href="catalogo.php" class="boton-principal">Volver al catálogo</a>
        </section>
    <?php else: ?>
        <?php
        $nombre_categoria = $nombres_categorias[$producto['categoria']] ?? $producto['categoria'];
        ?>
        <article class="detalle-producto">
            <figure class="detalle-imagen">
                <img src="<?= escapar($producto['imagen']); ?>" alt="<?= escapar($producto['nombre']); ?>">
            </figure>

            <section class="detalle-info">
                <span class="etiqueta-categoria"><?= escapar($nombre_categoria); ?></span>
                <h2><?= escapar($producto['nombre']); ?></h2>
                <p class="detalle-precio">$<?= number_format((float) $producto['precio'], 2); ?> MXN</p>
                <p class="detalle-descripcion"><?= nl2br(escapar($producto['descript'])); ?></p>

                <form action="acciones-carrito.php" method="post" class="formulario-agregar">
                    <input type="hidden" name="accion" value="agregar">
                    <input type="hidden" name="producto_id" value="<?= (int) $producto['id']; ?>">
                    <label for="cantidad">Cantidad:</label>
                    <input type="number" name="cantidad" id="cantidad" value="1" min="1" max="99" required>
                    <button type="submit" class="boton-principal">Agregar al carrito</button>
                </form>

                <nav class="acciones-detalle">
                    <a href="catalogo.php?categoria=<?= urlencode($producto['categoria']); ?>" class="boton-secundario">Volver a <?= escapar($nombre_categoria); ?></a>
                    <a href="index.php" class="boton-secundario">Ir al inicio</a>
                </nav>
            </section>
        </article>
    <?php endif; ?>
</main>

<?php require_once('incluidos/pie.php'); ?>