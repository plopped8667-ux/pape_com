<?php
require_once('incluidos/sesion.php');
exigir_administrador();
require_once('conexion.php');

$categorias_validas = [
    'utiles'    => 'Útiles Escolares',
    'arte'      => 'Arte y Manualidades',
    'oficina'   => 'Oficina',
    'cuadernos' => 'Cuadernos y Libretas',
];

$avisos_texto = [
    'creado'          => 'Producto agregado correctamente al catálogo.',
    'actualizado'     => 'Producto actualizado correctamente.',
    'eliminado'       => 'Producto eliminado del catálogo.',
    'rol_actualizado' => 'El rol del usuario se actualizó correctamente.',
];

$aviso_clave   = $_GET['aviso'] ?? '';
$mensaje_exito = $avisos_texto[$aviso_clave] ?? '';
$error         = '';

$usuario_actual_id     = (int) ($_SESSION['usuario_id'] ?? $_SESSION['id_usuario'] ?? $_SESSION['id'] ?? 0);
$usuario_actual_nombre = $_SESSION['usuario'] ?? '';

$modo_edicion   = false;
$id_editar      = 0;
$nombre_val     = '';
$descript_val   = '';
$precio_val     = '';
$categoria_val  = 'utiles';
$imagen_val     = '';
$destacado_val  = 0;

