
<?php
session_start();
require_once "conexion.php";

$esAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) &&
          strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

function responder($exito, $mensaje, $codigo = 200) {
    global $esAjax;

    if ($esAjax) {
        http_response_code($codigo);
        header('Content-Type: application/json; charset=utf-8');

        echo json_encode([
            'success' => $exito,
            'message' => $mensaje,
            'cart_count' => array_sum(
                array_column($_SESSION['carrito'] ?? [], 'cantidad')
            )
        ]);
        exit;
    }

    $_SESSION['mensaje_carrito'] = $mensaje;
    header("Location: " . ($exito ? "carrito.php" : "index.php"));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder(false, 'Solicitud no válida.', 405);
}

$id = filter_input(INPUT_POST, 'producto_id', FILTER_VALIDATE_INT);
$cantidad = filter_input(INPUT_POST, 'cantidad', FILTER_VALIDATE_INT);

if (!$id || !$cantidad || $cantidad < 1) {
    responder(false, 'Los datos del producto no son válidos.', 400);
}

$stmt = $conexion->prepare("
    SELECT id
    FROM productos
    WHERE id = ? AND estado = 1 AND agotado = 0
");

$stmt->execute([$id]);

if (!$stmt->fetch()) {
    responder(false, 'Este producto no está disponible.', 404);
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

responder(true, '¡Producto añadido al carrito!');
