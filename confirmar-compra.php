<?php
require_once('incluidos/sesion.php');
exigir_sesion();
require_once('conexion.php');

$metodos_validos = [
    'Tarjeta de crédito o débito',
    'Transferencia bancaria',
    'Pago en efectivo al entregar',
];

$usuario_nombre = $_SESSION['usuario'] ?? 'Cliente';
$usuario_id     = (int) ($_SESSION['usuario_id'] ?? $_SESSION['id_usuario'] ?? $_SESSION['id'] ?? 0);

if ($usuario_id <= 0 && $usuario_nombre !== '') {
    $stmt_uid = mysqli_prepare($con, "SELECT id FROM usuarios WHERE usuario = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt_uid, 's', $usuario_nombre);
    mysqli_stmt_execute($stmt_uid);
    $res_uid  = mysqli_stmt_get_result($stmt_uid);
    $fila_uid = mysqli_fetch_assoc($res_uid);
    mysqli_stmt_close($stmt_uid);
    if ($fila_uid) {
        $usuario_id = (int) $fila_uid['id'];
    }
}

$carrito = $_SESSION['carrito'] ?? [];
$ids     = [];
foreach ($carrito as $id_prod => $cant) {
    $id_entero = (int) $id_prod;
    if ($id_entero > 0 && (int) $cant > 0) {
        $ids[] = $id_entero;
    }
}

$articulos     = [];
$total_piezas  = 0;
$total_general = 0.0;

if (!empty($ids)) {
    $marcadores = implode(',', array_fill(0, count($ids), '?'));
    $tipos      = str_repeat('i', count($ids));
    $sql_prods  = "SELECT id, nombre, precio FROM productos WHERE id IN ($marcadores)";
    $stmt_prods = mysqli_prepare($con, $sql_prods);
    mysqli_stmt_bind_param($stmt_prods, $tipos, ...$ids);
    mysqli_stmt_execute($stmt_prods);
    $res_prods = mysqli_stmt_get_result($stmt_prods);

    while ($fila = mysqli_fetch_assoc($res_prods)) {
        $id_actual = (int) $fila['id'];
        $cantidad  = max(1, min(99, (int) ($carrito[$id_actual] ?? 1)));
        $precio    = (float) $fila['precio'];
        $subtotal  = $precio * $cantidad;

        $articulos[] = [
            'id'       => $id_actual,
            'nombre'   => $fila['nombre'],
            'precio'   => $precio,
            'cantidad' => $cantidad,
            'subtotal' => $subtotal,
        ];

        $total_piezas  += $cantidad;
        $total_general += $subtotal;
    }

    mysqli_stmt_close($stmt_prods);
}

$error       = '';
$direccion   = '';
$metodo_pago = $metodos_validos[0];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $direccion   = trim($_POST['direccion'] ?? '');
    $metodo_pago = $_POST['metodo_pago'] ?? '';

    if (empty($articulos)) {
        $error = 'Tu carrito está vacío. Agrega al menos un producto antes de comprar.';
    } elseif ($direccion === '' || strlen($direccion) < 8) {
        $error = 'Ingresa una dirección de entrega completa.';
    } elseif (!in_array($metodo_pago, $metodos_validos, true)) {
        $error = 'Selecciona un método de pago válido.';
    } else {
        $folio = 'PAPE-' . date('Ymd') . '-' . random_int(1000, 9999);

        try {
            $check_pedidos = mysqli_query($con, "SHOW TABLES LIKE 'pedidos'");
            if ($check_pedidos && mysqli_num_rows($check_pedidos) === 0) {
                mysqli_query($con, "
                    CREATE TABLE pedidos (
                        id INT AUTO_INCREMENT PRIMARY KEY,
                        folio VARCHAR(30) NOT NULL UNIQUE,
                        usuario_id INT NOT NULL DEFAULT 0,
                        usuario VARCHAR(100) NOT NULL,
                        direccion TEXT NOT NULL,
                        metodo_pago VARCHAR(60) NOT NULL,
                        total_piezas INT NOT NULL,
                        total DECIMAL(10,2) NOT NULL,
                        fecha_compra TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
                ");
            }

            $check_detalle = mysqli_query($con, "SHOW TABLES LIKE 'detalle_pedidos'");
            if ($check_detalle && mysqli_num_rows($check_detalle) === 0) {
                mysqli_query($con, "
                    CREATE TABLE detalle_pedidos (
                        id INT AUTO_INCREMENT PRIMARY KEY,
                        pedido_id INT NOT NULL,
                        producto_id INT NOT NULL DEFAULT 0,
                        nombre_producto VARCHAR(120) NOT NULL,
                        cantidad INT NOT NULL,
                        precio_unitario DECIMAL(10,2) NOT NULL,
                        subtotal DECIMAL(10,2) NOT NULL,
                        INDEX idx_pedido_id (pedido_id)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
                ");
            }

            mysqli_begin_transaction($con);

            $sql_pedido  = "INSERT INTO pedidos (folio, usuario_id, usuario, direccion, metodo_pago, total_piezas, total) VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt_pedido = mysqli_prepare($con, $sql_pedido);
            mysqli_stmt_bind_param(
                $stmt_pedido,
                'sisssid',
                $folio,
                $usuario_id,
                $usuario_nombre,
                $direccion,
                $metodo_pago,
                $total_piezas,
                $total_general
            );
            mysqli_stmt_execute($stmt_pedido);
            $pedido_id = (int) mysqli_insert_id($con);
            mysqli_stmt_close($stmt_pedido);

            $sql_detalle  = "INSERT INTO detalle_pedidos (pedido_id, producto_id, nombre_producto, cantidad, precio_unitario, subtotal) VALUES (?, ?, ?, ?, ?, ?)";
            $stmt_detalle = mysqli_prepare($con, $sql_detalle);

            $prod_id     = 0;
            $prod_nombre = '';
            $prod_cant   = 0;
            $prod_precio = 0.0;
            $prod_sub    = 0.0;

            mysqli_stmt_bind_param(
                $stmt_detalle,
                'iisidd',
                $pedido_id,
                $prod_id,
                $prod_nombre,
                $prod_cant,
                $prod_precio,
                $prod_sub
            );

            foreach ($articulos as $item) {
                $prod_id     = (int) $item['id'];
                $prod_nombre = (string) $item['nombre'];
                $prod_cant   = (int) $item['cantidad'];
                $prod_precio = (float) $item['precio'];
                $prod_sub    = (float) $item['subtotal'];
                mysqli_stmt_execute($stmt_detalle);
            }

            mysqli_stmt_close($stmt_detalle);
            mysqli_commit($con);

            $_SESSION['ultimo_recibo'] = [
                'folio'        => $folio,
                'usuario'      => $usuario_nombre,
                'fecha'        => date('d/m/Y H:i'),
                'direccion'    => $direccion,
                'metodo_pago'  => $metodo_pago,
                'articulos'    => $articulos,
                'total_piezas' => $total_piezas,
                'total'        => $total_general,
            ];

            $_SESSION['carrito'] = [];
            mysqli_close($con);

            header('Location: confirmar-compra.php?exito=1');
            exit();
        } catch (Throwable $excepcion) {
            @mysqli_rollback($con);
            $error = 'No se pudo guardar el pedido: ' . $excepcion->getMessage();
        }
    }
}

$recibo = null;
if (isset($_GET['exito']) && isset($_SESSION['ultimo_recibo'])) {
    $recibo = $_SESSION['ultimo_recibo'];
}

mysqli_close($con);

$titulo_pagina = 'PAPE.COM - Confirmar Compra';
$subtitulo     = 'FINALIZAR PEDIDO';
require_once('incluidos/encabezado.php');
?>

<main class="contenido-principal">
    <?php if ($recibo !== null): ?>
        <section class="recibo-compra">
            <header class="recibo-encabezado">
                <h2>¡Gracias por tu compra!</h2>
                <p>Tu pedido se registró y guardó correctamente en nuestro sistema.</p>
                <p class="folio-destacado">Folio: <?= escapar($recibo['folio']); ?></p>
            </header>

            <section class="recibo-datos">
                <p><strong>Cliente:</strong> <?= escapar($recibo['usuario']); ?></p>
                <p><strong>Fecha:</strong> <?= escapar($recibo['fecha']); ?></p>
                <p><strong>Dirección de entrega:</strong> <?= escapar($recibo['direccion']); ?></p>
                <p><strong>Método de pago:</strong> <?= escapar($recibo['metodo_pago']); ?></p>
            </section>

            <section class="contenedor-tabla">
                <table class="tabla-carrito">
                    <thead>
                        <tr>
                            <th>Producto</th>
                            <th>Cantidad</th>
                            <th>Precio unitario</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recibo['articulos'] as $item): ?>
                            <tr>
                                <td><?= escapar($item['nombre']); ?></td>
                                <td><?= (int) $item['cantidad']; ?></td>
                                <td>$<?= number_format((float) $item['precio'], 2); ?> MXN</td>
                                <td>$<?= number_format((float) $item['subtotal'], 2); ?> MXN</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </section>

            <section class="resumen-carrito">
                <article class="totales-carrito">
                    <p>Total de piezas: <strong><?= (int) $recibo['total_piezas']; ?></strong></p>
                    <p class="total-destacado">Total pagado: $<?= number_format((float) $recibo['total'], 2); ?> MXN</p>
                </article>
            </section>

            <nav class="acciones-recibo">
                <button type="button" class="boton-secundario" onclick="window.print();">Imprimir comprobante</button>
                <a href="index.php" class="boton-principal">Volver a la tienda</a>
            </nav>
        </section>

    <?php elseif (empty($articulos)): ?>
        <section class="mensaje-vacio">
            <h2>Tu carrito está vacío</h2>
            <p>Agrega productos antes de confirmar una compra.</p>
            <a href="index.php" class="boton-principal">Ir al inicio</a>
        </section>

    <?php else: ?>
        <section class="panel-compra">
            <header class="encabezado-seccion">
                <h2>Confirmar Compra</h2>
                <p>Revisa tu pedido y completa tus datos de entrega.</p>
            </header>

            <?php if ($error !== ''): ?>
                <p class="alerta-error"><?= escapar($error); ?></p>
            <?php endif; ?>

            <section class="distribucion-compra">
                <article class="bloque-compra">
                    <h3>Resumen de tu pedido</h3>
                    <ul class="lista-resumen">
                        <?php foreach ($articulos as $item): ?>
                            <li>
                                <span><?= escapar($item['nombre']); ?> (x<?= (int) $item['cantidad']; ?>)</span>
                                <strong>$<?= number_format((float) $item['subtotal'], 2); ?> MXN</strong>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <p class="total-destacado">Total: $<?= number_format($total_general, 2); ?> MXN</p>
                </article>

                <article class="bloque-compra">
                    <h3>Datos de envío y pago</h3>
                    <form action="confirmar-compra.php" method="post" class="formulario-pape">
                        <label for="direccion">Dirección de entrega</label>
                        <textarea name="direccion" id="direccion" rows="3" placeholder="Calle, número, colonia y ciudad" required><?= escapar($direccion); ?></textarea>

                        <label for="metodo_pago">Método de pago</label>
                        <select name="metodo_pago" id="metodo_pago" required>
                            <?php foreach ($metodos_validos as $opcion): ?>
                                <option value="<?= escapar($opcion); ?>" <?= $metodo_pago === $opcion ? 'selected' : ''; ?>>
                                    <?= escapar($opcion); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <button type="submit" class="boton-principal">Realizar compra</button>
                        <a href="carrito.php" class="boton-secundario">Volver al carrito</a>
                    </form>
                </article>
            </section>
        </section>
    <?php endif; ?>
</main>

<?php require_once('incluidos/pie.php'); ?>