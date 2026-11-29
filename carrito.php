<?php
require_once('incluidos/sesion.php');
require_once('conexion.php');

$avisos_texto = [
    'agregado'    => 'Producto agregado al carrito correctamente.',
    'actualizado' => 'Cantidad actualizada en tu carrito.',
    'eliminado'   => 'Producto retirado del carrito.',
    'vaciado'     => 'Tu carrito ha sido vaciado.',
];

$aviso_clave   = $_GET['aviso'] ?? '';
$mensaje_aviso = $avisos_texto[$aviso_clave] ?? '';

$articulos     = [];
$total_general = 0.0;
$total_piezas  = 0;

if (!empty($_SESSION['carrito']) && is_array($_SESSION['carrito'])) {
    $ids = array_values(array_map('intval', array_keys($_SESSION['carrito'])));

    if (!empty($ids)) {
        $marcadores = implode(',', array_fill(0, count($ids), '?'));
        $tipos      = str_repeat('i', count($ids));
        $sql        = "SELECT id, nombre, precio, imagen FROM productos WHERE id IN ($marcadores)";

        $consulta = mysqli_prepare($con, $sql);
        mysqli_stmt_bind_param($consulta, $tipos, ...$ids);
        mysqli_stmt_execute($consulta);
        $resultado = mysqli_stmt_get_result($consulta);

        $encontrados = [];
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $encontrados[(int) $fila['id']] = $fila;
        }
        mysqli_stmt_close($consulta);

        foreach ($_SESSION['carrito'] as $id_sesion => $cantidad_sesion) {
            $id_limpio = (int) $id_sesion;
            if (!isset($encontrados[$id_limpio])) {
                unset($_SESSION['carrito'][$id_sesion]);
                continue;
            }

            $producto = $encontrados[$id_limpio];
            $cantidad = max(1, min(99, (int) $cantidad_sesion));
            $precio   = (float) $producto['precio'];
            $subtotal = $precio * $cantidad;

            $articulos[] = [
                'id'       => $id_limpio,
                'nombre'   => $producto['nombre'],
                'imagen'   => $producto['imagen'],
                'precio'   => $precio,
                'cantidad' => $cantidad,
                'subtotal' => $subtotal,
            ];

            $total_general += $subtotal;
            $total_piezas  += $cantidad;
        }
    }
}

mysqli_close($con);

$titulo_pagina = 'PAPE.COM - Mi Carrito';
$subtitulo     = 'TU CARRITO DE COMPRAS';
require_once('incluidos/encabezado.php');
?>

<main class="contenido-principal">
    <section class="panel-carrito">
        <header class="encabezado-seccion">
            <h2>Carrito de Compras</h2>
        </header>

        <?php if ($mensaje_aviso !== ''): ?>
            <p class="alerta-exito"><?= escapar($mensaje_aviso); ?></p>
        <?php endif; ?>

        <?php if (empty($articulos)): ?>
            <section class="mensaje-vacio">
                <p>Tu carrito está vacío por el momento.</p>
                <a href="catalogo.php" class="boton-principal">Explorar catálogo</a>
            </section>
        <?php else: ?>
            <section class="contenedor-tabla">
                <table class="tabla-carrito">
                    <thead>
                        <tr>
                            <th>Producto</th>
                            <th>Precio unitario</th>
                            <th>Cantidad</th>
                            <th>Subtotal</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($articulos as $item): ?>
                            <tr class="fila-carrito">
                                <td>
                                    <article class="celda-producto">
                                        <img src="<?= escapar($item['imagen']); ?>" alt="<?= escapar($item['nombre']); ?>">
                                        <a href="producto.php?id=<?= $item['id']; ?>"><?= escapar($item['nombre']); ?></a>
                                    </article>
                                </td>
                                <td>$<?= number_format($item['precio'], 2); ?> MXN</td>
                                <td>
                                    <form action="acciones-carrito.php" method="post" class="formulario-cantidad">
                                        <input type="hidden" name="accion" value="actualizar">
                                        <input type="hidden" name="producto_id" value="<?= $item['id']; ?>">
                                        <input
                                            type="number"
                                            name="cantidad"
                                            class="entrada-cantidad"
                                            value="<?= $item['cantidad']; ?>"
                                            min="1"
                                            max="99"
                                            data-precio="<?= number_format($item['precio'], 2, '.', ''); ?>"
                                            required
                                        >
                                        <button type="submit" class="boton-secundario boton-chico">Guardar</button>
                                    </form>
                                </td>
                                <td class="subtotal-fila">$<?= number_format($item['subtotal'], 2); ?> MXN</td>
                                <td>
                                    <form action="acciones-carrito.php" method="post" class="formulario-eliminar">
                                        <input type="hidden" name="accion" value="eliminar">
                                        <input type="hidden" name="producto_id" value="<?= $item['id']; ?>">
                                        <button type="submit" class="boton-peligro boton-chico">Quitar</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </section>

            <section class="resumen-carrito">
                <aside class="totales-carrito">
                    <p>Total de artículos: <strong id="total-articulos"><?= $total_piezas; ?></strong></p>
                    <p>Total a pagar: <span id="total-general" class="total-destacado">$<?= number_format($total_general, 2); ?> MXN</span></p>
                </aside>

                <nav class="acciones-carrito">
                    <a href="catalogo.php" class="boton-secundario">Seguir comprando</a>

                    <form action="acciones-carrito.php" method="post" id="formulario-vaciar">
                        <input type="hidden" name="accion" value="vaciar">
                        <button type="submit" class="boton-peligro">Vaciar carrito</button>
                    </form>

                    <?php if (tiene_sesion()): ?>
                        <a href="confirmar-compra.php" class="boton-principal">Finalizar compra</a>
                    <?php else: ?>
                        <a href="iniciar-sesion.php" class="boton-principal">Inicia sesión para comprar</a>
                    <?php endif; ?>
                </nav>
            </section>
        <?php endif; ?>
    </section>
</main>

<script src="carrito.js"></script>

<?php require_once('incluidos/pie.php'); ?>