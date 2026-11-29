<?php
require_once('incluidos/sesion.php');
exigir_sesion();
require_once('conexion.php');

$metodos_validos = [
    'efectivo'      => 'Efectivo contra entrega',
    'tarjeta'       => 'Tarjeta de débito o crédito (simulado)',
    'transferencia' => 'Transferencia bancaria (simulado)',
];

$articulos     = [];
$total_general = 0.0;
$total_piezas  = 0;

if (!empty($_SESSION['carrito']) && is_array($_SESSION['carrito'])) {
    $ids = array_values(array_map('intval', array_keys($_SESSION['carrito'])));

    if (!empty($ids)) {
        $marcadores = implode(',', array_fill(0, count($ids), '?'));
        $tipos      = str_repeat('i', count($ids));
        $sql        = "SELECT id, nombre, precio FROM productos WHERE id IN ($marcadores)";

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
                'nombre'   => $producto['nombre'],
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

if (empty($articulos)) {
    header('Location: carrito.php');
    exit();
}

$error             = '';
$compra_confirmada = false;
$folio             = '';
$fecha_compra      = '';
$nombre_entrega    = $_SESSION['usuario'];
$direccion_entrega = '';
$metodo_pago       = 'efectivo';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre_entrega    = trim($_POST['nombre_entrega'] ?? '');
    $direccion_entrega = trim($_POST['direccion_entrega'] ?? '');
    $metodo_pago       = $_POST['metodo_pago'] ?? '';

    if ($nombre_entrega === '' || $direccion_entrega === '') {
        $error = 'Completa el nombre de quien recibe y la dirección de entrega.';
    } elseif (strlen($direccion_entrega) < 8) {
        $error = 'Escribe una dirección de entrega más completa.';
    } elseif (!isset($metodos_validos[$metodo_pago])) {
        $error = 'Selecciona un método de pago válido.';
    } else {
        $compra_confirmada  = true;
        $folio              = 'PAPE-' . date('Ymd') . '-' . random_int(1000, 9999);
        $fecha_compra       = date('d/m/Y H:i');
        $_SESSION['carrito'] = [];
    }
}

$titulo_pagina = $compra_confirmada ? 'PAPE.COM - Compra Confirmada' : 'PAPE.COM - Confirmar Compra';
$subtitulo     = $compra_confirmada ? 'COMPRA CONFIRMADA' : 'CONFIRMACIÓN DE PEDIDO';
require_once('incluidos/encabezado.php');
?>

<main class="contenido-principal">
    <?php if ($compra_confirmada): ?>
        <section class="recibo-compra">
            <header class="recibo-encabezado">
                <h2>¡Gracias por tu compra!</h2>
                <p>Tu pedido simulado ha sido registrado correctamente.</p>
            </header>

            <section class="recibo-datos">
                <p><strong>Folio de pedido:</strong> <?= escapar($folio); ?></p>
                <p><strong>Fecha y hora:</strong> <?= escapar($fecha_compra); ?></p>
                <p><strong>Cuenta:</strong> <?= escapar($_SESSION['usuario']); ?></p>
                <p><strong>Recibe:</strong> <?= escapar($nombre_entrega); ?></p>
                <p><strong>Dirección de entrega:</strong> <?= escapar($direccion_entrega); ?></p>
                <p><strong>Método de pago:</strong> <?= escapar($metodos_validos[$metodo_pago]); ?></p>
            </section>

            <section class="contenedor-tabla">
                <table class="tabla-carrito">
                    <thead>
                        <tr>
                            <th>Producto</th>
                            <th>Cantidad</th>
                            <th>Precio</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($articulos as $item): ?>
                            <tr>
                                <td><?= escapar($item['nombre']); ?></td>
                                <td><?= $item['cantidad']; ?></td>
                                <td>$<?= number_format($item['precio'], 2); ?> MXN</td>
                                <td>$<?= number_format($item['subtotal'], 2); ?> MXN</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </section>

            <p class="total-destacado" style="text-align: right; margin-top: 16px;">
                Total pagado: $<?= number_format($total_general, 2); ?> MXN
            </p>

            <nav class="acciones-recibo">
                <button type="button" class="boton-secundario" onclick="window.print();">Imprimir comprobante</button>
                <a href="index.php" class="boton-principal">Volver al inicio</a>
                <a href="catalogo.php" class="boton-secundario">Seguir viendo productos</a>
            </nav>
        </section>
    <?php else: ?>
        <section class="panel-compra">
            <header class="encabezado-seccion">
                <h2>Confirmar Compra</h2>
            </header>

            <?php if ($error !== ''): ?>
                <p class="alerta-error"><?= escapar($error); ?></p>
            <?php endif; ?>

            <section class="distribucion-compra">
                <article class="bloque-compra">
                    <h3>Resumen de tu pedido (<?= $total_piezas; ?> artículos)</h3>
                    <ul class="lista-resumen">
                        <?php foreach ($articulos as $item): ?>
                            <li>
                                <span><?= escapar($item['nombre']); ?> (x<?= $item['cantidad']; ?>)</span>
                                <strong>$<?= number_format($item['subtotal'], 2); ?> MXN</strong>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <p class="total-destacado" style="margin-top: 16px;">
                        Total: $<?= number_format($total_general, 2); ?> MXN
                    </p>
                    <p><a href="carrito.php" class="boton-secundario">Volver al carrito</a></p>
                </article>

                <article class="bloque-compra">
                    <h3>Datos de envío y pago (simulado)</h3>
                    <form action="confirmar-compra.php" method="post" class="formulario-pape">
                        <label for="nombre_entrega">Nombre de quien recibe</label>
                        <input type="text" name="nombre_entrega" id="nombre_entrega" value="<?= escapar($nombre_entrega); ?>" required>

                        <label for="direccion_entrega">Dirección de entrega</label>
                        <textarea name="direccion_entrega" id="direccion_entrega" rows="3" placeholder="Calle, número, colonia y ciudad" required><?= escapar($direccion_entrega); ?></textarea>

                        <label for="metodo_pago">Método de pago</label>
                        <select name="metodo_pago" id="metodo_pago" required>
                            <?php foreach ($metodos_validos as $clave => $etiqueta): ?>
                                <option value="<?= escapar($clave); ?>" <?= $metodo_pago === $clave ? 'selected' : ''; ?>>
                                    <?= escapar($etiqueta); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <button type="submit" class="boton-principal">Confirmar pedido</button>
                    </form>
                </article>
            </section>
        </section>
    <?php endif; ?>
</main>

<?php require_once('incluidos/pie.php'); ?>