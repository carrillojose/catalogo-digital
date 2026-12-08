
<?php
session_start();
require_once "conexion.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

$id = filter_input(INPUT_POST, 'producto_id', FILTER_VALIDATE_INT);
$cantidad = filter_input(INPUT_POST, 'cantidad', FILTER_VALIDATE_INT);

if (!$id || !$cantidad || $cantidad < 1) {
    header("Location: index.php");
    exit;
}

// Verificar que el producto exista y esté activo
$stmt = $conexion->prepare("
    SELECT id FROM productos
    WHERE id = ? AND estado = 1
");

$stmt->execute([$id]);

if (!$stmt->fetch()) {
    header("Location: index.php");
    exit;
}

if (!isset($_SESSION['carrito'])) {
    $_SESSION['carrito'] = [];
}

if (isset($_SESSION['carrito'][$id])) {

    $_SESSION['carrito'][$id]['cantidad'] += $cantidad;

} else {

    $_SESSION['carrito'][$id] = [
        'cantidad' => $cantidad
    ];

}

header("Location: carrito.php");
exit;
