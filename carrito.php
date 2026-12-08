
<?php
session_start();
require_once "conexion.php";

$carrito = $_SESSION['carrito'] ?? [];

$productos = [];
$totalUnidades = 0;
$totalNormal = 0;
$totalFinal = 0;

// Obtener productos de la base de datos
if (!empty($carrito)) {

    $ids = array_map('intval', array_keys($carrito));
    $marcadores = implode(',', array_fill(0, count($ids), '?'));

    $stmt = $conexion->prepare("
        SELECT * FROM productos
        WHERE id IN ($marcadores) AND estado = 1
    ");

    $stmt->execute($ids);

    $productos = $stmt->fetchAll();
}

$items = [];

// Calcular cantidad total
foreach ($productos as $producto) {

    $cantidad = (int)$carrito[$producto['id']]['cantidad'];

    $totalUnidades += $cantidad;

    $items[] = [
        'producto' => $producto,
        'cantidad' => $cantidad
    ];
}

// Activar precio mayorista desde 3 unidades
$esMayorista = $totalUnidades >= 3;

// Calcular importes
foreach ($items as &$item) {

    $producto = $item['producto'];
    $cantidad = $item['cantidad'];

    $precioNormal = (float)$producto['precio_unidad'];
    $precioMayor = (float)$producto['precio_mayor'];

    $precioAplicado = $esMayorista
        ? $precioMayor
        : $precioNormal;

    $subtotalNormal = $precioNormal * $cantidad;
    $subtotalFinal = $precioAplicado * $cantidad;

    $item['precio_aplicado'] = $precioAplicado;
    $item['subtotal_normal'] = $subtotalNormal;
    $item['subtotal_final'] = $subtotalFinal;

    $totalNormal += $subtotalNormal;
    $totalFinal += $subtotalFinal;
}

unset($item);

// Configuración
$config = $conexion->query("
    SELECT * FROM configuracion LIMIT 1
")->fetch();

$mensaje = "Hola, quiero realizar el siguiente pedido:\n\n";

foreach ($items as $item) {

    $mensaje .= $item['producto']['nombre']
        . " x " . $item['cantidad']
        . " = S/ " . number_format($item['subtotal_final'], 2)
        . "\n";
}

$mensaje .= "\nTotal: S/ " . number_format($totalFinal, 2);

$mensaje .= $esMayorista
    ? "\nPrecio aplicado: MAYORISTA"
    : "\nPrecio aplicado: UNITARIO";

$whatsapp = preg_replace(
    '/\D/',
    '',
    $config['whatsapp'] ?? ''
);

$enlaceWhatsapp = "https://wa.me/" . $whatsapp
    . "?text=" . rawurlencode($mensaje);
?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Mi carrito</title>

    <link rel="stylesheet" href="css/estilos.css">

</head>

<body>

<header class="header">

    <a href="index.php" class="logo">MI TIENDA</a>

    <a href="index.php" class="btn-volver">
        Seguir comprando
    </a>

</header>

<main class="carrito-contenedor">

    <h1>Mi carrito de compras</h1>

    <?php if ($esMayorista): ?>

        <div class="aviso-mayorista">
            ¡Precio por mayor activado! Estás obteniendo un mejor precio.
        </div>

    <?php elseif ($totalUnidades > 0): ?>

        <div class="aviso-normal">
            Agrega <?= 3 - $totalUnidades ?> unidad(es) más para acceder al precio por mayor.
        </div>

    <?php endif; ?>

    <?php if (empty($items)): ?>

        <div class="carrito-vacio">
            <h2>Tu carrito está vacío</h2>
            <a href="index.php" class="btn-principal">
                Explorar catálogo
            </a>
        </div>

    <?php else: ?>

        <form action="actualizar_carrito.php" method="POST">

            <div class="carrito-lista">

                <?php foreach ($items as $item): ?>

                    <?php $producto = $item['producto']; ?>

                    <div class="carrito-producto">

                        <div class="carrito-detalles">

                            <h3>
                                <?= htmlspecialchars($producto['nombre']) ?>
                            </h3>

                            <p>
                                Material:
                                <?= htmlspecialchars($producto['material'] ?? 'No especificado') ?>
                            </p>

                            <p>
                                Tamaño:
                                <?= htmlspecialchars($producto['tamano'] ?? 'No especificado') ?>
                            </p>

                            <div class="precio-carrito">

                                <?php if ($esMayorista): ?>

                                    <del>
                                        S/ <?= number_format($item['subtotal_normal'], 2) ?>
                                    </del>

                                    <strong>
                                        S/ <?= number_format($item['subtotal_final'], 2) ?>
                                    </strong>

                                    <small>Precio por mayor</small>

                                <?php else: ?>

                                    <strong>
                                        S/ <?= number_format($item['subtotal_final'], 2) ?>
                                    </strong>

                                <?php endif; ?>

                            </div>

                        </div>

                        <div class="carrito-cantidad">

                            <label>Cantidad</label>

                            <input
                                type="number"
                                name="cantidades[<?= $producto['id'] ?>]"
                                value="<?= $item['cantidad'] ?>"
                                min="0"
                                max="999"
                            >

                            <a
                                href="eliminar_carrito.php?id=<?= $producto['id'] ?>"
                                class="btn-eliminar"
                            >
                                Eliminar
                            </a>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

            <button type="submit" class="btn-actualizar">
                Actualizar carrito
            </button>

        </form>

        <div class="resumen-carrito">

            <h2>Resumen de compra</h2>

            <p>
                Unidades:
                <strong><?= $totalUnidades ?></strong>
            </p>

            <?php if ($esMayorista): ?>

                <p>
                    Precio normal:
                    <del>S/ <?= number_format($totalNormal, 2) ?></del>
                </p>

                <p class="total-final">
                    Total por mayor:
                    S/ <?= number_format($totalFinal, 2) ?>
                </p>

                <p class="ahorro">
                    Ahorras: S/ <?= number_format($totalNormal - $totalFinal, 2) ?>
                </p>

            <?php else: ?>

                <p class="total-final">
                    Total:
                    S/ <?= number_format($totalFinal, 2) ?>
                </p>

            <?php endif; ?>

            <?php if (!empty($whatsapp)): ?>

                <a
                    href="<?= htmlspecialchars($enlaceWhatsapp) ?>"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="btn-whatsapp"
                >
                    Finalizar pedido por WhatsApp
                </a>

            <?php else: ?>

                <p>El número de WhatsApp todavía no está configurado.</p>

            <?php endif; ?>

        </div>

    <?php endif; ?>

</main>

</body>
</html>