function procesar_imagen_subida(array $archivo, string &$error_salida): ?string {
    if ($archivo['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($archivo['error'] !== UPLOAD_ERR_OK) {
        $error_salida = 'Hubo un problema al subir la imagen. Intenta con otro archivo.';
        return null;
    }

    if ($archivo['size'] > 2 * 1024 * 1024) {
        $error_salida = 'La imagen no puede pesar más de 2 MB.';
        return null;
    }

    $extensiones_permitidas = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    $detector  = finfo_open(FILEINFO_MIME_TYPE);
    $tipo_mime = finfo_file($detector, $archivo['tmp_name']);
    unset($detector);

    if (!isset($extensiones_permitidas[$tipo_mime])) {
        $error_salida = 'Formato de imagen no válido. Solo se permiten JPG, PNG o WEBP.';
        return null;
    }

    $nombre_archivo = 'producto_' . date('Ymd_His') . '_' . random_int(100, 999) . '.' . $extensiones_permitidas[$tipo_mime];
    $ruta_destino   = __DIR__ . '/imagenes/' . $nombre_archivo;

    if (!move_uploaded_file($archivo['tmp_name'], $ruta_destino)) {
        $error_salida = 'No se pudo guardar la imagen en la carpeta imagenes/. Revisa los permisos.';
        return null;
    }

    return 'imagenes/' . $nombre_archivo;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'cambiar_rol') {
        $id_usuario_objetivo = filter_var($_POST['id_usuario'] ?? '', FILTER_VALIDATE_INT);
        $nuevo_rol           = $_POST['nuevo_rol'] ?? '';

        if ($id_usuario_objetivo === false || $id_usuario_objetivo <= 0) {
            $error = 'Usuario no válido.';
        } elseif (!in_array($nuevo_rol, ['admin', 'cliente'], true)) {
            $error = 'El rol seleccionado no es válido.';
        } else {
            $sql_buscar = "SELECT id, usuario FROM usuarios WHERE id = ? LIMIT 1";
            $stmt_usr   = mysqli_prepare($con, $sql_buscar);
            mysqli_stmt_bind_param($stmt_usr, 'i', $id_usuario_objetivo);
            mysqli_stmt_execute($stmt_usr);
            $res_usr  = mysqli_stmt_get_result($stmt_usr);
            $objetivo = mysqli_fetch_assoc($res_usr);
            mysqli_stmt_close($stmt_usr);

            if (!$objetivo) {
                $error = 'No se encontró ese usuario en la base de datos.';
            } else {
                $es_misma_cuenta = ($usuario_actual_id > 0 && (int) $objetivo['id'] === $usuario_actual_id)
                    || ($usuario_actual_nombre !== '' && $objetivo['usuario'] === $usuario_actual_nombre);

                if ($es_misma_cuenta && $nuevo_rol !== 'admin') {
                    $error = 'No puedes quitarte el rol de administrador a tu propia cuenta activa.';
                } else {
                    $sql_rol  = "UPDATE usuarios SET rol = ? WHERE id = ? LIMIT 1";
                    $stmt_rol = mysqli_prepare($con, $sql_rol);
                    mysqli_stmt_bind_param($stmt_rol, 'si', $nuevo_rol, $id_usuario_objetivo);
                    mysqli_stmt_execute($stmt_rol);
                    mysqli_stmt_close($stmt_rol);
                    mysqli_close($con);

                    header('Location: panel-productos.php?aviso=rol_actualizado#gestion-usuarios');
                    exit();
                }
            }
        }
    } elseif ($accion === 'eliminar') {
        $id_eliminar = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);

        if ($id_eliminar !== false && $id_eliminar > 0) {
            $sql      = "DELETE FROM productos WHERE id = ? LIMIT 1";
            $consulta = mysqli_prepare($con, $sql);
            mysqli_stmt_bind_param($consulta, 'i', $id_eliminar);
            mysqli_stmt_execute($consulta);
            mysqli_stmt_close($consulta);

            if (isset($_SESSION['carrito'][$id_eliminar])) {
                unset($_SESSION['carrito'][$id_eliminar]);
            }

            mysqli_close($con);
            header('Location: panel-productos.php?aviso=eliminado');
            exit();
        } else {
            $error = 'Identificador de producto no válido para eliminar.';
        }
    } elseif ($accion === 'crear' || $accion === 'actualizar') {
        $id_editar     = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT);
        $id_editar     = ($id_editar !== false && $id_editar > 0) ? $id_editar : 0;
        $modo_edicion  = ($accion === 'actualizar' && $id_editar > 0);

        $nombre_val    = trim($_POST['nombre'] ?? '');
        $descript_val  = trim($_POST['descript'] ?? '');
        $precio_val    = trim($_POST['precio'] ?? '');
        $categoria_val = $_POST['categoria'] ?? '';
        $imagen_val    = trim($_POST['imagen_ruta'] ?? '');
        $destacado_val = isset($_POST['destacado']) ? 1 : 0;

        $precio_numero = filter_var($precio_val, FILTER_VALIDATE_FLOAT);

        if ($nombre_val === '' || $descript_val === '' || $precio_val === '') {
            $error = 'Completa el nombre, la descripción y el precio del producto.';
        } elseif ($precio_numero === false || $precio_numero < 0) {
            $error = 'Ingresa un precio válido mayor o igual a 0.';
        } elseif (!isset($categorias_validas[$categoria_val])) {
            $error = 'Selecciona una categoría válida.';
        } else {
            $ruta_final = $imagen_val;

            if (isset($_FILES['archivo_imagen'])) {
                $ruta_subida = procesar_imagen_subida($_FILES['archivo_imagen'], $error);
                if ($ruta_subida !== null) {
                    $ruta_final = $ruta_subida;
                }
            }

            if ($error === '' && $ruta_final === '') {
                $error = 'Sube una imagen o escribe la ruta de una imagen existente (ejemplo: imagenes/producto_01.jpg).';
            }

            if ($error === '') {
                if ($accion === 'crear') {
                    $sql      = "INSERT INTO productos (nombre, descript, precio, imagen, categoria, destacado) VALUES (?, ?, ?, ?, ?, ?)";
                    $consulta = mysqli_prepare($con, $sql);
                    mysqli_stmt_bind_param($consulta, 'ssdssi', $nombre_val, $descript_val, $precio_numero, $ruta_final, $categoria_val, $destacado_val);
                    mysqli_stmt_execute($consulta);
                    mysqli_stmt_close($consulta);
                    mysqli_close($con);

                    header('Location: panel-productos.php?aviso=creado');
                    exit();
                } elseif ($accion === 'actualizar' && $id_editar > 0) {
                    $sql      = "UPDATE productos SET nombre = ?, descript = ?, precio = ?, imagen = ?, categoria = ?, destacado = ? WHERE id = ? LIMIT 1";
                    $consulta = mysqli_prepare($con, $sql);
                    mysqli_stmt_bind_param($consulta, 'ssdssii', $nombre_val, $descript_val, $precio_numero, $ruta_final, $categoria_val, $destacado_val, $id_editar);
                    mysqli_stmt_execute($consulta);
                    mysqli_stmt_close($consulta);
                    mysqli_close($con);

                    header('Location: panel-productos.php?aviso=actualizado');
                    exit();
                }
            }
        }
    }
}

if (!$modo_edicion && isset($_GET['editar'])) {
    $id_solicitado = filter_var($_GET['editar'], FILTER_VALIDATE_INT);

    if ($id_solicitado !== false && $id_solicitado > 0) {
        $sql      = "SELECT id, nombre, descript, precio, imagen, categoria, destacado FROM productos WHERE id = ? LIMIT 1";
        $consulta = mysqli_prepare($con, $sql);
        mysqli_stmt_bind_param($consulta, 'i', $id_solicitado);
        mysqli_stmt_execute($consulta);
        $resultado       = mysqli_stmt_get_result($consulta);
        $producto_editar = mysqli_fetch_assoc($resultado);
        mysqli_stmt_close($consulta);

        if ($producto_editar) {
            $modo_edicion  = true;
            $id_editar     = (int) $producto_editar['id'];
            $nombre_val    = $producto_editar['nombre'];
            $descript_val  = $producto_editar['descript'];
            $precio_val    = number_format((float) $producto_editar['precio'], 2, '.', '');
            $categoria_val = $producto_editar['categoria'];
            $imagen_val    = $producto_editar['imagen'];
            $destacado_val = (int) $producto_editar['destacado'];
        }
    }
}

