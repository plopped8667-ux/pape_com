<?php
require_once('incluidos/sesion.php');
require_once('conexion.php');

if (tiene_sesion()) {
    header('Location: perfil.php');
    exit();
}

$error = '';
$usuario_ingresado = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario    = trim($_POST['usuario'] ?? '');
    $contrasena = $_POST['contrasena'] ?? '';
    $confirmar  = $_POST['confirmar_contrasena'] ?? '';
    $usuario_ingresado = $usuario;

    if ($usuario === '' || $contrasena === '' || $confirmar === '') {
        $error = 'Completa todos los campos.';
    } elseif (strlen($usuario) < 3 || strlen($usuario) > 100) {
        $error = 'El nombre de usuario debe tener entre 3 y 100 caracteres.';
    } elseif (strlen($contrasena) < 6) {
        $error = 'La contraseña debe tener al menos 6 caracteres.';
    } elseif ($contrasena !== $confirmar) {
        $error = 'Las contraseñas no coinciden.';
    } else {
        $clave_cifrada = password_hash($contrasena, PASSWORD_DEFAULT);

        try {
            $sql      = "INSERT INTO usuarios (usuario, contra, rol) VALUES (?, ?, 'cliente')";
            $consulta = mysqli_prepare($con, $sql);
            mysqli_stmt_bind_param($consulta, 'ss', $usuario, $clave_cifrada);
            mysqli_stmt_execute($consulta);
            mysqli_stmt_close($consulta);
            mysqli_close($con);

            header('Location: iniciar-sesion.php?registrado=1');
            exit();
        } catch (mysqli_sql_exception $error_bd) {
            if ($error_bd->getCode() === 1062) {
                $error = 'Ese nombre de usuario ya está registrado. Elige otro.';
            } else {
                $error = 'No fue posible completar el registro. Intenta de nuevo.';
            }
        }
    }
}

mysqli_close($con);

$titulo_pagina = 'PAPE.COM - Crear Cuenta';
$subtitulo     = 'CREA TU CUENTA';
require_once('incluidos/encabezado.php');
?>

<main class="contenido-principal">
    <section class="caja-formulario">
        <h2>Registro de Usuario</h2>

        <?php if ($error !== ''): ?>
            <p class="alerta-error"><?= escapar($error); ?></p>
        <?php endif; ?>

        <form action="registro.php" method="post" class="formulario-pape">
            <label for="usuario">Nombre de usuario</label>
            <input type="text" name="usuario" id="usuario" value="<?= escapar($usuario_ingresado); ?>" minlength="3" maxlength="100" required>

            <label for="contrasena">Contraseña</label>
            <input type="password" name="contrasena" id="contrasena" minlength="6" required>

            <label for="confirmar_contrasena">Confirmar contraseña</label>
            <input type="password" name="confirmar_contrasena" id="confirmar_contrasena" minlength="6" required>

            <button type="submit" class="boton-principal">Registrarme</button>
        </form>

        <p class="enlace-auxiliar">
            ¿Ya tienes cuenta? <a href="iniciar-sesion.php">Inicia sesión aquí</a>
        </p>
    </section>
</main>

<?php require_once('incluidos/pie.php'); ?>