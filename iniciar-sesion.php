<?php
require_once('incluidos/sesion.php');
require_once('conexion.php');

if (tiene_sesion()) {
    header('Location: perfil.php');
    exit();
}

$error   = '';
$mensaje = isset($_GET['registrado']) ? 'Cuenta creada correctamente. Ya puedes iniciar sesión.' : '';
$usuario_ingresado = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario    = trim($_POST['usuario'] ?? '');
    $contrasena = $_POST['contrasena'] ?? '';
    $usuario_ingresado = $usuario;

    if ($usuario === '' || $contrasena === '') {
        $error = 'Completa todos los campos.';
    } else {
        $sql      = "SELECT id, usuario, contra, rol FROM usuarios WHERE usuario = ? LIMIT 1";
        $consulta = mysqli_prepare($con, $sql);
        mysqli_stmt_bind_param($consulta, 's', $usuario);
        mysqli_stmt_execute($consulta);
        $resultado = mysqli_stmt_get_result($consulta);
        $fila      = mysqli_fetch_assoc($resultado);
        mysqli_stmt_close($consulta);

        if ($fila && password_verify($contrasena, $fila['contra'])) {
            session_regenerate_id(true);
            $_SESSION['sesion_activa'] = true;
            $_SESSION['usuario_id']    = (int) $fila['id'];
            $_SESSION['usuario']       = $fila['usuario'];
            $_SESSION['rol']           = $fila['rol'];

            mysqli_close($con);
            header('Location: perfil.php');
            exit();
        } else {
            $error = 'Usuario o contraseña incorrectos.';
        }
    }
}

mysqli_close($con);

$titulo_pagina = 'PAPE.COM - Iniciar Sesión';
$subtitulo     = 'ACCESO A TU CUENTA';
require_once('incluidos/encabezado.php');
?>

<main class="contenido-principal">
    <section class="caja-formulario">
        <h2>Iniciar Sesión</h2>

        <?php if ($mensaje !== ''): ?>
            <p class="alerta-exito"><?= escapar($mensaje); ?></p>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <p class="alerta-error"><?= escapar($error); ?></p>
        <?php endif; ?>

        <form action="iniciar-sesion.php" method="post" class="formulario-pape">
            <label for="usuario">Nombre de usuario</label>
            <input type="text" name="usuario" id="usuario" value="<?= escapar($usuario_ingresado); ?>" required>

            <label for="contrasena">Contraseña</label>
            <input type="password" name="contrasena" id="contrasena" required>

            <button type="submit" class="boton-principal">Entrar</button>
        </form>

        <p class="enlace-auxiliar">
            ¿No tienes cuenta? <a href="registro.php">Regístrate aquí</a>
        </p>
    </section>
</main>

<?php require_once('incluidos/pie.php'); ?>