$productos       = [];
$sql_lista       = "SELECT id, nombre, precio, imagen, categoria, destacado FROM productos ORDER BY id DESC";
$resultado_lista = mysqli_query($con, $sql_lista);

if ($resultado_lista) {
    while ($fila = mysqli_fetch_assoc($resultado_lista)) {
        $productos[] = $fila;
    }
    mysqli_free_result($resultado_lista);
}

$usuarios_lista     = [];
$sql_usuarios       = "SELECT id, usuario, rol FROM usuarios ORDER BY id ASC";
$resultado_usuarios = mysqli_query($con, $sql_usuarios);

if ($resultado_usuarios) {
    while ($fila_usr = mysqli_fetch_assoc($resultado_usuarios)) {
        $usuarios_lista[] = $fila_usr;
    }
    mysqli_free_result($resultado_usuarios);
}

mysqli_close($con);

$titulo_pagina = 'PAPE.COM - Panel de Administración';
$subtitulo     = 'ADMINISTRACIÓN DEL SITIO';
require_once('incluidos/encabezado.php');
?>

<main class="contenido-principal">
    <section class="panel-admin">
        <header class="encabezado-seccion">
            <h2>Panel de Administración</h2>
            <p>
                Productos registrados: <strong><?= count($productos); ?></strong> |
                Usuarios registrados: <strong><?= count($usuarios_lista); ?></strong>
            </p>
            <p><a href="#gestion-usuarios" class="boton-secundario boton-chico">Ir a gestión de roles y usuarios</a></p>
        </header>

        <?php if ($mensaje_exito !== ''): ?>
            <p class="alerta-exito"><?= escapar($mensaje_exito); ?></p>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <p class="alerta-error"><?= escapar($error); ?></p>
        <?php endif; ?>

        <section id="formulario-producto" class="caja-admin-formulario">
            <h3><?= $modo_edicion ? 'Editar producto #' . $id_editar : 'Agregar nuevo producto'; ?></h3>

            <form action="panel-productos.php" method="post" enctype="multipart/form-data" class="formulario-pape">
                <input type="hidden" name="accion" value="<?= $modo_edicion ? 'actualizar' : 'crear'; ?>">
                <?php if ($modo_edicion): ?>
                    <input type="hidden" name="id" value="<?= $id_editar; ?>">
                <?php endif; ?>

                <section class="campos-dobles">
                    <article class="campo-grupo">
                        <label for="nombre">Nombre del producto</label>
                        <input type="text" name="nombre" id="nombre" value="<?= escapar($nombre_val); ?>" maxlength="120" required>
                    </article>

                    <article class="campo-grupo">
                        <label for="categoria">Categoría</label>
                        <select name="categoria" id="categoria" required>
                            <?php foreach ($categorias_validas as $clave => $etiqueta): ?>
                                <option value="<?= escapar($clave); ?>" <?= $categoria_val === $clave ? 'selected' : ''; ?>>
                                    <?= escapar($etiqueta); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </article>

                    <article class="campo-grupo">
                        <label for="precio">Precio (MXN)</label>
                        <input type="number" name="precio" id="precio" step="0.01" min="0" value="<?= escapar($precio_val); ?>" required>
                    </article>
                </section>

                <label for="descript">Descripción</label>
                <textarea name="descript" id="descript" rows="3" required><?= escapar($descript_val); ?></textarea>

                <section class="campos-dobles">
                    <article class="campo-grupo">
                        <label for="archivo_imagen">Subir imagen (JPG, PNG o WEBP, máx. 2 MB)</label>
                        <input type="file" name="archivo_imagen" id="archivo_imagen" accept=".jpg,.jpeg,.png,.webp">
                        <span class="ayuda-campo">Si subes una imagen nueva, se guardará automáticamente en la carpeta imagenes/.</span>
                    </article>

                    <article class="campo-grupo">
                        <label for="imagen_ruta">O ruta de imagen existente</label>
                        <input type="text" name="imagen_ruta" id="imagen_ruta" value="<?= escapar($imagen_val); ?>" placeholder="imagenes/producto_01.jpg">
                        <span class="ayuda-campo">Déjalo así al editar si quieres conservar la imagen actual.</span>
                    </article>
                </section>

                <label class="casilla-destacado" for="destacado">
                    <input type="checkbox" name="destacado" id="destacado" value="1" <?= $destacado_val === 1 ? 'checked' : ''; ?>>
                    Mostrar en "Productos más vendidos" del inicio
                </label>

                <nav class="acciones-formulario-admin">
                    <button type="submit" class="boton-principal">
                        <?= $modo_edicion ? 'Guardar cambios' : 'Agregar producto'; ?>
                    </button>
                    <?php if ($modo_edicion): ?>
                        <a href="panel-productos.php" class="boton-secundario">Cancelar edición</a>
                    <?php endif; ?>
                </nav>
            </form>
        </section>

        <section class="contenedor-tabla">
            <table class="tabla-carrito">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Producto</th>
                        <th>Categoría</th>
                        <th>Precio</th>
                        <th>Destacado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($productos as $prod): ?>
                        <?php $nombre_cat = $categorias_validas[$prod['categoria']] ?? $prod['categoria']; ?>
                        <tr>
                            <td>#<?= (int) $prod['id']; ?></td>
                            <td>
                                <article class="celda-producto">
                                    <img src="<?= escapar($prod['imagen']); ?>" alt="<?= escapar($prod['nombre']); ?>">
                                    <a href="producto.php?id=<?= (int) $prod['id']; ?>"><?= escapar($prod['nombre']); ?></a>
                                </article>
                            </td>
                            <td><?= escapar($nombre_cat); ?></td>
                            <td>$<?= number_format((float) $prod['precio'], 2); ?> MXN</td>
                            <td>
                                <?php if ((int) $prod['destacado'] === 1): ?>
                                    <span class="etiqueta-si">Sí</span>
                                <?php else: ?>
                                    <span class="etiqueta-no">No</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <nav class="acciones-tabla">
                                    <a href="panel-productos.php?editar=<?= (int) $prod['id']; ?>#formulario-producto" class="boton-secundario boton-chico">Editar</a>
                                    <form action="panel-productos.php" method="post" class="formulario-borrar-producto">
                                        <input type="hidden" name="accion" value="eliminar">
                                        <input type="hidden" name="id" value="<?= (int) $prod['id']; ?>">
                                        <button type="submit" class="boton-peligro boton-chico">Eliminar</button>
                                    </form>
                                </nav>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>

        <section id="gestion-usuarios" class="bloque-admin-usuarios">
            <header class="encabezado-seccion">
                <h2>Gestión de Usuarios y Roles</h2>
                <p>Otorga o retira permisos de administrador directamente desde el panel.</p>
            </header>

            <section class="contenedor-tabla">
                <table class="tabla-carrito">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Usuario</th>
                            <th>Rol actual</th>
                            <th>Cambiar permisos</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($usuarios_lista as $usr): ?>
                            <?php
                            $es_actual = ($usuario_actual_id > 0 && (int) $usr['id'] === $usuario_actual_id)
                                || ($usuario_actual_nombre !== '' && $usr['usuario'] === $usuario_actual_nombre);
                            $es_admin = ($usr['rol'] === 'admin');
                            ?>
                            <tr>
                                <td>#<?= (int) $usr['id']; ?></td>
                                <td><strong><?= escapar($usr['usuario']); ?></strong></td>
                                <td>
                                    <span class="<?= $es_admin ? 'etiqueta-admin' : 'etiqueta-cliente'; ?>">
                                        <?= $es_admin ? 'Administrador' : 'Cliente'; ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($es_actual): ?>
                                        <span class="texto-cuenta-propia">Tu cuenta actual</span>
                                    <?php else: ?>
                                        <form action="panel-productos.php" method="post" class="formulario-cambiar-rol">
                                            <input type="hidden" name="accion" value="cambiar_rol">
                                            <input type="hidden" name="id_usuario" value="<?= (int) $usr['id']; ?>">
                                            <input type="hidden" name="nuevo_rol" value="<?= $es_admin ? 'cliente' : 'admin'; ?>">
                                            <button type="submit" class="<?= $es_admin ? 'boton-peligro' : 'boton-principal'; ?> boton-chico">
                                                <?= $es_admin ? 'Quitar admin' : 'Hacer administrador'; ?>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </section>
        </section>
    </section>
</main>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const formulariosBorrar = document.querySelectorAll('.formulario-borrar-producto');
    formulariosBorrar.forEach(function (formulario) {
        formulario.addEventListener('submit', function (evento) {
            if (!confirm('¿Seguro que deseas eliminar este producto de la base de datos?')) {
                evento.preventDefault();
            }
        });
    });

    const formulariosRol = document.querySelectorAll('.formulario-cambiar-rol');
    formulariosRol.forEach(function (formulario) {
        formulario.addEventListener('submit', function (evento) {
            if (!confirm('¿Confirmas cambiar el rol de este usuario?')) {
                evento.preventDefault();
            }
        });
    });
});
</script>

<?php require_once('incluidos/pie.php'); ?>