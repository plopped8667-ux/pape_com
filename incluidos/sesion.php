<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function escapar(string $texto): string {
    return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
}

function tiene_sesion(): bool {
    return ($_SESSION['sesion_activa'] ?? false) === true;
}

function es_administrador(): bool {
    return tiene_sesion() && ($_SESSION['rol'] ?? '') === 'admin';
}

function exigir_sesion(): void {
    if (!tiene_sesion()) {
        header('Location: iniciar-sesion.php');
        exit();
    }
}

function exigir_administrador(): void {
    if (!es_administrador()) {
        header('Location: index.php');
        exit();
    }
}

function total_articulos_carrito(): int {
    if (empty($_SESSION['carrito']) || !is_array($_SESSION['carrito'])) {
        return 0;
    }
    return array_sum($_SESSION['carrito']);
}